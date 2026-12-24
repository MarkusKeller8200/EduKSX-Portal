<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Unterschrift oder Ablehnung einer Person; wird nie geändert.
 *
 * @property string $id
 * @property string|null $user_id
 * @property string $decision
 * @property string $method
 * @property string $signer_name
 * @property string|null $image_encrypted
 * @property string $document_sha256
 * @property Carbon $signed_at
 */
class Signature extends Model
{
    use HasUuids;

    public const METHODS = ['drawn' => 'gezeichnet', 'typed' => 'Name eingetippt', 'sign' => 'EduKSX-Sign'];

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['signed_at' => 'datetime', 'image_encrypted' => 'encrypted'];
}
