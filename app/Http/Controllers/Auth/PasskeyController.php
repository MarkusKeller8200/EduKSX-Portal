<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Konten\Sitzung;
use App\Models\User;
use EduKSX\Core\Auth\PasskeyFailed;
use EduKSX\Core\Auth\Passkeys;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Passkeys (PO4, KONZEPT-ANMELDUNG §3a, §3d): Anmelden ohne Passwort, einrichten im eigenen Konto. Eltern und
 * Lehrpersonen genügt ein Passkey, die Administration braucht zusätzlich die Authenticator-App.
 */
final class PasskeyController extends Controller
{
    private const MAX = 10;

    /** @var array<string, string> */
    private const MESSAGES = [
        'already_registered' => 'Dieser Passkey ist schon eingerichtet.',
        'no_challenge' => 'Die Anfrage ist abgelaufen. Bitte nochmals versuchen.',
        'label' => 'Bitte eine Bezeichnung mit höchstens 40 Zeichen angeben.',
        'user_verification' => 'Das Gerät hat Sie nicht bestätigt (PIN, Fingerabdruck oder Gesicht).',
        'inactive' => 'Dieses Konto kann sich nicht anmelden.',
    ];

    public function loginOptions(Request $request): JsonResponse
    {
        return response()->json(Passkeys::loginOptions($request));
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['antwort' => ['required', 'string', 'max:20000']]);
        $id = $this->attempt(fn (): string => Passkeys::login($request, $data['antwort'],
            fn (string $id): bool => User::query()->whereKey($id)->where('is_active', true)->exists()));
        $user = User::query()->findOrFail($id);
        $response = redirect()->intended($user->home());
        Sitzung::start($request, $user);

        return $response;
    }

    /** Ziel nach der Bestätigung mit dem zweiten Faktor: zurück ins Konto, dort wird der Passkey eingerichtet. */
    public function confirmed(): RedirectResponse
    {
        return redirect('/konto#passkeys');
    }

    public function options(Request $request): JsonResponse
    {
        $user = $this->owner($request);

        return response()->json(Passkeys::registrationOptions($request, $user->id, $user->email));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->owner($request);
        $data = $request->validate(['antwort' => ['required', 'string', 'max:20000'], 'name' => ['required', 'string', 'max:40']]);
        if (Passkeys::count($user->id) >= self::MAX) {
            throw ValidationException::withMessages(['passkey' => __('Mehr als :zahl Passkeys sind nicht möglich. Bitte zuerst einen entfernen.', ['zahl' => self::MAX])]);
        }
        $this->attempt(fn () => Passkeys::register($request, $user->id, $data['antwort'], $data['name']));

        return back()->with('status', 'Der Passkey ist eingerichtet. Sie können sich damit ab jetzt ohne Passwort anmelden.');
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        $user = $this->owner($request);
        $this->attempt(fn () => Passkeys::remove($user->id, $id, $user->role !== 'student', $user->hasTwoFactor()));

        return back()->with('status', 'Der Passkey ist entfernt. Löschen Sie ihn auch auf dem Gerät bzw. im Passwort-Manager.');
    }

    /** Eigenes Konto. Die Route verlangt eine frische Bestätigung. */
    private function owner(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    /**
     * @template T
     *
     * @param  callable(): T  $step
     * @return T
     */
    private function attempt(callable $step): mixed
    {
        try {
            return $step();
        } catch (PasskeyFailed $e) {
            throw ValidationException::withMessages(['passkey' => self::MESSAGES[$e->reason] ?? 'Der Passkey wurde nicht erkannt.']);
        }
    }
}
