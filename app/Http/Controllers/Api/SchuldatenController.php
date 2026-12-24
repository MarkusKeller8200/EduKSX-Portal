<?php

namespace App\Http\Controllers\Api;

use App\Dienste\Mitteilungen;
use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\Assignment;
use App\Models\JournalEntry;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Zugriff\Zugriff;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Noten, Journaleinträge und Aufgaben aus dem liefernden Modul */
final class SchuldatenController extends Controller
{
    public function __construct(private readonly Mitteilungen $notices) {}

    public function assessment(Request $request, string $ref): JsonResponse
    {
        $data = $request->validate([
            'student_ref' => ['required', 'string', 'max:120'], 'kind' => ['required', Rule::in(array_keys(Assessment::KINDS))], 'subject' => ['required', 'string', 'max:80'], 'title' => ['required', 'string', 'max:160'],
            'assessed_on' => ['required', 'date_format:Y-m-d'], 'grade' => ['nullable', 'numeric', 'between:1,6'], 'points' => ['nullable', 'string', 'max:40'], 'comment' => ['nullable', 'string', 'max:1000'], 'is_published' => ['required', 'boolean'],
        ]);
        [$row, $created, $first] = DB::transaction(function () use ($data, $ref): array {
            $student = StammdatenController::find(Student::class, $data['student_ref'], 'student_ref');
            $published = Assessment::query()->where('external_ref', $ref)->value('published_at');
            [$row, $created] = StammdatenController::upsert(Assessment::class, $ref, [
                'student_id' => $student->id, ...array_intersect_key($data, ['kind' => 1, 'subject' => 1, 'title' => 1, 'assessed_on' => 1]), 'points' => $data['points'] ?? null,
                'grade_hundredths' => Assessment::hundredths($data['grade'] ?? null), 'comment_encrypted' => $data['comment'] ?? null, 'published_at' => $data['is_published'] ? ($published ?? now()) : null,
            ]);

            return [$row, $created, $data['is_published'] && $published === null];
        });
        if ($first) {
            $this->notices->create(Zugriff::audience($row->student), 'assessment', $row->student, $row->id);
        }

        return StammdatenController::answer(['id' => $row->id, 'external_ref' => $ref, 'grade' => $row->grade(), 'is_published' => $row->published_at !== null], $created);
    }

    public function journalEntry(Request $request, string $ref): JsonResponse
    {
        $data = $request->validate([
            'student_ref' => ['required', 'string', 'max:120'], 'category' => ['required', Rule::in(array_keys(JournalEntry::CATEGORIES))], 'title' => ['required', 'string', 'max:160'], 'body' => ['required', 'string', 'max:5000'],
            'occurred_on' => ['required', 'date_format:Y-m-d'], 'author_name' => ['required', 'string', 'max:120'], 'is_visible_to_student' => ['required', 'boolean'],
        ]);
        [$row, $created] = DB::transaction(fn (): array => StammdatenController::upsert(JournalEntry::class, $ref, [
            'student_id' => StammdatenController::find(Student::class, $data['student_ref'], 'student_ref')->id, 'body_encrypted' => $data['body'], ...array_diff_key($data, ['student_ref' => 1, 'body' => 1]),
        ]));
        if ($created) {
            $this->notices->create(Zugriff::audience($row->student, $row->is_visible_to_student), 'journal', $row->student, $row->id);
        }

        return StammdatenController::answer(['id' => $row->id, 'external_ref' => $ref, 'is_visible_to_student' => $row->is_visible_to_student], $created);
    }

    public function assignment(Request $request, string $ref): JsonResponse
    {
        $data = $request->validate([
            'class_ref' => ['nullable', 'string', 'max:120', 'required_without:student_ref', 'prohibits:student_ref'], 'student_ref' => ['nullable', 'string', 'max:120', 'required_without:class_ref'],
            'subject' => ['required', 'string', 'max:80'], 'title' => ['required', 'string', 'max:160'], 'body' => ['nullable', 'string', 'max:3000'], 'due_on' => ['required', 'date_format:Y-m-d'],
        ]);
        [$row, $created, $students] = DB::transaction(function () use ($data, $ref): array {
            $class = isset($data['class_ref']) ? StammdatenController::find(SchoolClass::class, $data['class_ref'], 'class_ref') : null;
            $student = isset($data['student_ref']) ? StammdatenController::find(Student::class, $data['student_ref'], 'student_ref') : null;
            [$row, $created] = StammdatenController::upsert(Assignment::class, $ref, [
                'school_class_id' => $class?->id, 'student_id' => $student?->id, ...array_intersect_key($data, ['subject' => 1, 'title' => 1, 'due_on' => 1]), 'body' => $data['body'] ?? null,
            ]);

            return [$row, $created, $class?->students()->get() ?? collect([$student])];
        });
        if ($created) {
            foreach ($students->filter() as $student) {
                $this->notices->create(Zugriff::audience($student), 'assignment', $student, $row->id);
            }
        }

        return StammdatenController::answer(['id' => $row->id, 'external_ref' => $ref, 'due_on' => $row->due_on->toDateString()], $created);
    }

    public function destroy(string $ref, string $typ): Response
    {
        $query = match ($typ) {
            'assessment' => Assessment::query(), 'journal' => JournalEntry::query(), default => Assignment::query()
        };
        $query->where('external_ref', $ref)->firstOrFail()->delete();

        return response()->noContent();
    }
}
