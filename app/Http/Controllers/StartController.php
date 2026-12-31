<?php

namespace App\Http\Controllers;

use App\Dienste\Nachrichten;
use App\Konten\OhneKind;
use App\Models\Absence;
use App\Models\Assignment;
use App\Models\User;
use App\Support\Anzeige;
use App\Zugriff\Inhalte;
use App\Zugriff\Zugriff;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Startseite: für Familien «Zu erledigen» und die Kinder, für Lehrpersonen offene Absenzen und Klassen. */
final class StartController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return Inertia::render('willkommen');
        }
        if (! $user->meetsFactorPolicy()) {
            return redirect('/konto/zwei-faktor');
        }

        return match ($user->role) {
            'admin', 'principal' => redirect($user->home()),
            'teacher' => $this->teacher($user),
            default => $this->family($user),
        };
    }

    private function family(User $user): Response
    {
        $students = Zugriff::students($user)->with('schoolClass')->orderBy('first_name')->get();
        $soon = today()->addDays(7)->toDateString();
        $todo = Inhalte::requests($user)->where('status', 'open')->get()
            ->filter(fn ($r): bool => ! $r->signatures->contains('user_id', $user->id))
            ->map(fn ($r): array => ['art' => 'unterschrift', 'titel' => $r->document->title, 'kind' => $r->student->first_name, 'bis' => $r->document->due_on?->toDateString(), 'url' => "/dokumente/{$r->id}"])->values()->all();
        $children = [];
        foreach ($students as $student) {
            $confirms = Zugriff::mayConfirm($user, $student);
            $open = Inhalte::assignments($student)->whereBetween('due_on', [today()->toDateString(), $soon])->orderBy('due_on')->get()->filter(fn (Assignment $a): bool => $a->completedBy->isEmpty());
            $results = ! $confirms ? 0 : Inhalte::assessments($user, $student)->whereDoesntHave('acknowledgements', fn (Builder $q) => $q->where('user_id', $user->id))->count();
            $journal = ! $confirms ? 0 : Inhalte::journal($user, $student)->whereDoesntHave('acknowledgements', fn (Builder $q) => $q->where('user_id', $user->id))->count();
            $children[] = [
                ...Anzeige::student($student), 'darfMelden' => Zugriff::mayAct($user, $student), 'resultate' => $results, 'journal' => $journal,
                'aufgaben' => array_values($open->take(4)->map(fn (Assignment $a): array => Anzeige::assignment($a, $student))->all()), 'weitereAufgaben' => max(0, $open->count() - 4),
                'absenz' => ($absence = Absence::query()->where('student_id', $student->id)->whereIn('status', ['reported', 'confirmed'])->where('ends_on', '>=', today()->toDateString())->orderBy('starts_on')->first()) === null ? null : Anzeige::absence($absence),
            ];
        }

        return Inertia::render('familie/start', ['zuErledigen' => $todo, 'kinder' => $children, 'ungelesen' => Nachrichten::unread($user), 'sperre' => $children === [] ? OhneKind::lockDay($user)?->toDateString() : null]);
    }

    private function teacher(User $user): Response
    {
        $classes = $user->classes()->where('school_classes.is_active', true)->orderBy('name')->get();

        return Inertia::render('lehrperson/start', [
            'klassen' => $classes->map(fn ($c): array => ['id' => $c->id, 'name' => $c->name, 'lernende' => $c->students()->count()])->all(),
            'absenzen' => Absence::query()->whereIn('student_id', Zugriff::students($user)->select('students.id'))->where('status', 'reported')->count(),
            'heute' => Absence::query()->whereIn('student_id', Zugriff::students($user)->select('students.id'))->whereIn('status', ['reported', 'confirmed'])
                ->where('starts_on', '<=', today()->toDateString())->where('ends_on', '>=', today()->toDateString())->with(['student' => fn ($q) => $q->with('schoolClass')])->get()
                ->map(fn (Absence $a): array => ['name' => $a->student->name(), 'klasse' => $a->student->schoolClass?->name, 'teil' => Absence::DAY_PARTS[$a->day_part], 'status' => Absence::STATUSES[$a->status]])->all(),
            'ungelesen' => Nachrichten::unread($user),
        ]);
    }
}
