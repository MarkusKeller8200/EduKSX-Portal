<?php

namespace App\Dienste;

use App\Models\Notice;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Mitteilungen im Portal anlegen; der Versand folgt nach der Antwort, bei Ruhezeit später (Zustellung). */
final class Mitteilungen
{
    public function __construct(private readonly Zustellung $delivery) {}

    /** @param  iterable<User>  $users */
    public function create(iterable $users, string $kind, ?Student $student = null, ?string $target = null): void
    {
        $rows = [];
        foreach ($users as $user) {
            $rows[$user->id] = [
                'id' => (string) Str::uuid7(), 'user_id' => $user->id, 'student_id' => $student?->id, 'kind' => $kind, 'target_id' => $target,
                'created_at' => now()->format('Y-m-d H:i:s.u'),
            ];
        }
        if ($rows === []) {
            return;
        }
        foreach (array_chunk(array_values($rows), 200) as $chunk) {
            Notice::query()->insert($chunk);
        }
        // Erst nach dem Festschreiben, damit nie eine Meldung für etwas hinausgeht, das es nicht gibt
        DB::afterCommit(fn () => defer(fn () => $this->delivery->run(), 'portal-zustellung'));
    }

    /** Gesehen: alle Mitteilungen zu diesem Ziel, ohne dass die Person sie einzeln öffnet */
    public function seen(User $user, string $kind, ?string $studentId = null, ?string $target = null): void
    {
        Notice::query()->where('user_id', $user->id)->where('kind', $kind)->whereNull('read_at')
            ->when($studentId !== null, fn ($q) => $q->where('student_id', $studentId))
            ->when($target !== null, fn ($q) => $q->where('target_id', $target))
            ->update(['read_at' => now()]);
    }
}
