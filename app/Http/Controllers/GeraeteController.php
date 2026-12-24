<?php

namespace App\Http\Controllers;

use App\Dienste\Push;
use App\Models\Notice;
use App\Models\PushSubscription;
use EduKSX\Core\Settings\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Benachrichtigungen: Geräte, Ruhezeit, E-Mail und Testmeldung */
final class GeraeteController extends Controller
{
    public const SESSION = 'push_geraet';

    private const MAX = 10;

    public function __construct(private readonly Push $push, private readonly Settings $settings) {}

    public function show(Request $request): Response
    {
        $user = $this->person($request);
        $active = $this->settings->enabled('push.aktiv');

        return Inertia::render('konto/benachrichtigungen', [
            'push' => $active, 'schluessel' => $active ? $this->push->publicKey() : null,
            'geraete' => $user->pushSubscriptions()->orderBy('created_at')->get()->map(fn (PushSubscription $s): array => ['id' => $s->id, 'name' => $s->label, 'seit' => $s->created_at->toDateString(), 'dieses' => $request->session()->get(self::SESSION) === $s->id])->all(),
            'einstellungen' => $user->only(['notify_push', 'notify_mail', 'quiet_from', 'quiet_until']),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'notify_push' => ['required', 'boolean'], 'notify_mail' => ['required', 'boolean'],
            'quiet_from' => ['nullable', 'date_format:H:i', 'required_with:quiet_until'], 'quiet_until' => ['nullable', 'date_format:H:i', 'required_with:quiet_from'],
        ]);
        $this->person($request)->update($data);

        return back()->with('status', 'Die Benachrichtigungen sind gespeichert.');
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->settings->enabled('push.aktiv'), 403);
        $user = $this->person($request);
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:2000'], 'label' => ['required', 'string', 'max:60']]);
        if (! Push::allowed($data['endpoint'])) {
            throw ValidationException::withMessages(['endpoint' => 'Der Push-Dienst dieses Browsers wird nicht unterstützt.']);
        }
        $hash = hash('sha256', $data['endpoint']);
        if ($user->pushSubscriptions()->where('endpoint_hash', '<>', $hash)->count() >= self::MAX) {
            throw ValidationException::withMessages(['endpoint' => __('Mehr als :zahl Geräte sind nicht möglich. Bitte zuerst eines entfernen.', ['zahl' => self::MAX])]);
        }
        // Ein Gerät gehört immer der Person, die es zuletzt eingeschaltet hat
        $device = PushSubscription::query()->updateOrCreate(['endpoint_hash' => $hash], ['user_id' => $user->id, 'endpoint_encrypted' => $data['endpoint'], 'label' => $data['label'], 'created_at' => now(), 'failures' => 0]);
        $request->session()->put(self::SESSION, $device->id);
        $user->update(['notify_push' => true]);

        return back()->with('status', 'Dieses Gerät erhält ab jetzt Meldungen.');
    }

    public function destroy(Request $request, string $geraet): RedirectResponse
    {
        $this->person($request)->pushSubscriptions()->findOrFail($geraet)->delete();

        return back()->with('status', 'Das Gerät erhält keine Meldungen mehr.');
    }

    public function test(Request $request): RedirectResponse
    {
        $user = $this->person($request);
        Notice::query()->create(['user_id' => $user->id, 'kind' => 'test', 'created_at' => now(), 'sent_at' => now()]);
        $count = $this->push->send($user);

        return back()->with('status', $count > 0 ? "Testmeldung an {$count} ".($count === 1 ? 'Gerät' : 'Geräte').' verschickt.' : 'Der Push-Dienst hat die Testmeldung nicht angenommen. Bitte das Gerät neu einschalten.');
    }
}
