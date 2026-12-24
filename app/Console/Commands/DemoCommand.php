<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Demodaten;
use Illuminate\Console\Command;

/** Erfundene Schule anlegen; nur im Demobetrieb und nur in eine leere Datenbank */
class DemoCommand extends Command
{
    protected $signature = 'portal:demo {--sperren : ohne Demobetrieb die Beispielkonten sperren, sonst nichts tun} {--zugaenge : nur die Zugänge der Beispielkonten zeigen}';

    protected $description = 'Erfundene Schule mit Beispielkonten anlegen (nur mit PORTAL_DEMO=true)';

    public function handle(Demodaten $demo): int
    {
        $examples = User::query()->whereIn('email', Demodaten::emails());
        if ($this->option('sperren')) {
            if (! config('portal.demo')) {
                (clone $examples)->where('is_active', true)->get()->each(fn (User $u): bool => $u->update(['is_active' => false]));
            }

            return self::SUCCESS;
        }
        if (! config('portal.demo')) {
            $this->error('Nur im Demobetrieb (PORTAL_DEMO=true). In eine Instanz mit echten Daten gehören keine Beispielkonten.');

            return self::FAILURE;
        }
        if ($this->option('zugaenge')) {
            $this->logins();

            return self::SUCCESS;
        }
        if (User::query()->where('email', Demodaten::LOGINS[0]['email'])->exists()) {
            (clone $examples)->where('is_active', false)->get()->each(fn (User $u): bool => $u->update(['is_active' => true]));
            $demo->complete();
            $this->info('Die Demodaten sind schon da.');

            return self::SUCCESS;
        }
        if (User::query()->exists()) {
            $this->error('In dieser Datenbank gibt es schon Konten. Demodaten kommen nur in eine leere Datenbank.');

            return self::FAILURE;
        }
        $demo->create();
        $this->info('Demodaten angelegt.');
        $this->logins();

        return self::SUCCESS;
    }

    private function logins(): void
    {
        $this->line('Passwort aller Beispielkonten: '.Demodaten::PASSWORD);
        foreach (Demodaten::LOGINS as $login) {
            $this->line("  {$login['name']}: {$login['email']}");
        }
    }
}
