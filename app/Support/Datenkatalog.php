<?php

namespace App\Support;

use App\Models\Absence;
use App\Models\Assessment;
use App\Models\Guardianship;
use App\Models\JournalEntry;
use App\Models\Poll;
use App\Models\Signature;
use App\Models\SignatureRequest;
use App\Models\User;
use EduKSX\Core\Data\DataClasses;
use EduKSX\Core\Data\Descriptions;
use EduKSX\Core\Database\TableKind;
use EduKSX\Core\Database\TableKinds;

/**
 * Tabellenart, Datenklasse und deutscher Begriff jeder Spalte (DB-Standard A3a, A8, B2). Neue Spalten hier eintragen; der
 * Konformitätstest meldet fehlende. Die Pflichtspalten der Haupttabellen kommen von selbst dazu.
 */
final class Datenkatalog
{
    private const ORIGIN = ['id', 'created_at', 'created_by_id', 'updated_at', 'updated_by_id', 'lock_version'];

    public static function register(): void
    {
        $classes = $descriptions = $kinds = [];
        foreach (self::tables() as $table => $t) {
            $kinds[$table] = $t['art'];
            $standard = match ($t['art']) {
                TableKind::Main => self::ORIGIN,
                TableKind::Link => ['id', 'created_at', 'created_by_id'],
                default => [],
            };
            $classes[$table] = array_fill_keys($standard, 'internal');
            $descriptions[$table] = ['table' => $t['text'], 'columns' => []];
            foreach ($t['spalten'] as $class => $columns) {
                foreach ($columns as $column => $term) {
                    $classes[$table][$column] = $class;
                    $descriptions[$table]['columns'][$column] = $term;
                }
            }
        }
        DataClasses::define($classes);
        Descriptions::define($descriptions);
        TableKinds::define($kinds);
    }

    /** @return array<string, array{art: TableKind, text: array{0: string, 1: string, 2: string}, spalten: array<string, array<string, string|array{0: string, 1: string, 2: array<string, string>}>>}> */
    private static function tables(): array
    {
        $ref = ['external_ref' => 'Schlüssel im liefernden Modul'];
        $target = ['student_id' => 'Lernende Person'];

        return [
            'users' => ['art' => TableKind::Helper, 'text' => ['Konto', 'Portal', 'Einladung durch die Administration oder Lieferung eines Moduls'], 'spalten' => [
                'internal' => [
                    'id' => 'Schlüssel', 'role' => ['Rolle', 'bestimmt die Rechte', User::ROLES], 'is_active' => 'Aktiv', 'two_factor_confirmed_at' => 'Zweiter Faktor seit', 'two_factor_last_step' => 'Letzter Zeitschritt des Codes',
                    'locale' => 'Sprache der Bedienung', 'notify_push' => 'Push gewünscht', 'notify_mail' => 'E-Mail gewünscht', 'quiet_from' => 'Ruhezeit ab', 'quiet_until' => 'Ruhezeit bis', 'without_child_since' => 'Ohne Kind seit', 'locks_on' => 'Sperre angekündigt auf', 'created_at' => 'Erstellt am', 'updated_at' => 'Geändert am',
                ],
                'personal' => ['name' => 'Name', 'email' => 'E-Mail', 'last_login_at' => 'Letzte Anmeldung'],
                'secret' => ['password' => 'Passwort (Hash)', 'one_time_password_until' => 'Einmalpasswort gültig bis', 'two_factor_secret' => 'Schlüssel des zweiten Faktors', 'two_factor_recovery_codes' => 'Wiederherstellungscodes (Hash)', 'remember_token' => 'Merker der Anmeldung'],
            ]],
            'invitation_tokens' => ['art' => TableKind::Helper, 'text' => ['Einladung', 'Portal', 'Link zum Setzen des Passworts, 3 Tage gültig'], 'spalten' => [
                'internal' => ['created_at' => 'Erstellt am'], 'personal' => ['email' => 'E-Mail'], 'secret' => ['token' => 'Einmalschlüssel (Hash)'],
            ]],
            'school_classes' => ['art' => TableKind::Main, 'text' => ['Klasse eines Schuljahrs', 'Schule', 'Administration oder Lieferung eines Moduls'], 'spalten' => [
                'internal' => [...$ref, 'name' => 'Klassenname', 'school_year' => 'Schuljahr (Beginn)', 'is_active' => 'Aktiv'],
            ]],
            'class_teachers' => ['art' => TableKind::Link, 'text' => ['Lehrperson einer Klasse', 'Schule', 'bestimmt, welche Lernenden eine Lehrperson sieht'], 'spalten' => [
                'internal' => ['school_class_id' => 'Klasse', 'user_id' => 'Lehrperson'],
            ]],
            'students' => ['art' => TableKind::Main, 'text' => ['Lernende Person', 'Schule', 'Administration oder Lieferung eines Moduls'], 'spalten' => [
                'internal' => [...$ref, 'school_class_id' => 'Klasse', 'user_id' => 'Eigenes Konto', 'is_active' => 'Aktiv'],
                'personal' => ['first_name' => 'Vorname', 'last_name' => 'Nachname', 'of_age_on' => 'Volljährig ab'],
            ]],
            'guardianships' => ['art' => TableKind::Main, 'text' => ['Beziehung zu einem Kind', 'Schule', 'bestimmt Auskunft und Sorgerecht'], 'spalten' => [
                'internal' => [...$ref, 'user_id' => 'Erwachsene Person', ...$target],
                'personal' => ['relation' => ['Beziehung', 'Anzeige', Guardianship::RELATIONS], 'can_view' => 'Auskunftsrecht', 'can_act' => 'Sorgerecht', 'ends_on' => 'Gilt bis', 'consented_at' => 'Freigegeben durch die volljährige Person am'],
            ]],
            'absences' => ['art' => TableKind::Main, 'text' => ['Absenz', 'Kind', 'Meldung der Eltern, Entscheid der Schule'], 'spalten' => [
                'internal' => [...$ref, ...$target, 'status' => ['Stand', 'Ablauf der Meldung', Absence::STATUSES], 'reported_by_id' => 'Gemeldet von', 'decided_by_id' => 'Entschieden von', 'decided_at' => 'Entschieden am'],
                'personal' => ['starts_on' => 'Von', 'ends_on' => 'Bis', 'day_part' => ['Tagesteil', 'Umfang', Absence::DAY_PARTS]],
                'sensitive' => ['kind' => ['Grund', 'Krankheit ist ein Gesundheitsdatum', Absence::KINDS], 'note_encrypted' => 'Bemerkung (verschlüsselt)', 'decision_note_encrypted' => 'Antwort der Schule (verschlüsselt)'],
            ]],
            'assessments' => ['art' => TableKind::Main, 'text' => ['Prüfungsresultat oder Note', 'Kind', 'Lehrperson oder Lieferung eines Moduls'], 'spalten' => [
                'internal' => [...$ref, ...$target, 'kind' => ['Art', 'Anzeige', Assessment::KINDS], 'subject' => 'Fach', 'title' => 'Titel', 'assessed_on' => 'Datum', 'published_at' => 'Veröffentlicht am'],
                'personal' => ['grade_hundredths' => 'Note in Hundertsteln', 'points' => 'Punkte', 'comment_encrypted' => 'Kommentar (verschlüsselt)'],
            ]],
            'journal_entries' => ['art' => TableKind::Main, 'text' => ['Journaleintrag', 'Kind', 'Lehrperson oder Lieferung eines Moduls'], 'spalten' => [
                'internal' => [...$ref, ...$target, 'occurred_on' => 'Datum', 'is_visible_to_student' => 'Für die lernende Person sichtbar'],
                'personal' => ['author_name' => 'Verfasst von'],
                'sensitive' => ['category' => ['Art', 'Anzeige', JournalEntry::CATEGORIES], 'title' => 'Titel', 'body_encrypted' => 'Text (verschlüsselt)'],
            ]],
            'acknowledgements' => ['art' => TableKind::Helper, 'text' => ['Kenntnisnahme', 'Person', 'Bestätigung «gesehen» zu Resultat oder Journaleintrag'], 'spalten' => [
                'internal' => ['id' => 'Schlüssel', 'user_id' => 'Person', 'assessment_id' => 'Resultat', 'journal_entry_id' => 'Journaleintrag'], 'personal' => ['acknowledged_at' => 'Gesehen am'],
            ]],
            'assignments' => ['art' => TableKind::Main, 'text' => ['Aufgabe', 'Klasse oder Kind', 'Lehrperson oder Lieferung eines Moduls'], 'spalten' => [
                'internal' => [...$ref, 'school_class_id' => 'Klasse', ...$target, 'subject' => 'Fach', 'title' => 'Titel', 'body' => 'Beschreibung', 'due_on' => 'Fällig am'],
            ]],
            'assignment_completions' => ['art' => TableKind::Link, 'text' => ['Erledigte Aufgabe', 'Lernende Person', 'von ihr selbst abgehakt'], 'spalten' => [
                'internal' => ['assignment_id' => 'Aufgabe', ...$target],
            ]],
            'documents' => ['art' => TableKind::Main, 'text' => ['Dokument zum Unterschreiben', 'Lehrperson', 'hochgeladenes PDF'], 'spalten' => [
                'internal' => [
                    'title' => 'Titel', 'description' => 'Beschreibung', 'file_name' => 'Dateiname', 'storage_path' => 'Ablage', 'file_size' => 'Grösse in Bytes', 'file_sha256' => 'Prüfsumme der Datei', 'due_on' => 'Frist',
                    'signer_rule' => ['Wer unterschreibt', 'Regel für mehrere Sorgeberechtigte', ['one' => 'eine Person genügt', 'all' => 'alle Sorgeberechtigten']],
                    'signature_level' => ['Stufe der Unterschrift', 'fortgeschritten und qualifiziert erst mit EduKSX-Sign', ['simple' => 'einfach', 'advanced' => 'fortgeschritten', 'qualified' => 'qualifiziert']],
                ],
            ]],
            'signature_requests' => ['art' => TableKind::Main, 'text' => ['Anfrage zur Unterschrift', 'Kind', 'Dokument einer Lehrperson'], 'spalten' => [
                'internal' => ['document_id' => 'Dokument', ...$target, 'status' => ['Stand', 'Ablauf', SignatureRequest::STATUSES], 'closed_at' => 'Abgeschlossen am'],
            ]],
            'signatures' => ['art' => TableKind::Helper, 'text' => ['Unterschrift', 'Person', 'Antwort auf eine Anfrage, unveränderlich'], 'spalten' => [
                'internal' => ['id' => 'Schlüssel', 'signature_request_id' => 'Anfrage', 'user_id' => 'Person', 'method' => ['Weg', 'Nachweis', Signature::METHODS], 'document_sha256' => 'Prüfsumme des unterschriebenen Dokuments'],
                'personal' => ['decision' => ['Entscheid', 'Nachweis', ['signed' => 'unterschrieben', 'declined' => 'abgelehnt']], 'signer_name' => 'Name', 'signed_at' => 'Zeitpunkt'],
                'sensitive' => ['image_encrypted' => 'Bild der Unterschrift (verschlüsselt)'],
            ]],
            'conversations' => ['art' => TableKind::Main, 'text' => ['Unterhaltung oder Mitteilung', 'Beteiligte', 'Messenger'], 'spalten' => [
                'internal' => ['kind' => ['Art', 'mit oder ohne Antwort', ['direct' => 'Unterhaltung', 'announcement' => 'Mitteilung']], ...$target, 'school_class_id' => 'Klasse', 'last_message_at' => 'Letzte Nachricht am'],
                'sensitive' => ['subject_encrypted' => 'Betreff (verschlüsselt)'],
            ]],
            'conversation_participants' => ['art' => TableKind::Link, 'text' => ['Beteiligte Person', 'Unterhaltung', 'Messenger'], 'spalten' => [
                'internal' => ['conversation_id' => 'Unterhaltung', 'user_id' => 'Person'], 'personal' => ['last_read_at' => 'Gelesen bis', 'ends_at' => 'Teilnahme bis'],
            ]],
            'messages' => ['art' => TableKind::Helper, 'text' => ['Nachricht', 'Unterhaltung', 'Messenger, unveränderlich'], 'spalten' => [
                'internal' => ['id' => 'Schlüssel', 'conversation_id' => 'Unterhaltung', 'sender_id' => 'Von', 'sent_at' => 'Gesendet am'], 'sensitive' => ['body_encrypted' => 'Text (verschlüsselt)'],
            ]],
            'message_attachments' => ['art' => TableKind::Helper, 'text' => ['Anhang einer Nachricht', 'Nachricht', 'Bild oder PDF, Datei verschlüsselt in der Ablage'], 'spalten' => [
                'internal' => ['id' => 'Schlüssel', 'message_id' => 'Nachricht', 'media_type' => ['Dateiart', 'aus dem Inhalt bestimmt', ['application/pdf' => 'PDF', 'image/jpeg' => 'Foto', 'image/png' => 'Bild']], 'file_size' => 'Grösse in Bytes', 'storage_path' => 'Ort in der Ablage', 'created_at' => 'Erstellt am'],
                'sensitive' => ['file_name_encrypted' => 'Dateiname (verschlüsselt)'],
            ]],
            'polls' => ['art' => TableKind::Main, 'text' => ['Umfrage oder Termine', 'Mitteilung', 'Frage einer Lehrperson an eine Klasse'], 'spalten' => [
                'internal' => ['conversation_id' => 'Unterhaltung', 'kind' => ['Art', 'Auswahl oder Buchung', Poll::KINDS], 'closes_on' => 'Frist', 'closed_at' => 'Vorzeitig beendet am'],
            ]],
            'poll_options' => ['art' => TableKind::Helper, 'text' => ['Antwort zur Auswahl oder Termin', 'Umfrage', 'Lehrperson'], 'spalten' => [
                'internal' => ['id' => 'Schlüssel', 'poll_id' => 'Umfrage', 'position' => 'Reihenfolge', 'starts_at' => 'Beginn', 'ends_at' => 'Ende'], 'sensitive' => ['label_encrypted' => 'Text (verschlüsselt)'],
            ]],
            'poll_answers' => ['art' => TableKind::Helper, 'text' => ['Antwort oder Buchung', 'Person', 'je Person und Kind, sichtbar nur für die fragende Lehrperson'], 'spalten' => [
                'internal' => ['id' => 'Schlüssel', 'poll_id' => 'Umfrage', ...$target, 'user_id' => 'Person', 'is_booking' => 'Bucht einen Termin'],
                'personal' => ['answered_at' => 'Geantwortet am'], 'sensitive' => ['poll_option_id' => 'Gewählte Antwort'],
            ]],
            'notices' => ['art' => TableKind::Helper, 'text' => ['Mitteilung im Portal', 'Person', 'nur Art und Ziel, nie der Inhalt'], 'spalten' => [
                'internal' => ['id' => 'Schlüssel', 'user_id' => 'Person', ...$target, 'kind' => 'Art', 'target_id' => 'Ziel', 'created_at' => 'Erstellt am', 'read_at' => 'Gelesen am', 'sent_at' => 'Zugestellt am'],
            ]],
            'push_subscriptions' => ['art' => TableKind::Helper, 'text' => ['Gerät für Push-Meldungen', 'Person', 'vom Browser der Person'], 'spalten' => [
                'internal' => ['id' => 'Schlüssel', 'user_id' => 'Person', 'created_at' => 'Eingeschaltet am', 'last_success_at' => 'Zuletzt zugestellt', 'failures' => 'Fehlversuche in Folge'],
                'personal' => ['label' => 'Bezeichnung'], 'secret' => ['endpoint_hash' => 'Prüfsumme der Adresse', 'endpoint_encrypted' => 'Adresse beim Push-Dienst (verschlüsselt)'],
            ]],
        ];
    }
}
