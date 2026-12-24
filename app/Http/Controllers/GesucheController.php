<?php

namespace App\Http\Controllers;

use App\Dienste\Absenzen;
use App\Dienste\Mitteilungen;
use App\Models\Absence;
use App\Support\Anzeige;
use App\Zugriff\Zugriff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Gesuche um Dispensation: die Schulleitung sieht nur diese, keine anderen Absenzen und keine Schuldaten (§5.1) */
final class GesucheController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->person($request);
        $open = $request->query('stand') !== 'alle';

        return Inertia::render('lehrperson/absenzen', [
            'stand' => $open ? 'offen' : 'alle', 'gesuche' => true, 'schulleitung' => true,
            'absenzen' => Zugriff::leaveRequests($user)->when($open, fn ($q) => $q->where('status', 'reported'), fn ($q) => $q->where('starts_on', '>=', today()->subDays(90)->toDateString()))
                ->with(['student.schoolClass', 'reportedBy'])->orderByDesc('starts_on')->orderBy('id')->limit(300)->get()->map(fn (Absence $a): array => Anzeige::absenceRow($a, $user))->all(),
        ]);
    }

    public function decide(Request $request, Absenzen $absences, Mitteilungen $notices, string $absenz): RedirectResponse
    {
        $user = $this->person($request);
        $absence = Zugriff::leaveRequests($user)->findOrFail($absenz);
        $data = $request->validate(['status' => ['required', Rule::in(['confirmed', 'rejected'])], 'note' => ['nullable', 'string', 'max:1000']]);
        $absences->decide($user, $absence, $data['status'], $data['note'] ?? null);
        $notices->seen($user, 'leave_requested', target: $absence->id);

        return back()->with('status', $data['status'] === 'confirmed' ? 'Das Gesuch ist bewilligt.' : 'Das Gesuch ist abgelehnt.');
    }
}
