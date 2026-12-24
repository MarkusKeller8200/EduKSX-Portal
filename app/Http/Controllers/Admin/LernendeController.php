<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guardianship;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Lernende und ihre Beziehungen: Auskunft und Sorgerecht getrennt (PO2). Inhalte sieht die Administration nicht (E8). */
final class LernendeController extends Controller
{
    private const PER_PAGE = 50;

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q'));
        $page = max(1, $request->integer('seite', 1));
        $rows = Student::query()->with(['schoolClass', 'user', 'guardianships.user'])
            ->when($search !== '', fn ($q) => $q->whereRaw("first_name || ' ' || last_name ilike ?", ['%'.addcslashes($search, '%_\\').'%']))
            ->when($request->query('klasse'), fn ($q, $id) => $q->where('school_class_id', $id))
            ->orderByDesc('is_active')->orderBy('last_name')->orderBy('first_name')->orderBy('id')->forPage($page, self::PER_PAGE + 1)->get();

        return Inertia::render('admin/lernende', [
            'q' => $search, 'klasse' => $request->query('klasse'), 'seite' => $page, 'mehr' => $rows->count() > self::PER_PAGE,
            'lernende' => $rows->take(self::PER_PAGE)->map(fn (Student $s): array => [
                ...$s->only(['id', 'first_name', 'last_name', 'school_class_id', 'user_id', 'is_active']), 'of_age_on' => $s->of_age_on?->toDateString(), 'klasse' => $s->schoolClass?->name, 'konto' => $s->user?->email, 'volljaehrig' => $s->isOfAge(),
                'beziehungen' => $s->guardianships->map(fn (Guardianship $g): array => [...$g->only(['id', 'user_id', 'relation', 'can_view', 'can_act']), 'ends_on' => $g->ends_on?->toDateString(), 'name' => $g->user->name, 'beziehung' => Guardianship::RELATIONS[$g->relation]])->all(),
            ])->all(),
            'klassen' => SchoolClass::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])->all(),
            'erwachsene' => User::query()->where('role', 'guardian')->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email'])->all(),
            'konten' => User::query()->where('role', 'student')->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email'])->all(),
            'arten' => Guardianship::RELATIONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Student::query()->create($this->data($request, null));

        return back()->with('status', 'Die lernende Person ist angelegt.');
    }

    public function update(Request $request, string $person): RedirectResponse
    {
        $student = Student::query()->findOrFail($person);
        $student->update($this->data($request, $student));

        return back()->with('status', 'Die Angaben sind gespeichert.');
    }

    public function saveRelation(Request $request, string $person): RedirectResponse
    {
        $student = Student::query()->findOrFail($person);
        $data = $request->validate([
            'user_id' => ['required', 'uuid', Rule::exists('users', 'id')->where('role', 'guardian')], 'relation' => ['required', Rule::in(array_keys(Guardianship::RELATIONS))],
            'can_view' => ['required', 'boolean'], 'can_act' => ['required', 'boolean', Rule::prohibitedIf($request->boolean('can_act') && ! $request->boolean('can_view'))], 'ends_on' => ['nullable', 'date_format:Y-m-d'],
        ], ['can_act.prohibited' => 'Wer handeln darf, braucht auch das Auskunftsrecht.']);
        $relation = $student->guardianships()->updateOrCreate(['user_id' => $data['user_id']], $data);
        SecurityLog::record('guardianship.saved', details: ['student' => $student->id, 'account' => $data['user_id'], 'can_view' => $relation->can_view, 'can_act' => $relation->can_act]);

        return back()->with('status', 'Die Beziehung ist gespeichert.');
    }

    public function removeRelation(string $person, string $beziehung): RedirectResponse
    {
        $relation = Guardianship::query()->where('student_id', $person)->findOrFail($beziehung);
        $relation->delete();
        SecurityLog::record('guardianship.removed', details: ['student' => $person, 'account' => $relation->user_id]);

        return back()->with('status', 'Die Beziehung ist entfernt. Die Person sieht das Kind nicht mehr.');
    }

    /** @return array<string, mixed> */
    private function data(Request $request, ?Student $student): array
    {
        return $request->validate([
            'first_name' => ['required', 'string', 'max:80'], 'last_name' => ['required', 'string', 'max:80'], 'school_class_id' => ['nullable', 'uuid', Rule::exists('school_classes', 'id')],
            'user_id' => ['nullable', 'uuid', Rule::exists('users', 'id')->where('role', 'student'), Rule::unique('students', 'user_id')->ignore($student?->id)], 'of_age_on' => ['nullable', 'date_format:Y-m-d'], 'is_active' => ['required', 'boolean'],
        ], ['user_id.unique' => 'Dieses Konto gehört schon zu einer anderen lernenden Person.']);
    }
}
