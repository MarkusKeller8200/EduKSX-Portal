<?php

namespace Tests\Feature;

use App\Konten\MeineRechte;
use App\Models\Absence;
use App\Models\Assessment;
use App\Models\Notice;
use App\Models\Student;
use App\Models\User;
use App\Zugriff\Zugriff;
use EduKSX\Core\Service\ServiceAccounts;
use Tests\TestCase;

final class SchnittstelleTest extends TestCase
{
    public function test_stammdaten_und_schuldaten_liefern(): void
    {
        $this->withToken($this->key(['portal:master_data.write', 'portal:school_records.write']));
        $class = ['name' => '5a', 'school_year' => 2026, 'teachers' => [['email' => 'lea@schule.example', 'name' => 'Lea Beispiel']]];
        $this->putJson('/api/v1/classes/k-5a', $class)->assertCreated();
        $this->putJson('/api/v1/classes/k-5a', $class)->assertOk();
        $this->putJson('/api/v1/students/lp-1', ['first_name' => 'Mia', 'last_name' => 'Muster', 'class_ref' => 'gibt-es-nicht'])->assertUnprocessable();
        $this->putJson('/api/v1/students/lp-1', ['first_name' => 'Mia', 'last_name' => 'Muster', 'class_ref' => 'k-5a', 'of_age_on' => '2033-01-01'])->assertCreated();
        $relation = ['student_ref' => 'lp-1', 'email' => 'Kim@eltern.example', 'name' => 'Kim Muster', 'relation' => 'parent', 'can_view' => true, 'can_act' => true];
        $this->putJson('/api/v1/guardianships/b-1', [...$relation, 'can_view' => false])->assertUnprocessable();
        $this->putJson('/api/v1/guardianships/b-1', [...$relation, 'email' => 'lea@schule.example'])->assertUnprocessable();   // andere Rolle
        $this->putJson('/api/v1/guardianships/b-1', $relation)->assertCreated();
        $parent = User::query()->where('email', 'kim@eltern.example')->sole();
        $student = Student::query()->sole();
        $this->assertTrue(Zugriff::mayAct($parent, $student));
        $this->assertTrue(Zugriff::students(User::query()->where('email', 'lea@schule.example')->sole())->whereKey($student->id)->exists());

        $result = ['student_ref' => 'lp-1', 'kind' => 'exam', 'subject' => 'Mathematik', 'title' => 'Brüche', 'assessed_on' => '2026-10-12', 'grade' => 5.25, 'is_published' => false];
        $this->putJson('/api/v1/assessments/p-1', $result)->assertCreated();
        $this->assertSame(0, Notice::query()->count());
        $this->putJson('/api/v1/assessments/p-1', [...$result, 'is_published' => true])->assertOk()->assertJsonPath('data.grade', 5.25);
        $this->assertSame(1, Notice::query()->where('user_id', $parent->id)->count());
        $this->putJson('/api/v1/journal-entries/j-1', ['student_ref' => 'lp-1', 'category' => 'praise', 'title' => 'x', 'body' => 'x', 'occurred_on' => '2026-10-12', 'author_name' => 'Lea', 'is_visible_to_student' => true])->assertCreated();
        $task = ['class_ref' => 'k-5a', 'subject' => 'D', 'title' => 'Lesen', 'due_on' => '2026-12-18'];
        $this->putJson('/api/v1/assignments/a-1', $task)->assertCreated();
        $this->putJson('/api/v1/assignments/a-2', [...$task, 'student_ref' => 'lp-1'])->assertUnprocessable();
        $this->assertSame(3, Notice::query()->where('user_id', $parent->id)->count());

        $this->deleteJson('/api/v1/assessments/p-1')->assertNoContent();
        $this->assertSame(0, Assessment::query()->count());
        $this->deleteJson('/api/v1/guardianships/b-1')->assertNoContent();
        $this->assertFalse(Zugriff::students($parent)->whereKey($student->id)->exists());
        $this->deleteJson('/api/v1/students/lp-1')->assertNoContent();
        $this->assertFalse($student->refresh()->is_active);
    }

    public function test_absenzen_lesen_und_entscheiden(): void
    {
        $this->relate($parent = $this->user(), $student = $this->student(null, ['external_ref' => 'lp-1']));
        $absence = Absence::query()->create(['student_id' => $student->id, 'kind' => 'illness', 'starts_on' => '2026-10-12', 'ends_on' => '2026-10-13', 'note_encrypted' => 'Fieber']);
        $this->withToken($this->key(['portal:absences.read', 'portal:absences.write', 'portal:signature_requests.read']));
        $this->getJson('/api/v1/absences?status=reported&from=2026-10-13&student_ref=lp-1')->assertOk()->assertJsonPath('data.0.note', 'Fieber')->assertHeader('Cache-Control', 'no-store, private');
        $this->getJson('/api/v1/absences?from=2026-10-14')->assertJsonCount(0, 'data');
        $this->patchJson("/api/v1/absences/{$absence->id}", ['status' => 'confirmed'])->assertStatus(428);
        $this->patchJson("/api/v1/absences/{$absence->id}", ['status' => 'confirmed'], ['If-Match' => "\"{$absence->id}.9\""])->assertStatus(412);
        $this->patchJson("/api/v1/absences/{$absence->id}", ['status' => 'confirmed'], ['If-Match' => "\"{$absence->id}.1\""])->assertOk()->assertJsonPath('data.lock_version', 2);
        $this->assertSame(1, Notice::query()->where('user_id', $parent->id)->count());
        $this->putJson('/api/v1/absences/by-ref/t-1', ['student_ref' => 'lp-1', 'kind' => 'other', 'starts_on' => '2026-10-20', 'ends_on' => '2026-10-20', 'day_part' => 'morning', 'status' => 'confirmed'])->assertCreated();
        $this->getJson('/api/v1/signature-requests')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_ohne_schluessel_oder_recht_kein_zugriff(): void
    {
        $this->getJson('/api/v1/absences')->assertUnauthorized();
        $this->withToken($this->key(['portal:absences.read']));
        $this->putJson('/api/v1/classes/x', ['name' => 'x', 'school_year' => 2026])->assertForbidden();
        $this->getJson('/api/v1/signature-requests')->assertForbidden();
        $this->assertSame(0, Student::query()->count());
    }

    public function test_unterlagen_sind_oeffentlich(): void
    {
        $this->getJson('/api/openapi.json')->assertOk()->assertJsonPath('info.x-eduksx-module', 'portal');
        $this->get('/api/docs')->assertOk();
    }

    /** V1: «Wer Ihre Angaben sieht» nennt angeschlossene Programme, sobald eines Absenzen lesen darf */
    public function test_meine_rechte_nennen_angeschlossene_programme(): void
    {
        $connected = fn (): bool => str_contains(implode(' ', MeineRechte::for($this->user())['sieht']), 'Angeschlossene Programme');
        $this->key(['portal:master_data.write']);
        $this->assertFalse($connected());
        $this->key(['portal:absences.read']);
        $this->assertTrue($connected());
    }

    /** @param  list<string>  $scopes */
    private function key(array $scopes): string
    {
        $admin = $this->user('admin');
        $accounts = app(ServiceAccounts::class);

        return $accounts->createToken($admin, $accounts->create($admin, 'Test', 'Test', $scopes), 'Test', 30)['plain'];
    }
}
