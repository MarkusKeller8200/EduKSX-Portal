<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Notice;
use App\Models\Signature;
use App\Models\SignatureRequest;
use App\Models\Student;
use App\Models\User;
use App\Support\Demodaten;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

final class UnterschriftTest extends TestCase
{
    private User $teacher;

    private User $parent;

    private User $second;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        [$this->teacher, $this->parent, $this->second] = [$this->user('teacher'), $this->user('guardian', ['name' => 'Kim Muster']), $this->user('guardian', ['name' => 'Robin Muster'])];
        $this->student = $this->student($this->schoolClass([$this->teacher]));
        $this->relate($this->parent, $this->student);
        $this->relate($this->second, $this->student);
    }

    public function test_mit_dem_finger_unterschreiben(): void
    {
        $request = $this->document();
        $this->actingAs($this->parent)->get("/dokumente/{$request->id}")->assertOk();
        $this->get("/dokumente/{$request->id}/datei")->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->answer($request, ['gelesen' => false])->assertSessionHasErrors('gelesen');
        $this->answer($request, ['bild' => 'data:image/svg+xml;base64,PHN2Zz4='])->assertSessionHasErrors('unterschrift');
        $this->answer($request, [])->assertSessionHasNoErrors();
        $signature = Signature::query()->sole();
        $this->assertSame([Document::query()->sole()->file_sha256, 'Kim Muster', 'drawn'], [$signature->document_sha256, $signature->signer_name, $signature->method]);
        $this->assertStringNotContainsString('image/png', (string) DB::table('signatures')->value('image_encrypted'));
        $this->assertSame('signed', $request->refresh()->status);
        $this->answer($request, [])->assertSessionHasErrors('unterschrift');   // kein zweites Mal
        $this->assertSame(1, Notice::query()->where('user_id', $this->teacher->id)->where('kind', 'signature_done')->count());

        $this->actingAs($this->teacher)->get("/lehrperson/dokumente/{$request->document_id}")->assertInertia(fn (AssertableInertia $p) => $p->where('anfragen.0.status', 'signed'));
        $this->get("/lehrperson/dokumente/{$request->document_id}/nachweis/{$request->id}")->assertInertia(fn (AssertableInertia $p) => $p->component('nachweis')->where('unterschriften.0.name', 'Kim Muster'));
    }

    public function test_getippter_name_muss_stimmen(): void
    {
        $request = $this->document();
        $this->actingAs($this->parent);
        $this->answer($request, ['weg' => 'typed', 'name' => 'Jemand Anders'])->assertSessionHasErrors('name');
        $this->answer($request, ['weg' => 'typed', 'name' => ' kim  muster '])->assertSessionHasNoErrors();
        $this->assertNull(Signature::query()->sole()->image_encrypted);
    }

    public function test_alle_sorgeberechtigten(): void
    {
        $request = $this->document(['signer_rule' => 'all']);
        $this->actingAs($this->parent);
        $this->answer($request, []);
        $this->assertSame('open', $request->refresh()->status);
        $this->actingAs($this->second)->get("/dokumente/{$request->id}/nachweis")->assertInertia(fn (AssertableInertia $p) => $p->has('unterschriften', 0))->assertDontSee('Kim Muster');
        $this->answer($request, ['entscheid' => 'declined', 'gelesen' => null, 'bild' => null]);
        $this->assertSame('declined', $request->refresh()->status);
    }

    public function test_nur_sorgeberechtigte_sehen_die_anfrage(): void
    {
        $request = $this->document();
        $this->student->guardianships()->where('user_id', $this->second->id)->update(['can_act' => false]);
        foreach ([$this->second, $this->user(), $this->user('student')] as $user) {
            $this->actingAs($user)->get("/dokumente/{$request->id}")->assertNotFound();
            $this->get("/dokumente/{$request->id}/datei")->assertNotFound();
            $this->answer($request, [])->assertNotFound();
        }
        $this->actingAs($this->user('teacher'))->get("/lehrperson/dokumente/{$request->document_id}/datei")->assertNotFound();
    }

    public function test_veraendertes_dokument_wird_nicht_unterschrieben(): void
    {
        $request = $this->document();
        Storage::disk('local')->put(Document::query()->sole()->storage_path, '%PDF-1.4 ausgetauscht');
        $this->actingAs($this->parent);
        $this->answer($request, [])->assertSessionHasErrors('unterschrift');
        $this->assertSame(0, Signature::query()->count());
        $this->assertSame(1, DB::table('security_events')->where('action', 'document.tampered')->count());
    }

    public function test_nur_pdf_und_nur_einfache_stufe(): void
    {
        $this->send(['datei' => UploadedFile::fake()->createWithContent('a.pdf', '<script>')])->assertSessionHasErrors('datei');
        $this->send(['signature_level' => 'qualified'])->assertSessionHasErrors('signature_level');
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_erinnern_und_zurueckziehen(): void
    {
        $request = $this->document(['signer_rule' => 'all']);
        $this->actingAs($this->parent);
        $this->answer($request, []);
        $count = fn (User $user): int => Notice::query()->where('user_id', $user->id)->where('kind', 'signature')->count();
        $this->actingAs($this->teacher)->post("/lehrperson/dokumente/{$request->document_id}/erinnern");
        $this->post("/lehrperson/dokumente/{$request->document_id}/erinnern");   // höchstens einmal am Tag
        $this->assertSame([1, 2], [$count($this->parent), $count($this->second)]);
        $this->post("/lehrperson/dokumente/{$request->document_id}/zurueckziehen");
        $this->assertSame('withdrawn', $request->refresh()->status);
        $this->actingAs($this->second)->get("/dokumente/{$request->id}")->assertNotFound();
    }

    /** @param  array<string, mixed>  $more */
    private function send(array $more = []): TestResponse
    {
        return $this->actingAs($this->teacher)->post('/lehrperson/dokumente', [
            'title' => 'Schulreise', 'signer_rule' => 'one', 'signature_level' => 'simple', 'klasse' => $this->student->school_class_id,
            'datei' => UploadedFile::fake()->createWithContent('reise.pdf', Demodaten::pdf(['Schulreise'])), ...$more,
        ]);
    }

    /** @param  array<string, mixed>  $more */
    private function document(array $more = []): SignatureRequest
    {
        $this->send($more)->assertSessionHasNoErrors();

        return SignatureRequest::query()->sole();
    }

    /** @param  array<string, mixed>  $more */
    private function answer(SignatureRequest $request, array $more): TestResponse
    {
        return $this->post("/dokumente/{$request->id}", ['entscheid' => 'signed', 'weg' => 'drawn', 'gelesen' => true, 'bild' => 'data:image/png;base64,'.self::png(300, 120), ...$more]);
    }

    /** Leeres PNG in Graustufen, ohne Bilderweiterung von PHP */
    private static function png(int $width, int $height): string
    {
        $chunk = fn (string $type, string $data): string => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));

        return base64_encode("\x89PNG\r\n\x1a\n".$chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 0, 0, 0, 0)).$chunk('IDAT', (string) gzcompress(str_repeat("\0".str_repeat("\xff", $width), $height))).$chunk('IEND', ''));
    }
}
