<?php

namespace App\Dienste;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Zugriff\Zugriff;
use Carbon\CarbonInterface;
use EduKSX\Core\Settings\Settings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Messenger (docs/KONZEPT-PORTAL.md §5.6): Unterhaltung zu zweit oder Mitteilung an eine Klasse. Eltern sehen nie andere
 * Eltern, auch nicht den anderen Elternteil: Schreibt eine Lehrperson beiden, entstehen zwei Unterhaltungen.
 */
final class Nachrichten
{
    public function __construct(private readonly Mitteilungen $notices, private readonly Settings $settings, private readonly Anhaenge $attachments, private readonly Umfragen $polls) {}

    /** @return Builder<Conversation> */
    public static function visible(User $user): Builder
    {
        return Conversation::query()->whereHas('participants', fn (Builder $q) => $q->whereKey($user->id))
            // Endet das Auskunftsrecht oder gibt die Lehrperson die Klasse ab, endet auch der Zugang zu Unterhaltungen über das Kind
            ->where(fn (Builder $w) => $w->whereNull('conversations.student_id')
                ->orWhereIn('conversations.student_id', Zugriff::discussable($user)->select('students.id')));
    }

    public static function unread(User $user): int
    {
        return self::withUnread($user)->get()->filter(fn (Conversation $c): bool => (bool) $c->getAttribute('is_unread'))->count();
    }

    /** @return Builder<Conversation> mit Merkmal `is_unread` */
    public static function withUnread(User $user): Builder
    {
        $unread = Message::query()->selectRaw('1')->whereColumn('messages.conversation_id', 'conversations.id')
            ->where(fn (Builder $q) => $q->whereNull('sender_id')->orWhere('sender_id', '<>', $user->id))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('conversation_participants as p')->whereColumn('p.conversation_id', 'conversations.id')
                ->where('p.user_id', $user->id)->where(fn ($w) => $w->whereColumn('p.last_read_at', '>=', 'messages.sent_at')->orWhereColumn('p.ends_at', '<=', 'messages.sent_at')));

        return self::visible($user)->select('conversations.*')->selectSub($unread->limit(1), 'is_unread');
    }

    /**
     * Wen darf diese Person anschreiben? Schlüssel «kind:konto», damit jede Unterhaltung ihr Kind kennt.
     *
     * @return array<string, array{student: Student, user: User, rolle: string}>
     */
    public function contacts(User $user): array
    {
        $contacts = [];
        if ($user->role === 'student' && ! $this->settings->enabled('nachrichten.lernende')) {
            return [];
        }
        foreach (Zugriff::discussable($user)->with(['schoolClass', 'user'])->orderBy('last_name')->orderBy('first_name')->get() as $student) {
            $people = $user->isTeacher()
                ? ($student->isOfAge() ? new Collection : Zugriff::guardians($student))->map(fn (User $u): array => [$u, 'Eltern'])
                    ->when($this->settings->enabled('nachrichten.lernende'), fn (Collection $c) => $c->concat(array_map(fn (User $u): array => [$u, 'Lernende'], array_filter([$student->user], fn (?User $u): bool => $u?->is_active === true))))
                : Zugriff::teachers($student)->map(fn (User $u): array => [$u, 'Lehrperson']);
            foreach ($people as [$person, $role]) {
                $contacts["{$student->id}:{$person->id}"] = ['student' => $student, 'user' => $person, 'rolle' => $role];
            }
        }

        return $contacts;
    }

    /** @param  list<array{file_name_encrypted: string, media_type: string, file_size: int, storage_path: string}>  $files */
    public function start(User $from, Student $about, User $to, string $subject, string $body, array $files = []): Conversation
    {
        return $this->open($from, ['kind' => 'direct', 'student_id' => $about->id], [$to], $subject, $body, $files);
    }

    /**
     * Mitteilung an Eltern, Lernende oder beide einer Klasse, ohne Antwort, auf Wunsch mit Umfrage oder Terminen
     *
     * @param  list<array{file_name_encrypted: string, media_type: string, file_size: int, storage_path: string}>  $files
     * @param  array{kind: string, closes_on: string, options: list<array{label_encrypted?: string, starts_at?: CarbonInterface, ends_at?: CarbonInterface}>}|null  $poll
     */
    public function announce(User $from, SchoolClass $class, string $audience, string $subject, string $body, array $files = [], ?array $poll = null): Conversation
    {
        $people = $class->students()->with('user')->get()->flatMap(fn (Student $s): Collection => match ($audience) {
            'guardians' => Zugriff::guardians($s),
            'students' => collect([$s->user])->filter(fn (?User $u): bool => $u?->is_active === true),
            default => Zugriff::audience($s),
        })->unique('id');

        return $this->open($from, ['kind' => 'announcement', 'school_class_id' => $class->id], $people->all(), $subject, $body, $files, $poll);
    }

    /** Liest jemand die Antwort? Nach einem Klassenwechsel oder dem Ende der Beziehung nicht mehr. */
    public static function reachable(User $from, Conversation $conversation): bool
    {
        return self::readers($from, $conversation)->isNotEmpty();
    }

    /** @return Collection<int, User> aktive Beteiligte, welche die Unterhaltung noch sehen */
    private static function readers(User $from, Conversation $conversation): Collection
    {
        $about = $conversation->student_id;

        return collect($conversation->participants()->whereKeyNot($from->id)->where('users.is_active', true)->wherePivotNull('ends_at')->get()->all())
            ->filter(fn (User $u): bool => $about === null || Zugriff::discussable($u)->whereKey($about)->exists())->values();
    }

    /**
     * Nachrichten, die diese Person sieht: Wer nicht mehr zur Klasse gehört, behält das Erhaltene, aber keine Nachträge
     *
     * @return Builder<Message>
     */
    public static function messages(User $user, Conversation $conversation): Builder
    {
        return Message::query()->where('conversation_id', $conversation->id)->whereNotExists(fn ($q) => $q->selectRaw('1')->from('conversation_participants as p')
            ->whereColumn('p.conversation_id', 'messages.conversation_id')->where('p.user_id', $user->id)->whereColumn('p.ends_at', '<=', 'messages.sent_at'));
    }

    /** Vor einem Nachtrag: Für Empfängerinnen und Empfänger ohne Bezug zur Klasse endet die Mitteilung hier. */
    private static function endForFormer(Conversation $conversation): void
    {
        foreach ($conversation->participants()->whereKeyNot($conversation->created_by_id)->wherePivotNull('ends_at')->get() as $person) {
            if (! Zugriff::students($person)->where('school_class_id', $conversation->school_class_id)->exists()) {
                $conversation->participants()->updateExistingPivot($person->id, ['ends_at' => now()->format('Y-m-d H:i:s.u')]);
            }
        }
    }

    /** @param  list<array{file_name_encrypted: string, media_type: string, file_size: int, storage_path: string}>  $files */
    public function reply(User $from, Conversation $conversation, string $body, array $files = []): Message
    {
        abort_if($conversation->kind === 'announcement' && $conversation->created_by_id !== $from->id, 403);
        abort_if($conversation->kind === 'direct' && ! self::reachable($from, $conversation), 403);
        $message = DB::transaction(function () use ($from, $conversation, $body, $files): Message {
            if ($conversation->kind === 'announcement') {
                self::endForFormer($conversation);
            }
            $message = $this->write($from, $conversation, $body, $files);
            $conversation->update(['last_message_at' => $message->sent_at]);

            return $message;
        });
        $this->notify($from, $conversation);

        return $message;
    }

    public function read(User $user, Conversation $conversation): void
    {
        $conversation->participants()->updateExistingPivot($user->id, ['last_read_at' => now()->format('Y-m-d H:i:s.u')]);
        $this->notices->seen($user, 'message', target: $conversation->id);
    }

    /**
     * @param  array<string, string>  $attributes
     * @param  array<array-key, User>  $to
     * @param  list<array{file_name_encrypted: string, media_type: string, file_size: int, storage_path: string}>  $files
     * @param  array{kind: string, closes_on: string, options: list<array{label_encrypted?: string, starts_at?: CarbonInterface, ends_at?: CarbonInterface}>}|null  $poll
     */
    private function open(User $from, array $attributes, array $to, string $subject, string $body, array $files, ?array $poll = null): Conversation
    {
        $conversation = DB::transaction(function () use ($from, $attributes, $to, $subject, $body, $files, $poll): Conversation {
            $conversation = Conversation::query()->create([...$attributes, 'subject_encrypted' => $subject, 'last_message_at' => now()]);
            $conversation->participants()->attach([$from->id => ['last_read_at' => now()->format('Y-m-d H:i:s.u')], ...array_fill_keys(array_map(fn (User $u): string => $u->id, $to), ['last_read_at' => null])], ['created_at' => now(), 'created_by_id' => $from->id]);
            $this->write($from, $conversation, $body, $files);
            if ($poll !== null) {
                $this->polls->create($conversation, $poll);
            }

            return $conversation;
        });
        $this->notify($from, $conversation);

        return $conversation;
    }

    /** @param  list<array{file_name_encrypted: string, media_type: string, file_size: int, storage_path: string}>  $files */
    private function write(User $from, Conversation $conversation, string $body, array $files): Message
    {
        $message = Message::query()->create(['conversation_id' => $conversation->id, 'sender_id' => $from->id, 'body_encrypted' => $body, 'sent_at' => now()]);
        $this->attachments->attach($message, $files);

        return $message;
    }

    private function notify(User $from, Conversation $conversation): void
    {
        $this->notices->create(self::readers($from, $conversation), 'message', $conversation->student, $conversation->id);
    }
}
