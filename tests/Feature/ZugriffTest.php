<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Assignment;
use App\Models\Document;
use App\Models\JournalEntry;
use App\Models\Student;
use App\Models\User;
use App\Zugriff\Zugriff;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Wer sieht welches Kind? (docs/KONZEPT-PORTAL.md §4, PO1–PO3) */
final class ZugriffTest extends TestCase
{
    private const PAGES = ['absenzen', 'resultate', 'journal', 'aufgaben'];

    public function test_fremde_kinder_gibt_es_nicht(): void
    {
        $teacher = $this->user('teacher');
        $student = $this->student($this->schoolClass([$teacher]));
        $this->relate($parent = $this->user(), $student);
        foreach (self::PAGES as $page) {
            foreach ([$parent, $teacher] as $allowed) {
                $this->actingAs($allowed)->get("/kinder/{$student->id}/{$page}")->assertOk();
            }
            foreach (['guardian', 'student', 'teacher', 'admin'] as $role) {
                $this->actingAs($this->user($role))->get("/kinder/{$student->id}/{$page}")->assertNotFound();
            }
        }
    }

    /** @param  array<string, mixed>  $relation */
    #[DataProvider('endedRelations')]
    public function test_kein_zugang_ohne_gueltige_beziehung(array $relation): void
    {
        $student = $this->student();
        $this->relate($user = $this->user(), $student, $relation);
        $this->actingAs($user)->get("/kinder/{$student->id}/journal")->assertNotFound();
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function endedRelations(): array
    {
        return ['kein Auskunftsrecht' => [['can_view' => false, 'can_act' => false]], 'beendet' => [['ends_on' => '2020-01-01']]];
    }

    public function test_ab_volljaehrigkeit_sieht_nur_noch_die_lernende_person(): void
    {
        $own = $this->user('student');
        $student = $this->student(null, ['user_id' => $own->id, 'of_age_on' => today()->toDateString()]);
        $this->relate($parent = $this->user(), $student);
        $this->actingAs($parent)->get("/kinder/{$student->id}/resultate")->assertNotFound();
        $this->actingAs($own)->get("/kinder/{$student->id}/resultate")->assertOk();
        $this->assertTrue(Zugriff::mayAct($own, $student));
        $this->assertFalse(Zugriff::mayAct($parent, $student));
        $this->travel(-1)->days();
        $this->assertFalse(Zugriff::mayAct($own, $student->refresh()));
        $this->assertTrue(Zugriff::mayAct($parent, $student));
    }

    public function test_auskunft_ohne_sorgerecht_darf_lesen_aber_nicht_handeln(): void
    {
        $student = $this->student();
        $this->relate($user = $this->user(), $student, ['can_act' => false]);
        $this->actingAs($user)->get("/kinder/{$student->id}/absenzen")->assertOk()->assertInertia(fn (AssertableInertia $p) => $p->where('darfMelden', false));
        $this->post("/kinder/{$student->id}/absenzen", ['kind' => 'illness', 'starts_on' => today()->toDateString(), 'ends_on' => today()->toDateString(), 'day_part' => 'full_day'])->assertForbidden();
    }

    public function test_entwuerfe_und_vertrauliches_bleiben_verborgen(): void
    {
        $own = $this->user('student');
        $student = $this->student($this->schoolClass([$teacher = $this->user('teacher')]), ['user_id' => $own->id]);
        $this->relate($parent = $this->user(), $student);
        Assessment::query()->create(['student_id' => $student->id, 'subject' => 'Deutsch', 'title' => 'Entwurf', 'assessed_on' => today(), 'grade_hundredths' => 450]);
        JournalEntry::query()->create(['student_id' => $student->id, 'category' => 'incident', 'title' => 'Nur Eltern', 'body_encrypted' => 'x', 'occurred_on' => today(), 'is_visible_to_student' => false, 'author_name' => 'L']);
        $count = fn (User $user, string $page, string $prop, int $n) => $this->actingAs($user)->get("/kinder/{$student->id}/{$page}")->assertInertia(fn (AssertableInertia $p) => $p->has($prop, $n));
        $count($parent, 'resultate', 'resultate', 0);
        $count($teacher, 'resultate', 'resultate', 1);
        $count($parent, 'journal', 'eintraege', 1);
        $count($own, 'journal', 'eintraege', 0);
    }

    public function test_administration_sieht_keine_inhalte(): void
    {
        $student = $this->student();
        $this->actingAs($this->user('admin'));
        foreach (["/kinder/{$student->id}", '/nachrichten', '/dokumente'] as $path) {
            $this->get($path)->assertNotFound();
        }
        $this->get('/lehrperson/absenzen')->assertForbidden();
        $this->get('/')->assertRedirect('/admin');
    }

    public function test_bereiche_nur_fuer_ihre_rolle(): void
    {
        $this->get('/nachrichten')->assertRedirect('/anmelden');
        foreach (['guardian', 'student', 'teacher'] as $role) {
            $this->actingAs($this->user($role))->get('/admin')->assertForbidden();
        }
        foreach (['', '/konten', '/klassen', '/lernende', '/dienstkonten', '/protokoll', '/protokoll?art=inhalte', '/betrieb'] as $path) {
            $this->actingAs($this->user('admin'))->get('/admin'.$path)->assertOk();
        }
    }

    public function test_lehrperson_handelt_nur_in_eigenen_klassen(): void
    {
        $foreign = $this->student($class = $this->schoolClass([$this->user('teacher')], 'Fremd'));
        $this->schoolClass([$teacher = $this->user('teacher')]);
        $assignment = Assignment::query()->create(['school_class_id' => $class->id, 'subject' => 'M', 'title' => 'T', 'due_on' => today()]);
        $document = Document::query()->create(['title' => 'T', 'file_name' => 'a.pdf', 'storage_path' => 'x', 'file_size' => 1, 'file_sha256' => str_repeat('a', 64)]);
        $this->actingAs($teacher)->get("/lehrperson/klassen/{$class->id}")->assertNotFound();
        $this->get("/lehrperson/resultate/erfassen?klasse={$class->id}")->assertNotFound();
        $this->get("/lehrperson/dokumente/{$document->id}")->assertNotFound();
        $this->delete("/lehrperson/aufgaben/{$assignment->id}")->assertNotFound();
        $this->post('/lehrperson/journal', ['lernende' => [$foreign->id], 'category' => 'praise', 'title' => 'x', 'body' => 'x', 'occurred_on' => today()->toDateString(), 'is_visible_to_student' => true])->assertSessionHasErrors('lernende');
        $this->put('/lehrperson/resultate', ['klasse' => $class->id, 'kind' => 'exam', 'subject' => 'M', 'title' => 'T', 'assessed_on' => today()->toDateString(), 'veroeffentlichen' => true, 'eintraege' => [['student_id' => $foreign->id, 'note' => 1]]])->assertNotFound();
        $this->assertSame(0, Assessment::query()->count() + JournalEntry::query()->count());
    }

    public function test_einsicht_der_lehrperson_steht_im_protokoll(): void
    {
        $student = $this->student($this->schoolClass([$teacher = $this->user('teacher')]));
        $this->actingAs($teacher);
        foreach (self::PAGES as $page) {
            $this->get("/kinder/{$student->id}/{$page}");
        }
        $this->assertSame(1, DB::table('security_events')->where('action', 'student.viewed')->count());
    }

    public function test_ausgetretene_lernende_verschwinden(): void
    {
        $student = $this->student();
        $this->relate($user = $this->user(), $student);
        Student::query()->whereKey($student->id)->update(['is_active' => false]);
        $this->actingAs($user)->get("/kinder/{$student->id}/journal")->assertNotFound();
    }
}
