<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Aufgabe für eine Klasse oder für ein einzelnes Kind
 *
 * @property string|null $school_class_id
 * @property string|null $student_id
 * @property string $subject
 * @property string $title
 * @property string|null $body
 * @property Carbon $due_on
 * @property SchoolClass|null $schoolClass
 * @property Student|null $student
 */
class Assignment extends Grundlage
{
    protected $casts = ['due_on' => 'date:Y-m-d'];

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsToMany<Student, $this> */
    public function completedBy(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'assignment_completions')->withPivot('created_at');
    }
}
