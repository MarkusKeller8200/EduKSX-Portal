<?php

namespace App\Console\Commands;

use App\Support\Sicherung;
use EduKSX\Core\Backup\BackupWriter;
use Illuminate\Console\Command;
use RuntimeException;

/** Verschlüsselte Sicherung von Datenbank und Dateien; täglich im Zeitplan und von scripts/portal-sichern.sh */
class SicherungCommand extends Command
{
    protected $signature = 'portal:sicherung {--ausloeser=manual : manual, pre_update oder scheduled}';

    protected $description = 'Datenbank und Dateien verschlüsselt sichern';

    public function handle(): int
    {
        $trigger = (string) $this->option('ausloeser');
        if (! in_array($trigger, BackupWriter::TRIGGERS, true)) {
            $this->error('Auslöser: '.implode(', ', BackupWriter::TRIGGERS).'.');

            return self::INVALID;
        }
        try {
            $backup = Sicherung::create($trigger);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Sicherung {$backup['id']} erstellt, mit {$backup['dateien']} Dateien.");

        return self::SUCCESS;
    }
}
