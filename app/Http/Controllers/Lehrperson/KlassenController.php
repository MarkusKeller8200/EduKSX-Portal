<?php

namespace App\Http\Controllers\Lehrperson;

use App\Dienste\Absenzen;
use App\Dienste\Mitteilungen;
use App\Models\Absence;
use App\Models\Student;
use App\Support\Anzeige;
use App\Zugriff\Zugriff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class KlassenController extends LehrpersonController
{
    public function show(Request $request, string $klasse): Response
    {
        $class = $this->schoolClass($this->person($request), $klasse);
        $students = $class->students()->with(['guardianships', 'user'])->get();

        return Inertia::render('lehrperson/klasse', [
            'klasse' => ['id' => $class->id, 'name' => $class->name],
            'lernende' => $students->map(fn (Student $s): array => [
                ...Anzeige::student($s->setRelation('schoolClass', $class)), 'erreichbar' => Zugriff::guardians($s)->count(), 'eigenesKonto' => $s->user?->is_active === true,
            ])->all(),
        ]);
    }

    public function absences(Request $request): Response
    {
        $user = $this->person($request);
        $open = $request->query('stand') !== 'alle';
        $rows = Absence::query()->whereIn('student_id', Zugriff::students($user)->select('students.id'))
            ->when($open, fn ($q) => $q->where('status', 'reported'), fn ($q) => $q->where('starts_on', '>=', today()->subDays(90)->toDateString()))
            ->with(['student.schoolClass', 'reportedBy'])->orderByDesc('starts_on')->orderBy('id')->limit(300)->get();

        return Inertia::render('lehrperson/absenzen', [
            'stand' => $open ? 'offen' : 'alle', 'gesuche' => false, 'schulleitung' => Absenzen::principalDecides(),
            'absenzen' => $rows->map(fn (Absence $a): array => Anzeige::absenceRow($a, $user))->all(),
        ]);
    }

    public function decide(Request $request, Absenzen $absences, Mitteilungen $notices, string $absenz): RedirectResponse
    {
        $user = $this->person($request);
        $absence = Absence::query()->whereIn('student_id', Zugriff::students($user)->select('students.id'))->findOrFail($absenz);
        abort_if($absence->kind === Absence::LEAVE_REQUEST && Absenzen::principalDecides(), 403, 'Über dieses Gesuch entscheidet die Schulleitung.');
        $data = $request->validate(['status' => ['required', Rule::in(['confirmed', 'rejected'])], 'note' => ['nullable', 'string', 'max:1000']]);
        $absences->decide($user, $absence, $data['status'], $data['note'] ?? null);
        $notices->seen($user, 'absence_reported', target: $absence->id);

        return back()->with('status', $data['status'] === 'confirmed' ? 'Die Absenz ist bestätigt.' : 'Die Absenz ist abgelehnt.');
    }
}
