<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Content Security Policy mit Nonce, ergänzt die Kopfzeilen aus eduksx/core (frame-ancestors, frame-src, object-src,
 * base-uri). Mit `PORTAL_CSP_ENFORCE=false` nur als Report-Only; Verstösse landen über /csp-bericht im Protokoll.
 */
class ContentSecurityPolicy
{
    /** Interne Kopfzeilen, verlassen den Server nie. */
    private const PENDING = 'X-Portal-Csp';

    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();
        $response = $next($request);
        if (str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')) {
            $response->headers->set(self::PENDING, implode('; ', self::policy($nonce)));
        }

        return $response;
    }

    /** Nach allen Middlewares (Ereignis RequestHandled), weil eduksx/core seine Kopfzeilen zuletzt setzt. */
    public static function finalize(Response $response): void
    {
        $headers = $response->headers;
        $pending = $headers->get(self::PENDING);
        $headers->remove(self::PENDING);
        $core = (string) $headers->get('Content-Security-Policy');
        if ($pending === null) {
            return;
        }
        if ((bool) config('portal.csp_enforce', true)) {
            $headers->set('Content-Security-Policy', implode('; ', array_filter([$core, $pending])));
        } else {
            $headers->set('Content-Security-Policy-Report-Only', $pending.'; report-uri /csp-bericht');
        }
    }

    /** @return list<string> */
    public static function policy(string $nonce): array
    {
        return [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'",
            "style-src 'self' 'nonce-{$nonce}'",
            // React setzt Stile als Attribut (style="…"); das erlaubt keine Skripte
            "style-src-attr 'unsafe-inline'",
            "img-src 'self' data: blob:",
            "font-src 'self' data:",
            "connect-src 'self'",
            "worker-src 'self'",
            "manifest-src 'self'",
            "form-action 'self'",
        ];
    }
}
