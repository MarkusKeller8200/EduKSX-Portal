<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $student_id
 * @property string $category
 * @property string $title
 * @property string $body_encrypted
 * @property Carbon $occurred_on
 * @property bool $is_visible_to_student
 * @property string $author_name
 * @property Student $student
 */
class JournalEntry extends Grundlage
{
    public const CATEGORIES = ['observation' => 'Beobachtung', 'praise' => 'Lob', 'agreement' => 'Vereinbarung', 'incident' => 'Vorfall', 'information' => 'Information'];

    protected $casts = ['occurred_on' => 'date:Y-m-d', 'body_encrypted' => 'encrypted', 'is_visible_to_student' => 'boolean'];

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
}
