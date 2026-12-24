<?php

namespace App\Support;

use App\Dienste\Anhaenge;
use App\Models\Document;
use App\Models\User;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Data\DataChanges;
use EduKSX\Core\Erasure\ErasureRegister;
use EduKSX\Core\Security\SecurityLog;
use EduKSX\Core\Settings\Settings;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Löschfristen (docs/DATENSCHUTZ.md Abschnitt 2). Gelöscht wird erst, wenn die Administration es einschaltet; bis
 * dahin zeigt derselbe Lauf nur, was er löschen würde. Sicherheits- und Mail-Protokoll räumt der Core selbst auf.
 */
final class Loeschfristen
{
    public const SETTING = 'loeschfristen.aktiv';

    public function __construct(private readonly Settings $settings) {}

    public function active(): bool
    {
        return $this->settings->enabled(self::SETTING);
    }

    /** @return array<string, mixed> heutiger Schalter und heutige Fristen, soweit in der Anwendung eingestellt */
    public static function current(): array
    {
        $settings = app(Settings::class);
        $keys = array_filter(array_keys($settings->definitions()), fn (string $key): bool => str_starts_with($key, 'loeschfristen.') && $settings->locked($key) === null);

        return array_combine($keys, array_map($settings->get(...), $keys));
    }

    /** @return list<array{was: string, frist: string, anzahl: int}> */
    public function run(bool $dry): array
    {
        $value = fn (string $key): int => $this->settings->int("loeschfristen.{$key}");
        $accounts = $value('konten_monate');
        $school = $value('schuldaten_monate');
        $signatures = $value('unterschriften_monate');
        $notices = $value('mitteilungen_tage');
        $history = $value('verlauf_monate');
        $day = fn (int $months): string => now()->subMonths($months)->toDateString();
        // Schuldaten laufen ab dem Ende des Schuljahrs
        $year = Schuljahr::bounds(Schuljahr::of(now()->subMonths($school)))[0]->toDateString();
        $delete = fn (string $what, string $period, Builder $query): array => ['was' => $what, 'frist' => $period, 'anzahl' => $dry ? $query->count() : $query->delete()];

        return [
            ['was' => 'Gesperrte Konten', 'frist' => "{$accounts} Monate nach der Sperre", 'anzahl' => $this->accounts($accounts, $dry)],
            ['was' => 'Ausgetretene Lernende mit allen Einträgen', 'frist' => "{$accounts} Monate nach dem Austritt", 'anzahl' => $this->students($accounts, $dry)],
            $delete('Beendete Beziehungen', "{$accounts} Monate nach dem Ende", DB::table('guardianships')->where('ends_on', '<', $day($accounts))),
            $delete('Absenzen', "{$school} Monate nach Ende des Schuljahrs", DB::table('absences')->where('ends_on', '<', $year)),
            $delete('Noten und Prüfungsresultate', "{$school} Monate nach Ende des Schuljahrs", DB::table('assessments')->where('assessed_on', '<', $year)),
            $delete('Journaleinträge', "{$school} Monate nach Ende des Schuljahrs", DB::table('journal_entries')->where('occurred_on', '<', $year)),
            $delete('Aufgaben', "{$school} Monate nach Ende des Schuljahrs", DB::table('assignments')->where('due_on', '<', $year)),
            $delete('Unterhaltungen', "{$school} Monate nach der letzten Nachricht", DB::table('conversations')->where('last_message_at', '<', now()->subMonths($school))),
            ['was' => 'Anhänge gelöschter Nachrichten', 'frist' => 'mit der Unterhaltung', 'anzahl' => Anhaenge::sweep($dry)],
            ['was' => 'Dokumente mit Unterschriften', 'frist' => "{$signatures} Monate nach Abschluss, offene nach dem Versand", 'anzahl' => $this->documents($signatures, $dry)],
            $delete('Mitteilungen', "{$notices} Tage", DB::table('notices')->where('created_at', '<', now()->subDays($notices))),
            $delete('Verfallene Einladungen zu Konten', '30 Tage', DB::table('invitation_tokens')->where('created_at', '<', now()->subDays(30))),
            $delete('Verfallene Links für neue Passwörter', '1 Tag', DB::table('password_reset_tokens')->where('created_at', '<', now()->subDay())),
            $delete('Verlauf der Änderungen', "{$history} Monate", DB::table('data_changes')->where('occurred_at', '<', now()->subMonths($history))),
            $delete('Verlauf der Dienstkonten', "{$history} Monate", DB::table('service_account_audit')->where('created_at', '<', now()->subMonths($history))),
            $delete('Fehlgeschlagene Aufträge', '30 Tage', DB::table('failed_jobs')->where('failed_at', '<', now()->subDays(30))),
        ];
    }

    /** Dokumente nach der Frist und solche ohne Anfrage (ausgetretene Lernende), samt Datei */
    private function documents(int $months, bool $dry): int
    {
        $documents = Document::query()->where('created_at', '<', now()->subMonths($months))->whereDoesntHave('requests', fn ($q) => $q->where('closed_at', '>=', now()->subMonths($months)))->orWhereDoesntHave('requests')->get();
        foreach ($dry ? [] : $documents as $document) {
            $document->delete();
            Storage::disk('local')->delete($document->storage_path);
        }

        return $documents->count();
    }

    private function students(int $months, bool $dry): int
    {
        $ids = DB::table('students')->where('is_active', false)->where('updated_at', '<', now()->subMonths($months))->pluck('id');
        foreach ($dry ? [] : $ids as $id) {
            DB::transaction(function () use ($id): void {
                if (ErasureRegister::enabled()) {
                    ErasureRegister::record('student', $id, 'retention');
                }
                DB::table('students')->where('id', $id)->delete();
            });
        }

        return $ids->count();
    }

    /** Konten, die lange gesperrt sind. Im Verlauf steht danach «gelöschtes Konto». */
    private function accounts(int $months, bool $dry): int
    {
        $users = User::query()->where('is_active', false)->where('updated_at', '<', now()->subMonths($months))->get();
        foreach ($dry ? [] : $users as $user) {
            DB::transaction(function () use ($user): void {
                if (ErasureRegister::enabled()) {
                    ErasureRegister::record('account', $user->id, 'retention');
                }
                Passkeys::forgetAccount($user->id);
                DB::table('sessions')->where('user_id', $user->id)->delete();
                DB::table('invitation_tokens')->where('email', $user->email)->delete();
                DB::table('password_reset_tokens')->where('email', $user->email)->delete();
                $user->delete();
                DataChanges::forget($user->id);
                SecurityLog::record('account.deleted', details: ['account' => $user->id, 'reason' => 'retention']);
            });
        }

        return $users->count();
    }
}
