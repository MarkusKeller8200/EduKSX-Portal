<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Inhalte erst mit zweitem Faktor oder Passkey (PO4, KONZEPT-ANMELDUNG §3d). */
class RequireTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user !== null && ! $user->meetsFactorPolicy()) {
            if ($request->expectsJson() && ! $request->hasHeader('X-Inertia')) {
                abort(403, 'Zweiter Faktor nicht eingerichtet.');
            }

            return redirect('/konto/zwei-faktor');
        }

        return $next($request);
    }
}
