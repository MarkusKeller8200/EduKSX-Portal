<?php

namespace Tests\Feature;

use App\Dienste\Stammdatenimport;
use App\Models\Guardianship;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class ImportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->user('admin'))->withSession($this->fresh());
    }

    public function test_die_vorlage_laesst_sich_importieren_und_der_zweite_import_aendert_nichts(): void
    {
        Storage::fake('local');
        $csv = (string) file_get_contents(public_path('vorlagen/lernende-import.csv'));
        $sum = $this->preview($csv);
        $this->assertSame(0, Student::query()->count());   // die Vorschau speichert nichts
        $this->send($csv, $sum)->assertRedirect('/admin/lernende')->assertSessionHasNoErrors();
        $this->assertSame([1, 2, 4, 3], [SchoolClass::query()->count(), Student::query()->count(), User::query()->where('role', '<>', 'admin')->count(), Guardianship::query()->count()]);
        $mia = Student::query()->where('external_ref', 'BEISPIEL-1')->sole();
        $this->assertSame(['2034-05-14', '5a', 2026], [$mia->of_age_on->toDateString(), $mia->schoolClass?->name, $mia->schoolClass->school_year]);
        $this->assertSame([[true, false], [true, true]], $mia->guardianships()->orderBy('can_act')->get()->map(fn (Guardianship $g): array => [$g->can_view, $g->can_act])->all());
        $this->send($csv)->assertInertia(fn (AssertableInertia $p) => $p->where('vorschau.lernende', [])->where('vorschau.beziehungen', [])->where('vorschau.konten', [])->where('vorschau.gleich', 5));
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame(1, DB::table('security_events')->where('action', 'master_data.imported')->count());
        $this->assertStringNotContainsString('Muster', (string) DB::table('security_events')->pluck('details')->implode(' '));
    }

    public function test_fehler_nennen_zeile_und_grund_und_nichts_wird_uebernommen(): void
    {
        $this->user('teacher', ['email' => 'lehrperson@schule.example']);
        $csv = $this->csv([
            'A;Mia;Muster;5a;2026/27;14.05.2034;;Kim Muster;kim@schule.example;Elternteil;ja;;',
            'B;Noah;Probe;5a;2026/28;31.02.2034;;;;;;;',
            'C;Lio;Probe;5a;2026;2034-05-14;;Alex Probe;lehrperson@schule.example;Elternteil;ja;ja;',
            'D;Zoe;Probe;5a;2026;2034-05-14;;Alex Probe;alex@schule.example;Tante;nein;ja;',
            '',
            'E;Eva;Probe;5a;2026;2034-05-14;;;;;;;',
            'E;Eva;Anders;5a;2026;2034-05-14;;;;;;;',
        ]);
        $this->send($csv)->assertInertia(fn (AssertableInertia $p) => $p->where('vorschau.fehler', [
            ['zeile' => 2, 'grund' => '«Sorgerecht» muss «ja» oder «nein» sein.'],
            ['zeile' => 3, 'grund' => '«Schuljahr» fehlt oder ist ungültig, z. B. 2026/27.'],
            ['zeile' => 3, 'grund' => '«Volljährig ab» ist kein gültiges Datum, z. B. 14.05.2034.'],
            ['zeile' => 5, 'grund' => '«Beziehung» muss eine davon sein: Elternteil / Beistand, Vormund / Pflegeeltern / Andere.'],
            ['zeile' => 5, 'grund' => 'Sorgerecht ohne Auskunftsrecht geht nicht.'],
            ['zeile' => 4, 'grund' => 'Zu lehrperson@schule.example besteht ein Konto mit einer anderen Rolle.'],
            ['zeile' => 8, 'grund' => 'Der Schlüssel «E» steht schon in Zeile 7 mit anderen Angaben zur lernenden Person.'],
        ]));
        $this->send($csv, str_repeat('a', 64))->assertSessionHasErrors('datei');
        $this->assertSame([0, 0], [Student::query()->count(), SchoolClass::query()->count()]);
        $this->send('Name;Klasse')->assertSessionHasErrors('datei');
    }

    public function test_aenderungen_zeigen_vorher_und_nachher_und_mehr_zugang_faellt_auf(): void
    {
        $class = $this->schoolClass([], '4a');
        $child = $this->student($class, ['of_age_on' => '2034-05-14']);   // von Hand angelegt, ohne Schlüssel
        $parent = $this->user('guardian', ['name' => 'Kim Muster', 'email' => 'kim@schule.example']);
        $this->relate($parent, $child, ['can_act' => false, 'relation' => 'parent']);
        $csv = $this->csv(["A;Mia;Muster;5a;{$class->school_year};14.05.2034;;Kim Müster;KIM@schule.example;Elternteil;ja;ja;"]);
        $response = $this->send($csv)->assertInertia(fn (AssertableInertia $p) => $p->where('vorschau.fehler', [])
            ->where('vorschau.lernende.0.art', 'geändert')->where('vorschau.lernende.0.angaben.0', 'bestehender Eintrag erhält den Schlüssel')
            ->where('vorschau.beziehungen.0.angaben', ['Sorgerecht: nein → ja'])->where('vorschau.beziehungen.0.warnung', true)->has('vorschau.hinweise', 1));
        $sum = $response->viewData('page')['props']['vorschau']['pruefsumme'];
        // Ändert sich inzwischen etwas, gilt die Vorschau nicht mehr
        $parent->update(['name' => 'Kim Muster-Neu']);
        $child->guardianships()->update(['can_view' => false]);
        $this->send($csv, $sum)->assertSessionHasErrors('datei');
        $this->assertFalse($child->guardianships()->sole()->can_act);
        $this->send($csv, $this->preview($csv))->assertSessionHasNoErrors();
        $this->assertSame([1, 'A', '5a', 'Kim Muster-Neu'], [Student::query()->count(), $child->refresh()->external_ref, $child->schoolClass?->name, $parent->refresh()->name]);
        $this->assertTrue($child->guardianships()->sole()->can_act);
    }

    public function test_ein_schluessel_trifft_nie_still_ein_anderes_kind(): void
    {
        $class = $this->schoolClass();
        $child = $this->student($class, ['external_ref' => 'A', 'of_age_on' => '2034-05-14']);
        $row = fn (string $name, string $day): string => $this->csv(["A;{$name};5a;{$class->school_year};{$day};;Alex Probe;alex@schule.example;Elternteil;ja;ja;"]);
        $this->send($row('Noah;Probe', '02.11.2033'))->assertInertia(fn (AssertableInertia $p) => $p->has('vorschau.fehler', 1));
        $this->send($row('Mia;Probe', '14.05.2034'))->assertInertia(fn (AssertableInertia $p) => $p->where('vorschau.fehler', [])->has('vorschau.hinweise', 1)->where('vorschau.lernende.0.warnung', true));
        // Eine neue Beziehung zu einem bestehenden Kind gibt mehr Zugang
        $this->send($row('Mia;Muster', '14.05.2034'))->assertInertia(fn (AssertableInertia $p) => $p->where('vorschau.hinweise', [])->where('vorschau.beziehungen.0.warnung', true));
        $this->assertSame('Mia', $child->refresh()->first_name);
    }

    public function test_excel_datei_mit_windows_zeichensatz_und_komma(): void
    {
        $csv = $this->csv(['A;Zoë;Müller;5a;2026/27;14.05.2034;;"Müller; Kim";kim@schule.example;"Beistand, Vormund";JA;Nein;'], true);
        $this->send($csv, $this->preview($csv))->assertSessionHasNoErrors();
        $this->assertSame(['Zoë', 'Müller; Kim', 'legal_guardian'], [Student::query()->sole()->first_name, User::query()->where('role', 'guardian')->sole()->name, Guardianship::query()->sole()->relation]);
    }

    public function test_nur_die_administration_mit_frischer_bestaetigung(): void
    {
        $this->actingAs($this->user('teacher'))->get('/admin/lernende/import')->assertForbidden();
        $this->flushSession();
        $this->actingAs($this->user('admin'))->post('/admin/lernende/import', ['datei' => UploadedFile::fake()->createWithContent('l.csv', $this->csv([]))])->assertRedirect();
        $this->assertSame(0, Student::query()->count());
    }

    /** @param  list<string>  $lines */
    private function csv(array $lines, bool $windows = false): string
    {
        $csv = implode("\r\n", [implode(';', Stammdatenimport::COLUMNS), ...$lines])."\r\n";

        return $windows ? (string) mb_convert_encoding($csv, 'Windows-1252', 'UTF-8') : $csv;
    }

    /** @return TestResponse<Response> */
    private function send(string $csv, ?string $sum = null): TestResponse
    {
        return $this->post('/admin/lernende/import', ['datei' => UploadedFile::fake()->createWithContent('lernende.csv', $csv), 'pruefsumme' => $sum]);
    }

    private function preview(string $csv): string
    {
        $page = $this->send($csv)->assertOk()->viewData('page');
        $this->assertSame([], $page['props']['vorschau']['fehler']);

        return $page['props']['vorschau']['pruefsumme'];
    }
}
