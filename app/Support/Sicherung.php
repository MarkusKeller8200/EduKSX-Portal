<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Closure;
use EduKSX\Core\Backup\BackupCipher;
use EduKSX\Core\Backup\BackupEntry;
use EduKSX\Core\Backup\BackupRefused;
use EduKSX\Core\Backup\BackupRestore;
use EduKSX\Core\Backup\BackupStore;
use EduKSX\Core\Backup\BackupWriter;
use EduKSX\Core\Data\Actor;
use EduKSX\Core\Settings\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Sicherung nach eduksx/core, ergänzt um die Dateien (docs/KONZEPT-PORTAL.md §8.1). Jede Datei ist unveränderlich und wird darum
 * genau einmal mit demselben öffentlichen Schlüssel versiegelt; je Sicherung hält eine Liste fest, welche dazugehören.
 */
final class Sicherung
{
    /** Ordner in der Ablage und Tabelle mit Spalte `storage_path`, die auf ihre Dateien zeigt */
    private const FILES = ['dokumente' => 'documents', 'anhaenge' => 'message_attachments'];

    private const FOLDER = '/dateien';

    private const LIST = '.dateien.json';

    /** @return array{id: string, dateien: int} */
    public static function create(string $trigger): array
    {
        $id = (string) BackupWriter::create($trigger, Actor::console())['id'];
        try {
            $names = self::seal();
            self::saveList($id, $names);
        } catch (Throwable $e) {
            // Ohne ihre Dateien ist sie unvollständig und darf nicht als letzte Sicherung gelten
            BackupStore::delete($id, 'incomplete', Actor::console());

            throw $e;
        }
        self::prune();

        return ['id' => $id, 'dateien' => count($names)];
    }

    /** @return array{zeilen: int, dateien: int, vorher: string|null, entzogen: int, klassenwechsel: int} */
    public static function restore(string $id, string $keypair, bool $dry, bool $move): array
    {
        $names = self::list($id) ?? throw new RuntimeException('Zur Sicherung fehlt die Liste der Dateien.');
        $keyId = self::keyId($id);
        // Vor dem Ersetzen: Jede Datei muss sich öffnen lassen, und der heutige Stand der Dateien ist versiegelt
        foreach ($names as $name) {
            self::unseal($name, $keyId, $keypair, function (): void {});
        }
        $today = $dry || $move ? [] : self::seal();
        // Entzogene Rechte und Gelöschtes dürfen nicht zurückkommen: Beides läuft nach, bevor wieder jemand zugreift
        $withdrawals = $move ? null : Entzuege::today();
        $periods = $move ? [] : Loeschfristen::current();
        $applied = ['entzogen' => 0, 'klassenwechsel' => 0];
        BackupRestore::after('entzuege', function (CarbonImmutable $since) use ($withdrawals, &$applied): void {
            $applied = $withdrawals?->apply($since) ?? $applied;
        });
        BackupRestore::after('loeschfristen', function () use ($periods): void {
            $settings = app(Settings::class);
            $settings->flush();
            $settings->set($periods);
            $retention = app(Loeschfristen::class);
            if ($retention->active()) {
                $retention->run(false);
            }
        });
        BackupRestore::after('dateien', fn () => self::restoreFiles($names, $keyId, $keypair));
        try {
            $result = BackupRestore::run($id, $keypair, $dry, Actor::console(), null, $move);
        } finally {
            foreach (['entzuege', 'loeschfristen', 'dateien'] as $step) {
                BackupRestore::after($step, null);
            }
            // Auch wenn ein Schritt scheiterte: Gerade dann muss sich der Stand davor zurückspielen lassen
            self::listPreBackups($today);
        }

        return ['zeilen' => array_sum(array_intersect_key($result['tables'], array_flip($result['restored']))), 'dateien' => count($names), 'vorher' => $result['pre_backup'], ...$applied];
    }

    /** @return list<string> alle Dateien, versiegelt */
    private static function seal(): array
    {
        $names = [];
        foreach (array_keys(self::FILES) as $folder) {
            array_push($names, ...Storage::disk('local')->files($folder));
        }
        $keyId = BackupCipher::keyId(BackupCipher::configuredKey());
        foreach ($names as $name) {
            $target = self::sealed($name, $keyId);
            if (is_file($target)) {
                continue;
            }
            BackupStore::ensureDirectory(dirname($target));
            $in = Storage::disk('local')->readStream($name);
            $out = fopen($target.BackupStore::PARTIAL, 'wb');
            if (! is_resource($in) || $out === false) {
                throw new RuntimeException('Eine Datei liess sich nicht sichern.');
            }
            $cipher = BackupCipher::begin($out);
            while (! feof($in)) {
                $cipher->push((string) fread($in, BackupCipher::CHUNK));
            }
            $cipher->finish();
            fclose($in);
            if (! fclose($out) || ! rename($target.BackupStore::PARTIAL, $target)) {
                throw new RuntimeException('Eine Datei liess sich nicht sichern.');
            }
            chmod($target, 0600);
        }

        return $names;
    }

    /** @param  Closure(string): void  $sink */
    private static function unseal(string $name, string $keyId, string $keypair, Closure $sink): void
    {
        $in = @fopen(self::sealed($name, $keyId), 'rb');
        if ($in === false) {
            throw new RuntimeException("Zur Sicherung fehlt die Datei {$name}.");
        }
        try {
            BackupCipher::decrypt($in, $keypair, $sink);
        } finally {
            fclose($in);
        }
    }

    /**
     * Dateien passend zur Datenbank: Fehlende kommen zurück, solche ohne Eintrag verschwinden.
     *
     * @param  list<string>  $names
     */
    private static function restoreFiles(array $names, string $keyId, string $keypair): void
    {
        $disk = Storage::disk('local');
        foreach (self::FILES as $folder => $table) {
            $needed = DB::table($table)->pluck('storage_path')->flip();
            foreach ($disk->files($folder) as $name) {
                if (! $needed->has($name)) {
                    $disk->delete($name);
                }
            }
            foreach ($names as $name) {
                if (! $needed->has($name) || $disk->exists($name)) {
                    continue;
                }
                $content = '';
                self::unseal($name, $keyId, $keypair, function (string $part) use (&$content): void {
                    $content .= $part;
                });
                $disk->put($name, $content);
            }
        }
    }

    /** Listen und versiegelte Dateien, die zu keiner vorhandenen Sicherung mehr gehören */
    private static function prune(): void
    {
        $needed = [];
        foreach (glob(BackupStore::directory().'/*'.self::LIST) ?: [] as $file) {
            $id = basename($file, self::LIST);
            if ((BackupStore::manifest($id)['state'] ?? null) !== BackupEntry::PRESENT || BackupStore::file($id) === null) {
                @unlink($file);

                continue;
            }
            $needed += array_flip(array_map(fn (string $name): string => self::sealed($name, self::keyId($id)), self::list($id) ?? []));
        }
        foreach (glob(BackupStore::directory().self::FOLDER.'/*') ?: [] as $file) {
            if (! isset($needed[$file])) {
                @unlink($file);
            }
        }
    }

    /** Mit der Kennung des Schlüssels: Nach einem Wechsel versiegelt die nächste Sicherung alles neu */
    private static function sealed(string $name, string $keyId): string
    {
        return BackupStore::directory().self::FOLDER."/{$keyId}_".str_replace('/', '_', $name);
    }

    private static function keyId(string $id): string
    {
        return (string) (BackupStore::manifest($id)['key_id'] ?? '');
    }

    /** @param  list<string>  $names */
    private static function listPreBackups(array $names): void
    {
        foreach (glob(BackupStore::directory().'/*'.BackupStore::MANIFEST) ?: [] as $file) {
            $id = basename($file, BackupStore::MANIFEST);
            $manifest = BackupStore::manifest($id);
            if (($manifest['trigger'] ?? null) === 'pre_restore' && $manifest['state'] === BackupEntry::PRESENT && ! is_file(BackupStore::directory()."/{$id}".self::LIST)) {
                self::saveList($id, $names);
            }
        }
    }

    /** @param  list<string>  $names */
    private static function saveList(string $id, array $names): void
    {
        $file = BackupStore::directory()."/{$id}".self::LIST;
        if (file_put_contents($file, json_encode($names, JSON_THROW_ON_ERROR)) === false) {
            throw new RuntimeException('Die Liste der Dateien liess sich nicht schreiben.');
        }
        chmod($file, 0600);
    }

    /** @return list<string>|null */
    private static function list(string $id): ?array
    {
        if (BackupStore::manifest($id) === null) {
            throw new BackupRefused('Sicherung nicht gefunden.', 'missing');
        }
        try {
            $names = json_decode((string) file_get_contents(BackupStore::directory()."/{$id}".self::LIST), true, 4, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return null;
        }

        // Nur eigene Namen: Die Liste liegt ausserhalb des Portals und könnte verändert sein
        return is_array($names) ? array_values(array_filter($names, fn (mixed $n): bool => is_string($n) && preg_match('#^('.implode('|', array_keys(self::FILES)).')/[A-Za-z0-9-]+\.[a-z]{3,4}$#', $n) === 1)) : null;
    }
}
