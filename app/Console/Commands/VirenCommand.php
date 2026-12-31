<?php

namespace App\Console\Commands;

use App\Dienste\Virenpruefung;
use Illuminate\Console\Command;
use Throwable;

/** Virenprüfung testen: eine harmlose Datei und die EICAR-Testdatei, kein echter Virus. */
class VirenCommand extends Command
{
    protected $signature = 'portal:viren';

    protected $description = 'Virenprüfung testen (EICAR-Testdatei in einem PDF) und Stand der Definitionen zeigen';

    public function handle(Virenpruefung $scanner): int
    {
        $health = $scanner->health();
        $this->line($health['name'].($health['hint'] === null ? '' : " ({$health['hint']})"));
        try {
            $works = $scanner->scan(self::pdf('Testdatei ohne Virus')) === null && $scanner->scan(self::pdf(self::eicar())) !== null;
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $works ? $this->info('Die Prüfung erkennt die Testdatei.') : $this->error('Die Prüfung erkennt die Testdatei nicht.');

        return $works ? self::SUCCESS : self::FAILURE;
    }

    /** Aus zwei Teilen, damit kein Virenschutz diese Quelldatei meldet (https://www.eicar.org) */
    public static function eicar(): string
    {
        return 'X5O!P%@AP[4\PZX54(P^)7CC)7}$'.'EICAR-STANDARD-ANTIVIRUS-TEST-FILE!$H+H*';
    }

    /** PDF mit einer eingebetteten Datei */
    public static function pdf(string $attachment): string
    {
        return "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Names << /EmbeddedFiles << /Names [(a.txt) 2 0 R] >> >> >>\nendobj\n2 0 obj\n<< /Type /Filespec /F (a.txt) /EF << /F 3 0 R >> >>\nendobj\n"
            .'3 0 obj'."\n<< /Type /EmbeddedFile /Length ".strlen($attachment)." >>\nstream\n{$attachment}\nendstream\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";
    }
}
