<?php

namespace App\Http\Controllers;

use App\Models\Notice;
use App\Models\Student;
use App\Zugriff\Zugriff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Alles, was gemeldet wurde, auch ohne Push (docs/KONZEPT-PORTAL.md §5.7) */
final class MitteilungenController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->person($request);
        $names = Zugriff::students($user)->get()->mapWithKeys(fn (Student $s): array => [$s->id => $s->first_name]);

        return Inertia::render('mitteilungen', [
            // Mitteilungen zu einem Kind, das die Person nicht mehr sieht, erscheinen ohne Namen gar nicht
            'mitteilungen' => Notice::query()->where('user_id', $user->id)->orderByDesc('created_at')->limit(100)->get()
                ->filter(fn (Notice $n): bool => $n->student_id === null || $names->has($n->student_id))
                ->map(fn (Notice $n): array => ['id' => $n->id, 'text' => $n->text(), 'kind' => $n->student_id === null ? null : $names[$n->student_id], 'am' => $n->created_at->toIso8601String(), 'gelesen' => $n->read_at !== null])->values()->all(),
        ]);
    }

    public function open(Request $request, string $mitteilung): RedirectResponse
    {
        $notice = Notice::query()->where('user_id', $this->person($request)->id)->findOrFail($mitteilung);
        $notice->update(['read_at' => $notice->read_at ?? now()]);

        return redirect($notice->url());
    }

    public function readAll(Request $request): RedirectResponse
    {
        Notice::query()->where('user_id', $this->person($request)->id)->whereNull('read_at')->update(['read_at' => now()]);

        return back();
    }
}
