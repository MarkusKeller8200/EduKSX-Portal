<?php

namespace App\Zugriff;

use App\Dienste\Absenzen;
use App\Models\Absence;
use App\Models\Guardianship;
use App\Models\Student;
use App\Models\User;
use Closure;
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
        /** @var Closure(): Builder<Guardianship> $relations */
        $relations = fn (): Builder => self::valid(Guardianship::query())->where('user_id', $user->id)->where('can_view', true);

        return match (true) {
            ! $user->is_active => $query->whereRaw('1 = 0'),
            $user->role === 'guardian' => $query
                ->where(fn (Builder $q) => $q
                    ->where(fn (Builder $w) => $w->where('of_age_on', '>', $today)->whereIn('students.id', $relations()->select('student_id')))
                    // Ab der Volljährigkeit nur mit Zustimmung der lernenden Person (F5)
                    ->orWhereIn('students.id', $relations()->whereNotNull('consented_at')->select('student_id'))),
            $user->role === 'student' => $query->where('students.user_id', $user->id),
            $user->role === 'teacher' => $query->whereIn('school_class_id', $user->classes()->where('school_classes.is_active', true)->select('school_classes.id')),
            default => $query->whereRaw('1 = 0'),   // Administration: keine Inhalte (E8)
        };
    }

    /** Besteht eine gültige Beziehung zu einem Kind an der Schule? Auch zu einem volljährigen, das den Zugang nicht freigegeben hat. */
    public static function hasChild(User $user): bool
    {
        return self::valid(Guardianship::query())->where('user_id', $user->id)->whereHas('student', fn (Builder $q) => $q->where('is_active', true))->exists();
    }

    /**
     * Unterhaltungen über eine lernende Person: Bei Eltern enden sie mit der Volljährigkeit, auch mit Zustimmung. Diese gilt
     * nur fürs Lesen, und die lernende Person sähe nicht, was über sie geschrieben wird (F11).
     *
     * @return Builder<Student>
     */
    public static function discussable(User $user): Builder
    {
        return self::students($user)->when($user->role === 'guardian', fn (Builder $q) => $q->where('of_age_on', '>', today()->toDateString()));
    }

    /**
     * Beziehungen, für welche diese volljährige Person den Zugang freigeben oder widerrufen kann
     *
     * @return Builder<Guardianship>
     */
    public static function releasable(User $user): Builder
    {
        return Guardianship::query()->when($user->role !== 'student', fn (Builder $q) => $q->whereRaw('1 = 0'))
            ->whereHas('student', fn (Builder $q) => $q->where('user_id', $user->id)->where('is_active', true)->where('of_age_on', '<=', today()->toDateString()))
            ->where(fn (Builder $q) => $q->whereNotNull('consented_at')->orWhere(fn (Builder $w) => self::valid($w)->where('can_view', true)));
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

    /** Absenzen melden und unterschreiben: Sorgerecht, ab Volljährigkeit die lernende Person selbst. */
    public static function mayAct(User $user, Student $student): bool
    {
        return self::signers($student)->contains(fn (User $signer): bool => $signer->is($user));
    }

    /** «Gesehen» bestätigen: Eltern mit Auskunftsrecht bis zur Volljährigkeit, und die lernende Person selbst */
    public static function mayConfirm(User $user, Student $student): bool
    {
        return $user->role === 'student' || ($user->role === 'guardian' && ! $student->isOfAge());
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

    /** @return Collection<int, User> Eltern mit Auskunftsrecht, ab der Volljährigkeit nur mit Zustimmung und nie handelnd */
    public static function guardians(Student $student, bool $acting = false): Collection
    {
        if ($acting && $student->isOfAge()) {
            return collect();
        }

        return collect(self::valid($student->guardianships()->getQuery())->where('can_view', true)->when($student->isOfAge(), fn (Builder $q) => $q->whereNotNull('consented_at'))->when($acting, fn (Builder $q) => $q->where('can_act', true))->with('user')->get()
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
