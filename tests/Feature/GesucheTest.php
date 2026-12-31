<?php

namespace Tests\Feature;

use App\Konten\MeineRechte;
use App\Models\Absence;
use App\Models\Notice;
use App\Models\Student;
use App\Models\User;
use EduKSX\Core\Settings\Settings;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** Schulleitung entscheidet über Gesuche; «Meine Rechte» sagt dasselbe, was das Portal tut */
final class GesucheTest extends TestCase
{
    private User $teacher;

    private User $parent;

    private User $principal;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->teacher, $this->parent, $this->principal] = [$this->user('teacher'), $this->user(), $this->user('principal')];
        $this->student = $this->student($this->schoolClass([$this->teacher]));
        $this->relate($this->parent, $this->student);
    }

    public function test_schulleitung_sieht_und_entscheidet_nur_gesuche(): void
    {
        app(Settings::class)->set(['absenzen.schulleitung' => true]);
        [$leave, $illness] = [$this->report('leave_request'), $this->report('illness', 40)];
        $this->assertSame([1, 1], [Notice::query()->where('user_id', $this->principal->id)->where('kind', 'leave_requested')->count(), Notice::query()->where('user_id', $this->teacher->id)->where('target_id', $leave->id)->count()]);
        $this->actingAs($this->teacher)->put("/lehrperson/absenzen/{$leave->id}", ['status' => 'confirmed'])->assertForbidden();
        $this->put("/lehrperson/absenzen/{$illness->id}", ['status' => 'confirmed'])->assertRedirect();

        $this->actingAs($this->principal)->get('/schulleitung/gesuche')->assertInertia(fn (AssertableInertia $p) => $p->has('absenzen', 1)->where('absenzen.0.id', $leave->id));
        $this->put("/schulleitung/gesuche/{$illness->id}", ['status' => 'rejected'])->assertNotFound();
        $this->put("/schulleitung/gesuche/{$leave->id}", ['status' => 'confirmed', 'note' => 'Bewilligt'])->assertRedirect();
        $this->assertSame('confirmed', $leave->refresh()->status);
        $this->assertSame(1, Notice::query()->where('user_id', $this->parent->id)->where('kind', 'absence_decided')->where('target_id', $leave->id)->count());
        foreach (["/kinder/{$this->student->id}/resultate", "/kinder/{$this->student->id}/absenzen", '/lehrperson/absenzen', '/nachrichten', '/dokumente', '/admin'] as $page) {
            $this->assertContains($this->get($page)->status(), [403, 404], $page);
        }
        foreach ([$this->teacher, $this->parent, $this->user('admin')] as $other) {
            $this->actingAs($other)->get('/schulleitung/gesuche')->assertForbidden();
        }
    }

    public function test_ohne_schulleitung_entscheidet_die_lehrperson(): void
    {
        $leave = $this->report('leave_request');
        $this->actingAs($this->principal)->get('/schulleitung/gesuche')->assertInertia(fn (AssertableInertia $p) => $p->has('absenzen', 0));
        // Eingeschaltet, aber niemand da, der entscheiden könnte
        app(Settings::class)->set(['absenzen.schulleitung' => true]);
        $this->principal->forceFill(['is_active' => false])->save();
        $this->actingAs($this->teacher)->put("/lehrperson/absenzen/{$leave->id}", ['status' => 'rejected'])->assertRedirect();
        $this->assertSame('rejected', $leave->refresh()->status);
    }

    public function test_meine_rechte_nennen_kinder_und_sorgerecht(): void
    {
        $second = $this->user();
        $this->relate($second, $this->student, ['can_act' => false, 'ends_on' => today()->addMonth()->toDateString()]);
        $this->actingAs($this->parent)->get('/konto')->assertInertia(fn (AssertableInertia $p) => $p->has('rechte.bezug', 1)->where('rechte.bezug.0.name', 'Mia Muster')->where('rechte.bezug.0.darf', ['Angaben lesen', 'Absenzen melden', 'Dokumente unterschreiben']));
        $this->actingAs($second)->get('/konto')->assertInertia(fn (AssertableInertia $p) => $p->where('rechte.bezug.0.darf', ['Angaben lesen'])->where('rechte.bezug.0.bis', today()->addMonth()->toDateString()));
        $this->actingAs($this->user())->get('/konto')->assertInertia(fn (AssertableInertia $p) => $p->has('rechte.bezug', 0));
        $this->actingAs($this->teacher)->get('/konto')->assertInertia(fn (AssertableInertia $p) => $p->where('rechte.bezug.0.name', 'Klasse 5a'));
    }

    /** «Wer Ihre Angaben sieht» (#27) folgt dem Zugriff: Die Schulleitung steht nur da, wenn sie über Gesuche entscheidet. */
    public function test_meine_rechte_nennen_wer_die_eigenen_angaben_sieht(): void
    {
        $seen = fn (User $user): string => implode("\n", MeineRechte::for($user)['sieht']);
        app(Settings::class)->set(['absenzen.schulleitung' => false]);
        $this->assertStringNotContainsString('Schulleitung', $seen($this->parent));
        app(Settings::class)->set(['absenzen.schulleitung' => true]);
        $this->assertStringContainsString('Schulleitung: Ihre Gesuche', $seen($this->parent));
        foreach (['guardian', 'student', 'teacher', 'principal', 'admin'] as $role) {
            $this->assertStringContainsString('Schulverwaltung: ', $seen($this->user($role)));
        }
    }

    private function report(string $kind, int $inDays = 20): Absence
    {
        $day = today()->addDays($inDays)->toDateString();
        $this->actingAs($this->parent)->post("/kinder/{$this->student->id}/absenzen", ['kind' => $kind, 'starts_on' => $day, 'ends_on' => $day, 'day_part' => 'full_day', 'note' => 'Familienfest'])->assertSessionHasNoErrors();

        return Absence::query()->where('kind', $kind)->sole();
    }
}
