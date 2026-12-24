<?php

namespace App\Http\Controllers;

use App\Dienste\Mitteilungen;
use App\Dienste\Unterschriften;
use App\Models\Document;
use App\Models\Signature;
use App\Models\SignatureRequest;
use App\Models\User;
use App\Support\Anzeige;
use App\Zugriff\Inhalte;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Dokumente ansehen und unterschreiben (Familien) */
final class DokumentController extends Controller
{
    public function __construct(private readonly Unterschriften $signatures, private readonly Mitteilungen $notices) {}

    public function index(Request $request): Response
    {
        $user = $this->person($request);

        return Inertia::render('familie/dokumente', [
            'anfragen' => Inhalte::requests($user)->orderByRaw("case when status = 'open' then 0 else 1 end")->orderByDesc('created_at')->limit(200)->get()->map(fn (SignatureRequest $r): array => Anzeige::request($r, $user))->all(),
        ]);
    }

    public function show(Request $request, string $anfrage): Response
    {
        $user = $this->person($request);
        $signature = $this->find($user, $anfrage);
        $this->notices->seen($user, 'signature', target: $signature->id);

        return Inertia::render('familie/dokument', ['anfrage' => Anzeige::request($signature, $user), 'name' => $user->name, 'datei' => $signature->document->file_name]);
    }

    public function file(Request $request, string $anfrage): HttpResponse
    {
        return self::pdf($this->find($this->person($request), $anfrage)->document);
    }

    public function answer(Request $request, string $anfrage): RedirectResponse
    {
        $user = $this->person($request);
        $signature = $this->find($user, $anfrage);
        $data = $request->validate([
            'entscheid' => ['required', Rule::in(['signed', 'declined'])], 'weg' => ['required', Rule::in(['drawn', 'typed'])],
            'bild' => ['nullable', 'string', 'max:450000'], 'name' => ['nullable', 'string', 'max:120'],
            'gelesen' => [Rule::requiredIf($request->input('entscheid') === 'signed'), 'nullable', 'boolean', ...($request->input('entscheid') === 'signed' ? ['accepted'] : [])],
        ], ['gelesen.accepted' => 'Bitte bestätigen, dass Sie das Dokument gelesen haben.', 'gelesen.required' => 'Bitte bestätigen, dass Sie das Dokument gelesen haben.']);
        $this->signatures->answer($user, $signature, $data['entscheid'], $data['weg'], $data['bild'] ?? null, $data['name'] ?? null);

        return redirect('/dokumente')->with('status', $data['entscheid'] === 'signed' ? 'Das Dokument ist unterschrieben.' : 'Sie haben abgelehnt. Die Schule ist informiert.');
    }

    /** Nachweis zum Drucken; Familien sehen nur die eigene Unterschrift, nicht die des anderen Elternteils */
    public function proof(Request $request, string $anfrage): Response
    {
        $user = $this->person($request);
        $signature = $this->find($user, $anfrage);

        return Inertia::render('nachweis', self::proofData($signature, $signature->signatures->where('user_id', $user->id)->values()->all()));
    }

    /**
     * @param  array<array-key, Signature>  $signatures
     * @return array<string, mixed>
     */
    public static function proofData(SignatureRequest $request, array $signatures): array
    {
        return [
            'dokument' => ['titel' => $request->document->title, 'datei' => $request->document->file_name, 'pruefsumme' => $request->document->file_sha256, 'kind' => $request->student->name(), 'status' => SignatureRequest::STATUSES[$request->status]],
            'unterschriften' => array_map(fn (Signature $s): array => [
                'name' => $s->signer_name, 'konto' => $s->user->email ?? 'gelöschtes Konto', 'entscheid' => $s->decision, 'weg' => Signature::METHODS[$s->method], 'am' => $s->signed_at->toIso8601String(), 'bild' => $s->image_encrypted, 'pruefsumme' => $s->document_sha256,
            ], array_values($signatures)),
        ];
    }

    public static function pdf(Document $document): HttpResponse
    {
        $content = Unterschriften::content($document);
        abort_if($content === '', 404);

        return response($content, 200, [
            'Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="dokument.pdf"', 'Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function find(User $user, string $id): SignatureRequest
    {
        return Inhalte::requests($user)->findOrFail($id);
    }
}
