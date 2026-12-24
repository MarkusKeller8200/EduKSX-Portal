<?php

namespace Tests\Feature;

use App\Models\Absence;
use App\Models\Document;
use App\Models\Message;
use App\Models\Student;
use App\Models\User;
use App\Support\Demodaten;
use App\Support\Loeschfristen;
use EduKSX\Core\Settings\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class DatenschutzTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        app(Demodaten::class)->create();
    }

    public function test_meine_daten_enthaelt_eigenes_und_nichts_fremdes(): void
    {
        config(['portal.demo' => true]);
        $parent = User::query()->where('email', 'eltern@portal.example')->sole();
        $response = $this->actingAs($parent)->get('/konto/meine-daten')->assertOk()->assertDownload();
        $sections = $response->json('sections');
        foreach (['account', 'relationships', 'reported_absences', 'sent_messages', 'conversations', 'notices', 'authorship'] as $name) {
            $this->assertNotSame([], $sections[$name]['rows'], $name);
        }
        $this->assertSame('Zahnarzt um 9 Uhr', $sections['reported_absences']['rows'][0]['note']);
        foreach (['eltern2@', 'Robin', (string) $parent->password, 'Passt Ihnen der kommende'] as $foreign) {
            $this->assertStringNotContainsString($foreign, (string) $response->getContent());
        }
        $own = User::query()->where('email', 'lernende@portal.example')->sole();
        $rows = $this->actingAs($own)->get('/konto/meine-daten')->json('sections.student_record.rows');
        $this->assertContains('assessment', array_column($rows, 'type'));
        $this->assertNotContains('Hausaufgabenheft', array_column($rows, 'title'));   // für Lernende nicht freigegeben
    }

    public function test_loeschfristen_erst_nach_dem_einschalten_und_mit_datei(): void
    {
        $counts = fn (): array => [Absence::query()->count(), Message::query()->count(), Document::query()->count(), count(Storage::disk('local')->allFiles('dokumente'))];
        $before = $counts();
        $this->travel(25)->months();
        $this->artisan('portal:loeschfristen')->assertSuccessful();
        $this->assertSame($before, $counts());
        app(Settings::class)->set(['loeschfristen.aktiv' => true]);
        $preview = array_column(app(Loeschfristen::class)->run(true), 'anzahl', 'was');
        $this->artisan('portal:loeschfristen')->assertSuccessful();
        $this->assertSame([0, 0, 0, 0], $counts());
        $this->assertSame([1, 2, 2], [$preview['Absenzen'], $preview['Unterhaltungen'], $preview['Dokumente mit Unterschriften']]);
        $this->assertGreaterThan(0, Student::query()->count());
    }

    public function test_gesperrtes_konto_wird_nach_der_frist_geloescht(): void
    {
        $teacher = User::query()->where('email', 'lehrperson@portal.example')->sole();
        $teacher->update(['is_active' => false]);
        $this->travel(13)->months();
        app(Settings::class)->set(['loeschfristen.aktiv' => true]);
        $this->artisan('portal:loeschfristen')->assertSuccessful();
        $this->assertNull(User::query()->find($teacher->id));
        $this->assertSame(0, DB::table('class_teachers')->where('user_id', $teacher->id)->count());
    }

    public function test_verlauf_enthaelt_keine_klartexte(): void
    {
        $changes = (string) DB::table('data_changes')->pluck('changes')->implode(' ');
        $this->assertStringNotContainsString('Zahnarzt', $changes);
        $this->assertStringNotContainsString('Mia', $changes);
        $this->assertStringNotContainsString('appointment', $changes);
    }
}
