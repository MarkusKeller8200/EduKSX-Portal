<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Seit einer Sicherung entzogene Rechte (docs/KONZEPT-PORTAL.md §8.1). Beim Zurückspielen lebten sonst gesperrte Konten und
 * entfernte Beziehungen wieder auf, und ein Elternteil sähe wieder, was es nicht mehr sehen darf.
 */
final class Entzuege
{
    /**
     * @param  Collection<string, stdClass>  $users
     * @param  Collection<string, stdClass>  $relations  Schlüssel «kind:konto»
     * @param  Collection<string, stdClass>  $students
     * @param  array<string, list<string>>  $teachers  je Klasse
     */
    private function __construct(private readonly Collection $users, private readonly Collection $relations, private readonly Collection $students, private readonly array $teachers) {}

    /** Stand vor dem Ersetzen der Tabellen */
    public static function today(): self
    {
        return new self(
            DB::table('users')->get(['id', 'role', 'is_active'])->keyBy('id'),
            self::relations(),
            DB::table('students')->get(['id', 'is_active', 'school_class_id'])->keyBy('id'),
            self::teachers(),
        );
    }

    /**
     * Danach nur einschränken, nie erweitern. Was heute einfach fehlt, kann gerade der Grund für das Zurückspielen sein;
     * als entfernt gilt eine Beziehung darum nur mit Eintrag im Sicherheitsprotokoll, das nie aus der Sicherung kommt.
     *
     * @return array{entzogen: int, klassenwechsel: int}
     */
    public function apply(CarbonImmutable $since): array
    {
        return DB::transaction(function () use ($since): array {
            $count = 0;
            foreach (DB::table('users')->get(['id', 'role', 'is_active']) as $user) {
                $today = $this->users->get($user->id);
                if ($today !== null && ($today->role !== $user->role || ($user->is_active && ! $today->is_active))) {
                    $count += DB::table('users')->where('id', $user->id)->update(['role' => $today->role, 'is_active' => $user->is_active && $today->is_active]);
                }
            }
            $removed = [];
            foreach (DB::table('security_events')->where('action', 'guardianship.removed')->where('occurred_at', '>=', $since)->pluck('details') as $json) {
                $details = json_decode((string) $json, true);
                if (is_array($details)) {
                    $removed[] = ($details['student'] ?? '').':'.($details['account'] ?? '');
                }
            }
            foreach (self::relations() as $key => $row) {
                $today = $this->relations->get($key);
                if ($today === null) {
                    // Ob eine Freigabe seither widerrufen wurde, lässt sich ohne die Zeile nicht sagen: neu zustimmen
                    $count += in_array($key, $removed, true) ? DB::table('guardianships')->where('id', $row->id)->delete()
                        : DB::table('guardianships')->where('id', $row->id)->whereNotNull('consented_at')->update(['consented_at' => null]);

                    continue;
                }
                $narrow = [
                    'can_view' => $row->can_view && $today->can_view, 'can_act' => $row->can_act && $today->can_act,
                    'ends_on' => collect([$row->ends_on, $today->ends_on])->filter()->min(), 'consented_at' => $today->consented_at === null ? null : $row->consented_at,
                ];
                if ($narrow !== ['can_view' => $row->can_view, 'can_act' => $row->can_act, 'ends_on' => $row->ends_on, 'consented_at' => $row->consented_at]) {
                    $count += DB::table('guardianships')->where('id', $row->id)->update($narrow);
                }
            }
            $moved = 0;
            foreach (DB::table('students')->get(['id', 'is_active', 'school_class_id']) as $student) {
                $today = $this->students->get($student->id);
                if ($today === null) {
                    continue;
                }
                $count += $student->is_active && ! $today->is_active ? DB::table('students')->where('id', $student->id)->update(['is_active' => false]) : 0;
                $moved += $today->school_class_id !== $student->school_class_id ? 1 : 0;
            }
            // Nur Klassen, die heute eine Lehrperson haben: Ohne eine ist die Zuteilung eher verloren als entzogen
            foreach ($this->teachers as $class => $teachers) {
                $count += DB::table('class_teachers')->where('school_class_id', $class)->whereNotIn('user_id', $teachers)->delete();
            }

            return ['entzogen' => $count, 'klassenwechsel' => $moved];
        });
    }

    /** @return Collection<string, stdClass> */
    private static function relations(): Collection
    {
        return DB::table('guardianships')->get(['id', 'student_id', 'user_id', 'can_view', 'can_act', 'ends_on', 'consented_at'])->keyBy(fn (stdClass $r): string => "{$r->student_id}:{$r->user_id}");
    }

    /** @return array<string, list<string>> */
    private static function teachers(): array
    {
        $classes = [];
        foreach (DB::table('class_teachers')->get(['school_class_id', 'user_id']) as $row) {
            $classes[(string) $row->school_class_id][] = (string) $row->user_id;
        }

        return $classes;
    }
}
