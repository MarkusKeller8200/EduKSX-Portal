<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Notice;
use App\Models\Poll;
use App\Models\PollAnswer;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

final class UmfragenTest extends TestCase
{
    private User $teacher;

    private User $parent;

    private User $other;

    private SchoolClass $class;

    private Student $child;

    private Student $foreign;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setTime(9, 0));
        [$this->teacher, $this->parent, $this->other] = [$this->user('teacher'), $this->user(), $this->user('guardian', ['name' => 'Fremde Familie'])];
        $this->class = $this->schoolClass([$this->teacher]);
        [$this->child, $this->foreign] = [$this->student($this->class), $this->student($this->class, ['first_name' => 'Noah'])];
        $this->relate($this->parent, $this->child);
        $this->relate($this->other, $this->foreign);
    }

    public function test_umfrage_beantworten_aendern_und_auswerten(): void
    {
        $talk = $this->ask(['frage' => 'choice', 'antworten' => ['Dienstag', 'Donnerstag']]);
        [$first, $second] = $this->optionIds();
        $this->actingAs($this->other)->put("/nachrichten/{$talk->id}/umfrage", ['person' => $this->foreign->id, 'auswahl' => $first])->assertSessionHasNoErrors();
        $this->actingAs($this->parent)->get("/nachrichten/{$talk->id}")->assertDontSee('Fremde Familie')->assertDontSee('Noah')->assertInertia(fn (AssertableInertia $p) => $p
            ->where('auswertung', null)->has('frage.optionen', 2)->missing('frage.optionen.0.antworten')->missing('frage.ausstehend')->has('frage.personen', 1)->where('frage.personen.0.antwort', null));
        $this->put("/nachrichten/{$talk->id}/umfrage", ['person' => $this->child->id, 'auswahl' => $first])->assertSessionHasNoErrors();
        $this->put("/nachrichten/{$talk->id}/umfrage", ['person' => $this->child->id, 'auswahl' => $second])->assertSessionHasNoErrors();
        $this->assertSame(2, PollAnswer::query()->count());
        $this->actingAs($this->teacher)->get("/nachrichten/{$talk->id}")->assertInertia(fn (AssertableInertia $p) => $p->where('frage', null)
            ->has('auswertung.optionen.0.antworten', 1)->where('auswertung.optionen.1.antworten.0.name', "{$this->parent->name} (Mia Muster)")->where('auswertung.ausstehend', []));
        $this->actingAs($this->parent)->put("/nachrichten/{$talk->id}/umfrage", ['person' => $this->child->id, 'auswahl' => null])->assertSessionHasNoErrors();
        $this->actingAs($this->teacher)->get("/nachrichten/{$talk->id}")->assertInertia(fn (AssertableInertia $p) => $p->where('auswertung.ausstehend', ["{$this->parent->name} (Mia Muster)"]));
    }

    public function test_ein_termin_wird_nur_einmal_vergeben(): void
    {
        $talk = $this->ask($this->slots());
        [$first, $second] = $this->optionIds();
        $this->actingAs($this->parent)->put("/nachrichten/{$talk->id}/umfrage", ['person' => $this->child->id, 'auswahl' => $first])->assertSessionHasNoErrors();
        $this->put("/nachrichten/{$talk->id}/umfrage", ['person' => $this->child->id, 'auswahl' => $first])->assertSessionHasNoErrors();   // doppelt getippt
        $this->actingAs($this->other)->get("/nachrichten/{$talk->id}")->assertInertia(fn (AssertableInertia $p) => $p->has('frage.optionen', 1)->where('frage.optionen.0.id', $second));
        $this->put("/nachrichten/{$talk->id}/umfrage", ['person' => $this->foreign->id, 'auswahl' => $first])->assertSessionHasErrors('antwort');
        // Umbuchen gibt den ersten Termin frei
        $this->actingAs($this->parent)->put("/nachrichten/{$talk->id}/umfrage", ['person' => $this->child->id, 'auswahl' => $second])->assertSessionHasNoErrors();
        $this->actingAs($this->other)->put("/nachrichten/{$talk->id}/umfrage", ['person' => $this->foreign->id, 'auswahl' => $first])->assertSessionHasNoErrors();
        // Auch an der Sperre vorbei lässt die Datenbank keine zweite Buchung zu
        $this->expectException(UniqueConstraintViolationException::class);
        PollAnswer::query()->where('user_id', $this->parent->id)->update(['poll_option_id' => $first]);
    }

    public function test_frist_beenden_und_freigeben(): void
    {
        $talk = $this->ask($this->slots());
        [$first] = $this->optionIds();
        $answer = fn () => $this->actingAs($this->parent)->put("/nachrichten/{$talk->id}/umfrage", ['person' => $this->child->id, 'auswahl' => $first]);
        $answer()->assertSessionHasNoErrors();
        $booking = PollAnswer::query()->sole();
        $this->delete("/nachrichten/{$talk->id}/umfrage/{$booking->id}")->assertNotFound();
        $this->post("/nachrichten/{$talk->id}/umfrage/beenden")->assertNotFound();
        Notice::query()->delete();
        $this->actingAs($this->teacher)->delete("/nachrichten/{$talk->id}/umfrage/{$booking->id}")->assertSessionHasNoErrors();
        $this->assertSame([0, 1], [PollAnswer::query()->count(), Notice::query()->where('user_id', $this->parent->id)->count()]);
        Poll::query()->update(['closes_on' => today()->toDateString()]);   // am letzten Tag geht es noch
        $answer()->assertSessionHasNoErrors();
        $this->assertSame(1, PollAnswer::query()->count());
        Poll::query()->update(['closes_on' => today()->subDay()->toDateString()]);
        $answer()->assertSessionHasErrors('antwort');
        Poll::query()->update(['closes_on' => today()->addDay()->toDateString()]);
        $this->actingAs($this->teacher)->post("/nachrichten/{$talk->id}/umfrage/beenden");
        $answer()->assertSessionHasErrors('antwort');
        $this->get("/nachrichten/{$talk->id}")->assertInertia(fn (AssertableInertia $p) => $p->where('frage.offen', false)->has('frage.optionen', 1));   // nur der eigene Termin
    }

    public function test_nur_eigene_kinder_der_klasse_und_nie_eltern_volljaehriger(): void
    {
        $talk = $this->ask(['frage' => 'choice', 'antworten' => ['Ja', 'Nein']]);
        [$yes] = $this->optionIds();
        $this->actingAs($this->parent)->put("/nachrichten/{$talk->id}/umfrage", ['person' => $this->foreign->id, 'auswahl' => $yes])->assertNotFound();
        $this->actingAs($this->user())->put("/nachrichten/{$talk->id}/umfrage", ['person' => $this->child->id, 'auswahl' => $yes])->assertNotFound();
        $this->actingAs($this->user('teacher'))->post("/nachrichten/{$talk->id}/umfrage/beenden")->assertNotFound();
        $this->child->update(['of_age_on' => today()->toDateString()]);
        $this->child->guardianships()->update(['consented_at' => now()]);
        $this->actingAs($this->parent)->put("/nachrichten/{$talk->id}/umfrage", ['person' => $this->child->id, 'auswahl' => $yes])->assertNotFound();
        $this->get("/nachrichten/{$talk->id}")->assertInertia(fn (AssertableInertia $p) => $p->where('frage.personen', []));
        // Klassenwechsel: keine Antwort mehr, und die Lehrperson sieht den Namen nicht mehr
        $this->actingAs($this->other)->put("/nachrichten/{$talk->id}/umfrage", ['person' => $this->foreign->id, 'auswahl' => $yes])->assertSessionHasNoErrors();
        $this->foreign->update(['school_class_id' => $this->schoolClass([], '6b')->id]);
        $this->put("/nachrichten/{$talk->id}/umfrage", ['person' => $this->foreign->id, 'auswahl' => null])->assertNotFound();
        $this->actingAs($this->teacher)->get("/nachrichten/{$talk->id}")->assertInertia(fn (AssertableInertia $p) => $p->where('auswertung.optionen.0.antworten.0.name', null)->where('auswertung.ausstehend', []));
    }

    public function test_ohne_klasse_endet_der_zugriff_auf_beiden_seiten(): void
    {
        $talk = $this->ask($this->slots());
        [$first, $second] = $this->optionIds();
        $this->actingAs($this->parent)->put("/nachrichten/{$talk->id}/umfrage", ['person' => $this->child->id, 'auswahl' => $first])->assertSessionHasNoErrors();
        $this->child->guardianships()->update(['can_view' => false, 'can_act' => false]);
        $this->get("/nachrichten/{$talk->id}")->assertDontSee($second)->assertInertia(fn (AssertableInertia $p) => $p->where('frage.personen', [])->has('frage.optionen', 1));
        $this->class->assignTeachers([]);
        $this->actingAs($this->teacher)->delete("/nachrichten/{$talk->id}/umfrage/".PollAnswer::query()->sole()->id)->assertNotFound();
        $this->post("/nachrichten/{$talk->id}/umfrage/beenden")->assertNotFound();
        $this->assertSame([1, null], [PollAnswer::query()->count(), Poll::query()->sole()->closed_at]);
    }

    public function test_unbrauchbare_fragen_werden_abgewiesen(): void
    {
        $day = today()->addDays(10)->toDateString();
        $slot = fn (string $from, string $to): array => ['von' => "{$day}T{$from}", 'bis' => "{$day}T{$to}"];
        foreach ([
            'antworten' => ['frage' => 'choice', 'antworten' => ['Ja']],
            'antworten.1' => ['frage' => 'choice', 'antworten' => ['Ja', 'ja']],
            'termine' => ['frage' => 'appointment', 'termine' => [$slot('10:00', '10:20'), $slot('10:10', '10:30')]],
            'frage_bis' => ['frage' => 'appointment', 'termine' => [$slot('10:00', '10:20')], 'frage_bis' => today()->addDays(11)->toDateString()],
            'termine.0.von' => ['frage' => 'appointment', 'termine' => [['von' => today()->format('Y-m-d').'T08:00', 'bis' => today()->format('Y-m-d').'T08:20']]],
        ] as $field => $form) {
            $this->actingAs($this->teacher)->post('/nachrichten', $this->form($form))->assertSessionHasErrors($field);
        }
        $this->assertSame(0, Conversation::query()->count());
        $this->post('/nachrichten', $this->form(['frage' => '']))->assertSessionHasNoErrors();
        $this->assertSame(0, Poll::query()->count());
    }

    /** @param  array<string, mixed>  $poll */
    private function ask(array $poll): Conversation
    {
        $this->actingAs($this->teacher)->post('/nachrichten', $this->form($poll))->assertSessionHasNoErrors();

        return Conversation::query()->sole();
    }

    /** @return list<string> */
    private function optionIds(): array
    {
        return array_values(Poll::query()->sole()->options()->pluck('id')->all());
    }

    /**
     * @param  array<string, mixed>  $poll
     * @return array<string, mixed>
     */
    private function form(array $poll): array
    {
        return ['klasse' => $this->class->id, 'gruppe' => 'guardians', 'betreff' => 'Frage', 'body' => 'Bitte antworten', 'frage_bis' => today()->addDays(5)->toDateString(), ...$poll];
    }

    /** @return array<string, mixed> */
    private function slots(): array
    {
        $day = today()->addDays(10)->toDateString();

        return ['frage' => 'appointment', 'termine' => [['von' => "{$day}T10:20", 'bis' => "{$day}T10:40"], ['von' => "{$day}T10:00", 'bis' => "{$day}T10:20"]]];
    }
}
