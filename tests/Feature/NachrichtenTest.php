<?php

namespace Tests\Feature;

use App\Dienste\Nachrichten;
use App\Models\Conversation;
use App\Models\Notice;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use EduKSX\Core\Settings\Settings;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

final class NachrichtenTest extends TestCase
{
    private User $teacher;

    private User $parent;

    private User $second;

    private User $own;

    private SchoolClass $class;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->teacher, $this->parent, $this->second, $this->own] = [$this->user('teacher'), $this->user(), $this->user('guardian', ['name' => 'Zweites Elternteil']), $this->user('student')];
        $this->class = $this->schoolClass([$this->teacher]);
        $this->student = $this->student($this->class, ['user_id' => $this->own->id]);
        $this->relate($this->parent, $this->student);
        $this->relate($this->second, $this->student, ['can_act' => false]);
    }

    public function test_schreiben_antworten_und_lesestand(): void
    {
        $this->actingAs($this->parent)->post('/nachrichten', $this->message($this->teacher))->assertSessionHasNoErrors();
        $talk = Conversation::query()->sole();
        $this->assertStringNotContainsString('Turnsack', json_encode([DB::table('messages')->first(), DB::table('conversations')->first()], JSON_THROW_ON_ERROR));
        $this->assertSame([1, 0], [Nachrichten::unread($this->teacher), Nachrichten::unread($this->parent)]);
        $this->actingAs($this->teacher)->get("/nachrichten/{$talk->id}")->assertInertia(fn (AssertableInertia $p) => $p->where('nachrichten.0.text', 'Der Turnsack liegt noch im Bus.')->where('darfAntworten', true));
        $this->assertSame(0, Nachrichten::unread($this->teacher));
        $this->assertSame(0, Notice::query()->where('user_id', $this->teacher->id)->whereNull('read_at')->count());
        $this->travel(1)->minutes();
        $this->post("/nachrichten/{$talk->id}", ['body' => 'Danke, ich schaue nach.'])->assertRedirect("/nachrichten/{$talk->id}");
        $this->assertSame(1, Nachrichten::unread($this->parent));
    }

    public function test_eltern_schreiben_nie_anderen_eltern_und_sehen_deren_unterhaltung_nicht(): void
    {
        $this->actingAs($this->parent)->post('/nachrichten', $this->message($this->second))->assertSessionHasErrors('an');
        $this->post('/nachrichten', $this->message($this->teacher, $this->student($this->class)))->assertSessionHasErrors('an');
        $this->actingAs($this->teacher)->post('/nachrichten', ['an' => ["{$this->student->id}:{$this->parent->id}", "{$this->student->id}:{$this->second->id}"], 'betreff' => 'Gespräch', 'body' => 'Hallo'])->assertSessionHasNoErrors();
        $this->assertSame(2, Conversation::query()->count());   // je eine, auch die Eltern sehen sich nicht
        $foreign = Conversation::query()->whereHas('participants', fn ($q) => $q->whereKey($this->second->id))->sole();
        $this->actingAs($this->parent)->get("/nachrichten/{$foreign->id}")->assertNotFound();
        $this->post("/nachrichten/{$foreign->id}", ['body' => 'x'])->assertNotFound();
        $this->get('/nachrichten')->assertInertia(fn (AssertableInertia $p) => $p->has('unterhaltungen', 1));
    }

    public function test_mitteilung_an_die_klasse_ohne_antwort_und_ohne_namen_anderer(): void
    {
        $other = $this->user('guardian', ['name' => 'Fremde Familie']);
        $this->relate($other, $this->student($this->class));
        $this->actingAs($this->teacher)->post('/nachrichten', ['klasse' => $this->class->id, 'gruppe' => 'guardians', 'betreff' => 'Info', 'body' => 'Turnhalle zu'])->assertSessionHasNoErrors();
        $talk = Conversation::query()->sole();
        $this->assertSame(0, Nachrichten::unread($this->own));
        $this->actingAs($this->parent)->get("/nachrichten/{$talk->id}")->assertInertia(fn (AssertableInertia $p) => $p->where('darfAntworten', false)->where('gelesen', null)->where('kopf.mit', $this->teacher->name))->assertDontSee('Fremde Familie');
        $this->post("/nachrichten/{$talk->id}", ['body' => 'x'])->assertForbidden();
        $this->actingAs($this->teacher)->get("/nachrichten/{$talk->id}")->assertInertia(fn (AssertableInertia $p) => $p->where('gelesen', ['gelesen' => 1, 'von' => 3]));
        $this->actingAs($this->parent)->post('/nachrichten', ['klasse' => $this->class->id, 'gruppe' => 'all', 'betreff' => 'x', 'body' => 'x'])->assertForbidden();
    }

    public function test_endet_das_auskunftsrecht_endet_der_zugang(): void
    {
        $this->actingAs($this->teacher)->post('/nachrichten', $this->message($this->parent));
        $talk = Conversation::query()->sole();
        $this->student->guardianships()->where('user_id', $this->parent->id)->update(['can_view' => false, 'can_act' => false]);
        $this->actingAs($this->parent)->get("/nachrichten/{$talk->id}")->assertNotFound();
        $this->actingAs($this->teacher)->post("/nachrichten/{$talk->id}", ['body' => 'x']);
        $this->assertSame(1, Notice::query()->where('user_id', $this->parent->id)->count());   // nur die erste
        $this->assertSame(0, Nachrichten::unread($this->parent));
    }

    public function test_lernende_schreiben_nur_wenn_die_schule_es_erlaubt(): void
    {
        $this->actingAs($this->own)->post('/nachrichten', $this->message($this->teacher))->assertSessionHasNoErrors();
        app(Settings::class)->set(['nachrichten.lernende' => false]);
        $this->post('/nachrichten', $this->message($this->teacher))->assertSessionHasErrors('an');
        $this->get('/nachrichten/neu')->assertInertia(fn (AssertableInertia $p) => $p->where('kontakte', []));
    }

    /** @return array<string, mixed> */
    private function message(User $to, ?Student $about = null): array
    {
        return ['an' => [($about ?? $this->student)->id.':'.$to->id], 'betreff' => 'Turnsack', 'body' => 'Der Turnsack liegt noch im Bus.'];
    }
}
