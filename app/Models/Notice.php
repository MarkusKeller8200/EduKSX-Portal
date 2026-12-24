<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Mitteilung im Portal. Gespeichert sind nur Art und Ziel; den Text bildet die Anzeige.
 *
 * @property string $id
 * @property string $user_id
 * @property string|null $student_id
 * @property string $kind
 * @property string|null $target_id
 * @property Carbon $created_at
 * @property Carbon|null $read_at
 * @property Carbon|null $sent_at
 * @property Student|null $student
 * @property User $user
 */
class Notice extends Model
{
    use HasUuids;

    /** Art => [Text, Adresse; {kind} und {ziel} werden ersetzt] */
    public const KINDS = [
        'message' => ['Neue Nachricht', '/nachrichten/{ziel}'],
        'absence_reported' => ['Neue Absenzmeldung', '/lehrperson/absenzen'],
        'leave_requested' => ['Neues Gesuch um Dispensation', '/schulleitung/gesuche'],
        'absence_decided' => ['Absenz bearbeitet', '/kinder/{kind}/absenzen'],
        'assessment' => ['Neues Resultat', '/kinder/{kind}/resultate'],
        'journal' => ['Neuer Journaleintrag', '/kinder/{kind}/journal'],
        'assignment' => ['Neue Aufgabe', '/kinder/{kind}/aufgaben'],
        'signature' => ['Dokument zum Unterschreiben', '/dokumente/{ziel}'],
        'signature_done' => ['Dokument beantwortet', '/lehrperson/dokumente/{ziel}'],
        'test' => ['Testmeldung', '/mitteilungen'],
    ];

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $casts = ['created_at' => 'datetime', 'read_at' => 'datetime', 'sent_at' => 'datetime'];

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function text(): string
    {
        return (string) __(self::KINDS[$this->kind][0] ?? 'Mitteilung');
    }

    public function url(): string
    {
        return strtr(self::KINDS[$this->kind][1] ?? '/mitteilungen', ['{kind}' => (string) $this->student_id, '{ziel}' => (string) $this->target_id]);
    }
}
