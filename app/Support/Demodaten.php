<?php

namespace App\Support;

use App\Dienste\Absenzen;
use App\Dienste\Nachrichten;
use App\Dienste\Unterschriften;
use App\Models\Assessment;
use App\Models\Assignment;
use App\Models\Guardianship;
use App\Models\JournalEntry;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Erfundene Schule zum Ausprobieren (php artisan portal:demo). Keine echten Personen, Adressen nur unter .example. */
final class Demodaten
{
    public const PASSWORD = 'portal-demo-2026';

    private const ADULT = ['name' => 'Lernende, volljährig', 'email' => 'volljaehrig@portal.example'];

    private const PRINCIPAL = ['name' => 'Schulleitung', 'email' => 'schulleitung@portal.example'];

    /** Beispielkonten der Anmeldeseite im Demobetrieb */
    public const LOGINS = [
        ['name' => 'Eltern', 'email' => 'eltern@portal.example'],
        ['name' => 'Lernende', 'email' => 'lernende@portal.example'],
        self::ADULT,
        ['name' => 'Lehrperson', 'email' => 'lehrperson@portal.example'],
        self::PRINCIPAL,
        ['name' => 'Administration', 'email' => 'admin@portal.example'],
    ];

    /** @return list<string> Adressen aller Beispielkonten */
    public static function emails(): array
    {
        return [...array_column(self::LOGINS, 'email'), 'lehrperson2@portal.example', 'eltern2@portal.example', ...array_map(fn (int $i): string => "eltern{$i}@demo.example", range(0, 4))];
    }

    public function __construct(private readonly Absenzen $absences, private readonly Nachrichten $messages, private readonly Unterschriften $signatures) {}

    /** Beispielkonten, die erst eine spätere Version kennt, auch in einer schon laufenden Demo */
    public function complete(): void
    {
        if (! User::query()->where('email', self::PRINCIPAL['email'])->exists()) {
            $this->account('Sam Leitung', self::PRINCIPAL['email'], 'principal');
        }
        $parent = User::query()->where('email', 'eltern@portal.example')->first();
        $teacher = User::query()->where('email', 'lehrperson@portal.example')->first();
        if ($parent !== null && $teacher !== null && ! User::query()->where('email', self::ADULT['email'])->exists()) {
            // Seit gestern volljährig: Die Eltern sehen erst etwas, wenn Lin den Zugang freigibt
            $class = $this->schoolClass('G4c Musterhausen', Schuljahr::of(now()), [$teacher]);
            $lin = $this->student('Lin', 'Muster', $class, 0, $this->account('Lin Muster', self::ADULT['email'], 'student'));
            $lin->update(['of_age_on' => today()->subDay()->toDateString()]);
            $this->relation($lin, $parent, true);
            $this->records($lin, $class, $teacher);
        }
    }

    public function create(): void
    {
        DB::transaction(function (): void {
            $this->account('Admin Beispiel', 'admin@portal.example', 'admin');
            $teacher = $this->account('Lea Beispiel', 'lehrperson@portal.example', 'teacher');
            $second = $this->account('Urs Vorlage', 'lehrperson2@portal.example', 'teacher');
            $parent = $this->account('Kim Muster', 'eltern@portal.example', 'guardian');
            $other = $this->account('Robin Muster', 'eltern2@portal.example', 'guardian');
            $year = Schuljahr::of(now());
            $five = $this->schoolClass('5a Musterhausen', $year, [$teacher]);
            $sek = $this->schoolClass('Sek 2b Musterhausen', $year, [$teacher, $second]);

            $mia = $this->student('Mia', 'Muster', $five, 7);
            $noah = $this->student('Noah', 'Muster', $sek, 4, $this->account('Noah Muster', 'lernende@portal.example', 'student'));
            foreach ([$mia, $noah] as $child) {
                $this->relation($child, $parent, true);
                $this->relation($child, $other, true);
            }
            foreach (['Lio Probe', 'Zoe Vorlage', 'Tim Beispiel', 'Ela Exempel', 'Ben Muster-Probe'] as $i => $name) {
                [$first, $last] = explode(' ', $name);
                $this->relation($this->student($first, $last, $i % 2 === 0 ? $five : $sek, 6), $this->account("Alex {$last}", "eltern{$i}@demo.example", 'guardian'), true);
            }

            $this->complete();
            Auth::setUser($teacher);
            $this->records($mia, $five, $teacher);
            $this->records($noah, $sek, $teacher);
            $this->signatures->request(
                ['title' => 'Anmeldung Schulreise', 'description' => 'Bitte lesen und bis zur Frist unterschreiben.', 'signer_rule' => 'one', 'signature_level' => 'simple', 'due_on' => today()->addDays(10)->toDateString()],
                self::upload('schulreise.pdf', ['Schulreise der Klasse 5a', 'Beispieldokument mit erfundenen Angaben', '', 'Ich melde mein Kind für die Schulreise an.', 'Kosten: keine. Verpflegung aus dem Rucksack.']), $five->students()->get());
            $this->signatures->request(
                ['title' => 'Vereinbarung Tablet', 'description' => null, 'signer_rule' => 'all', 'signature_level' => 'simple', 'due_on' => today()->addDays(20)->toDateString()],
                self::upload('tablet.pdf', ['Nutzung des Schultablets', 'Beispieldokument mit erfundenen Angaben', '', 'Wir haben die Regeln gelesen und besprochen.']), $sek->students()->get());
            $this->messages->announce($teacher, $five, 'guardians', 'Turnhalle geschlossen', "Liebe Eltern\n\nDie Turnhalle ist diese Woche geschlossen. Der Sport findet draussen statt, bitte warme Kleidung mitgeben.\n\nFreundliche Grüsse\nLea Beispiel");
            $day = today()->addWeekdays(12);
            $this->messages->announce($teacher, $five, 'guardians', 'Elterngespräche', "Liebe Eltern\n\nBitte wählen Sie einen Termin für das Gespräch im Schulzimmer der 5a.\n\nFreundliche Grüsse\nLea Beispiel", poll: ['kind' => 'appointment', 'closes_on' => today()->addWeekdays(8)->toDateString(), 'options' => array_map(fn (int $i): array => ['starts_at' => $day->copy()->setTime(16, 0)->addMinutes(20 * $i), 'ends_at' => $day->copy()->setTime(16, 20)->addMinutes(20 * $i)], range(0, 5))]);
            $this->messages->announce($teacher, $five, 'guardians', 'Besuchsmorgen', "Liebe Eltern\n\nWelcher Tag passt Ihnen besser für den Besuchsmorgen?\n\nFreundliche Grüsse\nLea Beispiel", poll: ['kind' => 'choice', 'closes_on' => today()->addDays(7)->toDateString(), 'options' => [['label_encrypted' => 'Dienstag'], ['label_encrypted' => 'Donnerstag'], ['label_encrypted' => 'Beide passen'], ['label_encrypted' => 'Keiner passt']]]);
            $talk = $this->messages->start($teacher, $mia, $parent, 'Standortgespräch', "Guten Tag\n\nPasst Ihnen der kommende Dienstag um 16.30 Uhr für das Standortgespräch?");
            Auth::setUser($parent);
            $this->messages->reply($parent, $talk, 'Danke, das passt gut. Bis Dienstag.');
            $day = today()->addWeekday();
            $this->absences->report($parent, $mia, ['kind' => 'appointment', 'starts_on' => $day->toDateString(), 'ends_on' => $day->toDateString(), 'day_part' => 'morning', 'note' => 'Zahnarzt um 9 Uhr']);
            Auth::forgetGuards();
        });
    }

    private function records(Student $student, SchoolClass $class, User $teacher): void
    {
        foreach ([['Mathematik', 'Brüche', 5.25, '21 von 25', 6], ['Deutsch', 'Aufsatz «Mein Weg zur Schule»', 4.75, null, 13], ['Natur, Mensch, Gesellschaft', 'Der Wald', 5.0, '20 von 24', 24]] as [$subject, $title, $grade, $points, $days]) {
            Assessment::query()->create(['student_id' => $student->id, 'kind' => 'exam', 'subject' => $subject, 'title' => $title, 'assessed_on' => today()->subDays($days)->toDateString(), 'grade_hundredths' => Assessment::hundredths($grade), 'points' => $points, 'published_at' => now()->subDays($days - 3)]);
        }
        JournalEntry::query()->create(['student_id' => $student->id, 'category' => 'praise', 'title' => 'Hilfsbereit im Klassenrat', 'body_encrypted' => "{$student->first_name} hat den Klassenrat geleitet und alle zu Wort kommen lassen.", 'occurred_on' => today()->subDays(3)->toDateString(), 'is_visible_to_student' => true, 'author_name' => $teacher->name]);
        JournalEntry::query()->create(['student_id' => $student->id, 'category' => 'agreement', 'title' => 'Hausaufgabenheft', 'body_encrypted' => 'Vereinbart: Das Heft wird bis zu den Ferien jeden Freitag gezeigt.', 'occurred_on' => today()->subDays(12)->toDateString(), 'is_visible_to_student' => false, 'author_name' => $teacher->name]);
        if (Assignment::query()->where('school_class_id', $class->id)->doesntExist()) {
            foreach ([['Mathematik', 'Arbeitsblatt Brüche, Aufgaben 1 bis 6', 2], ['Deutsch', 'Lesetagebuch, Kapitel 3', 5]] as [$subject, $title, $days]) {
                Assignment::query()->create(['school_class_id' => $class->id, 'subject' => $subject, 'title' => $title, 'due_on' => today()->addDays($days)->toDateString()]);
            }
        }
    }

    private function account(string $name, string $email, string $role): User
    {
        return User::query()->create(['name' => $name, 'email' => $email, 'role' => $role, 'password' => self::PASSWORD]);
    }

    /** @param  list<User>  $teachers */
    private function schoolClass(string $name, int $year, array $teachers): SchoolClass
    {
        $class = SchoolClass::query()->create(['name' => $name, 'school_year' => $year]);
        $class->teachers()->attach(array_map(fn (User $u): string => $u->id, $teachers), ['created_at' => now()]);

        return $class;
    }

    private function student(string $first, string $last, SchoolClass $class, int $yearsToAge, ?User $account = null): Student
    {
        return Student::query()->create(['first_name' => $first, 'last_name' => $last, 'school_class_id' => $class->id, 'user_id' => $account?->id, 'of_age_on' => today()->addYears($yearsToAge)->toDateString()]);
    }

    private function relation(Student $student, User $user, bool $act): void
    {
        Guardianship::query()->create(['student_id' => $student->id, 'user_id' => $user->id, 'relation' => 'parent', 'can_view' => true, 'can_act' => $act]);
    }

    /** @param  list<string>  $lines */
    private static function upload(string $name, array $lines): UploadedFile
    {
        $file = tempnam(sys_get_temp_dir(), 'demo');
        file_put_contents((string) $file, self::pdf($lines));

        return new UploadedFile((string) $file, $name, 'application/pdf', test: true);
    }

    /**
     * Einfaches PDF mit einer Seite Text
     *
     * @param  list<string>  $lines
     */
    public static function pdf(array $lines): string
    {
        $text = "BT /F1 18 Tf 60 770 Td 26 TL\n";
        foreach ($lines as $i => $line) {
            $latin = strtr((string) mb_convert_encoding($line, 'Windows-1252', 'UTF-8'), ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']);
            $text .= ($i === 1 ? '/F1 12 Tf 20 TL ' : '')."({$latin}) Tj T*\n";
        }
        $text .= 'ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($text)." >>\nstream\n{$text}\nendstream", '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$object}\nendobj\n";
        }
        $start = strlen($pdf);

        return $pdf."xref\n0 6\n0000000000 65535 f \n".implode('', array_map(fn (int $o): string => sprintf("%010d 00000 n \n", $o), $offsets))."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$start}\n%%EOF\n";
    }
}
