<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Sprachen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class SpracheController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        $code = $request->validate(['sprache' => ['required', Rule::in(array_keys(Sprachen::offered($user)))]])['sprache'];
        if ($user === null) {
            return back()->withCookie(cookie()->forever(Sprachen::COOKIE, $code));
        }
        // Nur im Konto: Auf einem gemeinsamen Gerät ginge die Wahl sonst auf das nächste Konto über
        $user->forceFill(['locale' => $code])->save();

        return back();
    }
}
