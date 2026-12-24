<?php

namespace App\Console\Commands;

use App\Models\User;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Einmalpasswort für das erste Konto der Administration. scripts/portal-aktualisieren.sh schreibt die Ausgabe in eine Datei
 * auf dem eigenen Rechner. Erste Zeile: «neu» (danach Adresse, Passwort, Ablauf), «offen» oder «keines».
 */
class EinmalpasswortCommand extends Command
{
    private const HOURS = 72;

    protected $signature = 'portal:einmalpasswort {--email= : Adresse des ersten Kontos} {--neu : ein noch offenes Einmalpasswort ersetzen}';

    protected $description = 'Erstes Konto der Administration mit Einmalpasswort anlegen';

    public function handle(): int
    {
        $user = User::query()->whereNotNull('one_time_password_until')->first();
        if ($user === null && User::query()->where('role', 'admin')->where('is_active', true)->exists()) {
            $this->line('keines');

            return self::SUCCESS;
        }
        if ($user !== null && ! $this->option('neu') && $user->one_time_password_until?->isFuture()) {
            $this->line('offen');

            return self::SUCCESS;
        }
        if ($user === null) {
            $data = ['email' => Str::lower(trim((string) $this->option('email'))), 'name' => 'Administration', 'role' => 'admin'];
            if (Validator::make($data, ['email' => ['required', 'email', 'max:190']])->fails()) {
                $this->error('Bitte mit --email eine gültige Adresse angeben.');

                return self::FAILURE;
            }
            $user = new User($data);
        }
        $password = implode('-', str_split(Str::password(20, symbols: false), 5));
        $until = now()->addHours(self::HOURS);
        $user->forceFill(['password' => $password, 'one_time_password_until' => $until])->save();
        SecurityLog::record('account.created', details: ['account' => $user->id, 'role' => $user->role, 'via' => 'one_time_password']);
        foreach (['neu', $user->email, $password, $until->setTimezone('Europe/Zurich')->format('d.m.Y H:i')] as $line) {
            $this->line($line);
        }

        return self::SUCCESS;
    }
}
