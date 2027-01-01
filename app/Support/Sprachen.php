<?php

namespace App\Support;

use App\Models\User;
use EduKSX\Core\Settings\Settings;
use Illuminate\Http\Request;

/**
 * Bedienung in weiteren Sprachen für Eltern und Lernende (§9). Schlüssel der Übersetzung ist der deutsche Text; was
 * fehlt, bleibt deutsch. Inhalte der Schule, Nachweise und Rechtstexte bleiben immer deutsch.
 */
final class Sprachen
{
    public const COOKIE = 'portal_sprache';

    /** Code => Name in der Sprache selbst */
    public const ALL = ['de' => 'Deutsch', 'en' => 'English', 'sq' => 'Shqip', 'pt' => 'Português', 'it' => 'Italiano', 'tr' => 'Türkçe', 'sr' => 'Srpski', 'es' => 'Español'];

    /** @return array<string, string> leer: keine Auswahl anbieten */
    public static function offered(?User $user): array
    {
        return ($user === null || in_array($user->role, ['guardian', 'student'], true)) && app(Settings::class)->enabled('sprachen.aktiv') ? self::ALL : [];
    }

    public static function of(?User $user, ?string $cookie = null): string
    {
        $code = $user->locale ?? $cookie ?? 'de';

        return isset(self::offered($user)[$code]) ? $code : 'de';
    }

    /** Vor der Anmeldung zählt die Wahl auf diesem Gerät, danach jene im Konto. */
    public static function apply(Request $request): void
    {
        /** @var User|null $user */
        $user = $request->user();
        $cookie = $request->cookie(self::COOKIE);
        $cookie = is_string($cookie) && isset(self::ALL[$cookie]) ? $cookie : null;
        if ($user !== null && $user->locale === null && $cookie !== null && self::offered($user) !== []) {
            $user->forceFill(['locale' => $cookie])->save();
        }
        app()->setLocale(self::of($user, $cookie));
    }

    /** Wert für das Attribut «lang» der Seite */
    public static function htmlLang(): string
    {
        $code = app()->getLocale();

        return ['de' => 'de-CH', 'sr' => 'sr-Latn'][$code] ?? $code;
    }

    /**
     * @template K of array-key
     *
     * @param  array<K, string>  $texts
     * @return array<K, string>
     */
    public static function labels(array $texts): array
    {
        return array_map(fn (string $text): string => (string) __($text), $texts);
    }
}
