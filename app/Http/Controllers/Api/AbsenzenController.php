<?php

namespace App\Http\Controllers\Api;

use App\Dienste\Absenzen;
use App\Http\Controllers\Controller;
use App\Models\Absence;
use App\Models\Signature;
use App\Models\SignatureRequest;
use App\Models\Student;
use EduKSX\Core\Http\CursorPagination;
use EduKSX\Core\Http\ETag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Absenzen für das Schulverwaltungssystem und Stand der Unterschriften */
final class AbsenzenController extends Controller
{
    public function __construct(private readonly Absenzen $absences) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['status' => ['string', Rule::in(array_keys(Absence::STATUSES))], 'from' => ['date_format:Y-m-d'], 'until' => ['date_format:Y-m-d'], 'student_ref' => ['string', 'max:120'], 'updated_since' => ['date']]);
        $query = Absence::query()->with('student')
            ->when($data['status'] ?? null, fn ($q, $v) => $q->where('status', $v))->when($data['from'] ?? null, fn ($q, $v) => $q->where('ends_on', '>=', $v))->when($data['until'] ?? null, fn ($q, $v) => $q->where('starts_on', '<=', $v))
            ->when($data['updated_since'] ?? null, fn ($q, $v) => $q->where('updated_at', '>=', $v))->when($data['student_ref'] ?? null, fn ($q, $v) => $q->whereHas('student', fn ($s) => $s->where('external_ref', $v)));

        return response()->json(CursorPagination::paginate($query, $request, ['id', 'starts_on', 'updated_at'], 'id', self::resource(...)))->header('Cache-Control', 'private, no-store');
    }

    /** Absenz aus dem liefernden Modul, z. B. telefonisch gemeldet oder von der Lehrperson festgestellt */
    public function put(Request $request, string $ref): JsonResponse
    {
        $data = $request->validate([
            'student_ref' => ['required', 'string', 'max:120'], 'kind' => ['required', Rule::in(array_keys(Absence::KINDS))], 'starts_on' => ['required', 'date_format:Y-m-d'], 'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'day_part' => ['required', Rule::in(array_keys(Absence::DAY_PARTS))], 'status' => ['required', Rule::in(['reported', 'confirmed', 'rejected'])], 'note' => ['nullable', 'string', 'max:1000'],
        ]);
        [$row, $created] = DB::transaction(fn (): array => StammdatenController::upsert(Absence::class, $ref, [
            'student_id' => StammdatenController::find(Student::class, $data['student_ref'], 'student_ref')->id, 'note_encrypted' => $data['note'] ?? null, ...array_diff_key($data, ['student_ref' => 1, 'note' => 1]),
        ]));

        return ETag::withModel(StammdatenController::answer(self::resource($row->load('student')), $created), $row);
    }

    public function decide(Request $request, string $absence): JsonResponse
    {
        $row = Absence::query()->with('student')->findOrFail($absence);
        ETag::requireMatch($request, $row);
        $data = $request->validate(['status' => ['required', Rule::in(['confirmed', 'rejected'])], 'decision_note' => ['nullable', 'string', 'max:1000']]);
        $this->absences->decide(null, $row, $data['status'], $data['decision_note'] ?? null);

        return ETag::withModel(StammdatenController::answer(self::resource($row->refresh()), false), $row);
    }

    public function signatureRequests(Request $request): JsonResponse
    {
        $data = $request->validate(['status' => ['string', Rule::in(array_keys(SignatureRequest::STATUSES))]]);
        $query = SignatureRequest::query()->with(['student', 'document', 'signatures'])->when($data['status'] ?? null, fn ($q, $v) => $q->where('status', $v));

        return response()->json(CursorPagination::paginate($query, $request, ['id', 'updated_at'], 'id', fn (SignatureRequest $r): array => [
            'id' => $r->id, 'document_title' => $r->document->title, 'document_sha256' => $r->document->file_sha256, 'student_ref' => $r->student->external_ref, 'status' => $r->status, 'closed_at' => $r->closed_at?->toIso8601String(),
            'signatures' => $r->signatures->map(fn (Signature $s): array => ['signer_name' => $s->signer_name, 'decision' => $s->decision, 'method' => $s->method, 'signed_at' => $s->signed_at->toIso8601String()])->all(),
        ]))->header('Cache-Control', 'private, no-store');
    }

    /** @return array<string, mixed> */
    private static function resource(Absence $a): array
    {
        return [
            'id' => $a->id, 'external_ref' => $a->external_ref, 'student_id' => $a->student_id, 'student_ref' => $a->student->external_ref, 'kind' => $a->kind, 'starts_on' => $a->starts_on->toDateString(), 'ends_on' => $a->ends_on->toDateString(),
            'day_part' => $a->day_part, 'note' => $a->note_encrypted, 'status' => $a->status, 'decision_note' => $a->decision_note_encrypted, 'decided_at' => $a->decided_at?->toIso8601String(), 'updated_at' => $a->getAttribute('updated_at')?->toIso8601String(), 'lock_version' => $a->lock_version,
        ];
    }
}
