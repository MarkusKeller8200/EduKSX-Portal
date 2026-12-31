<?php

namespace App\Http\Controllers\Lehrperson;

use App\Dienste\Mitteilungen;
use App\Dienste\Unterschriften;
use App\Dienste\Virenpruefung;
use App\Http\Controllers\DokumentController;
use App\Models\Document;
use App\Models\Signature;
use App\Models\SignatureRequest;
use App\Models\User;
use App\Zugriff\Zugriff;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Dokumente zum Unterschreiben verschicken und den Stand verfolgen. Jede Lehrperson sieht nur ihre eigenen. */
final class DokumenteController extends LehrpersonController
{
    public function __construct(private readonly Unterschriften $signatures, private readonly Mitteilungen $notices, private readonly Virenpruefung $scanner) {}

    public function index(Request $request): Response
    {
        $user = $this->person($request);
        $own = Zugriff::students($user)->select('students.id');

        return Inertia::render('lehrperson/dokumente', [
            'dokumente' => Document::query()->where('created_by_id', $user->id)->withCount(['requests as alle' => fn ($q) => $q->whereIn('student_id', $own)->where('status', '<>', 'withdrawn'), 'requests as offen' => fn ($q) => $q->whereIn('student_id', $own)->where('status', 'open')])->orderByDesc('created_at')->limit(200)->get()
                ->map(fn (Document $d): array => ['id' => $d->id, 'titel' => $d->title, 'frist' => $d->due_on?->toDateString(), 'am' => $d->getAttribute('created_at')?->toIso8601String(), 'alle' => (int) $d->getAttribute('alle'), 'offen' => (int) $d->getAttribute('offen')])->all(),
            'klassen' => $this->classOptions($user), 'lernende' => $this->studentOptions($user), 'stufen' => Document::LEVELS, 'heute' => today()->toDateString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->person($request);
        /** @var array{title: string, description?: string|null, signer_rule: string, signature_level: string, due_on?: string|null, klasse?: string|null, lernende?: list<string>} $data */
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'], 'description' => ['nullable', 'string', 'max:2000'], 'due_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'signer_rule' => ['required', Rule::in(['one', 'all'])], 'signature_level' => ['required', Rule::in(array_keys(Document::LEVELS))],
            'datei' => ['required', 'file', 'max:10240', 'mimes:pdf'], 'klasse' => ['nullable', 'uuid', 'required_without:lernende'], 'lernende' => ['nullable', 'array', 'max:60', 'required_without:klasse'], 'lernende.*' => ['uuid'],
        ], ['datei.max' => 'Die Datei darf höchstens 10 MB gross sein.', 'datei.mimes' => 'Bitte eine PDF-Datei wählen.', 'klasse.required_without' => 'Bitte eine Klasse oder Lernende wählen.', 'lernende.required_without' => 'Bitte eine Klasse oder Lernende wählen.']);
        $students = ($data['klasse'] ?? null) !== null ? $this->schoolClass($user, $data['klasse'])->students()->get() : $this->students($user, $data['lernende'] ?? []);
        $file = $request->file('datei') ?? abort(422);
        $this->scanner->assertClean([(string) $file->get()], 'datei');
        $document = $this->signatures->request($data, $file, $students);

        return redirect("/lehrperson/dokumente/{$document->id}")->with('status', 'Das Dokument ist verschickt.');
    }

    public function show(Request $request, string $dokument): Response
    {
        $user = $this->person($request);
        $document = $this->own($user, $dokument);
        self::logView($user, $document);
        $this->notices->seen($user, 'signature_done', target: $document->id);

        return Inertia::render('lehrperson/dokument', [
            'dokument' => ['id' => $document->id, 'titel' => $document->title, 'beschreibung' => $document->description, 'frist' => $document->due_on?->toDateString(), 'datei' => $document->file_name, 'alle' => $document->signer_rule === 'all', 'pruefsumme' => $document->file_sha256],
            'anfragen' => $this->requests($user, $document)->with(['student.schoolClass', 'student.user', 'signatures'])->get()->sortBy(fn (SignatureRequest $r): string => $r->student->last_name)->values()->map(fn (SignatureRequest $r): array => [
                'id' => $r->id, 'kind' => $r->student->name(), 'klasse' => $r->student->schoolClass?->name, 'status' => $r->status, 'statusText' => SignatureRequest::STATUSES[$r->status],
                'erreichbar' => Zugriff::signers($r->student)->isNotEmpty(), 'gesperrt' => Zugriff::lockedSigners($r->student),
                'antworten' => $r->signatures->map(fn (Signature $s): array => ['name' => $s->signer_name, 'entscheid' => $s->decision, 'am' => $s->signed_at->toIso8601String()])->all(),
            ])->all(),
        ]);
    }

    public function file(Request $request, string $dokument): HttpResponse
    {
        return DokumentController::pdf($this->own($this->person($request), $dokument));
    }

    public function proof(Request $request, string $dokument, string $anfrage): Response
    {
        $user = $this->person($request);
        $document = $this->own($user, $dokument);
        self::logView($user, $document);
        $signature = $this->requests($user, $document)->with(['document', 'student', 'signatures'])->findOrFail($anfrage);

        return Inertia::render('nachweis', DokumentController::proofData($signature, $signature->signatures->all()));
    }

    /** Erinnern: nur wer noch nicht geantwortet hat, höchstens einmal am Tag */
    public function remind(Request $request, string $dokument): RedirectResponse
    {
        $user = $this->person($request);
        $document = $this->own($user, $dokument);
        if (! Cache::add("erinnerung:{$document->id}", 1, now()->addDay())) {
            return back()->with('status', 'Heute ist schon eine Erinnerung verschickt worden.');
        }
        $count = 0;
        foreach ($this->requests($user, $document)->where('status', 'open')->with(['student', 'signatures'])->get() as $signature) {
            $people = Zugriff::signers($signature->student)->reject(fn (User $u): bool => $signature->signatures->contains('user_id', $u->id));
            $this->notices->create($people, 'signature', $signature->student, $signature->id);
            $count += $people->count();
        }

        return back()->with('status', $count === 1 ? 'Eine Person ist erinnert worden.' : "{$count} Personen sind erinnert worden.");
    }

    public function withdraw(Request $request, string $dokument): RedirectResponse
    {
        $this->own($this->person($request), $dokument)->requests()->where('status', 'open')->get()->each(fn (SignatureRequest $r): bool => $r->update(['status' => 'withdrawn', 'closed_at' => now()]));

        return back()->with('status', 'Offene Anfragen sind zurückgezogen. Geleistete Unterschriften bleiben.');
    }

    /** Einsicht in ein Dokument mit seinen Antworten ist nachvollziehbar (F22), höchstens ein Eintrag je Stunde */
    private static function logView(User $user, Document $document): void
    {
        if (Cache::add("einsicht:{$user->id}:{$document->id}", 1, 3600)) {
            SecurityLog::record('document.viewed', details: ['document' => $document->id]);
        }
    }

    private function own(User $user, string $id): Document
    {
        return Document::query()->where('created_by_id', $user->id)->findOrFail($id);
    }

    /** @return HasMany<SignatureRequest, Document> nur zu Lernenden, die noch in einer eigenen Klasse sind */
    private function requests(User $user, Document $document): HasMany
    {
        return $document->requests()->whereIn('student_id', Zugriff::students($user)->select('students.id'));
    }
}
