<?php

namespace App\Http\Controllers;

use App\Dienste\Nachrichten;
use App\Dienste\Umfragen;
use App\Models\Conversation;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Umfragen und Termine einer Mitteilung: antworten (Eltern, Lernende), beenden und freigeben (Lehrperson) */
final class UmfragenController extends Controller
{
    public function __construct(private readonly Umfragen $polls) {}

    public function answer(Request $request, string $unterhaltung): RedirectResponse
    {
        $user = $this->person($request);
        $data = $request->validate(['person' => ['required', 'uuid'], 'auswahl' => ['nullable', 'uuid']]);
        $this->polls->answer($user, Nachrichten::visible($user)->findOrFail($unterhaltung), $data['person'], $data['auswahl'] ?? null);

        return redirect("/nachrichten/{$unterhaltung}")->with('status', ($data['auswahl'] ?? null) === null ? 'Ihre Antwort ist zurückgenommen.' : 'Ihre Antwort ist gespeichert.');
    }

    public function close(Request $request, string $unterhaltung): RedirectResponse
    {
        $this->polls->close($this->own($request, $unterhaltung));

        return redirect("/nachrichten/{$unterhaltung}")->with('status', 'Beendet. Antworten lassen sich nicht mehr ändern.');
    }

    public function release(Request $request, string $unterhaltung, string $antwort): RedirectResponse
    {
        $this->polls->release($this->own($request, $unterhaltung), $antwort);

        return redirect("/nachrichten/{$unterhaltung}")->with('status', 'Der Termin ist wieder frei. Die Person erhält eine Mitteilung.');
    }

    private function own(Request $request, string $id): Conversation
    {
        $user = $this->person($request);

        // Mit der Klasse endet auch das Recht, an ihren Antworten etwas zu ändern (B8)
        return Nachrichten::visible($user)->where('created_by_id', $user->id)->where('kind', 'announcement')
            ->whereIn('school_class_id', $user->classes()->where('school_classes.is_active', true)->select('school_classes.id'))->findOrFail($id);
    }

    /**
     * Frage aus dem Formular einer neuen Mitteilung prüfen
     *
     * @return array{kind: string, closes_on: string, options: list<array{label_encrypted?: string, starts_at?: CarbonInterface, ends_at?: CarbonInterface}>}|null
     */
    public static function fromForm(Request $request): ?array
    {
        $data = $request->validate([
            'frage' => ['nullable', 'in:choice,appointment'],
            'frage_bis' => ['required_with:frage', 'nullable', 'date_format:Y-m-d', 'after_or_equal:today', 'before:+1 year'],
            'antworten' => ['exclude_unless:frage,choice', 'required', 'array', 'min:2', 'max:6'], 'antworten.*' => ['required', 'string', 'max:80', 'distinct:ignore_case'],
            'termine' => ['exclude_unless:frage,appointment', 'required', 'array', 'max:60'],
            'termine.*.von' => ['required', 'date_format:Y-m-d\TH:i', 'after:now', 'before:+1 year'], 'termine.*.bis' => ['required', 'date_format:Y-m-d\TH:i'],
        ], [
            'frage_bis.required_with' => 'Bitte eine Frist angeben.', 'frage_bis.after_or_equal' => 'Die Frist liegt in der Vergangenheit.',
            'antworten.*' => 'Bitte zwei bis sechs Antworten angeben.', 'antworten.*.required' => 'Bitte jede Antwort ausfüllen oder entfernen.', 'antworten.*.distinct' => 'Zwei Antworten sind gleich.',
            'termine.required' => 'Bitte mindestens einen Termin hinzufügen.', 'termine.max' => 'Höchstens 60 Termine.', 'termine.*.von.after' => 'Ein Termin liegt in der Vergangenheit.',
        ]);
        if (($data['frage'] ?? null) === null) {
            return null;
        }
        if ($data['frage'] === 'choice') {
            return ['kind' => 'choice', 'closes_on' => $data['frage_bis'], 'options' => array_map(fn (string $text): array => ['label_encrypted' => $text], array_values($data['antworten']))];
        }
        /** @var list<array{von: string, bis: string}> $wanted */
        $wanted = array_values($data['termine']);
        $slots = array_map(fn (array $s): array => ['starts_at' => now()->parse($s['von']), 'ends_at' => now()->parse($s['bis'])], $wanted);
        usort($slots, fn (array $a, array $b): int => $a['starts_at'] <=> $b['starts_at']);
        $previous = null;
        foreach ($slots as $slot) {
            if ($slot['ends_at']->lte($slot['starts_at']) || ! $slot['ends_at']->isSameDay($slot['starts_at'])) {
                throw ValidationException::withMessages(['termine' => 'Das Ende eines Termins muss am selben Tag nach dem Beginn liegen.']);
            }
            if ($previous !== null && $slot['starts_at']->lt($previous)) {
                throw ValidationException::withMessages(['termine' => 'Zwei Termine überschneiden sich.']);
            }
            $previous = $slot['ends_at'];
        }
        if ($slots[0]['starts_at']->toDateString() < $data['frage_bis']) {
            throw ValidationException::withMessages(['frage_bis' => 'Die Frist muss spätestens am Tag des ersten Termins enden.']);
        }

        return ['kind' => 'appointment', 'closes_on' => $data['frage_bis'], 'options' => $slots];
    }
}
