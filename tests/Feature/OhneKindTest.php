<?php

namespace Tests\Feature;

use App\Konten\OhneKind;
use App\Models\User;
use App\Notifications\KontoWirdGesperrt;
use EduKSX\Core\Settings\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** Elternkonten ohne Kind (F21) */
final class OhneKindTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'mail.schule.example']);
        $this->travelTo('2027-01-10 07:00:00');
    }

    public function test_ankuendigung_und_sperre_nach_drei_monaten_nicht_frueher(): void
    {
        $this->relate($parent = $this->user(), $this->student(), ['ends_on' => '2026-06-30']);   // schon lange beendet: gezählt wird ab heute
        $new = $this->user();   // eingeladen, nie mit einem Kind verbunden
        $busy = $this->user();
        $this->relate($busy, $this->student());
        $teacher = $this->user('teacher');
        $this->runUntil('2027-03-26');
        Notification::assertNothingSent();
        $this->runUntil('2027-03-27');
        foreach ([$parent, $new] as $user) {
            Notification::assertSentToTimes($user, KontoWirdGesperrt::class, 1);
        }
        $this->actingAs($parent->refresh())->get('/')->assertInertia(fn (AssertableInertia $p) => $p->where('sperre', '2027-04-10'));
        $this->runUntil('2027-04-09');
        $this->assertTrue($parent->refresh()->is_active);
        $this->runUntil('2027-04-10');
        $this->assertSame([false, false, true, true], array_map(fn (User $u): bool => $u->refresh()->is_active, [$parent, $new, $busy, $teacher]));
        $log = DB::table('security_events')->where('action', 'account.deactivated')->orderBy('id')->pluck('details')->map(fn ($d): array => json_decode((string) $d, true));
        $this->assertEqualsCanonicalizing([$parent->id, $new->id], $log->pluck('account')->all());
        $this->assertSame('without_child', $log[0]['reason']);
        Notification::assertSentTimes(KontoWirdGesperrt::class, 2);
    }

    public function test_die_ankuendigung_nennt_kein_kind(): void
    {
        $text = strtolower((string) (new KontoWirdGesperrt(today()->addDays(14)))->toMail()->render());
        $this->assertStringContainsString('24.01.2027', $text);
        $this->assertDoesNotMatchRegularExpression('/\bkind|schüler|beziehung|volljährig/u', $text);
    }

    public function test_eine_neue_beziehung_haelt_das_konto_offen_und_die_frist_beginnt_neu(): void
    {
        $user = $this->user();
        $this->runUntil('2027-04-09');
        $relation = $this->relate($user, $this->student());
        $this->runUntil('2027-04-12');
        $this->assertSame([true, null, null], [$user->refresh()->is_active, $user->without_child_since, $user->locks_on]);
        $relation->delete();
        $this->runUntil('2027-07-11');
        $this->assertTrue($user->refresh()->is_active);
        $this->runUntil('2027-07-12');
        $this->assertFalse($user->refresh()->is_active);
    }

    public function test_nach_einem_ausfall_bleiben_vierzehn_tage(): void
    {
        $user = $this->user();
        app(OhneKind::class)->run();
        $this->travelTo('2027-06-01 07:00:00');
        app(OhneKind::class)->run();
        $this->assertSame('2027-06-15', OhneKind::lockDay($user->refresh())?->toDateString());
        $this->runUntil('2027-06-14');
        $this->assertTrue($user->refresh()->is_active);
        $this->runUntil('2027-06-15');
        $this->assertFalse($user->refresh()->is_active);
        // Wieder geöffnet: neue Frist statt sofortiger Sperre
        $this->actingAs($this->user('admin'))->withSession($this->fresh())->put("/admin/konten/{$user->id}", ['name' => $user->name, 'email' => $user->email, 'role' => 'guardian', 'is_active' => true])->assertSessionHasNoErrors();
        $this->runUntil('2027-06-20');
        $this->assertTrue($user->refresh()->is_active);
    }

    /** W4: Sonst könnte das volljährige Kind den Zugang später nicht mehr freigeben */
    public function test_ein_volljaehriges_kind_an_der_schule_haelt_das_konto_offen(): void
    {
        $student = $this->student(null, ['of_age_on' => '2027-01-01']);
        $this->relate($user = $this->user(), $student);
        $this->runUntil('2027-05-01');
        $this->assertSame([true, null], [$user->refresh()->is_active, $user->without_child_since]);
        $student->update(['is_active' => false]);
        $this->runUntil('2027-08-01');
        $this->assertFalse($user->refresh()->is_active);
    }

    /** W5 */
    public function test_die_sperre_kommt_nie_vor_dem_angekuendigten_tag(): void
    {
        app(Settings::class)->set(['konten.ohne_kind_monate' => 6]);
        $user = $this->user();
        $this->runUntil('2027-06-26');
        $this->assertSame('2027-07-10', OhneKind::lockDay($user->refresh())?->toDateString());
        app(Settings::class)->set(['konten.ohne_kind_monate' => 3]);
        $this->runUntil('2027-07-09');
        $this->assertTrue($user->refresh()->is_active);
        $this->runUntil('2027-07-10');
        $this->assertFalse($user->refresh()->is_active);
    }

    /** Täglicher Lauf bis und mit diesem Tag */
    private function runUntil(string $day): void
    {
        while (today()->toDateString() < $day) {
            app(OhneKind::class)->run();
            $this->travel(1)->days();
        }
        app(OhneKind::class)->run();
    }
}
