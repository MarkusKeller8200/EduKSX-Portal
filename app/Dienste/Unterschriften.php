<?php

namespace App\Dienste;

use App\Models\Document;
use App\Models\Signature;
use App\Models\SignatureRequest;
use App\Models\Student;
use App\Models\User;
use App\Zugriff\Zugriff;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Einfache elektronische Unterschrift (docs/KONZEPT-PORTAL.md §5.5). Unterschrieben wird genau die Datei, deren Prüfsumme die
 * Anfrage nennt. Fortgeschrittene und qualifizierte Signaturen laufen über EduKSX-Sign und sind bis dahin gesperrt.
 */
final class Unterschriften
{
    private const MAX_IMAGE_BYTES = 300_000;

    public function __construct(private readonly Mitteilungen $notices) {}

    /**
     * @param  array{title: string, description?: string|null, signer_rule: string, signature_level: string, due_on?: string|null}  $data
     * @param  Collection<int, Student>  $students
     */
    public function request(array $data, UploadedFile $file, Collection $students): Document
    {
        if ($data['signature_level'] !== 'simple') {
            throw ValidationException::withMessages(['signature_level' => 'Diese Stufe braucht EduKSX-Sign. Die Anbindung ist noch nicht eingerichtet.']);
        }
        $content = (string) $file->get();
        if (! str_starts_with($content, '%PDF-')) {
            throw ValidationException::withMessages(['datei' => 'Bitte eine PDF-Datei wählen.']);
        }
        $path = 'dokumente/'.Str::uuid7().'.pdf';
        Storage::disk('local')->put($path, $content);
        $document = DB::transaction(function () use ($data, $file, $content, $path, $students): Document {
            $document = Document::query()->create([
                ...array_intersect_key($data, array_flip(['title', 'description', 'signer_rule', 'signature_level', 'due_on'])),
                'file_name' => Str::limit(basename($file->getClientOriginalName()), 190, ''), 'storage_path' => $path, 'file_size' => strlen($content), 'file_sha256' => hash('sha256', $content),
            ]);
            foreach ($students as $student) {
                $document->requests()->create(['student_id' => $student->id]);
            }

            return $document;
        });
        foreach ($document->requests()->with('student')->get() as $request) {
            $this->notices->create(Zugriff::signers($request->student), 'signature', $request->student, $request->id);
        }

        return $document;
    }

    /** @param  'signed'|'declined'  $decision */
    public function answer(User $user, SignatureRequest $request, string $decision, string $method, ?string $image, ?string $typedName): void
    {
        $document = $request->document;
        if ($decision === 'signed') {
            if ($document->signature_level !== 'simple') {
                throw ValidationException::withMessages(['unterschrift' => 'Dieses Dokument lässt sich nur mit EduKSX-Sign unterschreiben.']);
            }
            if ($method === 'typed' && self::plain((string) $typedName) !== self::plain($user->name)) {
                throw ValidationException::withMessages(['name' => "Bitte den Namen wie im Konto eingeben: {$user->name}"]);
            }
            if ($method === 'drawn') {
                $image = self::image((string) $image);
            }
        }
        if (! hash_equals($document->file_sha256, hash('sha256', self::content($document)))) {
            SecurityLog::record('document.tampered', details: ['document' => $document->id]);

            throw ValidationException::withMessages(['unterschrift' => 'Das Dokument stimmt nicht mehr mit der Anfrage überein. Bitte die Schule informieren.']);
        }
        DB::transaction(function () use ($user, $request, $document, $decision, $method, $image): void {
            $locked = SignatureRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'open' || $locked->signatures()->where('user_id', $user->id)->exists()) {
                throw ValidationException::withMessages(['unterschrift' => 'Diese Anfrage ist schon beantwortet.']);
            }
            Signature::query()->create([
                'signature_request_id' => $locked->id, 'user_id' => $user->id, 'decision' => $decision, 'method' => $decision === 'declined' ? 'typed' : $method, 'signer_name' => $user->name,
                'image_encrypted' => $decision === 'signed' && $method === 'drawn' ? $image : null, 'document_sha256' => $document->file_sha256, 'signed_at' => now(),
            ]);
            $done = $decision === 'declined' || $document->signer_rule === 'one'
                || Zugriff::signers($locked->student)->pluck('id')->diff($locked->signatures()->where('decision', 'signed')->pluck('user_id'))->isEmpty();
            if ($done) {
                $locked->update(['status' => $decision, 'closed_at' => now()]);
            }
        });
        SecurityLog::record($decision === 'signed' ? 'document.signed' : 'document.declined', details: ['request' => $request->id, 'method' => $method]);
        $sender = User::query()->whereKey($document->created_by_id)->first();
        if ($sender !== null && $request->refresh()->status !== 'open') {
            $this->notices->create([$sender], 'signature_done', $request->student, $document->id);
        }
    }

    public static function content(Document $document): string
    {
        return (string) Storage::disk('local')->get($document->storage_path);
    }

    /** Nur ein kleines PNG, wie es das Zeichenfeld erzeugt, ohne alles, was nicht zum Bild gehört */
    private static function image(string $image): string
    {
        $prefix = 'data:image/png;base64,';
        $binary = str_starts_with($image, $prefix) ? base64_decode(substr($image, strlen($prefix)), true) : false;
        $size = is_string($binary) && strlen($binary) <= self::MAX_IMAGE_BYTES ? @getimagesizefromstring($binary) : false;
        if ($binary === false || $size === false || $size[2] !== IMAGETYPE_PNG || $size[0] < 50 || $size[1] < 20 || $size[0] > 2400 || $size[1] > 1200) {
            throw ValidationException::withMessages(['unterschrift' => 'Bitte im Feld unterschreiben.']);
        }

        return $prefix.base64_encode(Anhaenge::cleanPng($binary));
    }

    private static function plain(string $name): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $name)));
    }
}
