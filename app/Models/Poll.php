<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Umfrage (`choice`) oder Termine zum Buchen (`appointment`) an einer Mitteilung
 *
 * @property string $conversation_id
 * @property string $kind
 * @property Carbon $closes_on
 * @property Carbon|null $closed_at
 * @property Collection<int, PollOption> $options
 * @property Collection<int, PollAnswer> $answers
 */
class Poll extends Grundlage
{
    public const KINDS = ['choice' => 'Umfrage', 'appointment' => 'Termine'];

    protected $casts = ['closes_on' => 'date', 'closed_at' => 'datetime'];

    /** Die Frist gilt bis zum Ende des Tages. */
    public function isOpen(): bool
    {
        return $this->closed_at === null && $this->closes_on->gte(today());
    }

    /** @return HasMany<PollOption, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(PollOption::class)->orderBy('position');
    }

    /** @return HasMany<PollAnswer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(PollAnswer::class)->orderBy('answered_at');
    }
}
