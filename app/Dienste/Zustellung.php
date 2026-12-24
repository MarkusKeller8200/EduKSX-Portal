<?php

namespace App\Dienste;

use App\Models\Notice;
use App\Models\User;
use App\Notifications\NeueMitteilung;
use Carbon\CarbonInterface;
use EduKSX\Core\Mail\MailConnections;
use EduKSX\Core\Settings\Settings;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Offene Mitteilungen zustellen: Push an alle Geräte der Person, sonst eine E-Mail. Je Lauf und Person höchstens eine
 * Meldung, immer ohne Inhalt. Läuft nach der Antwort und jede Minute im Zeitplan (Ruhezeit, Ausfälle).
 */
final class Zustellung
{
    public function __construct(private readonly Push $push, private readonly Settings $settings) {}

    public function run(): int
    {
        $sent = 0;
        $waiting = Notice::query()->whereNull('sent_at')->where('created_at', '>', now()->subDays(2))->distinct()->pluck('user_id');
        foreach (User::query()->whereIn('id', $waiting)->get() as $user) {
            if ($user->is_active && self::isQuiet($user, now())) {
                continue;
            }
            // Beanspruchen vor dem Versand: Zwei gleichzeitige Läufe melden nicht doppelt
            $claimed = DB::table('notices')->where('user_id', $user->id)->whereNull('sent_at')->update(['sent_at' => now()]);
            if ($claimed > 0 && $user->is_active && $this->deliver($user)) {
                $sent++;
            }
        }

        return $sent;
    }

    /** Ruhezeit, auch über Mitternacht (z. B. 20:00 bis 07:00) */
    public static function isQuiet(User $user, CarbonInterface $now): bool
    {
        [$from, $until, $time] = [$user->quiet_from, $user->quiet_until, $now->format('H:i')];
        if ($from === null || $until === null || $from === $until) {
            return false;
        }

        return $from < $until ? $time >= $from && $time < $until : $time >= $from || $time < $until;
    }

    private function deliver(User $user): bool
    {
        if ($user->notify_push && $this->settings->enabled('push.aktiv') && $this->push->send($user) > 0) {
            return true;
        }
        if (! $user->notify_mail || ! MailConnections::configured()) {
            return false;
        }
        try {
            $user->notify(new NeueMitteilung);

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
