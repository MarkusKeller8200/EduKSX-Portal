<?php

namespace App\Konten;

use App\Dienste\Absenzen;
use App\Models\Guardianship;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Support\Sprachen;
use App\Zugriff\Zugriff;
use EduKSX\Core\Settings\Settings;

/** Was darf dieses Konto? Dieselben Regeln wie der Zugriff, damit die Seite nie etwas anderes sagt als das Portal tut. */
final class MeineRechte
{
    /** @return array{darf: list<string>, nicht: list<string>, bezug: list<array{name: string, klasse: string|null, darf: list<string>, bis: string|null}>} */
    public static function for(User $user): array
    {
        $settings = app(Settings::class);
        $capture = $settings->enabled('erfassung.aktiv');
        $writes = $user->role !== 'student' || $settings->enabled('nachrichten.lernende');
        [$may, $not] = match ($user->role) {
            'guardian' => [['Absenzen, Noten, Journal und Aufgaben Ihrer Kinder lesen', 'Den Lehrpersonen Ihrer Kinder schreiben'], ['Angaben zu anderen Kindern oder Eltern sehen']],
            'student' => [['Eigene Absenzen, Noten und Aufgaben lesen', 'Journaleinträge lesen, welche die Lehrperson freigibt', ...($writes ? ['Den eigenen Lehrpersonen schreiben'] : [])], ['Angaben zu anderen Lernenden sehen']],
            'teacher' => [['Absenzen der eigenen Klassen bearbeiten', ...($capture ? ['Noten, Journal und Aufgaben der eigenen Klassen erfassen'] : []), 'Dokumente zum Unterschreiben verschicken', 'Eltern und Lernenden der eigenen Klassen schreiben'],
                ['Lernende anderer Klassen sehen', ...(Absenzen::principalDecides() ? ['Über Gesuche um Dispensation entscheiden'] : [])]],
            'principal' => [Absenzen::principalDecides() ? ['Über Gesuche um Dispensation entscheiden'] : [], ['Noten, Journal, Nachrichten und andere Absenzen sehen']],
            default => [['Konten, Klassen, Lernende und Beziehungen verwalten', 'Dienstkonten, Protokoll und Betrieb verwalten'], ['Noten, Journal, Absenzen, Dokumente und Nachrichten sehen']],
        };

        return ['darf' => self::translated($may), 'nicht' => self::translated($not), 'bezug' => $user->isTeacher() ? self::classes($user) : self::children($user)];
    }

    /** @return list<array{name: string, klasse: string|null, darf: list<string>, bis: string|null}> */
    private static function children(User $user): array
    {
        $relations = Guardianship::query()->where('user_id', $user->id)->get()->keyBy('student_id');

        return array_values(Zugriff::students($user)->with('schoolClass')->orderBy('first_name')->get()->map(fn (Student $s): array => [
            'name' => $s->name(), 'klasse' => $s->schoolClass?->name, 'bis' => $relations->get($s->id)?->ends_on?->toDateString(),
            'darf' => self::translated(['Angaben lesen', ...(Zugriff::mayAct($user, $s) ? ['Absenzen melden', 'Dokumente unterschreiben'] : [])]),
        ])->all());
    }

    /** @return list<array{name: string, klasse: string|null, darf: list<string>, bis: string|null}> */
    private static function classes(User $user): array
    {
        return array_values($user->classes()->where('school_classes.is_active', true)->orderBy('name')->get()->map(fn (SchoolClass $c): array => ['name' => "Klasse {$c->name}", 'klasse' => null, 'darf' => [], 'bis' => null])->all());
    }

    /**
     * @param  list<string>  $texts
     * @return list<string>
     */
    private static function translated(array $texts): array
    {
        return array_values(Sprachen::labels($texts));
    }
}
