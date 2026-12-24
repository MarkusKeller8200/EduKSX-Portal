<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Gerät mit eingeschalteten Push-Meldungen. Die Schlüssel des Browsers werden nicht gespeichert, weil Push leer ist.
 *
 * @property string $id
 * @property string $user_id
 * @property string $endpoint_hash
 * @property string $endpoint_encrypted
 * @property string $label
 * @property Carbon $created_at
 * @property Carbon|null $last_success_at
 * @property int $failures
 */
class PushSubscription extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['endpoint_encrypted' => 'encrypted', 'created_at' => 'datetime', 'last_success_at' => 'datetime'];
}
