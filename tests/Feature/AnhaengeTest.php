<?php

namespace Tests\Feature;

use App\Console\Commands\VirenCommand;
use App\Dienste\Anhaenge;
use App\Dienste\Virenpruefung;
use App\Models\Conversation;
use App\Models\MessageAttachment;
use App\Models\Student;
use App\Models\User;
use EduKSX\Core\Settings\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

final class AnhaengeTest extends TestCase
{
    private const PDF = "%PDF-1.4\nelternbrief";

    private User $teacher;

    private User $parent;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        [$this->teacher, $this->parent] = [$this->user('teacher'), $this->user()];
        $this->student = $this->student($this->schoolClass([$this->teacher]));
        $this->relate($this->parent, $this->student);
    }

    public function test_anhang_ist_verschluesselt_und_nur_fuer_beteiligte(): void
    {
        $this->actingAs($this->parent)->post('/nachrichten', $this->message([$this->file('Zeugnis Mia.pdf', self::PDF)]))->assertSessionHasNoErrors();
        $file = MessageAttachment::query()->sole();
        $this->assertStringNotContainsString('elternbrief', (string) Storage::disk('local')->get($file->storage_path));
        $this->assertStringNotContainsString('Zeugnis', json_encode(DB::table('message_attachments')->first(), JSON_THROW_ON_ERROR));
        $talk = Conversation::query()->sole();
        $this->actingAs($this->teacher)->get("/nachrichten/{$talk->id}")->assertInertia(fn (AssertableInertia $p) => $p->where('nachrichten.0.anhaenge.0.name', 'Zeugnis Mia.pdf')->where('nachrichten.0.anhaenge.0.bild', false));
        $answer = $this->get($url = "/nachrichten/{$talk->id}/anhaenge/{$file->id}")->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame(self::PDF, $answer->getContent());
        $this->assertStringContainsString('no-store', (string) $answer->headers->get('Cache-Control'));
        $this->actingAs($this->user())->get($url)->assertNotFound();
        $this->actingAs($this->user('teacher'))->get($url)->assertNotFound();
        $this->actingAs($this->user('admin'))->get($url)->assertNotFound();
        // Der Anhang gehört zu genau dieser Unterhaltung
        $this->actingAs($this->parent)->post('/nachrichten', $this->message([]));
        $other = Conversation::query()->whereKeyNot($talk->id)->sole();
        $this->get("/nachrichten/{$other->id}/anhaenge/{$file->id}")->assertNotFound();
    }

    public function test_der_inhalt_bestimmt_die_art_und_die_menge_ist_begrenzt(): void
    {
        $this->actingAs($this->parent);
        $this->post('/nachrichten', $this->message([$this->file('bild.jpg', '<script>alert(1)</script>')]))->assertSessionHasErrors('dateien');
        $this->post('/nachrichten', $this->message(array_fill(0, 4, $this->file('a.pdf', self::PDF))))->assertSessionHasErrors('dateien');
        $this->post('/nachrichten', $this->message([$this->file('a.pdf', self::PDF.str_repeat('x', 6_000_000)), $this->file('b.pdf', self::PDF.str_repeat('x', 6_000_000))]))->assertSessionHasErrors('dateien');
        app(Settings::class)->set(['nachrichten.anhaenge' => false]);
        $this->post('/nachrichten', $this->message([$this->file('a.pdf', self::PDF)]))->assertSessionHasErrors('dateien');
        $this->assertSame([0, 0, []], [Conversation::query()->count(), MessageAttachment::query()->count(), Storage::disk('local')->files(Anhaenge::FOLDER)]);
    }

    public function test_aufnahmeort_verschwindet_aus_fotos(): void
    {
        $exif = "Exif\0\0GPS 47.37 8.54";
        $photo = "\xFF\xD8\xFF\xE1".pack('n', strlen($exif) + 2).$exif."\xFF\xDB\x00\x04ab\xFF\xDA\x00\x02bild\xFF\x00daten\xFF\xD9";
        $this->actingAs($this->parent)->post('/nachrichten', $this->message([$this->file('foto.jpg', $photo.'video mit ton und ort')]))->assertSessionHasNoErrors();
        $this->assertSame("\xFF\xD8\xFF\xDB\x00\x04ab\xFF\xDA\x00\x02bild\xFF\x00daten\xFF\xD9", Anhaenge::content(MessageAttachment::query()->sole()));
    }

    public function test_png_verliert_texte_und_alles_nach_dem_bildende(): void
    {
        $part = fn (string $type, string $data): string => pack('N', strlen($data)).$type.$data.'crc.';
        [$start, $image] = ["\x89PNG\r\n\x1A\n".$part('IHDR', 'kopf'), $part('IDAT', 'bild').$part('IEND', '')];
        $this->actingAs($this->parent)->post('/nachrichten', $this->message([$this->file('bild.png', $start.$part('tEXt', 'Ort: Musterwil').$image.'rest')]))->assertSessionHasNoErrors();
        $this->assertSame($start.$image, Anhaenge::content(MessageAttachment::query()->sole()));
    }

    public function test_nach_dem_wechsel_der_klasse_kommen_keine_nachtraege_mehr(): void
    {
        $class = (string) $this->student->school_class_id;
        $this->actingAs($this->teacher)->post('/nachrichten', ['klasse' => $class, 'gruppe' => 'guardians', 'betreff' => 'Lager', 'body' => 'Packliste folgt.'])->assertSessionHasNoErrors();
        $url = '/nachrichten/'.Conversation::query()->sole()->id;
        $this->travel(5)->minutes();
        $this->student->update(['school_class_id' => $this->schoolClass()->id]);
        $this->post($url, ['body' => 'Fotos vom Lager', 'dateien' => [$this->file('fotos.pdf', self::PDF)]])->assertSessionHasNoErrors();
        $file = MessageAttachment::query()->sole();
        $this->get("{$url}/anhaenge/{$file->id}")->assertOk();
        $this->actingAs($this->parent)->get($url)->assertOk()->assertInertia(fn (AssertableInertia $p) => $p->has('nachrichten', 1)->where('nachrichten.0.text', 'Packliste folgt.'));
        $this->get("{$url}/anhaenge/{$file->id}")->assertNotFound();
        $this->get('/nachrichten')->assertInertia(fn (AssertableInertia $p) => $p->where('unterhaltungen.0.ungelesen', false));
    }

    public function test_ohne_nachricht_verschwindet_auch_die_datei(): void
    {
        $this->actingAs($this->parent)->post('/nachrichten', $this->message([$this->file('a.pdf', self::PDF)]));
        $this->travel(2)->hours();
        $this->assertSame(0, Anhaenge::sweep(false));
        Conversation::query()->sole()->delete();
        $this->assertSame([1, 1], [Anhaenge::sweep(true), Anhaenge::sweep(false)]);
        $this->assertSame([], Storage::disk('local')->files(Anhaenge::FOLDER));
    }

    public function test_viren_werden_abgewiesen(): void
    {
        $this->actingAs($this->parent)->post('/nachrichten', $this->message([$this->file('ok.pdf', self::PDF), $this->file('rechnung.pdf', VirenCommand::pdf(VirenCommand::eicar()))]))->assertSessionHasErrors('dateien');
        $this->assertStringContainsString('Virus', (string) session('errors')->first('dateien'));
        $this->assertSame(1, DB::table('security_events')->where('action', 'file.infected')->count());
        $document = ['title' => 'Lager', 'signer_rule' => 'one', 'signature_level' => 'simple', 'klasse' => $this->student->school_class_id];
        $this->actingAs($this->teacher)->post('/lehrperson/dokumente', [...$document, 'datei' => $this->file('lager.pdf', VirenCommand::pdf(VirenCommand::eicar()))])->assertSessionHasErrors('datei');
        $this->assertSame([0, 0, []], [Conversation::query()->count(), DB::table('documents')->count(), Storage::disk('local')->allFiles()]);
    }

    /** ClamAV meldet solche Dateien als «OK», ohne hineinzusehen */
    public function test_geschuetzte_pdf_werden_abgewiesen(): void
    {
        foreach (["trailer\n<< /Encrypt 5 0 R >>", '<</Type/XRef/#45ncr#79pt<</V 4>>>>'] as $protection) {
            $this->actingAs($this->parent)->post('/nachrichten', $this->message([$this->file('a.pdf', self::PDF."\n".$protection)]))->assertSessionHasErrors('dateien');
            $this->assertStringContainsString('geschützt', (string) session('errors')->first('dateien'));
        }
        $this->post('/nachrichten', $this->message([$this->file('a.pdf', self::PDF."\n<< /EncryptMetadata false >>")]))->assertSessionHasNoErrors();
        $this->assertSame(1, MessageAttachment::query()->count());
    }

    public function test_ohne_virenpruefung_wird_nichts_gespeichert(): void
    {
        $document = ['title' => 'Lager', 'signer_rule' => 'one', 'signature_level' => 'simple', 'klasse' => $this->student->school_class_id];
        $this->app->bind(Virenpruefung::class, fn (): Virenpruefung => new Virenpruefung);
        foreach (['', '127.0.0.1'] as $host) {
            config(['portal.viren.host' => $host, 'portal.viren.port' => 1]);
            $this->actingAs($this->parent)->post('/nachrichten', $this->message([$this->file('a.pdf', self::PDF)]))->assertSessionHasErrors('dateien');
            $this->assertStringContainsString('nicht erreichbar', (string) session('errors')->first('dateien'));
            $this->actingAs($this->teacher)->post('/lehrperson/dokumente', [...$document, 'datei' => $this->file('lager.pdf', self::PDF)])->assertSessionHasErrors('datei');
            $this->actingAs($this->user('admin'))->get('/admin/betrieb')->assertInertia(fn (AssertableInertia $p) => $p->where('viren.status', 'error'));
        }
        $this->assertSame([0, 0, []], [Conversation::query()->count(), DB::table('documents')->count(), Storage::disk('local')->allFiles()]);
    }

    private function file(string $name, string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    /**
     * @param  list<UploadedFile>  $files
     * @return array<string, mixed>
     */
    private function message(array $files): array
    {
        return ['an' => ["{$this->student->id}:{$this->teacher->id}"], 'betreff' => 'Unterlagen', 'body' => 'Siehe Anhang', 'dateien' => $files];
    }
}
