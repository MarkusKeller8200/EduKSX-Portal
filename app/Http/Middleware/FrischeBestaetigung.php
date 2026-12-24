<?php

namespace App\Http\Middleware;

use Closure;
use EduKSX\Core\Auth\StepUp;
use EduKSX\Core\Http\Middleware\EnsureRecentTwoFactor;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Heikle Schritte nur mit frischer Bestätigung. Mit Authenticator-App gilt die Prüfung des Core. Ohne App, also beim ersten
 * Einrichten oder mit Passkey, zählt eine Anmeldung der letzten Minuten.
 */
class FrischeBestaetigung
{
    public const SESSION = 'angemeldet_am';

    public function __construct(private readonly EnsureRecentTwoFactor $core) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user?->hasTwoFactor()) {
            return $this->core->handle($request, $next);
        }
        $fresh = (int) $request->session()->get(self::SESSION, 0) >= now()->getTimestamp() - 60 * StepUp::minutes();
        if ($fresh || (bool) config('portal.demo')) {
            return $next($request);
        }
        $text = 'Bitte melden Sie sich für diesen Schritt nochmals an.';
        if ($request->expectsJson() && ! $request->hasHeader('X-Inertia')) {
            abort(423, $text);
        }

        return redirect('/konto')->withErrors(['passkey' => $text]);
    }
}
