<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\Student;
use App\Models\User;
use App\Support\Sicherung;
use EduKSX\Core\Backup\BackupCipher;
use EduKSX\Core\Backup\BackupRestore;
use EduKSX\Core\Backup\BackupStore;
use EduKSX\Core\Erasure\ErasureRegister;
use EduKSX\Core\Settings\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

final class SicherungTest extends TestCase
{
    private string $folder;

    private string $keypair;

    private User $parent;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->folder = sys_get_temp_dir().'/portal-sicherung-'.bin2hex(random_bytes(6));
        $keys = BackupCipher::generateKeypair();
        $this->keypair = $keys['keypair'];
        config([
            'eduksx.backups.public_key' => $keys['public_key'], 'eduksx.backups.path' => $this->folder.'/ablage', 'eduksx.backups.work_path' => $this->folder.'/arbeit',
            'eduksx.erasure.key' => ErasureRegister::generateKey(), 'eduksx.erasure.path' => $this->folder.'/register',
        ]);
        ErasureRegister::initialize();
        $this->travel(5)->seconds();
        [$teacher, $this->parent] = [$this->user('teacher'), $this->user()];
        $this->student = $this->student($this->schoolClass([$teacher]));
        $this->relate($this->parent, $this->student);
        $this->actingAs($this->parent)->post('/nachrichten', ['an' => ["{$this->student->id}:{$teacher->id}"], 'betreff' => 'Turnsack', 'body' => 'Liegt im Bus.', 'dateien' => [UploadedFile::fake()->createWithContent('a.pdf', '%PDF-1.4 elternbrief')]])->assertSessionHasNoErrors();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    public function test_daten_und_dateien_kommen_zurueck_geloeschtes_nicht(): void
    {
        $gone = $this->student(null, ['first_name' => 'Noa']);
        $backup = Sicherung::create('manual');
        $this->assertSame(1, $backup['dateien']);
        $this->assertStringNotContainsString('elternbrief', implode('', array_map(file_get_contents(...), glob($this->folder.'/ablage/dateien/*') ?: [])));

        $path = MessageAttachment::query()->sole()->storage_path;
        $content = Storage::disk('local')->get($path);
        $this->travel(5)->seconds();
        ErasureRegister::record('student', $gone->id, 'request');
        $gone->delete();
        Storage::disk('local')->delete($path);
        Storage::disk('local')->put('anhaenge/spaeter.enc', 'nach der Sicherung');
        Message::query()->delete();

        $dry = Sicherung::restore($backup['id'], $this->keypair, true, false);
        $this->assertSame([1, null, 0], [$dry['dateien'], $dry['vorher'], Message::query()->count()]);

        $result = Sicherung::restore($backup['id'], $this->keypair, false, false);
        $this->assertSame([1, 1], [Message::query()->count(), DB::table('students')->count()]);
        $this->assertSame([$content], [Storage::disk('local')->get($path)]);
        $this->assertFalse(Storage::disk('local')->exists('anhaenge/spaeter.enc'));
        // Der Stand davor bleibt erreichbar, samt der Datei, die er brauchte
        $this->assertNotNull($result['vorher']);
        $this->assertSame(1, Sicherung::restore($result['vorher'], $this->keypair, true, false)['dateien']);
    }

    public function test_falscher_schluessel_und_fehlende_datei_aendern_nichts(): void
    {
        $id = Sicherung::create('manual')['id'];
        foreach ([[BackupCipher::generateKeypair()['keypair'], false], [$this->keypair, true]] as [$keypair, $missing]) {
            if ($missing) {
                array_map(unlink(...), glob(BackupStore::directory().'/dateien/*') ?: []);
            }
            try {
                Sicherung::restore($id, $keypair, false, false);
                $this->fail('Das Zurückspielen hätte scheitern müssen.');
            } catch (RuntimeException) {
                $this->assertSame([1, 1], [Message::query()->count(), count(Storage::disk('local')->files('anhaenge'))]);
            }
        }
    }

    public function test_entzogene_rechte_und_eingeschaltete_fristen_ueberstehen_das_zurueckspielen(): void
    {
        [$locked, $other, $lost] = [$this->user(), $this->user(), $this->user()];
        $this->relate($locked, $this->student);
        $removed = $this->relate($other, $this->student);
        $this->relate($lost, $this->student, ['consented_at' => now()]);
        DB::table('guardianships')->where('user_id', $this->parent->id)->update(['consented_at' => now()]);
        $id = Sicherung::create('manual')['id'];
        $this->travel(5)->seconds();
        app(Settings::class)->set(['loeschfristen.aktiv' => true]);
        $locked->update(['is_active' => false]);
        $this->actingAs($this->user('admin'))->withSession($this->fresh())->delete("/admin/lernende/{$this->student->id}/beziehungen/{$removed->id}")->assertSessionHasNoErrors();
        DB::table('guardianships')->where('user_id', $this->parent->id)->update(['can_act' => false, 'consented_at' => null]);
        DB::table('guardianships')->where('user_id', $lost->id)->delete();   // verloren, nicht entzogen: kein Eintrag im Protokoll

        $this->assertSame(4, Sicherung::restore($id, $this->keypair, false, false)['entzogen']);
        $this->assertNull(DB::table('guardianships')->where('user_id', $this->parent->id)->value('consented_at'), 'Widerrufene Freigabe bleibt widerrufen');
        $this->assertNull(DB::table('guardianships')->where('user_id', $lost->id)->value('consented_at'), 'W3');
        $this->assertSame([false, true], [(bool) DB::table('users')->where('id', $locked->id)->value('is_active'), app(Settings::class)->enabled('loeschfristen.aktiv')]);
        $this->assertSame([0, 1, 0], [
            DB::table('guardianships')->where('user_id', $other->id)->count(), DB::table('guardianships')->where('user_id', $lost->id)->count(),
            DB::table('guardianships')->where('user_id', $this->parent->id)->where('can_act', true)->count(),
        ]);
    }

    public function test_neuer_schluessel_versiegelt_alles_neu(): void
    {
        Sicherung::create('manual');
        $keys = BackupCipher::generateKeypair();
        config(['eduksx.backups.public_key' => $keys['public_key']]);
        $this->travel(5)->seconds();
        $this->assertSame(1, Sicherung::restore(Sicherung::create('manual')['id'], $keys['keypair'], true, false)['dateien']);
    }

    public function test_scheitert_ein_schritt_bleibt_der_stand_davor_brauchbar(): void
    {
        $id = Sicherung::create('manual')['id'];
        $this->travel(5)->seconds();
        BackupRestore::after('stoerung', fn () => throw new RuntimeException('Störung'));
        try {
            Sicherung::restore($id, $this->keypair, false, false);
            $this->fail('Das Zurückspielen hätte scheitern müssen.');
        } catch (RuntimeException) {
            $before = basename((string) current(array_filter(glob(BackupStore::directory().'/*.dateien.json') ?: [], fn (string $f): bool => ! str_contains($f, $id))), '.dateien.json');
            $this->assertSame(1, Sicherung::restore($before, $this->keypair, true, false)['dateien']);
        } finally {
            BackupRestore::forget();
            app()->maintenanceMode()->deactivate();
        }
    }

    public function test_befehl_sichert_und_die_uebersicht_zeigt_den_stand(): void
    {
        $this->artisan('portal:sicherung')->assertSuccessful();
        $this->artisan('portal:sicherung', ['--ausloeser' => 'quatsch'])->assertFailed();
        $page = $this->actingAs($this->user('admin'))->get('/admin/betrieb')->assertOk();
        /** @var list<array{status: string}> $rows */
        $rows = $page->viewData('page')['props']['sicherung'];
        $this->assertSame(['ok'], array_values(array_unique(array_column($rows, 'status'))), json_encode($rows, JSON_THROW_ON_ERROR));
    }
}
