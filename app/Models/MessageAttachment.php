<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Bild oder PDF an einer Nachricht. Mehrere Unterhaltungen können auf dieselbe Datei zeigen (eine Nachricht an mehrere Personen).
 *
 * @property string $id
 * @property string $message_id
 * @property string $file_name_encrypted
 * @property string $media_type
 * @property int $file_size
 * @property string $storage_path
 * @property Carbon|null $created_at
 */
class MessageAttachment extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['file_name_encrypted' => 'encrypted', 'created_at' => 'datetime'];
}
