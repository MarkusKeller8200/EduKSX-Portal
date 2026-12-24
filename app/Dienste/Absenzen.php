<?php

namespace App\Dienste;

use App\Models\Absence;
use App\Models\Student;
use App\Models\User;
use App\Support\Schuljahr;
use App\Zugriff\Zugriff;
use DateTimeInterface;
use EduKSX\Core\Settings\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Absenzen melden, zurückziehen und entscheiden (docs/KONZEPT-PORTAL.md §5.1). */
final class Absenzen
{
    public function __construct(private readonly Settings $settings, private readonly Mitteilungen $notices) {}

    /** @param  array{kind: string, starts_on: string, ends_on: string, day_part: string, note?: string|null}  $data */
    public function report(User $user, Student $student, array $data): Absence
    {
        $absence = DB::transaction(function () use ($user, $student, $data): Absence {
            // Sperre auf dem Kind: zwei gleichzeitige Meldungen können die Zahl der Jokertage nicht überschreiten
            Student::query()->whereKey($student->id)->lockForUpdate()->first();
            if ($data['kind'] === 'free_day') {
                $this->assertFreeDay($student, $data);
                $data['note'] = null;   // ohne Begründung, auch wenn eine mitkommt
            }
            $overlap = Absence::query()->where('student_id', $student->id)->whereIn('status', ['reported', 'confirmed'])
                ->where('starts_on', '<=', $data['ends_on'])->where('ends_on', '>=', $data['starts_on'])
                ->when($data['day_part'] !== 'full_day', fn ($q) => $q->whereIn('day_part', ['full_day', $data['day_part']]))->exists();
            if ($overlap) {
                throw ValidationException::withMessages(['starts_on' => 'Für diese Zeit besteht schon eine Meldung.']);
            }

            return Absence::query()->create([
                'student_id' => $student->id, 'kind' => $data['kind'], 'starts_on' => $data['starts_on'], 'ends_on' => $data['ends_on'], 'day_part' => $data['day_part'],
                'note_encrypted' => ($data['note'] ?? '') === '' ? null : $data['note'], 'status' => 'reported', 'reported_by_id' => $user->id,
            ]);
        });
        $this->notices->create(Zugriff::teachers($student), 'absence_reported', $student, $absence->id);
        if ($absence->kind === Absence::LEAVE_REQUEST && self::principalDecides()) {
            // Ohne Bezug zum Kind: Die Schulleitung sieht das Kind selbst nicht
            $this->notices->create(User::query()->where('role', 'principal')->where('is_active', true)->get(), 'leave_requested', target: $absence->id);
        }

        return $absence;
    }

    /** Entscheidet die Schulleitung über Gesuche? Nur, wenn es ein aktives Konto dafür gibt; sonst bliebe das Gesuch liegen. */
    public static function principalDecides(): bool
    {
        return app(Settings::class)->enabled('absenzen.schulleitung') && User::query()->where('role', 'principal')->where('is_active', true)->exists();
    }

    public function withdraw(Absence $absence): void
    {
        if ($absence->status !== 'reported') {
            throw ValidationException::withMessages(['absenz' => 'Die Absenz ist schon bearbeitet. Bitte die Lehrperson anschreiben.']);
        }
        $absence->update(['status' => 'withdrawn']);
    }

    public function decide(?User $user, Absence $absence, string $status, ?string $note): void
    {
        if ($absence->status === 'withdrawn') {
            throw ValidationException::withMessages(['absenz' => 'Die Meldung ist zurückgezogen.']);
        }
        $absence->update(['status' => $status, 'decided_by_id' => $user?->id, 'decided_at' => now(), 'decision_note_encrypted' => $note === '' ? null : $note]);
        $this->notices->create(Zugriff::audience($absence->student), 'absence_decided', $absence->student, $absence->id);
    }

    /** @return array{erlaubt: int, bezogen: int, schuljahr: string} */
    public function freeDays(Student $student, ?DateTimeInterface $on = null): array
    {
        $year = Schuljahr::of($on ?? now());

        return ['erlaubt' => $this->settings->int('absenzen.jokertage'), 'bezogen' => $this->taken($student, $year), 'schuljahr' => Schuljahr::label($year)];
    }

    /** @param  array{starts_on: string, ends_on: string}  $data */
    private function assertFreeDay(Student $student, array $data): void
    {
        if ($data['starts_on'] !== $data['ends_on']) {
            throw ValidationException::withMessages(['ends_on' => 'Jokertage bitte einzeln melden.']);
        }
        $days = $this->freeDays($student, now()->parse($data['starts_on']));
        if ($days['bezogen'] >= $days['erlaubt']) {
            throw ValidationException::withMessages(['kind' => "Im Schuljahr {$days['schuljahr']} sind alle Jokertage bezogen. Für weitere Tage braucht es ein Gesuch."]);
        }
    }

    /** Auch ein halber Jokertag zählt als ganzer. */
    private function taken(Student $student, int $year): int
    {
        [$from, $to] = Schuljahr::bounds($year);

        return Absence::query()->where('student_id', $student->id)->where('kind', 'free_day')->whereIn('status', ['reported', 'confirmed'])
            ->whereBetween('starts_on', [$from->toDateString(), $to->toDateString()])->count();
    }
}
