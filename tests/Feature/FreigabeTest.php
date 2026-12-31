<?php

namespace Tests\Feature;

use App\Dienste\Nachrichten;
use App\Konten\MeineDaten;
use App\Models\Assessment;
use App\Models\Conversation;
use App\Models\Guardianship;
use App\Models\Student;
use App\Models\User;
use App\Zugriff\Zugriff;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** Volljährige geben ihren Eltern den Zugang frei (F5) */
final class FreigabeTest extends TestCase
{
    private User $teacher;

    private User $adult;

    private User $parent;

    private Student $student;

    private Guardianship $relation;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->teacher, $this->adult, $this->parent] = [$this->user('teacher'), $this->user('student'), $this->user()];
        $this->student = $this->student($this->schoolClass([$this->teacher]), ['user_id' => $this->adult->id, 'of_age_on' => today()->toDateString()]);
        $this->relation = $this->relate($this->parent, $this->student);
    }

    public function test_erteilen_und_widerrufen_wirkt_sofort_und_steht_im_protokoll(): void
    {
        $page = "/kinder/{$this->student->id}/resultate";
        $this->actingAs($this->parent)->get($page)->assertNotFound();
        $this->actingAs($this->adult)->get('/konto')->assertInertia(fn (AssertableInertia $p) => $p->has('freigaben', 1)->where('freigaben.0.seit', null)->where('freigaben.0.moeglich', true));
        $this->post($this->url(), ['passwort' => 'falsch'])->assertSessionHasErrors('passwort');
        $this->assertNull(session()->getOldInput('passwort'));
        $this->actingAs($this->parent)->get($page)->assertNotFound();

        $this->grant();
        $this->actingAs($this->parent)->get($page)->assertOk();
        $this->actingAs($this->adult)->delete($this->url())->assertSessionHasNoErrors();
        $this->actingAs($this->parent)->get($page)->assertNotFound();
        $this->assertSame(['consent.granted', 'consent.withdrawn'], DB::table('security_events')->where('action', 'like', 'consent.%')->where('actor_id', $this->adult->id)->orderBy('id')->pluck('action')->all());
    }

    public function test_die_freigabe_gilt_je_person(): void
    {
        $other = $this->user();
        $this->relate($other, $this->student);
        $this->grant();
        $this->assertSame([$this->parent->id], Zugriff::guardians($this->student)->pluck('id')->all());
        $this->actingAs($other)->get("/kinder/{$this->student->id}/absenzen")->assertNotFound();
    }

    public function test_eltern_lesen_nur(): void
    {
        $result = Assessment::query()->create(['student_id' => $this->student->id, 'subject' => 'Deutsch', 'title' => 'Aufsatz', 'assessed_on' => today(), 'grade_hundredths' => 500, 'published_at' => now()]);
        $this->grant();
        $this->actingAs($this->parent)->get($url = "/kinder/{$this->student->id}/absenzen")->assertInertia(fn (AssertableInertia $p) => $p->where('darfMelden', false)->where('darfBestaetigen', false));
        $this->post($url, ['kind' => 'illness', 'starts_on' => today()->toDateString(), 'ends_on' => today()->toDateString(), 'day_part' => 'full_day'])->assertForbidden();
        $this->post("/kinder/{$this->student->id}/resultate/{$result->id}/gesehen")->assertForbidden();
        $this->get('/')->assertInertia(fn (AssertableInertia $p) => $p->where('kinder.0.resultate', 0)->where('kinder.0.darfMelden', false));
        $this->assertSame([$this->adult->id], Zugriff::signers($this->student)->pluck('id')->all());
        $this->actingAs($this->adult)->post("/kinder/{$this->student->id}/resultate/{$result->id}/gesehen")->assertRedirect();
    }

    /** Die volljährige Person sähe nicht, was Lehrperson und Eltern über sie schreiben */
    public function test_unterhaltungen_ueber_volljaehrige_bleiben_beendet(): void
    {
        $this->student->update(['of_age_on' => today()->addDay()->toDateString()]);
        $this->actingAs($this->teacher)->post('/nachrichten', ['an' => ["{$this->student->id}:{$this->parent->id}"], 'betreff' => 'Gespräch', 'body' => 'Dienstag?'])->assertSessionHasNoErrors();
        $talk = Conversation::query()->sole();
        $this->actingAs($this->parent)->get("/nachrichten/{$talk->id}")->assertOk();
        $this->travel(1)->days();
        $this->grant();
        $this->actingAs($this->parent)->get("/nachrichten/{$talk->id}")->assertNotFound();
        $this->assertSame([], app(Nachrichten::class)->contacts($this->parent));
        $this->assertSame(["{$this->student->id}:{$this->adult->id}"], array_keys(app(Nachrichten::class)->contacts($this->teacher)));
        $this->actingAs($this->teacher)->post("/nachrichten/{$talk->id}", ['body' => 'Noch da?'])->assertForbidden();
    }

    public function test_nur_die_volljaehrige_person_selbst_entscheidet(): void
    {
        foreach ([$this->parent, $this->teacher, $this->user('admin'), $this->user('student')] as $other) {
            $this->actingAs($other)->post($this->url(), ['passwort' => UserFactory::PASSWORD])->assertNotFound();
        }
        $this->student->update(['of_age_on' => today()->addDay()->toDateString()]);
        $this->actingAs($this->adult)->post($this->url(), ['passwort' => UserFactory::PASSWORD])->assertNotFound();
        $this->get('/konto')->assertInertia(fn (AssertableInertia $p) => $p->where('freigaben', null));
        $this->actingAs($this->parent)->get('/konto')->assertInertia(fn (AssertableInertia $p) => $p->where('freigaben', null));
        $this->assertNull($this->relation->refresh()->consented_at);
    }

    public function test_die_freigabe_geht_nie_auf_eine_andere_person_ueber(): void
    {
        $this->grant();
        $this->relation->refresh()->update(['relation' => 'other']);
        $this->assertNotNull($this->relation->refresh()->consented_at);
        $this->relation->update(['user_id' => $this->user()->id]);
        $this->assertNull($this->relation->refresh()->consented_at);
        $this->relation->update(['user_id' => $this->parent->id]);
        $this->grant();
        $this->relation->refresh()->update(['can_view' => false, 'can_act' => false]);
        $this->assertNull($this->relation->refresh()->consented_at);
        $this->actingAs($this->adult)->post($this->url(), ['passwort' => UserFactory::PASSWORD])->assertNotFound();
    }

    /** W1, W2, W9 */
    public function test_wer_neu_verbunden_ist_braucht_eine_neue_freigabe(): void
    {
        $this->grant();
        $this->relation->refresh()->update(['ends_on' => today()->addDays(5)->toDateString()]);
        $this->assertNotNull($this->relation->refresh()->consented_at);
        $this->travel(6)->days();
        $this->relation->update(['ends_on' => null]);
        $this->assertNull($this->relation->refresh()->consented_at);

        $this->grant();
        $this->student->update(['user_id' => $this->user('student')->id]);
        $this->assertNull($this->relation->refresh()->consented_at);

        $this->student->update(['user_id' => $this->adult->id]);
        $this->parent->update(['is_active' => false]);
        $this->actingAs($this->adult)->post($this->url(), ['passwort' => UserFactory::PASSWORD])->assertNotFound();
    }

    public function test_die_auskunft_nennt_die_freigabe(): void
    {
        $this->grant();
        $data = $this->actingAs($this->adult)->withSession(['angemeldet_am' => now()->getTimestamp()])->get('/konto/meine-daten')->assertOk()->json('sections');
        $this->assertSame($this->parent->name, $data['releases']['rows'][0]['name']);
        $this->assertNotNull(MeineDaten::export($this->parent)['sections']['relationships']['rows'][0]['released_at']);
    }

    private function grant(): void
    {
        $this->actingAs($this->adult)->post($this->url(), ['passwort' => UserFactory::PASSWORD])->assertSessionHasNoErrors()->assertRedirect();
    }

    private function url(): string
    {
        return "/konto/freigaben/{$this->relation->id}";
    }
}
