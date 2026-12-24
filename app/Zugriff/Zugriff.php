<?php

namespace App\Zugriff;

use App\Dienste\Absenzen;
use App\Models\Absence;
use App\Models\Guardianship;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Wer sieht welches Kind, und wer darf für es handeln? Einzige Stelle für diese Regeln (docs/KONZEPT-PORTAL.md §4, PO1–PO3).
 * Fremde Kennungen ergeben «nicht gefunden», nie «kein Zugriff»: Die Antwort verrät nicht, ob es das Kind gibt.
 */
final class Zugriff
{
    /** @return Builder<Student> */
    public static function students(User $user): Builder
    {
        $query = Student::query()->where('students.is_active', true);
        $today = today()->toDateString();

        return match (true) {
            ! $user->is_active => $query->whereRaw('1 = 0'),
            $user->role === 'guardian' => $query
                ->where('of_age_on', '>', $today)
                ->whereIn('students.id', self::valid(Guardianship::query())->where('user_id', $user->id)->where('can_view', true)->select('student_id')),
            $user->role === 'student' => $query->where('students.user_id', $user->id),
            $user->role === 'teacher' => $query->whereIn('school_class_id', $user->classes()->where('school_classes.is_active', true)->select('school_classes.id')),
            default => $query->whereRaw('1 = 0'),   // Administration: keine Inhalte (E8)
        };
    }

    /**
     * Gesuche um Dispensation aller Klassen: nur für die Schulleitung und nur, wenn sie entscheidet
     *
     * @return Builder<Absence>
     */
    public static function leaveRequests(User $user): Builder
    {
        $query = Absence::query()->where('kind', Absence::LEAVE_REQUEST)->where('status', '<>', 'withdrawn')->whereHas('student', fn (Builder $q) => $q->where('is_active', true));

        return $user->isPrincipal() && Absenzen::principalDecides() ? $query : $query->whereRaw('1 = 0');
    }

    public static function student(User $user, string $id): Student
    {
        return self::students($user)->whereKey($id)->firstOrFail();
    }

    public static function sees(User $user, string $studentId): bool
    {
        return self::students($user)->whereKey($studentId)->exists();
    }

    /** Absenzen melden und unterschreiben: Sorgerecht, ab Volljährigkeit die lernende Person selbst. */
    public static function mayAct(User $user, Student $student): bool
    {
        return self::signers($student)->contains(fn (User $signer): bool => $signer->is($user));
    }

    /** @return Collection<int, User> */
    public static function signers(Student $student): Collection
    {
        if ($student->isOfAge()) {
            return collect([$student->user])->filter(fn (?User $u): bool => $u !== null && $u->is_active)->values();
        }

        return self::guardians($student, true);
    }

    /** Sorgeberechtigte, die mit dem Portal nicht erreichbar sind, weil ihr Konto gesperrt ist */
    public static function lockedSigners(Student $student): int
    {
        return $student->isOfAge() ? 0 : self::valid($student->guardianships()->getQuery())->where('can_view', true)->where('can_act', true)
            ->whereHas('user', fn (Builder $q) => $q->where('is_active', false))->count();
    }

    /** @return Collection<int, User> Eltern mit Auskunftsrecht, bei Volljährigkeit niemand */
    public static function guardians(Student $student, bool $acting = false): Collection
    {
        if ($student->isOfAge()) {
            return collect();
        }

        return collect(self::valid($student->guardianships()->getQuery())->where('can_view', true)->when($acting, fn (Builder $q) => $q->where('can_act', true))->with('user')->get()
            ->map(fn (Guardianship $g): User => $g->user)->filter(fn (User $u): bool => $u->is_active)->values()->all());
    }

    /** @return Collection<int, User> alle, die einen Inhalt zu diesem Kind sehen */
    public static function audience(Student $student, bool $withStudent = true): Collection
    {
        $users = self::guardians($student);
        if ($withStudent && $student->user !== null && $student->user->is_active) {
            $users->push($student->user);
        }

        return $users->unique('id')->values();
    }

    /** @return Collection<int, User> */
    public static function teachers(Student $student): Collection
    {
        return collect($student->schoolClass?->teachers()->where('users.is_active', true)->where('role', 'teacher')->orderBy('users.name')->get()->all() ?? []);
    }

    /**
     * @param  Builder<Guardianship>  $query
     * @return Builder<Guardianship>
     */
    private static function valid(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', today()->toDateString()));
    }
}
