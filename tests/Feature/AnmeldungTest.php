<?php

namespace Tests\Feature;

use App\Http\Middleware\FrischeBestaetigung;
use App\Models\PushSubscription;
use App\Models\User;
use Database\Factories\UserFactory;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Auth\RecoveryCodes;
use EduKSX\Core\Auth\Totp;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

final class AnmeldungTest extends TestCase
{
    private const PASSWORD = UserFactory::PASSWORD;

    public function test_anmeldung_verlangt_passwort_und_code(): void
    {
        $user = $this->user();
        $this->post('/anmelden', ['email' => $user->email, 'password' => 'falsch'])->assertSessionHasErrors('email');
        $this->post('/anmelden', ['email' => $user->email, 'password' => self::PASSWORD])->assertRedirect('/anmelden/code');
        $this->assertGuest();
        $this->post('/anmelden/code', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post('/anmelden/code', ['code' => Totp::code($user->two_factor_secret)])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        // derselbe Code gilt kein zweites Mal
        $this->post('/abmelden')->assertRedirect('/');
        $this->post('/anmelden', ['email' => $user->email, 'password' => self::PASSWORD]);
        $this->post('/anmelden/code', ['code' => Totp::code($user->two_factor_secret)])->assertSessionHasErrors('code');
    }

    public function test_wiederherstellungscode_gilt_einmal(): void
    {
        $user = $this->user();
        ['plain' => $plain, 'hashes' => $hashes] = RecoveryCodes::generate();
        $user->forceFill(['two_factor_recovery_codes' => $hashes])->save();
        $this->post('/anmelden', ['email' => $user->email, 'password' => self::PASSWORD]);
        $this->post('/anmelden/code', ['code' => $plain[0]])->assertRedirect('/');
        $this->assertCount(count($plain) - 1, $user->refresh()->two_factor_recovery_codes ?? []);
    }

    public function test_einmalpasswort_fuehrt_nur_zum_eigenen_passwort(): void
    {
        $lines = fn (array $options = []): array => Artisan::call('portal:einmalpasswort', $options) === 0 ? explode("\n", trim(Artisan::output())) : ['fehler'];
        $this->assertSame(['fehler'], $lines(['--email' => 'keine Adresse']));
        [$state, $email, $password] = $lines(['--email' => 'admin@portal.local']);
        $this->assertSame(['neu', 'admin@portal.local'], [$state, $email]);
        $this->assertSame(['offen'], $lines());
        $this->assertStringNotContainsString($password, (string) DB::table('security_events')->pluck('details')->implode(' '));

        $target = $this->post('/anmelden', ['email' => $email, 'password' => $password])->assertRedirectContains('/passwort-setzen/')->headers->get('Location');
        $this->assertGuest();
        $new = 'vier-Woerter-die-niemand-errät-7';
        $this->post('/passwort-setzen', ['token' => basename((string) parse_url((string) $target, PHP_URL_PATH)), 'email' => $email, 'einladung' => true, 'password' => $new, 'password_confirmation' => $new])->assertRedirect('/anmelden');
        $this->post('/anmelden', ['email' => $email, 'password' => $password])->assertSessionHasErrors('email');
        $this->post('/anmelden', ['email' => $email, 'password' => $new])->assertSessionHasNoErrors();
        $this->assertAuthenticated();
        $this->assertSame(['keines'], $lines(['--neu' => true]));
    }

    public function test_einmalpasswort_laeuft_ab_und_laesst_sich_ersetzen(): void
    {
        Artisan::call('portal:einmalpasswort', ['--email' => 'admin@portal.local']);
        $password = explode("\n", Artisan::output())[2];
        $this->travel(73)->hours();
        $this->post('/anmelden', ['email' => 'admin@portal.local', 'password' => $password])->assertSessionHasErrors('email');
        Artisan::call('portal:einmalpasswort');
        $this->assertStringStartsWith('neu', Artisan::output());
        $this->assertSame(1, User::query()->count());
    }

    public function test_viele_fehlversuche_sperren_kurz(): void
    {
        $user = $this->user();
        foreach (range(1, 5) as $_) {
            $this->post('/anmelden', ['email' => $user->email, 'password' => 'falsch']);
        }
        $this->post('/anmelden', ['email' => $user->email, 'password' => self::PASSWORD])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_gesperrtes_konto_kommt_nicht_hinein(): void
    {
        $user = $this->user('guardian', ['is_active' => false]);
        $this->post('/anmelden', ['email' => $user->email, 'password' => self::PASSWORD])->assertSessionHasErrors('email');
        $this->actingAs($user)->get('/konto')->assertRedirect('/anmelden');
    }

    public function test_ohne_zweiten_faktor_keine_inhalte_lernende_ausgenommen(): void
    {
        foreach (['guardian', 'teacher', 'admin'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get('/')->assertRedirect('/konto/zwei-faktor');
            $this->get('/nachrichten')->assertRedirect('/konto/zwei-faktor');
            $this->get('/konto')->assertOk();
        }
        $this->actingAs($this->user('student'))->get('/')->assertOk();
    }

    public function test_passkey_genuegt_eltern_und_sperrt_das_passwort_allein(): void
    {
        $user = User::factory()->create();
        $this->passkey($user);
        $this->actingAs($user)->get('/')->assertOk();
        $this->post('/abmelden');
        $this->post('/anmelden', ['email' => $user->email, 'password' => self::PASSWORD])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Die Administration braucht die Authenticator-App
        $admin = User::factory()->create(['role' => 'admin']);
        $this->passkey($admin);
        $this->actingAs($admin)->get('/admin')->assertRedirect('/konto/zwei-faktor');
    }

    public function test_passkey_einrichten_braucht_frische_anmeldung(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/konto/passkeys/optionen')->assertStatus(423);
        $this->withSession([FrischeBestaetigung::SESSION => now()->getTimestamp()])->postJson('/konto/passkeys/optionen')->assertOk()->assertJsonPath('user.name', $user->email);
        $this->withSession([FrischeBestaetigung::SESSION => now()->subHour()->getTimestamp()])->postJson('/konto/passkeys/optionen')->assertStatus(423);

        // Mit Authenticator-App zählt nur ein frischer Code, nicht die Anmeldung
        $this->flushSession();
        $this->actingAs($this->user())->withSession([FrischeBestaetigung::SESSION => now()->getTimestamp()])->postJson('/konto/passkeys/optionen')->assertStatus(423);
        $this->withSession($this->fresh())->postJson('/konto/passkeys/optionen')->assertOk();
    }

    public function test_passkey_entfernen_nur_eigene_und_zuruecksetzen_durch_die_schule(): void
    {
        [$user, $other] = [$this->user(), $this->user()];
        [$own, $foreign] = [$this->passkey($user), $this->passkey($other)];
        $this->actingAs($user)->withSession($this->fresh());
        $this->delete("/konto/passkeys/{$foreign}")->assertSessionHasErrors('passkey');
        $this->delete("/konto/passkeys/{$own}")->assertSessionHasNoErrors();
        $this->assertSame([0, 1], [Passkeys::count($user->id), Passkeys::count($other->id)]);

        $this->flushSession();
        $this->actingAs($this->user('admin'))->withSession($this->fresh())->delete("/admin/konten/{$other->id}/zwei-faktor")->assertSessionHasNoErrors();
        $this->assertSame(0, Passkeys::count($other->id));
        $this->assertFalse($other->refresh()->hasTwoFactor());
    }

    public function test_abmelden_beendet_push_auf_diesem_geraet(): void
    {
        $user = $this->user();
        $this->actingAs($user)->post('/konto/benachrichtigungen/geraete', ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc', 'label' => 'Handy'])->assertSessionHasNoErrors();
        PushSubscription::query()->create(['user_id' => $user->id, 'endpoint_hash' => str_repeat('a', 64), 'endpoint_encrypted' => 'https://fcm.googleapis.com/x', 'label' => 'Tablet', 'created_at' => now()]);
        $this->post('/abmelden');
        $this->assertSame(['Tablet'], PushSubscription::query()->pluck('label')->all());
    }

    public function test_konto_anlegen_braucht_bestaetigung_und_ergibt_einladung(): void
    {
        $data = ['name' => 'Neue Person', 'email' => 'Neu@Portal.example', 'role' => 'guardian'];
        $this->actingAs($this->user('admin'))->post('/admin/konten', $data)->assertRedirect('/bestaetigen');
        $this->get('/bestaetigen')->assertOk()->assertSee('Bitte bestätigen');
        $this->withSession($this->fresh())->post('/admin/konten', $data)->assertRedirect('/admin/konten')->assertSessionHas('einladung');
        $link = session('einladung')['link'];
        $this->post('/abmelden');
        $this->get($link)->assertOk();
        parse_str((string) parse_url($link, PHP_URL_QUERY), $query);
        $set = ['token' => basename((string) parse_url($link, PHP_URL_PATH)), 'email' => $query['email'], 'einladung' => true, 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD];
        $this->post('/passwort-setzen', [...$set, 'password' => 'kurz', 'password_confirmation' => 'kurz'])->assertSessionHasErrors('password');
        $this->post('/passwort-setzen', $set)->assertRedirect('/anmelden');
        $this->post('/passwort-setzen', $set)->assertSessionHasErrors('password');
        $this->post('/anmelden', ['email' => 'neu@portal.example', 'password' => self::PASSWORD])->assertRedirect('/');
        $this->get('/')->assertRedirect('/konto/zwei-faktor');
    }

    public function test_letzte_administration_bleibt(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->withSession($this->fresh())
            ->put("/admin/konten/{$admin->id}", ['name' => 'X', 'email' => $admin->email, 'role' => 'teacher', 'is_active' => true])->assertSessionHasErrors('role');
        $this->assertTrue($admin->refresh()->isAdmin());
    }

    public function test_demobetrieb_zeigt_beispielkonten_nur_wenn_eingeschaltet(): void
    {
        $this->get('/anmelden')->assertInertia(fn (AssertableInertia $p) => $p->where('demo', []));
        $this->artisan('portal:demo')->assertFailed();
        config(['portal.demo' => true]);
        $this->user();
        $this->artisan('portal:demo')->assertFailed();   // nie in eine Datenbank mit Konten
        User::query()->delete();
        $this->artisan('portal:demo')->assertSuccessful();
        User::query()->where('role', 'principal')->delete();   // eine laufende Demo aus einer früheren Version
        $this->artisan('portal:demo')->assertSuccessful();
        $this->get('/anmelden')->assertInertia(fn (AssertableInertia $p) => $p->has('demo', 5)->where('demo.3.name', 'Schulleitung'));
        $this->assertTrue(User::query()->where('role', 'principal')->exists());
    }

    private function passkey(User $user): string
    {
        DB::table('auth_passkeys')->insert(['id' => $id = (string) Str::uuid7(), 'account_id' => $user->id, 'user_handle' => Str::random(20), 'credential_id' => Str::random(30),
            'public_key' => 'x', 'sign_count' => 0, 'backup_eligible' => false, 'label' => 'Laptop', 'created_on' => now()->toDateString()]);

        return $id;
    }
}
