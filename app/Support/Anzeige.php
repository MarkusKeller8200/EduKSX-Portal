<?php

namespace App\Support;

use App\Models\Absence;
use App\Models\Acknowledgement;
use App\Models\Assessment;
use App\Models\Assignment;
use App\Models\JournalEntry;
use App\Models\SignatureRequest;
use App\Models\Student;
use App\Models\User;

/** Angaben für die Oberfläche: nur, was die Seite zeigt, mit deutschen Bezeichnungen. */
final class Anzeige
{
    /** @return array{id: string, name: string, vorname: string, klasse: string|null, volljaehrig: bool} */
    public static function student(Student $s): array
    {
        return ['id' => $s->id, 'name' => $s->name(), 'vorname' => $s->first_name, 'klasse' => $s->schoolClass?->name, 'volljaehrig' => $s->isOfAge()];
    }

    /** @return array<string, mixed> */
    public static function absence(Absence $a, ?User $viewer = null): array
    {
        return [
            'id' => $a->id, 'art' => $a->kind, 'artText' => __(Absence::KINDS[$a->kind]), 'von' => $a->starts_on->toDateString(), 'bis' => $a->ends_on->toDateString(),
            'teil' => __(Absence::DAY_PARTS[$a->day_part]), 'bemerkung' => $a->note_encrypted, 'status' => $a->status, 'statusText' => __(Absence::STATUSES[$a->status]),
            'antwort' => $a->decision_note_encrypted, 'gemeldetAm' => $a->getAttribute('created_at')?->toIso8601String(),
            'gemeldetVon' => $viewer?->isTeacher() || $viewer?->isPrincipal() ? $a->reportedBy?->name : null,
        ];
    }

    /** @return array<string, mixed> Absenz in einer Liste über mehrere Lernende */
    public static function absenceRow(Absence $a, User $viewer): array
    {
        return [...self::absence($a, $viewer), 'kind' => $a->student->name(), 'kindId' => $a->student_id, 'klasse' => $a->student->schoolClass?->name];
    }

    /** @return array<string, mixed> */
    public static function assessment(Assessment $a, User $viewer): array
    {
        return [
            'id' => $a->id, 'art' => __(Assessment::KINDS[$a->kind]), 'fach' => $a->subject, 'titel' => $a->title, 'am' => $a->assessed_on->toDateString(), 'note' => $a->grade(), 'punkte' => $a->points,
            'kommentar' => $a->comment_encrypted, 'veroeffentlicht' => $a->published_at !== null, ...self::seen($a, $viewer),
        ];
    }

    /** @return array<string, mixed> */
    public static function journal(JournalEntry $j, User $viewer): array
    {
        return [
            'id' => $j->id, 'art' => $j->category, 'artText' => __(JournalEntry::CATEGORIES[$j->category]), 'titel' => $j->title, 'text' => $j->body_encrypted, 'am' => $j->occurred_on->toDateString(),
            'von' => $j->author_name, 'fuerKind' => $j->is_visible_to_student, ...self::seen($j, $viewer),
        ];
    }

    /** @return array<string, mixed> */
    public static function assignment(Assignment $a, ?Student $for = null): array
    {
        return [
            'id' => $a->id, 'fach' => $a->subject, 'titel' => $a->title, 'text' => $a->body, 'bis' => $a->due_on->toDateString(),
            'erledigt' => $for !== null && $a->completedBy->contains('id', $for->id), 'ueberfaellig' => $a->due_on->toDateString() < today()->toDateString(),
        ];
    }

    /** @return array<string, mixed> */
    public static function request(SignatureRequest $r, User $viewer): array
    {
        $own = $r->signatures->firstWhere('user_id', $viewer->id);

        return [
            'id' => $r->id, 'titel' => $r->document->title, 'beschreibung' => $r->document->description, 'frist' => $r->document->due_on?->toDateString(), 'kind' => $r->student->name(),
            'status' => $r->status, 'statusText' => __(SignatureRequest::STATUSES[$r->status]), 'eigene' => $own?->decision, 'stufe' => $r->document->signature_level, 'alle' => $r->document->signer_rule === 'all',
        ];
    }

    /** @return array{gesehen: bool, gesehenVon: list<string>} */
    private static function seen(Assessment|JournalEntry $item, User $viewer): array
    {
        return [
            'gesehen' => $item->acknowledgements->contains('user_id', $viewer->id),
            // Wer zur Kenntnis genommen hat, sieht nur die Lehrperson
            'gesehenVon' => $viewer->isTeacher() ? array_values($item->acknowledgements->map(fn (Acknowledgement $a): string => $a->user->name)->all()) : [],
        ];
    }
}
