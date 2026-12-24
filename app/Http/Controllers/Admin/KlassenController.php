<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Schuljahr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class KlassenController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/klassen', [
            'klassen' => SchoolClass::query()->with('teachers')->withCount('students')->orderByDesc('is_active')->orderByDesc('school_year')->orderBy('name')->get()->map(fn (SchoolClass $c): array => [
                'id' => $c->id, 'name' => $c->name, 'school_year' => $c->school_year, 'jahr' => Schuljahr::label($c->school_year), 'is_active' => $c->is_active, 'lernende' => (int) $c->getAttribute('students_count'),
                'teachers' => $c->teachers->modelKeys(), 'namen' => $c->teachers->pluck('name')->all(), 'geliefert' => $c->external_ref !== null,
            ])->all(),
            'lehrpersonen' => User::query()->where('role', 'teacher')->where('is_active', true)->orderBy('name')->get(['id', 'name'])->all(), 'schuljahr' => Schuljahr::of(now()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->save($request, new SchoolClass);

        return back()->with('status', 'Die Klasse ist angelegt.');
    }

    public function update(Request $request, string $klasse): RedirectResponse
    {
        $this->save($request, SchoolClass::query()->findOrFail($klasse));

        return back()->with('status', 'Die Klasse ist gespeichert.');
    }

    private function save(Request $request, SchoolClass $class): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'], 'school_year' => ['required', 'integer', 'between:2000,2100'], 'is_active' => ['required', 'boolean'],
            'teachers' => ['array'], 'teachers.*' => ['uuid', Rule::exists('users', 'id')->where('role', 'teacher')],
        ]);
        DB::transaction(function () use ($class, $data, $request): void {
            $class->fill(array_diff_key($data, ['teachers' => 1]))->save();
            $class->teachers()->syncWithPivotValues($data['teachers'] ?? [], ['created_at' => now(), 'created_by_id' => $this->person($request)->id]);
        });
    }
}
