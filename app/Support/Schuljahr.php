<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/** Schuljahr mit Stichtag 1. August, wie `schoolYearOf` in @eduksx/ui. */
final class Schuljahr
{
    public static function of(DateTimeInterface $date): int
    {
        $year = (int) $date->format('Y');

        return (int) $date->format('n') >= 8 ? $year : $year - 1;
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} erster und letzter Tag */
    public static function bounds(int $year): array
    {
        return [CarbonImmutable::parse("{$year}-08-01"), CarbonImmutable::parse(($year + 1).'-07-31')];
    }

    public static function label(int $year): string
    {
        return sprintf('%d/%02d', $year, ($year + 1) % 100);
    }
}
