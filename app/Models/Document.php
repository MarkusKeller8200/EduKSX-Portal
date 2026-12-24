<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * PDF zum Unterschreiben. `file_sha256` hält fest, was unterschrieben wird.
 *
 * @property string $title
 * @property string|null $description
 * @property string $file_name
 * @property string $storage_path
 * @property int $file_size
 * @property string $file_sha256
 * @property string $signer_rule
 * @property string $signature_level
 * @property Carbon|null $due_on
 */
class Document extends Grundlage
{
    public const LEVELS = ['simple' => 'Einfach (Finger oder Name)', 'advanced' => 'Fortgeschritten (EduKSX-Sign)', 'qualified' => 'Qualifiziert (EduKSX-Sign)'];

    protected $casts = ['due_on' => 'date:Y-m-d'];

    /** @return HasMany<SignatureRequest, $this> */
    public function requests(): HasMany
    {
        return $this->hasMany(SignatureRequest::class);
    }
}
