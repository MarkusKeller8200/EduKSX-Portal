<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Kenntnisnahme eines Resultats oder Journaleintrags
 *
 * @property string $user_id
 * @property Carbon $acknowledged_at
 * @property User $user
 */
class Acknowledgement extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = ['user_id', 'assessment_id', 'journal_entry_id', 'acknowledged_at'];

    protected $casts = ['acknowledged_at' => 'datetime'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
