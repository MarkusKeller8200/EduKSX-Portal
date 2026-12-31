<?php

namespace App\Http\Controllers;

use App\Dienste\Absenzen;
use App\Dienste\Mitteilungen;
use App\Models\Absence;
use App\Models\Acknowledgement;
use App\Models\Assessment;
use App\Models\Assignment;
use App\Models\JournalEntry;
use App\Models\Student;
use App\Models\User;
use App\Support\Anzeige;
use App\Support\Sprachen;
use App\Zugriff\Inhalte;
use App\Zugriff\Zugriff;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Bereiche eines Kindes. Eltern, die lernende Person und ihre Lehrpersonen sehen dieselben Seiten, je nach Recht. */
final class KindController extends Controller
{
    public function __construct(private readonly Absenzen $absences, private readonly Mitteilungen $notices) {}

    public function show(Request $request, string $kind): RedirectResponse
    {
        Zugriff::student($this->person($request), $kind);

        return redirect("/kinder/{$kind}/absenzen");
    }

    public function absences(Request $request, string $kind): Response
    {
        [$user, $student] = $this->open($request, $kind);
        $this->notices->seen($user, 'absence_decided', $student->id);

        return $this->page('familie/absenzen', $user, $student, [
            'absenzen' => Absence::query()->where('student_id', $student->id)->orderByDesc('starts_on')->orderByDesc('created_at')->with('reportedBy')->limit(200)->get()->map(fn (Absence $a): array => Anzeige::absence($a, $user))->all(),
            'darfMelden' => Zugriff::mayAct($user, $student), 'jokertage' => $this->absences->freeDays($student),
            'arten' => Sprachen::labels(array_diff_key(Absence::KINDS, ['other' => 1])), 'teile' => Sprachen::labels(Absence::DAY_PARTS), 'heute' => today()->toDateString(),
        ]);
    }

    public function report(Request $request, string $kind): RedirectResponse
    {
        [$user, $student] = $this->open($request, $kind);
        abort_unless(Zugriff::mayAct($user, $student), 403);
        /** @var array{kind: string, starts_on: string, ends_on: string, day_part: string, note?: string|null} $data */
        $data = $request->validate([
            'kind' => ['required', Rule::in(['illness', 'appointment', 'free_day', 'leave_request'])],
            'starts_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.today()->subDays(14)->toDateString(), 'before:'.today()->addYear()->toDateString()],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on', 'before:'.today()->addYear()->toDateString()],
            'day_part' => ['required', Rule::in(array_keys(Absence::DAY_PARTS))],
            'note' => ['nullable', 'string', 'max:1000', 'required_if:kind,leave_request'],
        ], ['note.required_if' => 'Ein Gesuch braucht eine Begründung.']);
        if ($data['starts_on'] !== $data['ends_on']) {
            $data['day_part'] = 'full_day';
        }
        $this->absences->report($user, $student, $data);

        return back()->with('status', $data['kind'] === 'leave_request' ? 'Das Gesuch ist eingereicht.' : 'Die Absenz ist gemeldet.');
    }

    public function withdraw(Request $request, string $kind, string $absenz): RedirectResponse
    {
        [$user, $student] = $this->open($request, $kind);
        abort_unless(Zugriff::mayAct($user, $student), 403);
        $this->absences->withdraw(Absence::query()->where('student_id', $student->id)->findOrFail($absenz));

        return back()->with('status', 'Die Meldung ist zurückgezogen.');
    }

    public function results(Request $request, string $kind): Response
    {
        [$user, $student] = $this->open($request, $kind);
        $this->notices->seen($user, 'assessment', $student->id);

        return $this->page('familie/resultate', $user, $student, [
            'resultate' => Inhalte::assessments($user, $student)->orderByDesc('assessed_on')->orderBy('id')->limit(300)->get()->map(fn (Assessment $a): array => Anzeige::assessment($a, $user))->all(),
        ]);
    }

    public function journal(Request $request, string $kind): Response
    {
        [$user, $student] = $this->open($request, $kind);
        $this->notices->seen($user, 'journal', $student->id);

        return $this->page('familie/journal', $user, $student, [
            'eintraege' => Inhalte::journal($user, $student)->orderByDesc('occurred_on')->orderByDesc('created_at')->limit(300)->get()->map(fn (JournalEntry $j): array => Anzeige::journal($j, $user))->all(),
            'arten' => JournalEntry::CATEGORIES,
        ]);
    }

    public function assignments(Request $request, string $kind): Response
    {
        [$user, $student] = $this->open($request, $kind);
        $this->notices->seen($user, 'assignment', $student->id);

        return $this->page('familie/aufgaben', $user, $student, [
            'aufgaben' => Inhalte::assignments($student)->where('due_on', '>=', today()->subDays(60)->toDateString())->orderBy('due_on')->orderBy('id')->get()->map(fn (Assignment $a): array => Anzeige::assignment($a, $student))->all(),
            'darfAbhaken' => $user->role === 'student',
        ]);
    }

    public function complete(Request $request, string $kind, string $aufgabe): RedirectResponse
    {
        [$user, $student] = $this->open($request, $kind);
        abort_unless($user->role === 'student', 403);
        $assignment = Inhalte::assignments($student)->findOrFail($aufgabe);
        if ($request->boolean('erledigt')) {
            DB::table('assignment_completions')->insertOrIgnore(['assignment_id' => $assignment->id, 'student_id' => $student->id, 'created_at' => now(), 'created_by_id' => $user->id]);
        } else {
            DB::table('assignment_completions')->where('assignment_id', $assignment->id)->where('student_id', $student->id)->delete();
        }

        return back();
    }

    /** Kenntnisnahme eines Resultats oder Journaleintrags */
    public function acknowledge(Request $request, string $kind, string $art, string $eintrag): RedirectResponse
    {
        [$user, $student] = $this->open($request, $kind);
        abort_unless(Zugriff::mayConfirm($user, $student), 403);
        $item = $art === 'resultate' ? Inhalte::assessments($user, $student)->findOrFail($eintrag) : Inhalte::journal($user, $student)->findOrFail($eintrag);
        Acknowledgement::query()->firstOrCreate(['user_id' => $user->id, $art === 'resultate' ? 'assessment_id' : 'journal_entry_id' => $item->id], ['acknowledged_at' => now()]);

        return back();
    }

    /** @return array{0: User, 1: Student} */
    private function open(Request $request, string $id): array
    {
        $user = $this->person($request);
        $student = Zugriff::student($user, $id);
        // Einsicht von Lehrpersonen ist nachvollziehbar, höchstens ein Eintrag je Stunde
        if ($user->isTeacher() && Cache::add("einsicht:{$user->id}:{$student->id}", 1, 3600)) {
            SecurityLog::record('student.viewed', details: ['student' => $student->id]);
        }

        return [$user, $student];
    }

    /** @param  array<string, mixed>  $props */
    private function page(string $page, User $user, Student $student, array $props): Response
    {
        return Inertia::render($page, [
            'kind' => Anzeige::student($student), 'darfBestaetigen' => Zugriff::mayConfirm($user, $student), ...$props,
            'geschwister' => $user->role === 'guardian' ? Zugriff::students($user)->with('schoolClass')->orderBy('first_name')->get()->map(fn (Student $s): array => Anzeige::student($s))->all() : [],
        ]);
    }
}
