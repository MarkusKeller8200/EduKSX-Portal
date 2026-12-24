<?php

namespace Tests\Feature;

use App\Notifications\NeueMitteilung;
use App\Support\Sprachen;
use EduKSX\Core\Settings\Settings;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

final class SprachenTest extends TestCase
{
    public function test_jeder_text_ist_in_jeder_sprache_uebersetzt(): void
    {
        $keys = require base_path('scripts/uebersetzung-schluessel.php');
        $this->assertGreaterThan(300, count($keys));
        $placeholders = function (string $text): array {
            preg_match_all('/(?<![\w]):[a-zA-Z_]+/u', $text, $m);
            sort($m[0]);

            return $m[0];
        };
        foreach (array_diff(array_keys(Sprachen::ALL), ['de']) as $code) {
            $texts = json_decode((string) file_get_contents(lang_path("{$code}.json")), true, 4, JSON_THROW_ON_ERROR);
            $this->assertSame([[], []], [array_values(array_diff($keys, array_keys($texts))), array_values(array_diff(array_keys($texts), $keys))], "{$code}: php scripts/uebersetzung-schluessel.php --fehlend");
            foreach ($texts as $german => $text) {
                $this->assertSame($placeholders($german), $placeholders($text), "{$code}: {$german}");
            }
        }
    }

    public function test_die_wahl_vor_der_anmeldung_gilt_danach_im_konto(): void
    {
        $this->get('/anmelden')->assertSee('<html lang="de-CH">', false);
        $cookie = $this->post('/sprache', ['sprache' => 'sq'])->assertRedirect()->getCookie(Sprachen::COOKIE);
        $this->assertNotNull($cookie);
        $this->withCookie(Sprachen::COOKIE, 'sq')->get('/anmelden')->assertSee('<html lang="sq">', false);
        $this->post('/anmelden', ['email' => 'niemand@familie.example', 'password' => 'falsch'])->assertRedirect();
        $this->get('/anmelden')->assertInertia(fn (AssertableInertia $p) => $p->where('errors.email', 'Emaili ose fjalëkalimi nuk është i saktë.'));
        $parent = $this->user();
        $this->actingAs($parent)->get('/konto')->assertSee('<html lang="sq">', false)->assertInertia(fn (AssertableInertia $p) => $p->where('konto.rolle', 'Prindërit')->has('sprachen', 5));
        $this->assertSame('sq', $parent->refresh()->locale);
        $this->post('/sprache', ['sprache' => 'it'])->assertCookieMissing(Sprachen::COOKIE);   // S10: gilt für das Konto, nicht das Gerät
        $this->assertSame('it', $parent->refresh()->locale);
        $this->post('/sprache', ['sprache' => 'xx'])->assertSessionHasErrors('sprache');
    }

    public function test_schule_arbeitet_deutsch_und_der_schalter_gilt_fuer_alle(): void
    {
        $this->withCookie(Sprachen::COOKIE, 'en')->actingAs($teacher = $this->user('teacher'))->get('/konto')->assertSee('<html lang="de-CH">', false)->assertInertia(fn (AssertableInertia $p) => $p->has('sprachen', 0));
        $this->assertNull($teacher->refresh()->locale);
        $parent = $this->user('guardian', ['locale' => 'en']);
        $this->actingAs($parent)->get('/konto')->assertSee('<html lang="en">', false);
        app(Settings::class)->set(['sprachen.aktiv' => false]);
        $this->get('/konto')->assertSee('<html lang="de-CH">', false);
        $this->post('/sprache', ['sprache' => 'pt'])->assertSessionHasErrors('sprache');
    }

    public function test_e_mails_kommen_in_der_sprache_des_kontos(): void
    {
        $parent = $this->user('guardian', ['locale' => 'pt']);
        Notification::fake();
        $parent->notify(new NeueMitteilung);
        Notification::assertSentTo($parent, NeueMitteilung::class, fn ($n, $channels, $notifiable, $locale): bool => $locale === 'pt');
        app()->setLocale('pt');
        $html = (string) (new NeueMitteilung)->toMail()->render();
        $this->assertStringContainsString('Há um novo comunicado para si', $html);
        $this->assertStringContainsString('copie este endereço', $html);
        app()->setLocale('de');
        $this->assertStringContainsString('diese Adresse in den Browser kopieren', (string) (new NeueMitteilung)->toMail()->render());
    }
}
