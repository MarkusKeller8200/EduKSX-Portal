<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Guardianship;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Stammdaten aus dem liefernden Modul (Connect, Registry). Der Schlüssel in der Adresse ist jener des liefernden Moduls;
 * derselbe Aufruf ergibt immer denselben Stand. Neue Konten entstehen ohne Zugang, eingeladen wird in der Administration.
 */
final class StammdatenController extends Controller
{
    public function schoolClass(Request $request, string $ref): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'], 'school_year' => ['required', 'integer', 'between:2000,2100'], 'is_active' => ['boolean'],
            'teachers' => ['array', 'max:40'], 'teachers.*.email' => ['required', 'email', 'max:190'], 'teachers.*.name' => ['required', 'string', 'max:120'],
        ]);
        [$class, $created] = DB::transaction(function () use ($data, $ref): array {
            [$class, $created] = self::upsert(SchoolClass::class, $ref, array_intersect_key($data, ['name' => 1, 'school_year' => 1, 'is_active' => 1]));
            if (isset($data['teachers'])) {
                $class->teachers()->syncWithPivotValues(array_map(fn (array $t): string => self::account($t['email'], $t['name'], 'teacher')->id, $data['teachers']), ['created_at' => now()]);
            }

            return [$class, $created];
        });

        return self::answer(['id' => $class->id, 'external_ref' => $ref, 'name' => $class->name, 'school_year' => $class->school_year, 'is_active' => $class->is_active], $created);
    }

    public function student(Request $request, string $ref): JsonResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'], 'last_name' => ['required', 'string', 'max:80'], 'class_ref' => ['nullable', 'string', 'max:120'], 'of_age_on' => ['nullable', 'date_format:Y-m-d'],
            'is_active' => ['boolean'], 'email' => ['nullable', 'email', 'max:190'],
        ]);
        [$student, $created] = DB::transaction(function () use ($data, $ref): array {
            $values = array_intersect_key($data, ['first_name' => 1, 'last_name' => 1, 'of_age_on' => 1, 'is_active' => 1]);
            $values['school_class_id'] = ($data['class_ref'] ?? null) === null ? null : self::find(SchoolClass::class, $data['class_ref'], 'class_ref')->id;
            if (isset($data['email'])) {
                $values['user_id'] = self::account($data['email'], "{$data['first_name']} {$data['last_name']}", 'student')->id;
                if (Student::query()->where('user_id', $values['user_id'])->where(fn ($q) => $q->whereNull('external_ref')->orWhere('external_ref', '<>', $ref))->exists()) {
                    throw ValidationException::withMessages(['email' => 'Dieses Konto gehört schon zu einer anderen lernenden Person.']);
                }
            }

            return self::upsert(Student::class, $ref, $values);
        });

        return self::answer(['id' => $student->id, 'external_ref' => $ref, 'first_name' => $student->first_name, 'last_name' => $student->last_name, 'of_age_on' => $student->of_age_on?->toDateString(), 'is_active' => $student->is_active], $created);
    }

    public function guardianship(Request $request, string $ref): JsonResponse
    {
        $data = $request->validate([
            'student_ref' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:190'], 'name' => ['required', 'string', 'max:120'], 'relation' => ['required', Rule::in(array_keys(Guardianship::RELATIONS))],
            'can_view' => ['required', 'boolean'], 'can_act' => ['required', 'boolean', Rule::prohibitedIf($request->boolean('can_act') && ! $request->boolean('can_view'))], 'ends_on' => ['nullable', 'date_format:Y-m-d'],
        ], ['can_act.prohibited' => 'can_act verlangt can_view.']);
        [$relation, $created] = DB::transaction(function () use ($data, $ref): array {
            $student = self::find(Student::class, $data['student_ref'], 'student_ref');
            $user = self::account($data['email'], $data['name'], 'guardian');
            if (Guardianship::query()->where('user_id', $user->id)->where('student_id', $student->id)->where(fn ($q) => $q->whereNull('external_ref')->orWhere('external_ref', '<>', $ref))->exists()) {
                throw ValidationException::withMessages(['email' => 'Zwischen diesen Personen besteht schon eine Beziehung mit einem anderen Schlüssel.']);
            }

            return self::upsert(Guardianship::class, $ref, ['student_id' => $student->id, 'user_id' => $user->id, ...array_intersect_key($data, ['relation' => 1, 'can_view' => 1, 'can_act' => 1]), 'ends_on' => $data['ends_on'] ?? null]);
        });
        SecurityLog::record('guardianship.saved', details: ['student' => $relation->student_id, 'account' => $relation->user_id, 'can_view' => $relation->can_view, 'can_act' => $relation->can_act]);

        return self::answer(['id' => $relation->id, 'external_ref' => $ref, 'relation' => $relation->relation, 'can_view' => $relation->can_view, 'can_act' => $relation->can_act, 'ends_on' => $relation->ends_on?->toDateString()], $created);
    }

    /** Klassen und Lernende werden stillgelegt; endgültig löscht erst die Löschfrist. Beziehungen enden sofort. */
    public function destroy(string $ref, string $typ): Response
    {
        if ($typ === 'guardianship') {
            $relation = Guardianship::query()->where('external_ref', $ref)->firstOrFail();
            $relation->delete();
            SecurityLog::record('guardianship.removed', details: ['student' => $relation->student_id, 'account' => $relation->user_id]);
        } else {
            ($typ === 'student' ? Student::query() : SchoolClass::query())->where('external_ref', $ref)->firstOrFail()->update(['is_active' => false]);
        }

        return response()->noContent();
    }

    /**
     * @template T of \App\Models\Grundlage
     *
     * @param  class-string<T>  $model
     * @param  array<string, mixed>  $values
     * @return array{0: T, 1: bool}
     */
    public static function upsert(string $model, string $ref, array $values): array
    {
        /** @var T $row */
        $row = $model::query()->where('external_ref', $ref)->lockForUpdate()->first() ?? new $model(['external_ref' => $ref]);
        $created = ! $row->exists;
        $row->fill($values)->save();

        return [$row->refresh(), $created];
    }

    /**
     * @template T of \App\Models\Grundlage
     *
     * @param  class-string<T>  $model
     * @return T
     */
    public static function find(string $model, string $ref, string $field): mixed
    {
        /** @var T|null $row */
        $row = $model::query()->where('external_ref', $ref)->first();

        return $row ?? throw ValidationException::withMessages([$field => 'Diesen Schlüssel gibt es im Portal nicht.']);
    }

    /** @param  array<string, mixed>  $data */
    public static function answer(array $data, bool $created): JsonResponse
    {
        return response()->json(['data' => $data], $created ? 201 : 200)->header('Cache-Control', 'private, no-store');
    }

    /** Bestehendes Konto mit gleicher Rolle oder ein neues ohne Zugang. Eine fremde Rolle wird nie umgestellt. */
    private static function account(string $email, string $name, string $role): User
    {
        $email = Str::lower($email);
        $user = User::query()->where('email', $email)->first();
        if ($user !== null && $user->role !== $role) {
            throw ValidationException::withMessages(['email' => 'Zu dieser Adresse besteht ein Konto mit einer anderen Rolle.']);
        }
        if ($user === null) {
            $user = User::query()->create(['email' => $email, 'name' => $name, 'role' => $role, 'password' => Str::random(60)]);
            SecurityLog::record('account.created', details: ['account' => $user->id, 'role' => $role, 'via' => 'api']);
        }

        return $user;
    }
}
