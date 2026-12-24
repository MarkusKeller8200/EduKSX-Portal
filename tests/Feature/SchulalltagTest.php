<?php

namespace Tests\Feature;

use App\Models\Absence;
use App\Models\Assessment;
use App\Models\Assignment;
use App\Models\JournalEntry;
use App\Models\Notice;
use App\Models\Student;
use App\Models\User;
use App\Support\Schuljahr;
use EduKSX\Core\Settings\Settings;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** Absenzen, Noten, Journal und Aufgaben */
final class SchulalltagTest extends TestCase
{
    private User $teacher;

    private User $parent;

    private User $own;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-10-14 08:00');
        [$this->teacher, $this->parent, $this->own] = [$this->user('teacher'), $this->user(), $this->user('student')];
        $this->student = $this->student($this->schoolClass([$this->teacher]), ['user_id' => $this->own->id]);
        $this->relate($this->parent, $this->student);
    }

    public function test_absenz_melden_bestaetigen_und_mitteilen(): void
    {
        $this->actingAs($this->parent)->post($this->url('absenzen'), $this->absence(['note' => 'Fieber']))->assertSessionHasNoErrors();
        $absence = Absence::query()->sole();
        $this->assertStringNotContainsString('Fieber', (string) DB::table('absences')->value('note_encrypted'));
        $this->assertSame(['absence_reported'], $this->kinds($this->teacher));

        $this->actingAs($this->teacher)->put("/lehrperson/absenzen/{$absence->id}", ['status' => 'confirmed', 'note' => 'Gute Besserung'])->assertSessionHasNoErrors();
        $this->assertSame('confirmed', $absence->refresh()->status);
        $this->assertSame(['absence_decided'], $this->kinds($this->parent));
        $this->assertSame([], $this->kinds($this->teacher));   // erledigt
        $this->actingAs($this->parent)->delete($this->url("absenzen/{$absence->id}"))->assertSessionHasErrors('absenz');
        $this->get($this->url('absenzen'));
        $this->assertSame([], $this->kinds($this->parent));   // auf der Seite gesehen
    }

    public function test_doppelte_meldung_und_zurueckziehen(): void
    {
        $this->actingAs($this->parent)->post($this->url('absenzen'), $this->absence(['day_part' => 'morning']));
        $this->post($this->url('absenzen'), $this->absence(['day_part' => 'afternoon']))->assertSessionHasNoErrors();
        $this->post($this->url('absenzen'), $this->absence(['day_part' => 'morning']))->assertSessionHasErrors('starts_on');
        $this->post($this->url('absenzen'), $this->absence())->assertSessionHasErrors('starts_on');
        $this->delete($this->url('absenzen/'.Absence::query()->where('day_part', 'morning')->sole()->id))->assertSessionHasNoErrors();
        $this->post($this->url('absenzen'), $this->absence(['day_part' => 'morning']))->assertSessionHasNoErrors();
    }

    public function test_jokertage_ohne_begruendung_und_nur_bis_zur_grenze_des_schuljahrs(): void
    {
        $day = fn (string $on, array $more = []) => $this->post($this->url('absenzen'), $this->absence(['kind' => 'free_day', 'starts_on' => $on, 'ends_on' => $on, ...$more]));
        $this->actingAs($this->parent);
        $day('2026-10-20', ['note' => 'privat'])->assertSessionHasNoErrors();
        $this->assertNull(Absence::query()->sole()->note_encrypted);
        $day('2026-11-03', ['ends_on' => '2026-11-04'])->assertSessionHasErrors('ends_on');
        $day('2027-07-05')->assertSessionHasNoErrors();
        $day('2027-06-01')->assertSessionHasErrors('kind');
        $day('2027-08-24')->assertSessionHasNoErrors();   // neues Schuljahr
        app(Settings::class)->set(['absenzen.jokertage' => 3]);
        $day('2027-06-01')->assertSessionHasNoErrors();
        $this->assertSame([2026, 2027], [Schuljahr::of(now()->parse('2027-07-31')), Schuljahr::of(now()->parse('2027-08-01'))]);
    }

    public function test_gesuch_braucht_begruendung(): void
    {
        $this->actingAs($this->parent)->post($this->url('absenzen'), $this->absence(['kind' => 'leave_request']))->assertSessionHasErrors('note');
        $this->post($this->url('absenzen'), $this->absence(['kind' => 'leave_request', 'note' => 'Familienfest']))->assertSessionHasNoErrors();
        $this->post($this->url('absenzen'), $this->absence(['starts_on' => '2026-08-01', 'ends_on' => '2026-08-01']))->assertSessionHasErrors('starts_on');
    }

    public function test_resultate_als_entwurf_dann_veroeffentlicht_und_geaendert(): void
    {
        $class = $this->student->school_class_id;
        $data = ['klasse' => $class, 'kind' => 'exam', 'subject' => 'Mathematik', 'title' => 'Brüche', 'assessed_on' => '2026-10-12', 'veroeffentlichen' => false, 'eintraege' => [['student_id' => $this->student->id, 'note' => 5.25, 'punkte' => '21/25', 'kommentar' => null]]];
        $this->actingAs($this->teacher)->put('/lehrperson/resultate', $data)->assertSessionHasNoErrors();
        $this->assertSame([], $this->kinds($this->parent));
        $before = ['kind' => 'exam', 'subject' => 'Mathematik', 'title' => 'Brüche', 'assessed_on' => '2026-10-12'];
        $this->put('/lehrperson/resultate', [...$data, 'title' => 'Bruchrechnen', 'veroeffentlichen' => true, 'bisher' => $before])->assertSessionHasNoErrors();
        $this->assertSame(['Bruchrechnen'], Assessment::query()->pluck('title')->all());
        $this->assertSame(['assessment'], $this->kinds($this->parent));
        $this->assertSame(['assessment'], $this->kinds($this->own));
        $this->put('/lehrperson/resultate', [...$data, 'title' => 'Bruchrechnen', 'veroeffentlichen' => true]);
        $this->assertCount(1, $this->kinds($this->parent));   // Korrektur meldet nicht nochmals
        $this->put('/lehrperson/resultate', [...$data, 'eintraege' => [['student_id' => $this->student->id, 'note' => 7]]])->assertSessionHasErrors('eintraege.0.note');

        $id = Assessment::query()->sole()->id;
        $this->actingAs($this->parent)->get($this->url('resultate'))->assertInertia(fn (AssertableInertia $p) => $p->where('resultate.0.note', 5.25)->where('resultate.0.gesehen', false)->where('resultate.0.gesehenVon', []));
        $this->post($this->url("resultate/{$id}/gesehen"));
        $this->post($this->url("resultate/{$id}/gesehen"))->assertSessionHasNoErrors();
        $this->actingAs($this->teacher)->get($this->url('resultate'))->assertInertia(fn (AssertableInertia $p) => $p->where('resultate.0.gesehenVon', [$this->parent->name]));

        // geleerte Zeile entfernt den Eintrag
        $this->put('/lehrperson/resultate', [...$data, 'title' => 'Bruchrechnen', 'eintraege' => [['student_id' => $this->student->id, 'note' => null, 'punkte' => '', 'kommentar' => '']]]);
        $this->assertSame(0, Assessment::query()->count());
    }

    public function test_journal_sichtbarkeit_und_eigene_eintraege(): void
    {
        $entry = ['lernende' => [$this->student->id], 'category' => 'praise', 'title' => 'Lob', 'body' => 'Sehr hilfsbereit', 'occurred_on' => '2026-10-13', 'is_visible_to_student' => false];
        $this->actingAs($this->teacher)->post('/lehrperson/journal', $entry)->assertSessionHasNoErrors();
        $this->assertSame(['journal'], $this->kinds($this->parent));
        $this->assertSame([], $this->kinds($this->own));
        $this->assertStringNotContainsString('hilfsbereit', (string) DB::table('journal_entries')->value('body_encrypted'));
        $row = JournalEntry::query()->sole();
        $colleague = $this->user('teacher');
        $this->student->schoolClass->teachers()->attach($colleague);
        $this->actingAs($colleague)->delete("/lehrperson/journal/{$row->id}")->assertNotFound();
        $this->actingAs($this->teacher)->put("/lehrperson/journal/{$row->id}", [...$entry, 'title' => 'Grosses Lob'])->assertSessionHasNoErrors();
        $this->delete("/lehrperson/journal/{$row->id}");
        $this->assertSame(0, JournalEntry::query()->count());
    }

    public function test_aufgabe_abhaken_nur_die_lernende_person(): void
    {
        $this->actingAs($this->teacher)->post('/lehrperson/aufgaben', ['subject' => 'Deutsch', 'title' => 'Lesen', 'due_on' => '2026-10-16', 'klasse' => $this->student->school_class_id])->assertSessionHasNoErrors();
        $id = Assignment::query()->sole()->id;
        $this->actingAs($this->parent)->put($this->url("aufgaben/{$id}"), ['erledigt' => true])->assertForbidden();
        $this->actingAs($this->own)->put($this->url("aufgaben/{$id}"), ['erledigt' => true]);
        $this->put($this->url("aufgaben/{$id}"), ['erledigt' => true])->assertSessionHasNoErrors();
        $this->actingAs($this->parent)->get($this->url('aufgaben'))->assertInertia(fn (AssertableInertia $p) => $p->where('aufgaben.0.erledigt', true)->where('darfAbhaken', false));
        $this->actingAs($this->own)->put($this->url("aufgaben/{$id}"), ['erledigt' => false]);
        $this->assertSame(0, DB::table('assignment_completions')->count());
    }

    public function test_erfassung_ausgeschaltet(): void
    {
        app(Settings::class)->set(['erfassung.aktiv' => false]);
        $this->actingAs($this->teacher)->post('/lehrperson/aufgaben', ['subject' => 'D', 'title' => 'L', 'due_on' => '2026-10-16', 'klasse' => $this->student->school_class_id])->assertForbidden();
        $this->get('/lehrperson/aufgaben')->assertOk();
    }

    public function test_startseiten(): void
    {
        $this->actingAs($this->parent)->post($this->url('absenzen'), $this->absence());
        $this->get('/')->assertOk()->assertInertia(fn (AssertableInertia $p) => $p->component('familie/start')->has('kinder', 1)->where('kinder.0.absenz.status', 'reported'));
        $this->actingAs($this->own)->get('/')->assertInertia(fn (AssertableInertia $p) => $p->component('familie/start')->where('kinder.0.darfMelden', false));
        $this->actingAs($this->teacher)->get('/')->assertInertia(fn (AssertableInertia $p) => $p->component('lehrperson/start')->where('absenzen', 1)->has('heute', 1));
        foreach (["klassen/{$this->student->school_class_id}", 'absenzen', 'absenzen?stand=alle', 'resultate', "resultate/erfassen?klasse={$this->student->school_class_id}", 'journal', 'aufgaben', 'dokumente'] as $path) {
            $this->get("/lehrperson/{$path}")->assertOk();
        }
    }

    private function url(string $path): string
    {
        return "/kinder/{$this->student->id}/{$path}";
    }

    /**
     * @param  array<string, mixed>  $more
     * @return array<string, mixed>
     */
    private function absence(array $more = []): array
    {
        return ['kind' => 'illness', 'starts_on' => '2026-10-14', 'ends_on' => '2026-10-14', 'day_part' => 'full_day', ...$more];
    }

    /** @return list<string> ungelesene Mitteilungen */
    private function kinds(User $user): array
    {
        return Notice::query()->where('user_id', $user->id)->whereNull('read_at')->orderBy('created_at')->pluck('kind')->all();
    }
}
