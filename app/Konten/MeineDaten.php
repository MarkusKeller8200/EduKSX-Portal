<?php

namespace App\Konten;

use App\Models\Absence;
use App\Models\Guardianship;
use App\Models\Message;
use App\Models\PollAnswer;
use App\Models\Signature;
use App\Models\Student;
use App\Models\User;
use App\Zugriff\Inhalte;
use App\Zugriff\Zugriff;
use Closure;
use EduKSX\Core\Auth\LocalLogin;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Auskunft zu einem Konto (DB-Standard B8): alles zur Person als JSON, für sie selbst und für die Administration bei
 * einer schriftlichen Anfrage. Geheimes steht nur als vorhanden oder nicht darin.
 */
final class MeineDaten
{
    /** Inhalte zu Lernenden, Nachrichten und Unterschriftsbilder: in der Auskunft durch die Administration nur als Anzahl (E8) */
    private const CONTENT = ['student_record', 'reported_absences', 'signatures', 'sent_messages', 'poll_answers'];

    public static function download(User $user, bool $withContent = true): JsonResponse
    {
        LocalLogin::log('account.data_exported', details: ['account' => $user->id]);

        return response()->json(self::export($user, $withContent), 200, [
            'Content-Disposition' => 'attachment; filename="portal-meine-daten-'.now()->format('Y-m-d').'.json"', 'Cache-Control' => 'private, no-store',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** @return array{exported_at: string, application: string, sections: array<string, array{title: string, rows: list<array<string, mixed>>}>} */
    public static function export(User $user, bool $withContent = true): array
    {
        $id = $user->id;
        $email = mb_strtolower($user->email);
        // Selbst heruntergeladen: Kinder nur, solange die Person sie auch im Portal sieht (PO2, PO3). Die Auskunft durch die
        // Administration nennt alles Gespeicherte, auch beendete Beziehungen, aber ohne Inhalte.
        /** @var Closure(): Builder<Student> $visible */
        $visible = fn (): Builder => ($withContent ? Zugriff::students($user) : Student::query())->select('students.id');
        $sections = [
            'account' => ['Konto', collect([(object) [
                ...$user->only(['id', 'name', 'email', 'role', 'is_active', 'locale', 'notify_push', 'notify_mail', 'quiet_from', 'quiet_until', 'without_child_since', 'locks_on', 'last_login_at', 'created_at', 'updated_at']), 'two_factor_confirmed_at' => $user->getAttribute('two_factor_confirmed_at'),
                'has_password' => $user->password !== '', 'remaining_recovery_codes' => count($user->two_factor_recovery_codes ?? []),
            ]])],
            'passkeys' => ['Passkeys', DB::table('auth_passkeys')->where('account_id', $id)->get(['label', 'transports', 'created_on', 'last_used_on'])],
            'sessions' => ['Aktive Sitzungen', DB::table('sessions')->where('user_id', $id)->get(['ip_address', 'user_agent', 'last_activity'])],
            'pending_links' => ['Offene Links zum Setzen des Passworts', DB::table('invitation_tokens')->where('email', $email)->get(['email', 'created_at'])->concat(DB::table('password_reset_tokens')->where('email', $email)->get(['email', 'created_at']))],
            'relationships' => ['Beziehungen zu Kindern', Guardianship::query()->where('user_id', $id)->whereIn('student_id', $visible())->with('student')->get()->toBase()->map(fn (Guardianship $g): stdClass => (object) ['student' => $g->student->name(), 'relation' => $g->relation, 'can_view' => $g->can_view, 'can_act' => $g->can_act, 'ends_on' => $g->ends_on?->toDateString(), 'released_at' => $g->consented_at?->toIso8601String()])],
            'releases' => ['Freigaben für Eltern', Guardianship::query()->whereHas('student', fn (Builder $q) => $q->where('user_id', $id))->whereNotNull('consented_at')->with('user')->get()->toBase()->map(fn (Guardianship $g): stdClass => (object) ['name' => $g->user->name, 'released_at' => $g->consented_at?->toIso8601String()])],
            'classes' => ['Zugeteilte Klassen', DB::table('class_teachers')->join('school_classes', 'school_classes.id', '=', 'school_class_id')->where('user_id', $id)->get(['school_classes.name', 'school_year'])],
            'student_record' => ['Eigene Einträge als lernende Person', self::studentRecord($user)],
            'reported_absences' => ['Gemeldete Absenzen', Absence::query()->where('reported_by_id', $id)->whereIn('student_id', $visible())->with('student')->orderBy('starts_on')->get()->toBase()->map(self::absence(...))],
            'acknowledgements' => ['Kenntnisnahmen', DB::table('acknowledgements')->where('user_id', $id)->get(['assessment_id', 'journal_entry_id', 'acknowledged_at'])],
            'signatures' => ['Unterschriften', Signature::query()->where('user_id', $id)->get()->toBase()->map(fn (Signature $s): stdClass => (object) [...$s->only(['decision', 'method', 'signer_name', 'document_sha256']), 'signed_at' => $s->signed_at->toIso8601String(), 'image' => $s->image_encrypted])],
            'sent_messages' => ['Geschriebene Nachrichten', Message::query()->where('sender_id', $id)->with('attachments')->orderBy('sent_at')->get()->toBase()->map(fn (Message $m): stdClass => (object) ['conversation_id' => $m->conversation_id, 'sent_at' => $m->sent_at->toIso8601String(), 'text' => $m->body_encrypted, 'attachments' => $m->attachments->pluck('file_name_encrypted')->all()])],
            'poll_answers' => ['Antworten auf Umfragen und gebuchte Termine', PollAnswer::query()->where('user_id', $id)->with('option')->orderBy('answered_at')->get()->toBase()->map(fn (PollAnswer $a): stdClass => (object) ['poll_id' => $a->poll_id, 'student_id' => $a->student_id, 'answered_at' => $a->answered_at->toIso8601String(), 'answer' => $a->option->label_encrypted, 'starts_at' => $a->option->starts_at?->toIso8601String()])],
            'conversations' => ['Beteiligt an Unterhaltungen', DB::table('conversation_participants')->where('user_id', $id)->get(['conversation_id', 'last_read_at'])],
            'notices' => ['Mitteilungen', DB::table('notices')->where('user_id', $id)->orderBy('created_at')->get(['kind', 'created_at', 'read_at'])],
            'push_devices' => ['Geräte für Push-Meldungen (die Adresse selbst steht nicht hier)', DB::table('push_subscriptions')->where('user_id', $id)->get(['label', 'created_at', 'last_success_at'])],
            'security_events' => ['Sicherheitsprotokoll', DB::table('security_events')->where(fn ($q) => $q->where('actor_id', $id)->orWhere('target_id', $id)->orWhere('details->account', $id))->orderBy('occurred_at')->get(['occurred_at', 'action', 'result', 'reason'])],
            'service_accounts' => ['Vorgänge zu Dienstkonten', DB::table('service_account_audit')->where('actor_id', $id)->get(['*'])->map(fn (stdClass $r): stdClass => (object) array_diff_key((array) $r, ['id' => 1, 'actor_id' => 1]))],
            'changes' => ['Bearbeitete Inhalte (Verlauf)', DB::table('data_changes')->where('actor_id', $id)->orderBy('occurred_at')->get(['occurred_at', 'action', 'subject_type', 'subject_id'])],
            'authorship' => ['Vermerke «angelegt, geändert, geprüft von» je Tabelle', self::authorship($id)],
        ];

        if (! $withContent) {
            foreach (self::CONTENT as $name) {
                $sections[$name] = [$sections[$name][0].' (Anzahl; den Inhalt lädt die Person selbst herunter)', collect([(object) ['entries' => $sections[$name][1]->count()]])];
            }
        }

        return ['exported_at' => now()->toIso8601String(), 'application' => 'EduKSX-Portal', 'sections' => array_map(fn (array $s): array => ['title' => $s[0], 'rows' => array_values($s[1]->map(fn (object $r): array => (array) $r)->all())], $sections)];
    }

    private static function absence(Absence $a): stdClass
    {
        return (object) ['student' => $a->student->name(), 'kind' => $a->kind, 'starts_on' => $a->starts_on->toDateString(), 'ends_on' => $a->ends_on->toDateString(), 'day_part' => $a->day_part, 'status' => $a->status, 'note' => $a->note_encrypted, 'answer' => $a->decision_note_encrypted];
    }

    /** @return Collection<int, stdClass> was die lernende Person auch im Portal sieht */
    private static function studentRecord(User $user): Collection
    {
        $student = $user->studentRecord;
        $out = new Collection;
        if ($student === null) {
            return $out;
        }
        $out->push((object) ['type' => 'student', ...$student->only(['first_name', 'last_name']), 'of_age_on' => $student->of_age_on->toDateString()]);
        foreach (Absence::query()->where('student_id', $student->id)->with('student')->get() as $a) {
            $out->push((object) ['type' => 'absence', ...(array) self::absence($a)]);
        }
        foreach (Inhalte::assessments($user, $student)->get() as $a) {
            $out->push((object) ['type' => 'assessment', ...$a->only(['kind', 'subject', 'title', 'points']), 'assessed_on' => $a->assessed_on->toDateString(), 'grade' => $a->grade(), 'comment' => $a->comment_encrypted]);
        }
        foreach (Inhalte::journal($user, $student)->get() as $j) {
            $out->push((object) ['type' => 'journal_entry', ...$j->only(['category', 'title', 'author_name']), 'occurred_on' => $j->occurred_on->toDateString(), 'text' => $j->body_encrypted]);
        }

        return $out;
    }

    /**
     * Alle Spalten `…_by_id` des Schemas; neue Tabellen sind damit ohne Zutun dabei.
     *
     * @return Collection<int, stdClass>
     */
    private static function authorship(string $id): Collection
    {
        $columns = DB::select("SELECT table_name, column_name FROM information_schema.columns WHERE table_schema = current_schema() AND right(column_name, 6) = '_by_id' ORDER BY table_name, column_name");
        $out = new Collection;
        foreach ($columns as $c) {
            $count = DB::table($c->table_name)->where($c->column_name, $id)->count();
            if ($count > 0) {
                $out->push((object) ['table' => $c->table_name, 'field' => $c->column_name, 'entries' => $count]);
            }
        }

        return $out;
    }
}
