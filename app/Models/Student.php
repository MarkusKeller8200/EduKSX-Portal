<?php

namespace App\Models;

use EduKSX\Core\Data\RecordsDataChanges;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Lernende Person. Die Stammdaten führen `connect` und `registry`; das Portal hält nur, was es anzeigt.
 *
 * @property string $first_name
 * @property string $last_name
 * @property string|null $school_class_id
 * @property string|null $user_id
 * @property Carbon $of_age_on
 * @property bool $is_active
 * @property SchoolClass|null $schoolClass
 * @property User|null $user
 */
class Student extends Grundlage
{
    use RecordsDataChanges;

    protected $casts = ['of_age_on' => 'date:Y-m-d', 'is_active' => 'boolean'];

    /** Zugestimmt hat die volljährige Person hinter dem Konto: Mit einem anderen Konto oder wieder minderjährig gilt es nicht mehr. */
    protected static function booted(): void
    {
        static::updated(function (Student $s): void {
            if ($s->wasChanged('user_id') || ($s->wasChanged('of_age_on') && ! $s->isOfAge())) {
                $s->guardianships()->whereNotNull('consented_at')->get()->each(fn (Guardianship $g): bool => $g->update(['consented_at' => null]));
            }
        });
    }

    /** @return BelongsTo<SchoolClass, $this> */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Guardianship, $this> */
    public function guardianships(): HasMany
    {
        return $this->hasMany(Guardianship::class);
    }

    public function name(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    /** Volljährig: Die Rechte gehen von den Eltern auf die lernende Person über (PO3). */
    public function isOfAge(): bool
    {
        return $this->of_age_on->toDateString() <= today()->toDateString();
    }
}
