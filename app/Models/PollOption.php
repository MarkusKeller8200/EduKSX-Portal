<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Eine Antwort zur Auswahl (Text) oder ein Termin (Beginn und Ende)
 *
 * @property string $id
 * @property string $poll_id
 * @property int $position
 * @property string|null $label_encrypted
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 */
class PollOption extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['label_encrypted' => 'encrypted', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
}
