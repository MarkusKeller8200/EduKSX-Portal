<?php

namespace App\Console\Commands;

use App\Support\Sicherung;
use Illuminate\Console\Command;
use RuntimeException;

/** Sicherung prüfen oder zurückspielen. Der private Schlüssel kommt über die Standardeingabe, nie als Argument oder Datei. */
class WiederherstellenCommand extends Command
{
    protected $signature = 'portal:wiederherstellen {id : Kennung der Sicherung} {--probelauf : nur prüfen, nichts ändern} {--umzug : in ein leeres Portal auf einem neuen Rechner}';

    protected $description = 'Sicherung von Datenbank und Dateien prüfen oder zurückspielen';

    public function handle(): int
    {
        $keypair = trim((string) fgets(STDIN));
        try {
            $result = Sicherung::restore((string) $this->argument('id'), $keypair, (bool) $this->option('probelauf'), (bool) $this->option('umzug'));
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info(($this->option('probelauf') ? 'Die Sicherung ist lesbar und vollständig' : 'Die Sicherung ist zurückgespielt').": {$result['zeilen']} Zeilen, {$result['dateien']} Dateien.");
        if ($result['entzogen'] > 0) {
            $this->line("Seither entzogene Rechte bleiben entzogen: {$result['entzogen']} Einträge angepasst.");
        }
        if ($result['klassenwechsel'] > 0) {
            $this->warn("{$result['klassenwechsel']} Lernende haben seither die Klasse gewechselt und sind wieder in der alten. Bitte vor dem Weiterarbeiten prüfen.");
        }
        if ($this->option('umzug')) {
            $this->warn('Rechte, die nach dieser Sicherung entzogen wurden, gelten wieder. Bitte Konten und Beziehungen prüfen, bevor das Portal wieder erreichbar ist.');
        }
        if ($result['vorher'] !== null) {
            $this->line("Der Stand davor liegt in der Sicherung {$result['vorher']}.");
        }

        return self::SUCCESS;
    }
}
