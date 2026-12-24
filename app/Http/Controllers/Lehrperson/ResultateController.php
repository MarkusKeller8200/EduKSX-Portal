<?php

namespace App\Http\Controllers\Lehrperson;

use App\Dienste\Mitteilungen;
use App\Models\Assessment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Zugriff\Zugriff;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Noten und Prüfungsresultate für eine ganze Klasse erfassen und veröffentlichen */
final class ResultateController extends LehrpersonController
{
    public function __construct(private readonly Mitteilungen $notices) {}

    public function index(Request $request): Response
    {
        $user = $this->person($request);
        $rows = Assessment::query()->whereIn('student_id', Zugriff::students($user)->select('students.id'))->where('assessed_on', '>=', today()->subYear()->toDateString())->with('student.schoolClass')->orderByDesc('assessed_on')->get();

        return Inertia::render('lehrperson/resultate', [
            'klassen' => $this->classOptions($user), 'arten' => Assessment::KINDS,
            // Eine Prüfung sind alle Einträge einer Klasse mit gleicher Art, gleichem Fach, Titel und Datum
            'pruefungen' => $rows->groupBy(fn (Assessment $a): string => implode("\0", [$a->student->school_class_id, $a->kind, $a->subject, $a->title, $a->assessed_on->toDateString()]))
                ->map(function (Collection $group): array {
                    /** @var Assessment $first */
                    $first = $group->first();

                    return [
                        'klasse' => $first->student->schoolClass?->name, 'klasseId' => $first->student->school_class_id, 'art' => $first->kind, 'artText' => Assessment::KINDS[$first->kind], 'fach' => $first->subject, 'titel' => $first->title,
                        'am' => $first->assessed_on->toDateString(), 'anzahl' => $group->count(), 'veroeffentlicht' => $group->every(fn (Assessment $a): bool => $a->published_at !== null),
                    ];
                })->values()->all(),
        ]);
    }

    public function edit(Request $request): Response
    {
        $this->assertCapture();
        $class = $this->schoolClass($this->person($request), (string) $request->query('klasse'));
        $key = ['kind' => (string) $request->query('art', 'exam'), 'subject' => (string) $request->query('fach'), 'title' => (string) $request->query('titel'), 'assessed_on' => (string) $request->query('am')];
        $existing = strtotime($key['assessed_on']) === false ? collect() : $this->group($class, $key)->get()->keyBy('student_id');

        return Inertia::render('lehrperson/resultat-erfassen', [
            'klasse' => ['id' => $class->id, 'name' => $class->name], 'arten' => Assessment::KINDS,
            'kopf' => ['art' => $key['kind'], 'fach' => $key['subject'], 'titel' => $key['title'], 'am' => $key['assessed_on'] !== '' ? $key['assessed_on'] : today()->toDateString()],
            'bestehend' => $existing->isNotEmpty(), 'veroeffentlicht' => $existing->isNotEmpty() && $existing->every(fn (Assessment $a): bool => $a->published_at !== null),
            'zeilen' => $class->students()->get()->map(fn (Student $s): array => [
                'student_id' => $s->id, 'name' => $s->name(), 'note' => $existing->get($s->id)?->grade(), 'punkte' => $existing->get($s->id)?->points, 'kommentar' => $existing->get($s->id)?->comment_encrypted,
            ])->all(),
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $this->assertCapture();
        $user = $this->person($request);
        $data = $request->validate([
            'klasse' => ['required', 'uuid'], 'kind' => ['required', Rule::in(array_keys(Assessment::KINDS))], 'subject' => ['required', 'string', 'max:80'], 'title' => ['required', 'string', 'max:160'], 'assessed_on' => ['required', 'date_format:Y-m-d'],
            'bisher' => ['nullable', 'array'], 'bisher.kind' => ['required_with:bisher', 'string'], 'bisher.subject' => ['required_with:bisher', 'string'], 'bisher.title' => ['required_with:bisher', 'string'], 'bisher.assessed_on' => ['required_with:bisher', 'date_format:Y-m-d'],
            'veroeffentlichen' => ['required', 'boolean'], 'eintraege' => ['required', 'array', 'max:60'], 'eintraege.*.student_id' => ['required', 'uuid', 'distinct'],
            'eintraege.*.note' => ['nullable', 'numeric', 'between:1,6'], 'eintraege.*.punkte' => ['nullable', 'string', 'max:40'], 'eintraege.*.kommentar' => ['nullable', 'string', 'max:1000'],
        ], ['eintraege.*.note.between' => 'Noten liegen zwischen 1 und 6.', 'eintraege.*.note.numeric' => 'Bitte eine Zahl eingeben, zum Beispiel 4.5.']);
        $class = $this->schoolClass($user, $data['klasse']);
        $students = $class->students()->get()->keyBy('id');
        $new = array_intersect_key($data, ['kind' => 1, 'subject' => 1, 'title' => 1, 'assessed_on' => 1]);
        $informed = DB::transaction(function () use ($class, $data, $new, $students): array {
            $existing = $this->group($class, $data['bisher'] ?? $new)->lockForUpdate()->get()->keyBy('student_id');
            $informed = [];
            foreach ($data['eintraege'] as $row) {
                $student = $students->get($row['student_id']) ?? abort(404);
                $assessment = $existing->get($student->id);
                $values = ['grade_hundredths' => Assessment::hundredths($row['note'] ?? null), 'points' => self::text($row['punkte'] ?? null), 'comment_encrypted' => self::text($row['kommentar'] ?? null)];
                if (array_filter($values, fn (mixed $v): bool => $v !== null) === []) {
                    $assessment?->delete();   // geleerte Zeile

                    continue;
                }
                $first = $data['veroeffentlichen'] && $assessment?->published_at === null;
                $assessment ??= new Assessment(['student_id' => $student->id]);
                $assessment->fill([...$new, ...$values, 'published_at' => $data['veroeffentlichen'] ? ($assessment->published_at ?? now()) : null])->save();
                if ($first) {
                    $informed[] = [$student, $assessment->id];
                }
            }

            return $informed;
        });
        foreach ($informed as [$student, $id]) {
            $this->notices->create(Zugriff::audience($student), 'assessment', $student, $id);
        }

        return redirect('/lehrperson/resultate')->with('status', $data['veroeffentlichen'] ? 'Die Resultate sind veröffentlicht.' : 'Die Resultate sind als Entwurf gespeichert.');
    }

    /**
     * @param  array<string, string>  $key
     * @return Builder<Assessment>
     */
    private function group(SchoolClass $class, array $key): Builder
    {
        return Assessment::query()->whereIn('student_id', $class->students()->reorder()->select('students.id'))->where('kind', $key['kind'])->where('subject', $key['subject'])->where('title', $key['title'])->where('assessed_on', $key['assessed_on']);
    }

    private static function text(?string $value): ?string
    {
        return $value === null || trim($value) === '' ? null : trim($value);
    }
}
