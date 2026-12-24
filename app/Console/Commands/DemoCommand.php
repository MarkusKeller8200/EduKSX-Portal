<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Demodaten;
use Illuminate\Console\Command;

/** Erfundene Schule anlegen; nur im Demobetrieb und nur in eine leere Datenbank */
class DemoCommand extends Command
{
    protected $signature = 'portal:demo';

    protected $description = 'Erfundene Schule mit Beispielkonten anlegen (nur mit PORTAL_DEMO=true)';

    public function handle(Demodaten $demo): int
    {
        if (! config('portal.demo')) {
            $this->error('Nur im Demobetrieb (PORTAL_DEMO=true). In eine Instanz mit echten Daten gehören keine Beispielkonten.');

            return self::FAILURE;
        }
        if (User::query()->where('email', Demodaten::LOGINS[0]['email'])->exists()) {
            $this->info('Die Demodaten sind schon da.');

            return self::SUCCESS;
        }
        if (User::query()->exists()) {
            $this->error('In dieser Datenbank gibt es schon Konten. Demodaten kommen nur in eine leere Datenbank.');

            return self::FAILURE;
        }
        $demo->create();
        $this->info('Demodaten angelegt. Passwort aller Beispielkonten: '.Demodaten::PASSWORD);
        foreach (Demodaten::LOGINS as $login) {
            $this->line("  {$login['name']}: {$login['email']}");
        }

        return self::SUCCESS;
    }
}
