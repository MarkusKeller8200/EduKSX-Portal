<?php

namespace App\Konten;

use App\Models\User;
use App\Notifications\KontoWirdGesperrt;
use App\Zugriff\Zugriff;
use Carbon\CarbonImmutable;
use EduKSX\Core\Mail\MailConnections;
use EduKSX\Core\Security\SecurityLog;
use EduKSX\Core\Settings\Settings;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Elternkonten, die kein Kind mehr sehen, werden nach einer Frist gesperrt (F21); danach greift die Löschfrist. Gezählt wird
 * ab dem Tag, an dem der tägliche Lauf es zum ersten Mal feststellt, nie rückwirkend. Zwischen Ankündigung und Sperre
 * liegen immer mindestens 14 Tage, auch wenn der Lauf einmal ausfällt.
 */
final class OhneKind
{
    public const SETTING = 'konten.ohne_kind_monate';

    public const NOTICE_DAYS = 14;

    /** @return array{neu: int, angekuendigt: int, gesperrt: int} */
    public function run(): array
    {
        $count = ['neu' => 0, 'angekuendigt' => 0, 'gesperrt' => 0];
        foreach (User::query()->where('role', 'guardian')->where('is_active', true)->orderBy('id')->pluck('id') as $id) {
            $step = $this->check((string) $id);
            if ($step !== null) {
                $count[$step]++;
            }
        }

        return $count;
    }

    /** Tag der Sperre, sobald sie angekündigt ist */
    public static function lockDay(User $user): ?CarbonImmutable
    {
        if ($user->without_child_since === null || $user->lock_announced_on === null) {
            return null;
        }

        return self::deadline($user)->max(CarbonImmutable::parse($user->lock_announced_on)->addDays(self::NOTICE_DAYS));
    }

    private static function deadline(User $user): CarbonImmutable
    {
        return CarbonImmutable::parse($user->without_child_since)->addMonths(app(Settings::class)->int(self::SETTING));
    }

    /** @return 'neu'|'angekuendigt'|'gesperrt'|null */
    private function check(string $id): ?string
    {
        return DB::transaction(function () use ($id): ?string {
            $user = User::query()->whereKey($id)->where('is_active', true)->lockForUpdate()->first();
            if ($user === null) {
                return null;
            }
            if (Zugriff::students($user)->exists()) {
                if ($user->without_child_since !== null) {
                    self::remember($user, null, null);
                }

                return null;
            }
            if ($user->without_child_since === null) {
                self::remember($user, today(), null);

                return 'neu';
            }
            if ($user->lock_announced_on === null) {
                return today()->addDays(self::NOTICE_DAYS)->gte(self::deadline($user)) && $this->announce($user) ? 'angekuendigt' : null;
            }
            if (self::lockDay($user)?->gt(today()) !== false) {
                return null;
            }
            $user->update(['is_active' => false]);
            Einladung::endSessions($user);
            SecurityLog::record('account.deactivated', details: ['account' => $user->id, 'role' => $user->role, 'reason' => 'without_child']);

            return 'gesperrt';
        });
    }

    /** Scheitert der Versand, versucht es der nächste Lauf nochmals, und die Sperre rückt nach hinten. */
    private function announce(User $user): bool
    {
        self::remember($user, $user->without_child_since, today());
        if (! MailConnections::configured()) {
            return true;   // Der Hinweis steht auf der Startseite und bei den Konten
        }
        try {
            $user->notify(new KontoWirdGesperrt(self::lockDay($user) ?? today()));

            return true;
        } catch (Throwable $e) {
            report($e);
            self::remember($user, $user->without_child_since, null);

            return false;
        }
    }

    private static function remember(User $user, ?CarbonImmutable $since, ?CarbonImmutable $announced): void
    {
        $user->forceFill(['without_child_since' => $since, 'lock_announced_on' => $announced])->save();
    }
}
