<?php

namespace App\Http\Controllers\Lehrperson;

use App\Dienste\Mitteilungen;
use App\Models\Assignment;
use App\Models\Student;
use App\Models\User;
use App\Support\Anzeige;
use App\Zugriff\Zugriff;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class AufgabenController extends LehrpersonController
{
    public function __construct(private readonly Mitteilungen $notices) {}

    public function index(Request $request): Response
    {
        $user = $this->person($request);

        return Inertia::render('lehrperson/aufgaben', [
            'aufgaben' => $this->visible($user)->where('due_on', '>=', today()->subDays(30)->toDateString())->with(['schoolClass', 'student', 'completedBy'])->orderBy('due_on')->limit(300)->get()
                ->map(fn (Assignment $a): array => [...Anzeige::assignment($a), 'fuer' => $a->schoolClass->name ?? $a->student?->name(), 'erledigtVon' => $a->completedBy->count()])->all(),
            'klassen' => $this->classOptions($user), 'lernende' => $this->studentOptions($user), 'heute' => today()->toDateString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->assertCapture();
        $user = $this->person($request);
        $data = $request->validate([...self::rules(), 'klasse' => ['nullable', 'uuid', 'required_without:lernende'], 'lernende' => ['nullable', 'uuid', 'required_without:klasse']], ['klasse.required_without' => 'Bitte eine Klasse oder ein Kind wählen.', 'lernende.required_without' => 'Bitte eine Klasse oder ein Kind wählen.']);
        $values = array_intersect_key($data, self::rules());
        if (($data['klasse'] ?? null) !== null) {
            $class = $this->schoolClass($user, $data['klasse']);
            $assignment = Assignment::query()->create([...$values, 'school_class_id' => $class->id]);
            $students = $class->students()->get();
        } else {
            $students = $this->students($user, [(string) $data['lernende']]);
            $assignment = Assignment::query()->create([...$values, 'student_id' => $students->firstOrFail()->id]);
        }
        $students->each(fn (Student $s) => $this->notices->create(Zugriff::audience($s), 'assignment', $s, $assignment->id));

        return back()->with('status', 'Die Aufgabe ist gespeichert.');
    }

    public function update(Request $request, string $aufgabe): RedirectResponse
    {
        $this->assertCapture();
        $this->visible($this->person($request))->findOrFail($aufgabe)->update($request->validate(self::rules()));

        return back()->with('status', 'Die Aufgabe ist geändert.');
    }

    public function destroy(Request $request, string $aufgabe): RedirectResponse
    {
        $this->assertCapture();
        $this->visible($this->person($request))->findOrFail($aufgabe)->delete();

        return back()->with('status', 'Die Aufgabe ist gelöscht.');
    }

    /** @return Builder<Assignment> */
    private function visible(User $user): Builder
    {
        return Assignment::query()->where(fn (Builder $q) => $q->whereIn('school_class_id', $this->classes($user)->modelKeys())->orWhereIn('student_id', Zugriff::students($user)->select('students.id')));
    }

    /** @return array<string, list<string>> */
    private static function rules(): array
    {
        return ['subject' => ['required', 'string', 'max:80'], 'title' => ['required', 'string', 'max:160'], 'body' => ['nullable', 'string', 'max:3000'], 'due_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today']];
    }
}
