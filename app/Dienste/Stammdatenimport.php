<?php

namespace App\Dienste;

use App\Models\Guardianship;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Support\Schuljahr;
use Carbon\CarbonImmutable;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Klassen, Lernende, Eltern und Beziehungen aus einer CSV-Datei (F19, #37): eine Zeile je Kind und Elternteil. Zuerst
 * entsteht ein Plan für die Vorschau, übernommen wird nur genau dieser Plan und nur ohne Fehler. Die Datei bleibt beim
 * Browser und kommt dafür zweimal; der Server legt sie nie ab. Was in der Datei fehlt, bleibt unverändert.
 *
 * @phpstan-type Zeile array{zeile: int, ref: string, first_name: string, last_name: string, klasse: string, jahr: int, of_age_on: string, email: string|null, eltern: array{name: string, email: string, relation: string, can_view: bool, can_act: bool, ends_on: string|null}|null}
 * @phpstan-type Eintrag array{zeile: int, name: string, art: string, angaben: list<string>, warnung: bool}
 */
final class Stammdatenimport
{
    public const COLUMNS = ['Schlüssel', 'Vorname', 'Nachname', 'Klasse', 'Schuljahr', 'Volljährig ab', 'E-Mail Lernende', 'Name Elternteil', 'E-Mail Elternteil', 'Beziehung', 'Auskunftsrecht', 'Sorgerecht', 'Gilt bis'];

    public const MAX_ROWS = 3000;

    /** @var list<array{zeile: int, grund: string}> */
    private array $errors = [];

    /** @var list<array{zeile: int, grund: string}> */
    private array $hints = [];

    /**
     * Was würde geschehen? Ändert nichts.
     *
     * @return array{klassen: list<Eintrag>, lernende: list<Eintrag>, konten: list<Eintrag>, beziehungen: list<Eintrag>, gleich: int, fehler: list<array{zeile: int, grund: string}>, hinweise: list<array{zeile: int, grund: string}>, pruefsumme: string}
     */
    public function preview(string $csv): array
    {
        return $this->run($csv, false);
    }

    /**
     * Übernehmen, was die Vorschau gezeigt hat. Hat sich seither etwas geändert, wird nichts übernommen.
     *
     * @return array{klassen: int, lernende: int, konten: int, beziehungen: int}
     */
    public function apply(string $csv, string $checksum): array
    {
        return DB::transaction(function () use ($csv, $checksum): array {
            DB::select("select pg_advisory_xact_lock(hashtext('portal-stammdatenimport'))");
            $plan = $this->run($csv, false);
            if ($plan['fehler'] !== []) {
                throw ValidationException::withMessages(['datei' => 'Die Datei enthält Fehler. Es wurde nichts übernommen.']);
            }
            if (! hash_equals($plan['pruefsumme'], $checksum)) {
                throw ValidationException::withMessages(['datei' => 'Seit der Vorschau hat sich etwas geändert. Es wurde nichts übernommen. Bitte die neue Vorschau prüfen.']);
            }
            $this->run($csv, true);
            $counts = array_map(count(...), array_intersect_key($plan, ['klassen' => 1, 'lernende' => 1, 'konten' => 1, 'beziehungen' => 1]));
            SecurityLog::record('master_data.imported', details: $counts);

            return $counts;
        });
    }

    /** @return array{klassen: list<Eintrag>, lernende: list<Eintrag>, konten: list<Eintrag>, beziehungen: list<Eintrag>, gleich: int, fehler: list<array{zeile: int, grund: string}>, hinweise: list<array{zeile: int, grund: string}>, pruefsumme: string} */
    private function run(string $csv, bool $write): array
    {
        $this->errors = $this->hints = [];
        $rows = $this->rows($csv);
        $emails = [];
        foreach ($rows as $r) {
            array_push($emails, ...array_filter([$r['email'], $r['eltern']['email'] ?? null]));
        }
        $users = User::query()->whereIn('email', array_unique($emails))->get()->keyBy('email');
        $classes = SchoolClass::query()->get()->keyBy(fn (SchoolClass $c): string => "{$c->school_year}:".Str::lower($c->name));
        $byRef = Student::query()->whereIn('external_ref', array_unique(array_column($rows, 'ref')))->with(['guardianships', 'schoolClass', 'user'])->get()->keyBy('external_ref');
        // Von Hand angelegt und darum ohne Schlüssel: gleicher Name und gleiches Datum gelten als dieselbe Person
        $unkeyed = Student::query()->whereNull('external_ref')->with(['guardianships', 'schoolClass', 'user'])->get()->groupBy(fn (Student $s): string => self::person($s->first_name, $s->last_name, $s->of_age_on->toDateString()));
        $plan = ['klassen' => [], 'lernende' => [], 'konten' => [], 'beziehungen' => []];
        $same = 0;
        /** @var array<string, array{row: Zeile, student: Student|null}> $students */
        $students = $roles = $owners = $pairs = $linked = [];

        foreach ($rows as $r) {
            $line = $r['zeile'];
            $classKey = "{$r['jahr']}:".Str::lower($r['klasse']);
            $first = $students[$r['ref']]['row'] ?? null;
            if ($first !== null && array_diff_key($first, ['zeile' => 1, 'eltern' => 1]) !== array_diff_key($r, ['zeile' => 1, 'eltern' => 1])) {
                $this->error($line, "Der Schlüssel «{$r['ref']}» steht schon in Zeile {$first['zeile']} mit anderen Angaben zur lernenden Person.");

                continue;
            }
            if ($first === null) {
                $class = $classes->get($classKey);
                if ($class === null) {
                    $class = new SchoolClass(['name' => $r['klasse'], 'school_year' => $r['jahr']]);
                    $classes->put($classKey, $class);
                    $plan['klassen'][] = self::entry($line, "{$r['klasse']}, ".Schuljahr::label($r['jahr']), 'neu');
                    $write && $class->save();
                } elseif ($class->exists && ! $class->is_active) {
                    $this->error($line, "Die Klasse «{$class->name}» ".Schuljahr::label($class->school_year).' ist stillgelegt.');
                }
                $student = $byRef->get($r['ref']);
                if ($student === null) {
                    $matches = $unkeyed->get(self::person($r['first_name'], $r['last_name'], $r['of_age_on']), collect());
                    $student = $matches->first();
                    if ($student !== null && ($matches->count() > 1 || isset($linked[$student->id]))) {
                        $this->error($line, 'Mehrere Lernende haben diesen Namen und dieses Datum. Bitte zuerst von Hand klären.');
                        $student = null;
                    } elseif ($student !== null) {
                        $linked[$student->id] = true;
                    }
                }
                $account = null;
                if ($r['email'] !== null) {
                    $owner = $owners[$r['email']] ?? null;
                    if ($owner !== null) {
                        $this->error($line, "Die Adresse {$r['email']} steht schon in Zeile {$owner} bei einer anderen lernenden Person.");
                    }
                    $owners[$r['email']] = $line;
                    $account = $this->account($users, $roles, $plan, $line, $r['email'], "{$r['first_name']} {$r['last_name']}", 'student', $write);
                    if ($account?->exists && Student::query()->where('user_id', $account->id)->when($student !== null, fn ($q) => $q->whereKeyNot($student?->id))->exists()) {
                        $this->error($line, "Das Konto {$r['email']} gehört schon zu einer anderen lernenden Person.");
                    }
                }
                $student = $this->student($plan, $same, $r, $student, $class, $account, $write);
                $students[$r['ref']] = ['row' => $r, 'student' => $student];
            }
            if ($r['eltern'] === null) {
                continue;
            }
            $pair = "{$r['ref']}:{$r['eltern']['email']}";
            if (isset($pairs[$pair])) {
                $this->error($line, "Diese Beziehung steht schon in Zeile {$pairs[$pair]}.");

                continue;
            }
            $pairs[$pair] = $line;
            $account = $this->account($users, $roles, $plan, $line, $r['eltern']['email'], $r['eltern']['name'], 'guardian', $write);
            if ($account !== null) {
                $this->relation($plan, $same, $r, $r['eltern'], $students[$r['ref']]['student'] ?? null, $account, $write);
            }
        }

        return [...$plan, 'gleich' => $same, 'fehler' => $this->errors, 'hinweise' => $this->hints, 'pruefsumme' => hash('sha256', (string) json_encode([$csv, $plan, $same, $this->errors], JSON_INVALID_UTF8_SUBSTITUTE))];
    }

    /**
     * @param  array{klassen: list<Eintrag>, lernende: list<Eintrag>, konten: list<Eintrag>, beziehungen: list<Eintrag>}  $plan
     * @param  Zeile  $r
     */
    private function student(array &$plan, int &$same, array $r, ?Student $student, SchoolClass $class, ?User $account, bool $write): ?Student
    {
        $name = "{$r['first_name']} {$r['last_name']}";
        $values = ['external_ref' => $r['ref'], 'first_name' => $r['first_name'], 'last_name' => $r['last_name'], 'of_age_on' => $r['of_age_on'], 'is_active' => true];
        if ($student === null) {
            $plan['lernende'][] = self::entry($r['zeile'], $name, 'neu', ["Klasse {$r['klasse']}", 'volljährig ab '.self::day($r['of_age_on'])]);
        } else {
            $changes = array_values(array_filter([
                $student->external_ref === null ? 'bestehender Eintrag erhält den Schlüssel' : null,
                self::change('Name', $student->name(), $name),
                self::change('Klasse', $student->schoolClass === null ? 'keine' : "{$student->schoolClass->name}, ".Schuljahr::label($student->schoolClass->school_year), "{$class->name}, ".Schuljahr::label($class->school_year)),
                self::change('Volljährig ab', self::day($student->of_age_on->toDateString()), self::day($r['of_age_on'])),
                $student->is_active ? null : 'ausgetreten → wieder aktiv',
                $account === null ? null : self::change('Konto', $student->user->email ?? 'keines', $account->email),
            ]));
            $renamed = Str::lower($student->name()) !== Str::lower($name);
            // Derselbe Schlüssel, aber eine andere Person: Sonst sähen ihre Eltern die Noten des bisherigen Kindes
            if ($renamed && $student->of_age_on->toDateString() !== $r['of_age_on']) {
                $this->error($r['zeile'], "Der Schlüssel «{$r['ref']}» gehört im Portal zu «{$student->name()}» mit anderem Datum. Ist es dieselbe Person, bitte zuerst von Hand anpassen.");
            } elseif ($renamed) {
                $this->hints[] = ['zeile' => $r['zeile'], 'grund' => "«{$student->name()}» heisst neu «{$name}». Ist es dieselbe Person? Alle bisherigen Einträge bleiben bei ihr."];
            }
            // Ein anderes Konto, ein späteres Datum oder ein Wiedereintritt öffnet jemandem den Zugang
            $opens = $renamed || $student->external_ref === null || ! $student->is_active || $r['of_age_on'] > $student->of_age_on->toDateString() || ($account !== null && $student->user_id !== $account->id);
            $changes === [] ? $same++ : $plan['lernende'][] = self::entry($r['zeile'], $name, 'geändert', $changes, $opens);
        }
        if ($write) {
            $student ??= new Student;
            $student->fill([...$values, 'school_class_id' => $class->id, ...($account === null ? [] : ['user_id' => $account->id])]);
            $student->isDirty() && $student->save();
        }

        return $student;
    }

    /**
     * @param  array{klassen: list<Eintrag>, lernende: list<Eintrag>, konten: list<Eintrag>, beziehungen: list<Eintrag>}  $plan
     * @param  Zeile  $r
     * @param  array{name: string, email: string, relation: string, can_view: bool, can_act: bool, ends_on: string|null}  $wanted
     */
    private function relation(array &$plan, int &$same, array $r, array $wanted, ?Student $student, User $account, bool $write): void
    {
        $name = "{$account->name} zu {$r['first_name']} {$r['last_name']}";
        $yes = fn (bool $b): string => $b ? 'ja' : 'nein';
        $until = fn (?string $day): string => $day === null ? 'offen' : self::day($day);
        $relation = $student === null || ! $account->exists ? null : $student->guardianships->firstWhere('user_id', $account->id);
        $values = array_diff_key($wanted, ['name' => 1, 'email' => 1]);
        if ($relation === null) {
            $plan['beziehungen'][] = self::entry($r['zeile'], $name, 'neu', [Guardianship::RELATIONS[$wanted['relation']], 'Auskunftsrecht: '.$yes($wanted['can_view']), 'Sorgerecht: '.$yes($wanted['can_act']), ...($wanted['ends_on'] === null ? [] : ['gilt bis '.self::day($wanted['ends_on'])])], $student?->exists === true && ! $student->wasRecentlyCreated && $wanted['can_view']);
        } else {
            $before = $relation->ends_on?->toDateString();
            $changes = array_values(array_filter([
                self::change('Beziehung', Guardianship::RELATIONS[$relation->relation], Guardianship::RELATIONS[$wanted['relation']]),
                self::change('Auskunftsrecht', $yes($relation->can_view), $yes($wanted['can_view'])),
                self::change('Sorgerecht', $yes($relation->can_act), $yes($wanted['can_act'])),
                self::change('Gilt bis', $until($before), $until($wanted['ends_on'])),
            ]));
            $wider = (! $relation->can_view && $wanted['can_view']) || (! $relation->can_act && $wanted['can_act']) || ($before !== null && ($wanted['ends_on'] === null || $wanted['ends_on'] > $before));
            if ($changes === []) {
                $same++;

                return;
            }
            $plan['beziehungen'][] = self::entry($r['zeile'], $name, 'geändert', $changes, $wider);
        }
        if ($write && $student !== null) {
            $relation ??= new Guardianship(['student_id' => $student->id, 'user_id' => $account->id]);
            $relation->fill($values)->save();
            SecurityLog::record('guardianship.saved', details: ['student' => $student->id, 'account' => $account->id, 'can_view' => $relation->can_view, 'can_act' => $relation->can_act, 'via' => 'import']);
        }
    }

    /**
     * Bestehendes Konto mit gleicher Rolle oder ein neues ohne Zugang. Name und Rolle eines bestehenden Kontos bleiben.
     *
     * @param  Collection<string, User>  $users
     * @param  array<string, array{role: string, name: string, zeile: int}>  $roles
     * @param  array{klassen: list<Eintrag>, lernende: list<Eintrag>, konten: list<Eintrag>, beziehungen: list<Eintrag>}  $plan
     */
    private function account(Collection $users, array &$roles, array &$plan, int $line, string $email, string $name, string $role, bool $write): ?User
    {
        $known = $roles[$email] ?? null;
        $roles[$email] ??= ['role' => $role, 'name' => $name, 'zeile' => $line];
        if ($known !== null && ($known['role'] !== $role || $known['name'] !== $name)) {
            $this->error($line, "Die Adresse {$email} steht in Zeile {$known['zeile']} bei einer anderen Person.");

            return null;
        }
        $user = $users->get($email);
        if ($user !== null && $user->role !== $role) {
            $this->error($line, "Zu {$email} besteht ein Konto mit einer anderen Rolle.");

            return null;
        }
        if ($user === null) {
            $user = new User(['email' => $email, 'name' => $name, 'role' => $role, 'password' => Str::random(60)]);
            $users->put($email, $user);
            $plan['konten'][] = self::entry($line, "{$name} ({$email})", 'neu', [User::ROLES[$role]]);
            if ($write) {
                $user->save();
                SecurityLog::record('account.created', details: ['account' => $user->id, 'role' => $role, 'via' => 'import']);
            }
        } elseif ($known === null && $user->exists) {
            if ($user->name !== $name) {
                $this->hints[] = ['zeile' => $line, 'grund' => "Zu {$email} besteht schon ein Konto mit dem Namen «{$user->name}», in der Datei steht «{$name}». Ist es dieselbe Person? Der Name im Portal bleibt."];
            }
            if (! $user->is_active) {
                $this->hints[] = ['zeile' => $line, 'grund' => "Das Konto {$email} ist gesperrt und bleibt es."];
            }
        }

        return $user;
    }

    /** @return list<Zeile> */
    private function rows(string $csv): array
    {
        $csv = (string) preg_replace('/^\xEF\xBB\xBF/', '', $csv);
        if (! mb_check_encoding($csv, 'UTF-8')) {
            $csv = (string) mb_convert_encoding($csv, 'UTF-8', 'Windows-1252');   // Excel unter Windows
        }
        $header = (string) strtok($csv, "\r\n");
        $separator = collect([';', ',', "\t"])->sortByDesc(fn (string $s): int => substr_count($header, $s))->firstOrFail();
        $stream = fopen('php://memory', 'r+');
        if ($stream === false) {
            throw new \RuntimeException('Kein Arbeitsspeicher für den Import.');
        }
        fwrite($stream, str_replace("\r\n", "\n", $csv));
        rewind($stream);
        $names = array_map(fn (?string $c): string => trim((string) $c), fgetcsv($stream, null, $separator, '"', '') ?: []);
        $missing = array_diff(self::COLUMNS, $names);
        if ($missing !== []) {
            throw ValidationException::withMessages(['datei' => 'In der Datei fehlen Spalten: '.implode(', ', $missing).'. Bitte die Vorlage verwenden.']);
        }
        $positions = array_flip($names);
        $rows = [];
        $line = 2;
        while (($cells = fgetcsv($stream, null, $separator, '"', '')) !== false) {
            $start = $line;
            $line += 1 + substr_count(implode('', $cells), "\n");
            $get = fn (string $column): string => Str::squish($cells[$positions[$column]] ?? '');
            if (implode('', array_map(fn (?string $c): string => trim((string) $c), $cells)) === '') {
                continue;
            }
            if (count($rows) + count($this->errors) >= self::MAX_ROWS) {
                throw ValidationException::withMessages(['datei' => 'Höchstens '.self::MAX_ROWS.' Zeilen je Datei. Bitte aufteilen.']);
            }
            $row = $this->row($start, $get);
            if ($row !== null) {
                $rows[] = $row;
            }
        }
        fclose($stream);
        if ($rows === [] && $this->errors === []) {
            throw ValidationException::withMessages(['datei' => 'Die Datei enthält keine Zeilen mit Lernenden.']);
        }

        return $rows;
    }

    /**
     * @param  \Closure(string): string  $get
     * @return Zeile|null
     */
    private function row(int $line, \Closure $get): ?array
    {
        $before = count($this->errors);
        foreach (['Schlüssel' => 120, 'Vorname' => 80, 'Nachname' => 80, 'Klasse' => 80] as $column => $max) {
            match (true) {
                $get($column) === '' => $this->error($line, "«{$column}» fehlt."),
                mb_strlen($get($column)) > $max => $this->error($line, "«{$column}» ist zu lang (höchstens {$max} Zeichen)."),
                default => null,
            };
        }
        $year = preg_match('#^(20\d\d)(?:/(\d\d|20\d\d))?$#', $get('Schuljahr'), $m) === 1 && (! isset($m[2]) || (int) $m[2] % 100 === ((int) $m[1] + 1) % 100) ? (int) $m[1] : null;
        if ($year === null) {
            $this->error($line, '«Schuljahr» fehlt oder ist ungültig, z. B. 2026/27.');
        }
        $ofAge = $this->date($line, 'Volljährig ab', $get('Volljährig ab'), true);
        $email = $this->email($line, 'E-Mail Lernende', $get('E-Mail Lernende'));
        $guardian = null;
        if (implode('', array_map($get, array_slice(self::COLUMNS, 7))) !== '') {
            $relation = array_search(Str::lower($get('Beziehung')), array_map(Str::lower(...), Guardianship::RELATIONS), true);
            $relation !== false || $this->error($line, '«Beziehung» muss eine davon sein: '.implode(' / ', Guardianship::RELATIONS).'.');
            $name = $get('Name Elternteil');
            ($name !== '' && mb_strlen($name) <= 120) || $this->error($line, '«Name Elternteil» fehlt oder ist zu lang.');
            $address = $this->email($line, 'E-Mail Elternteil', $get('E-Mail Elternteil'));
            $get('E-Mail Elternteil') !== '' || $this->error($line, '«E-Mail Elternteil» fehlt.');
            // Rechte nie annehmen: Leer ist ein Fehler, kein Nein
            [$view, $act] = array_map(function (string $column) use ($line, $get): ?bool {
                $value = ['ja' => true, 'nein' => false][Str::lower($get($column))] ?? null;
                if ($value === null) {
                    $this->error($line, "«{$column}» muss «ja» oder «nein» sein.");
                }

                return $value;
            }, ['Auskunftsrecht', 'Sorgerecht']);
            if ($act === true && $view === false) {
                $this->error($line, 'Sorgerecht ohne Auskunftsrecht geht nicht.');
            }
            $guardian = ['name' => $name, 'email' => (string) $address, 'relation' => (string) $relation, 'can_view' => $view === true, 'can_act' => $act === true, 'ends_on' => $this->date($line, 'Gilt bis', $get('Gilt bis'), false)];
        }

        return count($this->errors) > $before || $year === null || $ofAge === null ? null
            : ['zeile' => $line, 'ref' => $get('Schlüssel'), 'first_name' => $get('Vorname'), 'last_name' => $get('Nachname'), 'klasse' => $get('Klasse'), 'jahr' => $year, 'of_age_on' => $ofAge, 'email' => $email, 'eltern' => $guardian];
    }

    private function date(int $line, string $column, string $value, bool $required): ?string
    {
        if ($value === '') {
            $required && $this->error($line, "«{$column}» fehlt.");

            return null;
        }
        if (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/', $value, $m) === 1) {
            [$day, $month, $year] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $value, $m) === 1) {
            [$year, $month, $day] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } else {
            [$year, $month, $day] = [0, 0, 0];
        }
        if ($year < 1950 || $year > 2100 || ! checkdate($month, $day, $year)) {
            $this->error($line, "«{$column}» ist kein gültiges Datum, z. B. 14.05.2034.");

            return null;
        }

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }

    private function email(int $line, string $column, string $value): ?string
    {
        if ($value === '') {
            return null;
        }
        if (mb_strlen($value) > 190 || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->error($line, "«{$column}» ist keine gültige Adresse.");
        }

        return Str::lower($value);
    }

    private function error(int $line, string $reason): void
    {
        $this->errors[] = ['zeile' => $line, 'grund' => $reason];
    }

    /**
     * @param  list<string>  $details
     * @return Eintrag
     */
    private static function entry(int $line, string $name, string $kind, array $details = [], bool $warning = false): array
    {
        return ['zeile' => $line, 'name' => $name, 'art' => $kind, 'angaben' => $details, 'warnung' => $warning];
    }

    private static function change(string $what, string $before, string $after): ?string
    {
        return $before === $after ? null : "{$what}: {$before} → {$after}";
    }

    private static function person(string $first, string $last, string $ofAge): string
    {
        return Str::lower("{$first}|{$last}|{$ofAge}");
    }

    private static function day(string $date): string
    {
        return CarbonImmutable::parse($date)->format('d.m.Y');
    }
}
