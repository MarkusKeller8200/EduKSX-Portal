<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Unterhaltung (`direct`) oder Mitteilung ohne Antwort (`announcement`)
 *
 * @property string $kind
 * @property string $subject_encrypted
 * @property string|null $student_id
 * @property string|null $school_class_id
 * @property Carbon $last_message_at
 * @property Student|null $student
 * @property SchoolClass|null $schoolClass
 */
class Conversation extends Grundlage
{
    protected $casts = ['subject_encrypted' => 'encrypted', 'last_message_at' => 'datetime'];

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'conversation_participants')->withPivot('last_read_at', 'ends_at');
    }

    /** @return HasMany<Message, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('sent_at');
    }
}
