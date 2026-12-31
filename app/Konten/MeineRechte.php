<?php

namespace App\Konten;

use App\Dienste\Absenzen;
use App\Models\Guardianship;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Support\Sprachen;
use App\Zugriff\Zugriff;
use EduKSX\Core\Service\ServiceAccount;
use EduKSX\Core\Service\ServiceAccountToken;
use EduKSX\Core\Settings\Settings;

/** Was darf dieses Konto? Dieselben Regeln wie der Zugriff, damit die Seite nie etwas anderes sagt als das Portal tut. */
final class MeineRechte
{
    /** @return array{darf: list<string>, nicht: list<string>, sieht: list<string>, bezug: list<array{name: string, klasse: string|null, darf: list<string>, bis: string|null}>} */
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

        return ['darf' => self::translated($may), 'nicht' => self::translated($not), 'sieht' => self::translated(self::viewers($user)), 'bezug' => $user->isTeacher() ? self::classes($user) : self::children($user)];
    }

    /** @return list<string> Wer die Angaben dieser Person sieht, nach denselben Regeln wie {@see Zugriff} */
    private static function viewers(User $user): array
    {
        return match ($user->role) {
            'guardian' => ['Lehrpersonen der Klassen Ihrer Kinder: Ihren Namen, Nachrichten an sie, gemeldete Absenzen und was Sie als gesehen bestätigen', 'Lehrperson, die ein Dokument verschickt: die Unterschrift dazu',
                'Ihr Kind und weitere Personen mit Auskunftsrecht: gemeldete Absenzen, ohne Ihren Namen', 'Ihr Kind ab der Volljährigkeit: Ihren Namen, damit es Ihnen den Zugang freigeben kann',
                ...(Absenzen::principalDecides() ? ['Schulleitung: Ihre Gesuche um Dispensation'] : []),
                ...self::connected(),
                'Schulverwaltung: Ihren Namen, die E-Mail, die Kinder und Ihr Auskunfts- und Sorgerecht, keine Nachrichten'],
            'student' => ['Lehrpersonen der eigenen Klasse: Absenzen, Noten, Journal, Aufgaben und Nachrichten an sie', 'Lehrperson, die ein Dokument verschickt: die Unterschrift dazu',
                $user->studentRecord?->isOfAge() === true ? 'Eltern, denen Sie den Zugang freigeben: Absenzen mit Grund, Noten, Journal und Aufgaben, keine Nachrichten' : 'Eltern mit Auskunftsrecht bis zur Volljährigkeit: Absenzen, Noten, Journal und Aufgaben, keine Nachrichten',
                ...(Absenzen::principalDecides() ? ['Schulleitung: eigene Gesuche um Dispensation'] : []),
                ...self::connected(),
                'Schulverwaltung: Name, E-Mail, Klasse, Eltern und Datum der Volljährigkeit, keine Noten und Nachrichten'],
            'teacher' => ['Eltern und Lernende der eigenen Klassen: Ihren Namen, Nachrichten an sie und Einträge', 'Andere Lehrpersonen derselben Klassen: Ihren Namen und Einträge zu den Lernenden', 'Schulverwaltung: Ihren Namen, die E-Mail und die Klassen'],
            default => ['Schulverwaltung: Ihren Namen und die E-Mail'],
        };
    }

    /** @return list<string> nur, wenn ein Dienstkonto mit gültigem Token Absenzen oder Unterschriften lesen darf */
    private static function connected(): array
    {
        $reads = ServiceAccount::query()->where('status', 'active')->with('tokens')->get()
            ->contains(fn (ServiceAccount $a): bool => array_intersect(['portal:absences.read', 'portal:signature_requests.read'], $a->scopes) !== []
                && $a->tokens->contains(fn (ServiceAccountToken $t): bool => $t->isUsable()));

        return $reads ? ['Angeschlossene Programme der Schule: Absenzen und Unterschriften'] : [];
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
