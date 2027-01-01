<?php

namespace App\Http\Controllers;

use App\Dienste\Anhaenge;
use App\Dienste\Nachrichten;
use App\Dienste\Umfragen;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\User;
use EduKSX\Core\Settings\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\HeaderUtils;

final class NachrichtenController extends Controller
{
    private const PER_PAGE = 40;

    private const FILE_RULES = ['dateien' => ['nullable', 'array', 'max:'.Anhaenge::MAX_FILES], 'dateien.*' => ['file', 'max:10240']];

    private const FILE_MESSAGES = ['dateien.max' => 'Höchstens drei Dateien je Nachricht.', 'dateien.*.max' => 'Die Dateien dürfen zusammen höchstens 10 MB gross sein.', 'dateien.*.uploaded' => 'Die Dateien dürfen zusammen höchstens 10 MB gross sein.'];

    public function __construct(private readonly Nachrichten $messages, private readonly Anhaenge $attachments, private readonly Settings $settings) {}

    public function index(Request $request): Response
    {
        $user = $this->person($request);
        $page = max(1, $request->integer('seite', 1));
        $rows = Nachrichten::withUnread($user)->with(['participants', 'student', 'schoolClass', 'poll'])->orderByDesc('last_message_at')->orderBy('id')->forPage($page, self::PER_PAGE + 1)->get();

        return Inertia::render('nachrichten/liste', [
            'unterhaltungen' => $rows->take(self::PER_PAGE)->map(fn (Conversation $c): array => [...self::head($c, $user), 'ungelesen' => (bool) $c->getAttribute('is_unread')])->all(),
            'seite' => $page, 'mehr' => $rows->count() > self::PER_PAGE,
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $this->person($request);

        return Inertia::render('nachrichten/neu', [
            'kontakte' => array_map(fn (string $key, array $c): array => ['key' => $key, 'name' => $c['user']->name, 'rolle' => __($c['rolle']), 'kind' => $c['student']->name(), 'klasse' => $c['student']->schoolClass?->name], array_keys($contacts = $this->messages->contacts($user)), $contacts),
            'klassen' => $user->isTeacher() ? $user->classes()->where('school_classes.is_active', true)->orderBy('name')->get()->map->only(['id', 'name'])->all() : [],
            'an' => $request->query('an'), 'anhaenge' => $this->settings->enabled('nachrichten.anhaenge'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->person($request);
        $data = $request->validate([
            'an' => ['required_without:klasse', 'nullable', 'array', 'max:60'], 'an.*' => ['string'],
            'klasse' => ['nullable', 'uuid'], 'gruppe' => ['nullable', Rule::in(['guardians', 'students', 'all'])],
            'betreff' => ['required', 'string', 'max:120'], 'body' => ['required', 'string', 'max:5000'], ...self::FILE_RULES,
        ], ['an.required_without' => 'Bitte mindestens eine Person wählen.', ...self::FILE_MESSAGES]);
        if (($data['klasse'] ?? null) !== null) {
            abort_unless($user->isTeacher(), 403);
            $poll = UmfragenController::fromForm($request);
            $class = $user->classes()->where('school_classes.is_active', true)->whereKey($data['klasse'])->firstOrFail();
            $conversation = $this->messages->announce($user, $class, $data['gruppe'] ?? 'guardians', $data['betreff'], $data['body'], $this->files($request), $poll);

            return redirect("/nachrichten/{$conversation->id}")->with('status', 'Die Mitteilung ist verschickt.');
        }
        $contacts = $this->messages->contacts($user);
        $chosen = array_intersect_key($contacts, array_flip($data['an'] ?? []));
        if ($chosen === [] || count($chosen) !== count(array_unique($data['an'] ?? []))) {
            throw ValidationException::withMessages(['an' => 'Diese Person können Sie nicht anschreiben.']);
        }
        $files = $this->files($request);
        $started = [];
        foreach ($chosen as $contact) {
            $started[] = $this->messages->start($user, $contact['student'], $contact['user'], $data['betreff'], $data['body'], $files);
        }

        return redirect(count($started) === 1 ? "/nachrichten/{$started[0]->id}" : '/nachrichten')->with('status', count($chosen) === 1 ? 'Die Nachricht ist verschickt.' : __(':zahl Nachrichten sind verschickt, je eine Unterhaltung pro Person.', ['zahl' => count($chosen)]));
    }

    public function show(Request $request, string $unterhaltung): Response
    {
        $user = $this->person($request);
        $conversation = $this->find($user, $unterhaltung);
        $this->messages->read($user, $conversation);
        /** @var Collection<int, Message> $messages */
        $messages = Nachrichten::messages($user, $conversation)->with(['sender', 'attachments'])->orderByDesc('sent_at')->limit(200)->get()->reverse()->values();
        $others = $conversation->participants->filter(fn (User $u): bool => $u->id !== $user->id && $u->getRelationValue('pivot')->ends_at === null);
        $own = $conversation->created_by_id === $user->id;

        return Inertia::render('nachrichten/unterhaltung', [
            'kopf' => self::head($conversation, $user),
            'nachrichten' => $messages->map(fn (Message $m): array => ['id' => $m->id, 'eigene' => $m->sender_id === $user->id, 'von' => $m->sender->name ?? 'Gelöschtes Konto', 'text' => $m->body_encrypted, 'am' => $m->sent_at->toIso8601String(), 'anhaenge' => $m->attachments->map(fn (MessageAttachment $a): array => ['id' => $a->id, 'name' => $a->file_name_encrypted, 'bild' => $a->media_type !== 'application/pdf', 'groesse' => $a->file_size])->all()])->all(),
            'anhaenge' => $this->settings->enabled('nachrichten.anhaenge'),
            'frage' => fn (): ?array => $own ? null : Umfragen::forRespondent($user, $conversation),
            'auswertung' => fn (): ?array => $own ? Umfragen::forTeacher($user, $conversation) : null,
            'darfAntworten' => ($conversation->kind === 'direct' && Nachrichten::reachable($user, $conversation)) || ($conversation->kind === 'announcement' && $own),
            // Lesestand nur für die absendende Lehrperson, bei Mitteilungen nur als Zahl
            'gelesen' => $conversation->kind === 'announcement' && $own ? ['gelesen' => $others->filter(fn (User $u): bool => $u->getRelationValue('pivot')->last_read_at !== null)->count(), 'von' => $others->count()] : null,
        ]);
    }

    public function reply(Request $request, string $unterhaltung): RedirectResponse
    {
        $user = $this->person($request);
        $data = $request->validate(['body' => ['required', 'string', 'max:5000'], ...self::FILE_RULES], self::FILE_MESSAGES);
        $this->messages->reply($user, $this->find($user, $unterhaltung), $data['body'], $this->files($request));

        return redirect("/nachrichten/{$unterhaltung}");
    }

    /** Nur wer die Unterhaltung sieht, öffnet den Anhang */
    public function file(Request $request, string $unterhaltung, string $anhang): HttpResponse
    {
        $user = $this->person($request);
        $attachment = MessageAttachment::query()->whereIn('message_id', Nachrichten::messages($user, $this->find($user, $unterhaltung))->select('messages.id'))->findOrFail($anhang);

        return response(Anhaenge::content($attachment), 200, [
            'Content-Type' => $attachment->media_type, 'Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => HeaderUtils::makeDisposition('inline', $attachment->file_name_encrypted, 'anhang.'.['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'][$attachment->media_type]),
        ]);
    }

    /** @return list<array{file_name_encrypted: string, media_type: string, file_size: int, storage_path: string}> */
    private function files(Request $request): array
    {
        $files = array_filter((array) $request->file('dateien'), fn (mixed $f): bool => $f instanceof UploadedFile);
        if ($files !== [] && ! $this->settings->enabled('nachrichten.anhaenge')) {
            throw ValidationException::withMessages(['dateien' => 'Anhänge sind ausgeschaltet.']);
        }

        return $files === [] ? [] : $this->attachments->store($files);
    }

    private function find(User $user, string $id): Conversation
    {
        return Nachrichten::visible($user)->with(['participants', 'student', 'schoolClass', 'poll'])->findOrFail($id);
    }

    /** @return array<string, mixed> */
    private static function head(Conversation $c, User $user): array
    {
        $own = $c->created_by_id === $user->id;
        $with = $c->kind === 'announcement'
            ? ($own ? "Klasse {$c->schoolClass?->name}" : ($c->participants->firstWhere('id', $c->created_by_id)->name ?? 'Schule'))
            : ($c->participants->firstWhere('id', '<>', $user->id)->name ?? 'Gelöschtes Konto');

        return ['id' => $c->id, 'art' => $c->kind, 'betreff' => $c->subject_encrypted, 'mit' => $with, 'kind' => $c->student?->name(), 'frage' => $c->poll?->kind, 'am' => $c->last_message_at->toIso8601String()];
    }
}
