<?php

namespace App\Models;

use EduKSX\Core\Data\RecordsDataChanges;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $student_id
 * @property string $kind
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 * @property string $day_part
 * @property string|null $note_encrypted
 * @property string $status
 * @property string|null $reported_by_id
 * @property Carbon|null $decided_at
 * @property string|null $decision_note_encrypted
 * @property Student $student
 * @property User|null $reportedBy
 */
class Absence extends Grundlage
{
    use RecordsDataChanges;

    public const KINDS = ['illness' => 'Krankheit', 'appointment' => 'Arzttermin', 'free_day' => 'Jokertag', 'leave_request' => 'Gesuch um Dispensation', 'other' => 'Anderes'];

    public const LEAVE_REQUEST = 'leave_request';

    public const DAY_PARTS = ['full_day' => 'ganzer Tag', 'morning' => 'Vormittag', 'afternoon' => 'Nachmittag'];

    public const STATUSES = ['reported' => 'gemeldet', 'confirmed' => 'bestätigt', 'rejected' => 'abgelehnt', 'withdrawn' => 'zurückgezogen'];

    protected $casts = [
        'starts_on' => 'date:Y-m-d', 'ends_on' => 'date:Y-m-d', 'decided_at' => 'datetime', 'note_encrypted' => 'encrypted', 'decision_note_encrypted' => 'encrypted',
    ];

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by_id');
    }
}
