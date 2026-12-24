<?php

namespace App\Http\Controllers\Lehrperson;

use App\Dienste\Mitteilungen;
use App\Models\JournalEntry;
use App\Support\Anzeige;
use App\Zugriff\Zugriff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Journal: Einträge für ein oder mehrere Kinder. Ändern und löschen kann nur, wer den Eintrag geschrieben hat. */
final class JournalController extends LehrpersonController
{
    public function __construct(private readonly Mitteilungen $notices) {}

    public function index(Request $request): Response
    {
        $user = $this->person($request);

        return Inertia::render('lehrperson/journal', [
            'eintraege' => JournalEntry::query()->whereIn('student_id', Zugriff::students($user)->select('students.id'))->with(['student', 'acknowledgements.user'])->orderByDesc('occurred_on')->orderByDesc('created_at')->limit(200)->get()
                ->map(fn (JournalEntry $j): array => [...Anzeige::journal($j, $user), 'kind' => $j->student->name(), 'eigener' => $j->created_by_id === $user->id])->all(),
            'lernende' => $this->studentOptions($user), 'arten' => JournalEntry::CATEGORIES, 'heute' => today()->toDateString(), 'fuer' => $request->query('kind'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->assertCapture();
        $user = $this->person($request);
        $data = $this->data($request);
        $ids = $request->validate(['lernende' => ['required', 'array', 'min:1', 'max:60'], 'lernende.*' => ['uuid']], ['lernende.required' => 'Bitte mindestens ein Kind wählen.'])['lernende'];
        foreach ($this->students($user, $ids) as $student) {
            $entry = JournalEntry::query()->create([...$data, 'student_id' => $student->id, 'author_name' => $user->name]);
            $this->notices->create(Zugriff::audience($student, $entry->is_visible_to_student), 'journal', $student, $entry->id);
        }

        return back()->with('status', count($ids) === 1 ? 'Der Eintrag ist gespeichert.' : 'Die Einträge sind gespeichert.');
    }

    public function update(Request $request, string $eintrag): RedirectResponse
    {
        $this->own($request, $eintrag)->update($this->data($request));

        return back()->with('status', 'Der Eintrag ist geändert.');
    }

    public function destroy(Request $request, string $eintrag): RedirectResponse
    {
        $this->own($request, $eintrag)->delete();

        return back()->with('status', 'Der Eintrag ist gelöscht.');
    }

    private function own(Request $request, string $id): JournalEntry
    {
        $this->assertCapture();
        $user = $this->person($request);

        return JournalEntry::query()->whereIn('student_id', Zugriff::students($user)->select('students.id'))->where('created_by_id', $user->id)->findOrFail($id);
    }

    /** @return array<string, mixed> */
    private function data(Request $request): array
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys(JournalEntry::CATEGORIES))], 'title' => ['required', 'string', 'max:160'], 'body' => ['required', 'string', 'max:5000'],
            'occurred_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'], 'is_visible_to_student' => ['required', 'boolean'],
        ]);

        return [...array_diff_key($data, ['body' => 1]), 'body_encrypted' => $data['body']];
    }
}
