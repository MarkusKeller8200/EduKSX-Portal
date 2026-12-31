<?php

namespace App\Models;

use EduKSX\Core\Data\RecordsDataChanges;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Beziehung einer erwachsenen Person zu einem Kind. Auskunft (`can_view`) und Sorgerecht (`can_act`) stehen getrennt (PO2).
 *
 * @property string $user_id
 * @property string $student_id
 * @property string $relation
 * @property bool $can_view
 * @property bool $can_act
 * @property Carbon|null $ends_on
 * @property Carbon|null $consented_at Zustimmung der volljährigen lernenden Person
 * @property User $user
 * @property Student $student
 */
class Guardianship extends Grundlage
{
    use RecordsDataChanges;

    public const RELATIONS = ['parent' => 'Elternteil', 'legal_guardian' => 'Beistand, Vormund', 'foster_parent' => 'Pflegeeltern', 'other' => 'Andere'];

    protected $casts = ['can_view' => 'boolean', 'can_act' => 'boolean', 'ends_on' => 'date:Y-m-d', 'consented_at' => 'datetime'];

    /** Die Zustimmung gilt genau dieser Person. Wechselt sie oder war ihr Auskunftsrecht beendet, ist neu zuzustimmen. */
    protected static function booted(): void
    {
        static::updating(function (Guardianship $g): void {
            $before = $g->getOriginal('ends_on');
            $ended = $before !== null && $g->isDirty('ends_on') && Carbon::parse($before)->toDateString() < today()->toDateString();
            if ($g->isDirty(['user_id', 'student_id']) || ! $g->can_view || $ended) {
                $g->consented_at = null;
            }
        });
    }

    public function isValid(): bool
    {
        return $this->can_view && ($this->ends_on === null || $this->ends_on->toDateString() >= today()->toDateString());
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
