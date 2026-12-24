<?php

namespace App\Dienste;

use App\Models\PushSubscription;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Web Push (RFC 8030) mit Ausweis des Absenders (VAPID, RFC 8292), immer ohne Inhalt (E5): Der Push-Dienst erfährt nur, dass
 * ein Gerät eine Meldung erhält. Den Text zeigt der Service Worker. Schlüssel: PORTAL_PUSH_SCHLUESSEL oder eine Datei im
 * Volume, beim ersten Gebrauch erzeugt.
 */
final class Push
{
    private const MAX_FAILURES = 10;

    /** Nur diese Dienste; sonst liesse sich der Server auf beliebige Adressen schicken (SSRF). */
    public static function allowed(string $endpoint): bool
    {
        $url = parse_url($endpoint);
        if (! is_array($url) || ($url['scheme'] ?? '') !== 'https' || isset($url['user']) || isset($url['port']) || ! isset($url['host'])) {
            return false;
        }
        foreach ((array) config('portal.push.hosts') as $host) {
            if ($url['host'] === $host || (str_starts_with((string) $host, '.') && str_ends_with($url['host'], (string) $host))) {
                return true;
            }
        }

        return false;
    }

    /** @return int Geräte, die der Push-Dienst angenommen hat */
    public function send(User $user): int
    {
        $devices = $user->pushSubscriptions()->get()->filter(fn (PushSubscription $s): bool => self::allowed($s->endpoint_encrypted))->keyBy('id');
        if ($devices->isEmpty()) {
            return 0;
        }
        $responses = Http::pool(fn (Pool $pool): array => $devices->map(fn (PushSubscription $s) => $pool->as($s->id)
            ->timeout(8)->connectTimeout(4)->withoutRedirecting()
            ->withHeaders(['Authorization' => $this->authorization($s->endpoint_encrypted), 'TTL' => '86400', 'Urgency' => 'normal', 'Topic' => 'portal'])
            ->withBody('')->post($s->endpoint_encrypted))->all());

        $accepted = 0;
        foreach ($devices as $id => $device) {
            $response = $responses[$id] ?? null;
            $status = $response instanceof Response ? $response->status() : 0;
            if ($status >= 200 && $status < 300) {
                $device->forceFill(['last_success_at' => now(), 'failures' => 0])->save();
                $accepted++;
            } elseif (in_array($status, [404, 410], true) || $device->failures + 1 >= self::MAX_FAILURES) {
                $device->delete();   // abgemeldet oder dauerhaft nicht erreichbar
            } else {
                $device->forceFill(['failures' => $device->failures + 1])->save();
                Log::warning('portal.push.failed', ['status' => $status, 'service' => parse_url($device->endpoint_encrypted, PHP_URL_HOST)]);
            }
        }

        return $accepted;
    }

    /** Öffentlicher Schlüssel für den Browser (base64url, unkomprimierter Punkt) */
    public function publicKey(): string
    {
        $details = openssl_pkey_get_details(openssl_pkey_get_private($this->privateKey()) ?: throw new RuntimeException('Push-Schlüssel ist ungültig.'));
        if (! is_array($details) || ! isset($details['ec']['x'], $details['ec']['y'])) {
            throw new RuntimeException('Push-Schlüssel ist kein EC-Schlüssel.');
        }

        return self::base64url("\x04".str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT).str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT));
    }

    private function authorization(string $endpoint): string
    {
        $url = (array) parse_url($endpoint);
        $token = JWT::encode([
            'aud' => 'https://'.($url['host'] ?? ''), 'exp' => now()->addHours(12)->getTimestamp(), 'sub' => (string) config('portal.push.contact'),
        ], $this->privateKey(), 'ES256');

        return "vapid t={$token}, k={$this->publicKey()}";
    }

    private function privateKey(): string
    {
        $key = str_replace('\n', "\n", (string) config('portal.push.key'));
        if ($key !== '') {
            return $key;
        }
        $file = (string) config('portal.push.key_file');
        if (! is_file($file)) {
            Cache::lock('portal-push-schluessel', 10)->block(5, fn () => is_file($file) || self::generate($file));
        }

        return (string) file_get_contents($file);
    }

    private static function generate(string $file): bool
    {
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        if ($key === false || ! openssl_pkey_export($key, $pem)) {
            throw new RuntimeException('Push-Schlüssel lässt sich nicht erzeugen.');
        }
        $mask = umask(0077);
        $temporary = $file.'.neu';
        $ok = file_put_contents($temporary, $pem) !== false && rename($temporary, $file);
        umask($mask);

        return $ok ?: throw new RuntimeException('Push-Schlüssel lässt sich nicht speichern.');
    }

    private static function base64url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
