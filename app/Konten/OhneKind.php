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
 * Elternkonten ohne gültige Beziehung zu einem Kind an der Schule werden nach einer Frist gesperrt (F21); danach greift die
 * Löschfrist. Ein volljähriges Kind zählt auch ohne Freigabe, sonst könnte es sie später nicht mehr erteilen. Gezählt wird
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
        // Nie vor dem angekündigten Tag; später, wenn die Schule die Frist verlängert
        return $user->without_child_since === null || $user->locks_on === null ? null : $user->locks_on->max(self::deadline($user));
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
            if (Zugriff::hasChild($user)) {
                if ($user->without_child_since !== null) {
                    self::remember($user, null, null);
                }

                return null;
            }
            if ($user->without_child_since === null) {
                self::remember($user, today(), null);

                return 'neu';
            }
            if ($user->locks_on === null) {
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
        self::remember($user, $user->without_child_since, self::deadline($user)->max(today()->addDays(self::NOTICE_DAYS)));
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

    private static function remember(User $user, ?CarbonImmutable $since, ?CarbonImmutable $locks): void
    {
        $user->forceFill(['without_child_since' => $since, 'locks_on' => $locks])->save();
    }
}
