<?php

namespace App\Models;

use App\Support\Sprachen;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use EduKSX\Core\Auth\Passkeys;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * Konto im Portal. Konten entstehen nur durch Einladung (PO5).
 *
 * @property string $id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property string $role
 * @property bool $is_active
 * @property string|null $two_factor_secret
 * @property list<string>|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property int|null $two_factor_last_step
 * @property Carbon|null $last_login_at
 * @property Carbon|null $one_time_password_until
 * @property string|null $locale
 * @property CarbonImmutable|null $without_child_since
 * @property CarbonImmutable|null $lock_announced_on
 * @property bool $notify_push
 * @property bool $notify_mail
 * @property string|null $quiet_from
 * @property string|null $quiet_until
 */
class User extends Authenticatable implements HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, Notifiable;

    public const ROLES = ['guardian' => 'Eltern', 'student' => 'Lernende', 'teacher' => 'Lehrperson', 'principal' => 'Schulleitung', 'admin' => 'Administration'];

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active', 'notify_push', 'notify_mail', 'quiet_from', 'quiet_until', 'locale'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_last_step'];

    protected $attributes = ['role' => 'guardian', 'is_active' => true, 'notify_push' => true, 'notify_mail' => true];

    /** Sprache von E-Mails */
    public function preferredLocale(): string
    {
        return Sprachen::of($this);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'notify_push' => 'boolean',
            'notify_mail' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'one_time_password_until' => 'datetime',
            'without_child_since' => 'immutable_date:Y-m-d',
            'lock_announced_on' => 'immutable_date:Y-m-d',
        ];
    }

    /** @return BelongsToMany<SchoolClass, $this> */
    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'class_teachers');
    }

    /** @return HasOne<Student, $this> */
    public function studentRecord(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    /** @return HasMany<PushSubscription, $this> */
    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    /** Authenticator-App eingerichtet */
    public function hasTwoFactor(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    public function hasPasskey(): bool
    {
        return Passkeys::count($this->id) > 0;
    }

    /** Zweiter Faktor oder Passkey: Pflicht für alle ausser Lernenden (PO4); die Administration braucht die App. */
    public function meetsFactorPolicy(): bool
    {
        if ($this->role === 'student' || $this->isDemo()) {
            return true;
        }

        return $this->hasTwoFactor() || ($this->role !== 'admin' && $this->hasPasskey());
    }

    /** Beispielkonto im Demobetrieb; echte Konten behalten den zweiten Faktor auch dann */
    public function isDemo(): bool
    {
        return (bool) config('portal.demo') && str_ends_with($this->email, '.example');
    }

    public function isAdmin(): bool
    {
        return $this->is_active && $this->role === 'admin';
    }

    public function isTeacher(): bool
    {
        return $this->is_active && $this->role === 'teacher';
    }

    public function isPrincipal(): bool
    {
        return $this->is_active && $this->role === 'principal';
    }

    public function isFamily(): bool
    {
        return $this->is_active && in_array($this->role, ['guardian', 'student'], true);
    }

    public function home(): string
    {
        return match ($this->role) {
            'admin' => '/admin',
            'principal' => '/schulleitung/gesuche',
            default => '/',
        };
    }
}
