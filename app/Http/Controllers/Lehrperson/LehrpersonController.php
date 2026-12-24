<?php

namespace App\Http\Controllers\Lehrperson;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Zugriff\Zugriff;
use EduKSX\Core\Settings\Settings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/** Gemeinsames des Bereichs für Lehrpersonen: immer nur die eigenen, aktiven Klassen. */
abstract class LehrpersonController extends Controller
{
    /** @return Collection<int, SchoolClass> */
    protected function classes(User $user): Collection
    {
        return $user->classes()->where('school_classes.is_active', true)->orderBy('name')->get();
    }

    protected function schoolClass(User $user, ?string $id): SchoolClass
    {
        return $this->classes($user)->firstWhere('id', $id) ?? abort(404);
    }

    /** @return list<array{id: string, name: string}> */
    protected function classOptions(User $user): array
    {
        return array_values($this->classes($user)->map(fn (SchoolClass $c): array => ['id' => $c->id, 'name' => $c->name])->all());
    }

    /** @return list<array{id: string, name: string, klasse: string|null}> */
    protected function studentOptions(User $user): array
    {
        return array_values(Zugriff::students($user)->with('schoolClass')->orderBy('last_name')->orderBy('first_name')->get()
            ->map(fn (Student $s): array => ['id' => $s->id, 'name' => $s->name(), 'klasse' => $s->schoolClass?->name])->all());
    }

    /**
     * @param  list<string>  $ids
     * @return Collection<int, Student> genau diese Lernenden, sonst Fehler
     */
    protected function students(User $user, array $ids, string $field = 'lernende'): Collection
    {
        $students = Zugriff::students($user)->whereKey($ids)->get();
        if ($students->isEmpty() || $students->count() !== count(array_unique($ids))) {
            throw ValidationException::withMessages([$field => 'Bitte Lernende der eigenen Klassen wählen.']);
        }

        return $students;
    }

    /** Erfassung ausgeschaltet: Ein anderes Modul führt diese Daten */
    protected function assertCapture(): void
    {
        abort_unless(app(Settings::class)->enabled('erfassung.aktiv'), 403, 'Die Erfassung im Portal ist ausgeschaltet.');
    }
}
