<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Anfrage zur Unterschrift eines Dokuments für ein Kind
 *
 * @property string $document_id
 * @property string $student_id
 * @property string $status
 * @property Carbon|null $closed_at
 * @property Document $document
 * @property Student $student
 */
class SignatureRequest extends Grundlage
{
    public const STATUSES = ['open' => 'offen', 'signed' => 'unterschrieben', 'declined' => 'abgelehnt', 'withdrawn' => 'zurückgezogen'];

    protected $casts = ['closed_at' => 'datetime'];

    /** @return BelongsTo<Document, $this> */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return HasMany<Signature, $this> */
    public function signatures(): HasMany
    {
        return $this->hasMany(Signature::class)->orderBy('signed_at');
    }
}
