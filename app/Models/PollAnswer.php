<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Antwort einer Person zu einem Kind; bei Terminen ist sie eine Buchung und je Termin einmalig
 *
 * @property string $id
 * @property string $poll_id
 * @property string $poll_option_id
 * @property string $student_id
 * @property string $user_id
 * @property bool $is_booking
 * @property Carbon $answered_at
 * @property User $user
 * @property PollOption $option
 */
class PollAnswer extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['is_booking' => 'boolean', 'answered_at' => 'datetime'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<PollOption, $this> */
    public function option(): BelongsTo
    {
        return $this->belongsTo(PollOption::class, 'poll_option_id');
    }
}
