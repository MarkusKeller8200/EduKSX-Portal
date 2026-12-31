<?php

namespace App\Dienste;

use Carbon\CarbonImmutable;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Virenprüfung mit ClamAV im eigenen Container (F13, docker/compose.yaml «viren»). Der Inhalt geht über das interne Netz an
 * clamd und nirgends sonst hin. Ohne Antwort gilt eine Datei als nicht geprüft und wird abgewiesen.
 */
class Virenpruefung
{
    private const CHUNK = 65536;

    /** So alt dürfen die Definitionen sein, bevor «Betrieb» warnt */
    private const MAX_AGE_DAYS = 3;

    /** @param  list<string>  $contents */
    public function assertClean(array $contents, string $field): void
    {
        foreach ($contents as $content) {
            try {
                $found = $this->scan($content);
            } catch (Throwable $e) {
                report($e);

                throw ValidationException::withMessages([$field => 'Die Virenprüfung ist gerade nicht erreichbar. Die Datei wurde darum nicht gespeichert. Bitte in einigen Minuten nochmals versuchen.']);
            }
            if ($found !== null) {
                SecurityLog::record('file.infected', details: ['signature' => $found]);

                throw ValidationException::withMessages([$field => 'In einer Datei wurde ein Virus gefunden. Sie wurde nicht gespeichert und nicht verschickt. Bitte prüfen Sie Ihr Gerät.']);
            }
        }
    }

    /** @return string|null Name des Fundes, null ohne Fund */
    public function scan(string $content): ?string
    {
        $answer = $this->ask('INSTREAM', $content);
        if ($answer === 'stream: OK') {
            return null;
        }
        if (preg_match('/^stream: (.+) FOUND$/', $answer, $m) === 1) {
            return $m[1];
        }

        throw new RuntimeException("Virenprüfung: unerwartete Antwort «{$answer}»");
    }

    /** @return array{name: string, status: 'ok'|'warning'|'error', hint: string|null} Stand für die Seite «Betrieb» */
    public function health(): array
    {
        try {
            // «ClamAV 1.5.5/28210/Sun Dec 13 06:26:32 2026», Zeit in UTC
            $parts = explode('/', $this->ask('VERSION'), 3);
            $date = CarbonImmutable::createFromFormat('D M j H:i:s Y', (string) preg_replace('/\s+/', ' ', $parts[2] ?? ''), 'UTC');
            if ($date === null) {
                throw new RuntimeException('Virenprüfung: ohne Definitionen');
            }
        } catch (Throwable) {
            return ['name' => 'Virenprüfung nicht erreichbar', 'status' => 'error', 'hint' => 'Dateien werden abgewiesen, bis der Container «eduksx-portal-viren» wieder antwortet. Nach einem Start dauert das etwa eine Minute.'];
        }
        $old = $date->lt(now()->subDays(self::MAX_AGE_DAYS));

        return [
            'name' => 'Virendefinitionen vom '.$date->timezone('Europe/Zurich')->format('d.m.Y, H.i').' Uhr', 'status' => $old ? 'warning' : 'ok',
            'hint' => $old ? 'Älter als drei Tage. Der Container «eduksx-portal-viren» braucht Zugang zu database.clamav.net.' : "{$parts[0]}, Definitionen {$parts[1]}",
        ];
    }

    private function ask(string $command, ?string $content = null): string
    {
        $host = (string) config('portal.viren.host');
        if ($host === '') {
            throw new RuntimeException('Virenprüfung: PORTAL_VIREN_HOST fehlt');
        }
        $socket = @stream_socket_client("tcp://{$host}:".(int) config('portal.viren.port'), $code, $error, 3);
        if ($socket === false) {
            throw new RuntimeException("Virenprüfung nicht erreichbar: {$error}");
        }
        try {
            stream_set_timeout($socket, (int) config('portal.viren.timeout'));
            self::write($socket, "z{$command}\0");
            if ($content !== null) {
                for ($at = 0; $at < strlen($content); $at += self::CHUNK) {
                    $part = substr($content, $at, self::CHUNK);
                    self::write($socket, pack('N', strlen($part)).$part);
                }
                self::write($socket, pack('N', 0));
            }
            $answer = stream_get_line($socket, 4096, "\0");
        } finally {
            fclose($socket);
        }

        return $answer === false || $answer === '' ? throw new RuntimeException('Virenprüfung: keine Antwort') : $answer;
    }

    /** @param  resource  $socket */
    private static function write($socket, string $data): void
    {
        for ($sent = 0; $sent < strlen($data); $sent += $n) {
            $n = @fwrite($socket, substr($data, $sent));
            if ($n === false || $n === 0) {
                throw new RuntimeException('Virenprüfung: Verbindung abgebrochen');
            }
        }
    }
}
