<?php

namespace App\Zugriff;

use App\Models\Assessment;
use App\Models\Assignment;
use App\Models\JournalEntry;
use App\Models\SignatureRequest;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Inhalte zu einem Kind, so weit die Person sie sehen darf. Das Kind selbst prüft vorher Zugriff::student(). */
final class Inhalte
{
    /** @return Builder<Assessment> Entwürfe nur für Lehrpersonen */
    public static function assessments(User $user, Student $student): Builder
    {
        return Assessment::query()->where('student_id', $student->id)->when(! $user->isTeacher(), fn (Builder $q) => $q->whereNotNull('published_at'))->with('acknowledgements.user');
    }

    /** @return Builder<JournalEntry> Lernende nur, was für sie freigegeben ist */
    public static function journal(User $user, Student $student): Builder
    {
        return JournalEntry::query()->where('student_id', $student->id)->when($user->role === 'student' && ! $student->isOfAge(), fn (Builder $q) => $q->where('is_visible_to_student', true))->with('acknowledgements.user');
    }

    /** @return Builder<Assignment> für das Kind selbst und für seine Klasse */
    public static function assignments(Student $student): Builder
    {
        return Assignment::query()->where(fn (Builder $q) => $q->where('student_id', $student->id)
            ->when($student->school_class_id !== null, fn (Builder $w) => $w->orWhere('school_class_id', $student->school_class_id)))
            ->with(['completedBy' => fn ($q) => $q->whereKey($student->id)]);
    }

    /** @return Builder<SignatureRequest> nur, wo die Person unterschreiben darf oder schon geantwortet hat */
    public static function requests(User $user): Builder
    {
        $acting = Zugriff::students($user)->with(['guardianships', 'user'])->get()->filter(fn (Student $s): bool => Zugriff::mayAct($user, $s))->pluck('id');

        return SignatureRequest::query()->whereIn('student_id', $acting)->where('status', '<>', 'withdrawn')->with(['document', 'student', 'signatures']);
    }
}
