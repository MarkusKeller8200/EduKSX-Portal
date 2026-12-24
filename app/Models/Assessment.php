<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Prüfungsresultat oder Note. Sichtbar für Familien erst mit `published_at`.
 *
 * @property string $student_id
 * @property string $kind
 * @property string $subject
 * @property string $title
 * @property Carbon $assessed_on
 * @property int|null $grade_hundredths
 * @property string|null $points
 * @property string|null $comment_encrypted
 * @property Carbon|null $published_at
 * @property Student $student
 */
class Assessment extends Grundlage
{
    public const KINDS = ['exam' => 'Prüfung', 'grade' => 'Note'];

    protected $casts = ['assessed_on' => 'date:Y-m-d', 'grade_hundredths' => 'integer', 'comment_encrypted' => 'encrypted', 'published_at' => 'datetime'];

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return HasMany<Acknowledgement, $this> */
    public function acknowledgements(): HasMany
    {
        return $this->hasMany(Acknowledgement::class);
    }

    public function grade(): ?float
    {
        return $this->grade_hundredths === null ? null : $this->grade_hundredths / 100;
    }

    public static function hundredths(mixed $grade): ?int
    {
        return is_numeric($grade) ? (int) round((float) $grade * 100) : null;
    }
}
