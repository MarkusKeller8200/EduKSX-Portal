<?php

namespace App\Providers;

use App\Database\PostgresSchema;
use App\Http\Middleware\ContentSecurityPolicy;
use App\Models\User;
use App\Support\Datenkatalog;
use Carbon\CarbonImmutable;
use EduKSX\Core\Auth\PasswordRules;
use EduKSX\Core\Erasure\ErasureRegister;
use EduKSX\Core\Http\SearchIndex;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Connection;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Date::use(CarbonImmutable::class);
        DB::prohibitDestructiveCommands($this->app->isProduction());
        if ($this->app->isProduction()) {
            // Host und Schema nie aus der Anfrage
            URL::forceRootUrl((string) config('app.url'));
            URL::forceScheme(str_starts_with((string) config('app.url'), 'https://') ? 'https' : 'http');
        }
        Password::defaults(fn (): Password => PasswordRules::rule());

        // Schema «portal» anlegen, falls es fehlt (DB-Standard E2); auch für schon offene Verbindungen
        Event::listen(fn (ConnectionEstablished $event) => PostgresSchema::ensureFor($event->connection));
        foreach (DB::getConnections() as $connection) {
            // erst mit der ersten Abfrage: Sonst entstünde hier eine Verbindung, auch beim Bau des Images ohne Datenbank
            $connection->beforeExecuting(fn (string $sql, array $bindings, Connection $db) => PostgresSchema::ensureFor($db));
        }

        // Kopfzeile erst nach den Kopfzeilen von eduksx/core vervollständigen
        Event::listen(fn (RequestHandled $event) => ContentSecurityPolicy::finalize($event->response));
        SearchIndex::when(fn (): bool => (bool) config('portal.search_engines'));

        Datenkatalog::register();
        // Gelöschte Personen bleiben gelöscht, auch wenn eine ältere Sicherung zurückkommt
        ErasureRegister::targets('account', ['users.id', 'auth_passkeys.account_id']);
        ErasureRegister::targets('student', ['students.id']);

        // Rechte je Rolle; welches Kind eine Person sieht, prüft App\Zugriff\Zugriff
        Gate::define('class_records.edit', fn (User $user): bool => $user->isTeacher() && $user->meetsFactorPolicy());
        Gate::define('leave_requests.decide', fn (User $user): bool => $user->isPrincipal() && $user->meetsFactorPolicy());
        Gate::define('administration.access', fn (User $user): bool => $user->isAdmin() && $user->meetsFactorPolicy());

        ResetPassword::toMailUsing(fn (User $user, string $token): MailMessage => (new MailMessage)->subject(__('EduKSX-Portal: Passwort zurücksetzen'))->greeting(__('Guten Tag'))
            ->line(__('Für dieses Konto wurde ein neues Passwort verlangt. Der Link gilt 60 Minuten.'))
            ->action(__('Neues Passwort setzen'), route('passwort.setzen', ['token' => $token, 'email' => $user->email]))
            ->line(__('Haben Sie das nicht verlangt, ist nichts zu tun.'))->salutation('EduKSX-Portal'));

        $ip = fn (Request $request): string => hash('xxh128', (string) config('app.key').$request->ip());
        $person = fn (Request $request): string => hash('xxh128', (string) config('app.key').($request->user()?->getAuthIdentifier() ?? $request->session()->getId()));
        RateLimiter::for('anmeldung', fn (Request $request) => Limit::perMinute(10)->by('anmeldung:'.$ip($request)));
        RateLimiter::for('csp-bericht', fn (Request $request) => Limit::perMinute(30)->by('csp:'.$ip($request)));
        // Eine Schule teilt sich oft eine Adresse: Grenzen für Angemeldete gelten je Konto
        RateLimiter::for('schreiben', fn (Request $request) => Limit::perMinute(40)->by('schreiben:'.$person($request)));
        // verlangt das Passwort: wenige Versuche
        RateLimiter::for('freigaben', fn (Request $request) => Limit::perMinute(6)->by('freigaben:'.$person($request)));
        RateLimiter::for('nachrichten', fn (Request $request) => [Limit::perMinute(12)->by('nachrichten:'.$person($request)), Limit::perDay(300)->by('nachrichten-tag:'.$person($request))]);
        RateLimiter::for('testmeldung', fn (Request $request) => Limit::perMinute(3)->by('testmeldung:'.$person($request)));
    }
}
