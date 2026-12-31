<?php

namespace App\Dienste;

use App\Models\Conversation;
use App\Models\Poll;
use App\Models\PollAnswer;
use App\Models\PollOption;
use App\Models\Student;
use App\Models\User;
use App\Zugriff\Zugriff;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Umfragen und Termine an einer Mitteilung (docs/KONZEPT-PORTAL.md §5.6, #34). Geantwortet wird je Person und Kind. Die
 * Antworten sieht nur die Lehrperson, die gefragt hat: Eltern erfahren nie, wer sonst geantwortet oder gebucht hat, auch
 * nicht vom anderen Elternteil.
 */
final class Umfragen
{
    public function __construct(private readonly Mitteilungen $notices) {}

    /** @param  array{kind: string, closes_on: string, options: list<array{label_encrypted?: string, starts_at?: CarbonInterface, ends_at?: CarbonInterface}>}  $poll */
    public function create(Conversation $conversation, array $poll): Poll
    {
        $created = Poll::query()->create(['conversation_id' => $conversation->id, 'kind' => $poll['kind'], 'closes_on' => $poll['closes_on']]);
        foreach ($poll['options'] as $i => $option) {
            $created->options()->create(['position' => $i, ...$option]);
        }

        return $created;
    }

    /**
     * Für welche Kinder darf diese Person antworten? Nur solange sie zur Klasse gehört; Eltern Volljähriger lesen nur (F5).
     *
     * @return Builder<Student>
     */
    public static function answerable(User $user, Conversation $conversation): Builder
    {
        $takesPart = in_array($user->role, ['guardian', 'student'], true) && $conversation->school_class_id !== null
            && $conversation->participants()->whereKey($user->id)->wherePivotNull('ends_at')->exists();

        return Zugriff::discussable($user)->where('school_class_id', $conversation->school_class_id)->when(! $takesPart, fn (Builder $q) => $q->whereRaw('1 = 0'));
    }

    /** Antworten, ändern oder (ohne Auswahl) zurücknehmen. Die Sperre auf der Umfrage reiht gleichzeitige Buchungen auf. */
    public function answer(User $user, Conversation $conversation, string $student, ?string $option): void
    {
        $about = self::answerable($user, $conversation)->whereKey($student)->firstOrFail();
        DB::transaction(function () use ($user, $conversation, $about, $option): void {
            $poll = Poll::query()->where('conversation_id', $conversation->id)->lockForUpdate()->firstOrFail();
            if (! $poll->isOpen()) {
                self::fail('Die Frist ist vorbei. Ihre Antwort lässt sich nicht mehr ändern.');
            }
            $own = ['poll_id' => $poll->id, 'student_id' => $about->id, 'user_id' => $user->id];
            if ($option === null) {
                PollAnswer::query()->where($own)->delete();

                return;
            }
            /** @var PollOption $chosen */
            $chosen = $poll->options()->whereKey($option)->firstOrFail();
            $isBooking = $poll->kind === 'appointment';
            if ($isBooking && $chosen->starts_at?->isPast()) {
                self::fail('Dieser Termin ist vorbei. Bitte wählen Sie einen anderen.');
            }
            if ($isBooking && PollAnswer::query()->where('poll_option_id', $chosen->id)->whereNot(fn (Builder $q) => $q->where($own))->exists()) {
                self::fail('Dieser Termin ist inzwischen vergeben. Bitte wählen Sie einen anderen.');
            }
            PollAnswer::query()->updateOrCreate($own, ['poll_option_id' => $chosen->id, 'is_booking' => $isBooking, 'answered_at' => now()]);
        });
    }

    /** Vorzeitig beenden: Danach ändert niemand mehr etwas */
    public function close(Conversation $conversation): void
    {
        $poll = $conversation->poll()->firstOrFail();
        if ($poll->isOpen()) {
            $poll->update(['closed_at' => now()]);
        }
    }

    /** Die Lehrperson gibt einen gebuchten Termin wieder frei; die Person erfährt es. */
    public function release(Conversation $conversation, string $answer): void
    {
        $booking = PollAnswer::query()->whereIn('poll_id', $conversation->poll()->select('polls.id'))->where('is_booking', true)->with('user')->findOrFail($answer);
        $booking->delete();
        $this->notices->create(collect([$booking->user])->filter(fn (User $u): bool => $u->is_active)->values(), 'message', null, $conversation->id);
    }

    /**
     * Sicht der angefragten Person: nur eigene Antworten, bei Terminen nur freie und eigene. Wie viele andere geantwortet
     * haben, steht nirgends.
     *
     * @return array<string, mixed>|null
     */
    public static function forRespondent(User $user, Conversation $conversation): ?array
    {
        $poll = $conversation->poll;
        if ($poll === null) {
            return null;
        }
        $own = $poll->answers()->where('user_id', $user->id)->get();
        $children = self::answerable($user, $conversation)->orderBy('first_name')->get();
        // Wer nicht mehr antworten darf, sieht auch nicht mehr, welche Termine noch frei sind
        $open = $poll->isOpen() && $children->isNotEmpty();
        $chosen = $own->pluck('poll_option_id')->all();
        $taken = $poll->kind === 'appointment' ? $poll->answers()->pluck('poll_option_id')->all() : [];
        $options = $poll->options->filter(fn (PollOption $o): bool => in_array($o->id, $chosen, true) || (($open || $poll->kind === 'choice') && ! in_array($o->id, $taken, true) && $o->starts_at?->isPast() !== true));

        return [...self::head($poll), 'optionen' => $options->map(self::option(...))->values()->all(), 'personen' => $children->map(fn (Student $s): array => ['id' => $s->id, 'name' => $s->name(), 'antwort' => $own->firstWhere('student_id', $s->id)?->poll_option_id])->all()];
    }

    /**
     * Auswertung für die Lehrperson, die gefragt hat. Gehört ein Kind nicht mehr zu ihrer Klasse, bleibt der Name weg.
     *
     * @return array<string, mixed>|null
     */
    public static function forTeacher(User $user, Conversation $conversation): ?array
    {
        $poll = $conversation->poll;
        if ($poll === null) {
            return null;
        }
        $students = Zugriff::discussable($user)->where('school_class_id', $conversation->school_class_id)->with('user')->orderBy('last_name')->orderBy('first_name')->get()->keyBy('id');
        $answers = $poll->answers()->with('user')->get();
        $name = fn (User $u, Student $s): string => $u->is($s->user) ? $s->name() : "{$u->name} ({$s->name()})";
        $asked = $conversation->participants->filter(fn (User $u): bool => $u->getRelationValue('pivot')->ends_at === null);
        $missing = [];
        foreach ($students as $student) {
            // Eltern Volljähriger lesen nur und fehlen darum nicht
            foreach (($student->isOfAge() ? collect() : Zugriff::guardians($student))->concat([$student->user])->filter() as $person) {
                if ($asked->contains('id', $person->id) && ! $answers->contains(fn (PollAnswer $a): bool => $a->user_id === $person->id && $a->student_id === $student->id)) {
                    $missing[] = $name($person, $student);
                }
            }
        }

        return [...self::head($poll), 'optionen' => $poll->options->map(fn (PollOption $o): array => [...self::option($o), 'antworten' => $answers->where('poll_option_id', $o->id)
            ->map(fn (PollAnswer $a): array => ['id' => $a->id, 'name' => ($s = $students->get($a->student_id)) === null ? null : $name($a->user, $s)])->values()->all()])->all(), 'ausstehend' => $missing, 'darf' => $user->classes()->where('school_classes.is_active', true)->whereKey($conversation->school_class_id)->exists()];
    }

    /** @return array{art: string, bis: string, offen: bool} */
    private static function head(Poll $poll): array
    {
        return ['art' => $poll->kind, 'bis' => $poll->closes_on->toDateString(), 'offen' => $poll->isOpen()];
    }

    /**
     * Termine als Ortszeit der Schule ohne Zeitzone: Auch wer im Ausland nachschaut, liest die Zeit, zu der man da sein muss.
     *
     * @return array{id: string, text: string|null, von: string|null, bis: string|null}
     */
    private static function option(PollOption $o): array
    {
        return ['id' => $o->id, 'text' => $o->label_encrypted, 'von' => $o->starts_at?->format('Y-m-d\TH:i'), 'bis' => $o->ends_at?->format('Y-m-d\TH:i')];
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['antwort' => __($message)]);
    }
}
