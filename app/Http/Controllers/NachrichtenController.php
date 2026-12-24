<?php

namespace App\Http\Controllers;

use App\Dienste\Nachrichten;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class NachrichtenController extends Controller
{
    private const PER_PAGE = 40;

    public function __construct(private readonly Nachrichten $messages) {}

    public function index(Request $request): Response
    {
        $user = $this->person($request);
        $page = max(1, $request->integer('seite', 1));
        $rows = Nachrichten::withUnread($user)->with(['participants', 'student', 'schoolClass'])->orderByDesc('last_message_at')->orderBy('id')->forPage($page, self::PER_PAGE + 1)->get();

        return Inertia::render('nachrichten/liste', [
            'unterhaltungen' => $rows->take(self::PER_PAGE)->map(fn (Conversation $c): array => [...self::head($c, $user), 'ungelesen' => (bool) $c->getAttribute('is_unread')])->all(),
            'seite' => $page, 'mehr' => $rows->count() > self::PER_PAGE,
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $this->person($request);

        return Inertia::render('nachrichten/neu', [
            'kontakte' => array_map(fn (string $key, array $c): array => ['key' => $key, 'name' => $c['user']->name, 'rolle' => $c['rolle'], 'kind' => $c['student']->name(), 'klasse' => $c['student']->schoolClass?->name], array_keys($contacts = $this->messages->contacts($user)), $contacts),
            'klassen' => $user->isTeacher() ? $user->classes()->where('school_classes.is_active', true)->orderBy('name')->get()->map->only(['id', 'name'])->all() : [],
            'an' => $request->query('an'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->person($request);
        $data = $request->validate([
            'an' => ['required_without:klasse', 'nullable', 'array', 'max:60'], 'an.*' => ['string'],
            'klasse' => ['nullable', 'uuid'], 'gruppe' => ['nullable', Rule::in(['guardians', 'students', 'all'])],
            'betreff' => ['required', 'string', 'max:120'], 'body' => ['required', 'string', 'max:5000'],
        ], ['an.required_without' => 'Bitte mindestens eine Person wählen.']);
        if (($data['klasse'] ?? null) !== null) {
            abort_unless($user->isTeacher(), 403);
            $class = $user->classes()->where('school_classes.is_active', true)->whereKey($data['klasse'])->firstOrFail();
            $conversation = $this->messages->announce($user, $class, $data['gruppe'] ?? 'guardians', $data['betreff'], $data['body']);

            return redirect("/nachrichten/{$conversation->id}")->with('status', 'Die Mitteilung ist verschickt.');
        }
        $contacts = $this->messages->contacts($user);
        $chosen = array_intersect_key($contacts, array_flip($data['an'] ?? []));
        if ($chosen === [] || count($chosen) !== count(array_unique($data['an'] ?? []))) {
            throw ValidationException::withMessages(['an' => 'Diese Person können Sie nicht anschreiben.']);
        }
        $started = [];
        foreach ($chosen as $contact) {
            $started[] = $this->messages->start($user, $contact['student'], $contact['user'], $data['betreff'], $data['body']);
        }

        return redirect(count($started) === 1 ? "/nachrichten/{$started[0]->id}" : '/nachrichten')->with('status', count($chosen) === 1 ? 'Die Nachricht ist verschickt.' : count($chosen).' Nachrichten sind verschickt, je eine Unterhaltung pro Person.');
    }

    public function show(Request $request, string $unterhaltung): Response
    {
        $user = $this->person($request);
        $conversation = $this->find($user, $unterhaltung);
        $this->messages->read($user, $conversation);
        /** @var Collection<int, Message> $messages */
        $messages = Message::query()->where('conversation_id', $conversation->id)->with('sender')->orderByDesc('sent_at')->limit(200)->get()->reverse()->values();
        $others = $conversation->participants->where('id', '<>', $user->id);
        $own = $conversation->created_by_id === $user->id;

        return Inertia::render('nachrichten/unterhaltung', [
            'kopf' => self::head($conversation, $user),
            'nachrichten' => $messages->map(fn (Message $m): array => ['id' => $m->id, 'eigene' => $m->sender_id === $user->id, 'von' => $m->sender->name ?? 'Gelöschtes Konto', 'text' => $m->body_encrypted, 'am' => $m->sent_at->toIso8601String()])->all(),
            'darfAntworten' => ($conversation->kind === 'direct' && Nachrichten::reachable($user, $conversation)) || ($conversation->kind === 'announcement' && $own),
            // Lesestand nur für die absendende Lehrperson, bei Mitteilungen nur als Zahl
            'gelesen' => $conversation->kind === 'announcement' && $own ? ['gelesen' => $others->filter(fn (User $u): bool => $u->getRelationValue('pivot')->last_read_at !== null)->count(), 'von' => $others->count()] : null,
        ]);
    }

    public function reply(Request $request, string $unterhaltung): RedirectResponse
    {
        $user = $this->person($request);
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        $this->messages->reply($user, $this->find($user, $unterhaltung), $data['body']);

        return redirect("/nachrichten/{$unterhaltung}");
    }

    private function find(User $user, string $id): Conversation
    {
        return Nachrichten::visible($user)->with(['participants', 'student', 'schoolClass'])->findOrFail($id);
    }

    /** @return array<string, mixed> */
    private static function head(Conversation $c, User $user): array
    {
        $own = $c->created_by_id === $user->id;
        $with = $c->kind === 'announcement'
            ? ($own ? "Klasse {$c->schoolClass?->name}" : ($c->participants->firstWhere('id', $c->created_by_id)->name ?? 'Schule'))
            : ($c->participants->firstWhere('id', '<>', $user->id)->name ?? 'Gelöschtes Konto');

        return ['id' => $c->id, 'art' => $c->kind, 'betreff' => $c->subject_encrypted, 'mit' => $with, 'kind' => $c->student?->name(), 'am' => $c->last_message_at->toIso8601String()];
    }
}
