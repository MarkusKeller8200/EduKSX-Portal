<?php

namespace App\Http\Middleware;

use App\Dienste\Nachrichten;
use App\Models\Notice;
use App\Models\User;
use App\Support\AppVersion;
use EduKSX\Core\Settings\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user?->only(['id', 'name', 'email', 'role']),
                // Nur für die Anzeige; geprüft wird immer auf dem Server
                'can' => ['administration' => Gate::allows('administration.access'), 'erfassen' => $user?->isTeacher() === true && app(Settings::class)->enabled('erfassung.aktiv')],
            ],
            'appVersion' => AppVersion::info(),
            'links' => [
                'quellcode' => AppVersion::sourceUrl(),
                'repository' => (string) config('portal.source_url'),
                'pages' => (string) config('portal.pages_url'),
                'support' => (string) config('portal.support_url'),
            ],
            'demo' => (bool) config('portal.demo'),
            // Zähler kommen immer vom Server, nie aus dem Speicher des Browsers
            'offen' => fn (): array => $user === null || ! $user->meetsFactorPolicy() ? ['nachrichten' => 0, 'mitteilungen' => 0] : [
                'nachrichten' => Nachrichten::unread($user),
                'mitteilungen' => Notice::query()->where('user_id', $user->id)->whereNull('read_at')->count(),
            ],
            'flash' => ['status' => fn () => $request->hasSession() ? $request->session()->get('status') : null],
        ];
    }
}
