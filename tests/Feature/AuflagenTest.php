<?php

namespace Tests\Feature;

use App\Dienste\Nachrichten;
use App\Models\Document;
use App\Models\Guardianship;
use App\Models\User;
use App\Support\Demodaten;
use App\Support\Loeschfristen;
use EduKSX\Core\Settings\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** Auflagen aus der Datenschutzprüfung (docs/DATENSCHUTZ-AUFLAGEN.md); die Nummer steht im Namen des Tests. */
final class AuflagenTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function demo(string $email): User
    {
        return User::query()->where('email', $email)->sole();
    }

    public function test_b1_fremder_host_zaehlt_nicht(): void
    {
        $this->get('/anmelden', ['X-Forwarded-Host' => 'boese.example', 'X-Forwarded-Proto' => 'https'])->assertOk();
        $this->assertSame('localhost', request()->getHost());
        $this->assertTrue(request()->isSecure());
    }

    public function test_b2_name_nur_durch_die_schule_und_konto_im_nachweis(): void
    {
        app(Demodaten::class)->create();
        $parent = $this->demo('eltern@portal.example');
        $name = $parent->name;
        $this->actingAs($parent)->put('/konto', ['name' => 'Jemand Anders'])->assertStatus(405);
        $this->assertSame($name, $parent->refresh()->name);
    }

    public function test_b3_auskunft_nur_mit_bestaetigung_und_ohne_beendete_beziehung(): void
    {
        app(Demodaten::class)->create();
        $parent = $this->demo('eltern@portal.example');
        $parent->forceFill(['two_factor_secret' => 'JBSWY3DPEHPK3PXP', 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($parent)->get('/konto/meine-daten')->assertRedirect();
        $sections = $this->withSession($this->fresh())->get('/konto/meine-daten')->assertOk()->json('sections');
        $this->assertNotSame([], $sections['relationships']['rows']);
        Guardianship::query()->where('user_id', $parent->id)->update(['ends_on' => today()->subDay()->toDateString()]);
        $sections = $this->get('/konto/meine-daten')->assertOk()->json('sections');
        $this->assertSame([], $sections['relationships']['rows']);
        $this->assertSame([], $sections['reported_absences']['rows']);
    }

    public function test_b4_auskunft_durch_die_administration_ohne_inhalte(): void
    {
        app(Demodaten::class)->create();
        $parent = $this->demo('eltern@portal.example');
        $response = $this->actingAs($this->user('admin'))->withSession($this->fresh())->get("/admin/konten/{$parent->id}/daten")->assertOk();
        $this->assertStringNotContainsString('Zahnarzt', (string) $response->getContent());
        $this->assertSame([['entries' => 1]], $response->json('sections.reported_absences.rows'));
        $this->assertGreaterThan(0, $response->json('sections.sent_messages.rows.0.entries'));
        // vollständig auch nach Ende der Beziehung und Sperre
        $relations = count($response->json('sections.relationships.rows'));
        Guardianship::query()->where('user_id', $parent->id)->update(['ends_on' => today()->subDay()->toDateString()]);
        $parent->update(['is_active' => false]);
        $later = $this->get("/admin/konten/{$parent->id}/daten")->assertOk();
        $this->assertCount($relations, $later->json('sections.relationships.rows'));
        $this->assertSame([['entries' => 1]], $later->json('sections.reported_absences.rows'));
    }

    public function test_b5_verlauf_im_browser_ist_verschluesselt_und_verfaellt(): void
    {
        $user = $this->user();
        $this->actingAs($user)->get('/konto')->assertInertia(fn (AssertableInertia $p) => $p->component('konto/konto'))->assertViewHas('page.encryptHistory', true);
        $this->post('/abmelden')->assertRedirect('/');
        $this->get('/anmelden')->assertViewHas('page.clearHistory', true);
        $this->get('/anmelden')->assertViewHas('page.clearHistory', true);   // auch ohne Abmelden, etwa nach Ablauf der Sitzung
    }

    public function test_b7_datum_der_volljaehrigkeit_ist_pflicht(): void
    {
        $this->actingAs($this->user('admin'))->withSession($this->fresh())->post('/admin/lernende', ['first_name' => 'Mia', 'last_name' => 'Muster'])->assertSessionHasErrors('of_age_on');
    }

    public function test_b8_nach_der_abgabe_der_klasse_ist_der_zugang_weg(): void
    {
        app(Demodaten::class)->create();
        config(['portal.demo' => true]);
        $teacher = $this->demo('lehrperson@portal.example');
        $document = Document::query()->where('created_by_id', $teacher->id)->whereHas('requests')->firstOrFail();
        $request = $document->requests()->firstOrFail();
        $talk = Nachrichten::visible($teacher)->whereNotNull('student_id')->firstOrFail();
        $this->actingAs($teacher)->get("/nachrichten/{$talk->id}")->assertOk();
        $teacher->classes()->detach();
        $this->get("/nachrichten/{$talk->id}")->assertNotFound();
        // niemand liest mehr mit: Die Familie kann nicht ins Leere antworten
        $family = $talk->participants()->whereKeyNot($teacher->id)->firstOrFail();
        $this->actingAs($family)->get("/nachrichten/{$talk->id}")->assertOk()->assertInertia(fn (AssertableInertia $p) => $p->where('darfAntworten', false));
        $this->post("/nachrichten/{$talk->id}", ['body' => 'Hallo'])->assertForbidden();
        $this->actingAs($teacher);
        $this->get("/lehrperson/dokumente/{$document->id}")->assertOk()->assertInertia(fn (AssertableInertia $p) => $p->where('anfragen', []));
        $this->get("/lehrperson/dokumente/{$document->id}/nachweis/{$request->id}")->assertNotFound();
    }

    public function test_b9_demobetrieb_gilt_nur_fuer_beispielkonten(): void
    {
        config(['portal.demo' => true]);
        $real = User::factory()->create(['role' => 'guardian', 'email' => 'person@schule.invalid']);
        $this->assertFalse($real->meetsFactorPolicy());
        $real->delete();
        app(Demodaten::class)->create();
        $this->assertSame([], array_values(array_diff(User::query()->pluck('email')->all(), Demodaten::emails())));
        $this->assertTrue($this->demo('eltern@portal.example')->meetsFactorPolicy());
        config(['portal.demo' => false]);
        $this->assertFalse($this->demo('eltern@portal.example')->meetsFactorPolicy());
        $this->artisan('portal:demo', ['--sperren' => true])->assertSuccessful();
        $this->assertSame(0, User::query()->where('is_active', true)->count());
    }

    public function test_h1_schuldaten_bleiben_bis_zum_ende_des_schuljahrs(): void
    {
        $this->travelTo('2026-09-01 08:00');
        app(Demodaten::class)->create();
        $count = fn (): int => array_column(app(Loeschfristen::class)->run(true), 'anzahl', 'was')['Absenzen'];
        $months = app(Settings::class)->int('loeschfristen.schuldaten_monate');
        $this->travelTo('2027-07-31 08:00');
        $this->travel($months)->months();
        $this->assertSame(0, $count());
        $this->travel(2)->days();
        $this->assertSame(1, $count());
    }

    public function test_v2_einsicht_in_dokumente_steht_im_protokoll(): void
    {
        app(Demodaten::class)->create();
        config(['portal.demo' => true]);
        $teacher = $this->demo('lehrperson@portal.example');
        $document = Document::query()->where('created_by_id', $teacher->id)->whereHas('requests')->firstOrFail();
        $this->actingAs($teacher)->get("/lehrperson/dokumente/{$document->id}")->assertOk();
        $this->get("/lehrperson/dokumente/{$document->id}")->assertOk();
        $this->assertSame(1, DB::table('security_events')->where('action', 'document.viewed')->count());
    }

    public function test_v3_zuteilung_zu_klassen_steht_im_protokoll(): void
    {
        [$old, $new] = [$this->user('teacher'), $this->user('teacher')];
        $class = $this->schoolClass([$old]);
        $save = ['name' => $class->name, 'school_year' => $class->school_year, 'is_active' => true, 'teachers' => [$new->id]];
        $this->actingAs($this->user('admin'))->withSession($this->fresh())->put("/admin/klassen/{$class->id}", $save)->assertSessionHasNoErrors();
        $this->put("/admin/klassen/{$class->id}", $save);   // unverändert: kein weiterer Eintrag
        $events = DB::table('security_events')->where('action', 'like', 'class.teacher_%')->orderBy('id')->pluck('details', 'action')->map(fn (string $d): string => json_decode($d, true)['account'])->all();
        $this->assertEquals(['class.teacher_added' => $new->id, 'class.teacher_removed' => $old->id], $events);
        $this->assertSame(2, DB::table('security_events')->where('action', 'like', 'class.teacher_%')->count());
    }
}
