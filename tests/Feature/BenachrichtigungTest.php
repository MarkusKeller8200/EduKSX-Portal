<?php

namespace Tests\Feature;

use App\Dienste\Push;
use App\Dienste\Zustellung;
use App\Models\Notice;
use App\Models\PushSubscription;
use App\Models\User;
use App\Notifications\NeueMitteilung;
use EduKSX\Core\Settings\Settings;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class BenachrichtigungTest extends TestCase
{
    private const ENDPOINT = 'https://updates.push.services.mozilla.com/wpush/v2/abc';

    protected function setUp(): void
    {
        parent::setUp();
        config(['portal.push.key_file' => sys_get_temp_dir().'/portal-vapid-test.pem', 'mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'mail.example']);
        Notification::fake();
    }

    public function test_push_ohne_inhalt_an_alle_geraete(): void
    {
        Http::fake(['*' => Http::response('', 201)]);
        $user = $this->user();
        $this->device($user);
        $this->notice($user);
        $this->notice($user);
        $this->assertSame(1, app(Zustellung::class)->run());   // zwei Mitteilungen, eine Meldung
        $this->assertSame(0, app(Zustellung::class)->run());
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r): bool => $r->body() === '' && str_starts_with($r->header('Authorization')[0], 'vapid t=ey') && $r->hasHeader('TTL'));
        Notification::assertNothingSent();
        $this->assertSame(87, strlen(app(Push::class)->publicKey()));
    }

    public function test_abgemeldetes_geraet_verschwindet_und_die_mail_springt_ein(): void
    {
        Http::fake(['*' => Http::response('', 410)]);
        $user = $this->user();
        $this->device($user);
        $this->notice($user);
        app(Zustellung::class)->run();
        $this->assertSame(0, PushSubscription::query()->count());
        Notification::assertSentTo($user, NeueMitteilung::class);
    }

    public function test_ruhezeit_verschiebt_ueber_mitternacht(): void
    {
        $user = $this->user('guardian', ['quiet_from' => '20:00', 'quiet_until' => '07:00']);
        $this->travelTo(now()->setTime(22, 0));
        $this->notice($user);
        $this->assertSame(0, app(Zustellung::class)->run());
        $this->travelTo(now()->addDay()->setTime(7, 0));
        $this->assertSame(1, app(Zustellung::class)->run());
    }

    public function test_ausgeschaltet_heisst_nichts_verschicken(): void
    {
        Http::fake();
        $user = $this->user('guardian', ['notify_mail' => false]);
        $this->device($user);
        app(Settings::class)->set(['push.aktiv' => false]);
        $this->notice($user);
        $this->assertSame(0, app(Zustellung::class)->run());
        Http::assertNothingSent();
        Notification::assertNothingSent();
        $this->actingAs($user)->post('/konto/benachrichtigungen/geraete', ['endpoint' => self::ENDPOINT, 'label' => 'x'])->assertForbidden();
    }

    #[DataProvider('foreignEndpoints')]
    public function test_nur_bekannte_push_dienste(string $endpoint): void
    {
        $this->assertFalse(Push::allowed($endpoint));
        $this->actingAs($this->user())->post('/konto/benachrichtigungen/geraete', ['endpoint' => $endpoint, 'label' => 'x'])->assertSessionHasErrors('endpoint');
    }

    /** @return array<array{string}> */
    public static function foreignEndpoints(): array
    {
        return [['http://fcm.googleapis.com/x'], ['https://169.254.169.254/latest'], ['https://fcm.googleapis.com.boese.example/x'], ['https://boesepush.apple.com/x'], ['https://fcm.googleapis.com:8080/x'], ['https://fcm.googleapis.com@boese.example/x']];
    }

    public function test_geraet_gehoert_der_letzten_person_und_ist_nur_selbst_entfernbar(): void
    {
        [$first, $second] = [$this->user(), $this->user()];
        foreach ([$first, $second] as $user) {
            $this->actingAs($user)->post('/konto/benachrichtigungen/geraete', ['endpoint' => self::ENDPOINT, 'label' => 'Tablet'])->assertSessionHasNoErrors();
        }
        $device = PushSubscription::query()->sole();
        $this->assertSame($second->id, $device->user_id);
        $this->actingAs($first)->delete("/konto/benachrichtigungen/geraete/{$device->id}")->assertNotFound();
        $this->actingAs($second)->delete("/konto/benachrichtigungen/geraete/{$device->id}");
        $this->assertSame(0, PushSubscription::query()->count());
    }

    public function test_liste_oeffnet_nur_eigene_mitteilungen(): void
    {
        $user = $this->user();
        $notice = $this->notice($user);
        $this->actingAs($this->user())->post("/mitteilungen/{$notice->id}")->assertNotFound();
        $this->actingAs($user)->post("/mitteilungen/{$notice->id}")->assertRedirect('/mitteilungen');
        $this->assertNotNull($notice->refresh()->read_at);
    }

    private function notice(User $user): Notice
    {
        return Notice::query()->create(['user_id' => $user->id, 'kind' => 'test', 'created_at' => now()]);
    }

    private function device(User $user): void
    {
        PushSubscription::query()->create(['user_id' => $user->id, 'endpoint_hash' => hash('sha256', self::ENDPOINT), 'endpoint_encrypted' => self::ENDPOINT, 'label' => 'Handy', 'created_at' => now()]);
    }
}
