<?php

namespace App\Http\Controllers;

use App\Models\Guardianship;
use App\Models\User;
use App\Zugriff\Zugriff;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Volljährige Lernende geben ihren Eltern den Zugang frei (PO3, F5): je Elternteil, freiwillig, jederzeit widerrufbar.
 * Erteilen verlangt das Passwort, damit niemand am offenen Gerät für die Person zustimmt; Widerrufen geht ohne.
 */
final class FreigabenController extends Controller
{
    /** Fassung des Textes, dem zugestimmt wird (resources/js/components/freigaben.tsx); bei jeder inhaltlichen Änderung nachführen */
    private const TEXT = '2026-12-31';

    public function store(Request $request, string $beziehung): RedirectResponse
    {
        $relation = $this->relation($request, $beziehung);
        abort_unless($relation->isValid() && $relation->user->is_active, 404);
        $request->validate(['passwort' => ['required', 'string', 'current_password']]);
        if ($relation->consented_at === null) {
            $relation->update(['consented_at' => now()]);
            SecurityLog::record('consent.granted', details: ['student' => $relation->student_id, 'account' => $relation->user_id, 'text' => self::TEXT]);
        }

        return back()->with('status', 'Der Zugang ist freigegeben. Sie können das jederzeit widerrufen.');
    }

    public function destroy(Request $request, string $beziehung): RedirectResponse
    {
        $relation = $this->relation($request, $beziehung);
        if ($relation->consented_at !== null) {
            $relation->update(['consented_at' => null]);
            SecurityLog::record('consent.withdrawn', details: ['student' => $relation->student_id, 'account' => $relation->user_id]);
        }

        return back()->with('status', 'Der Zugang ist beendet. Die Person sieht ab sofort nichts mehr.');
    }

    /** Nur die eigenen Beziehungen und nur ab der Volljährigkeit */
    private function relation(Request $request, string $id): Guardianship
    {
        $user = $request->user();
        abort_unless($user instanceof User, 404);

        return Zugriff::releasable($user)->whereKey($id)->firstOrFail();
    }
}
