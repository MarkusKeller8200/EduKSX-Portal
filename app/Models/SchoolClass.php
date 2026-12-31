<?php

namespace App\Models;

use EduKSX\Core\Security\SecurityLog;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $name
 * @property int $school_year
 * @property bool $is_active
 */
class SchoolClass extends Grundlage
{
    protected $casts = ['is_active' => 'boolean', 'school_year' => 'integer'];

    /** @return HasMany<Student, $this> */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class)->where('students.is_active', true)->orderBy('last_name')->orderBy('first_name');
    }

    /** @return BelongsToMany<User, $this> */
    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'class_teachers')->withPivot('created_at');
    }

    /**
     * Die Zuteilung gibt Zugriff auf die Lernenden der Klasse; jede Änderung steht darum im Protokoll.
     *
     * @param  list<string>  $ids
     */
    public function assignTeachers(array $ids, ?string $by = null): void
    {
        $changes = $this->teachers()->syncWithPivotValues($ids, ['created_at' => now(), 'created_by_id' => $by]);
        foreach (['attached' => 'class.teacher_added', 'detached' => 'class.teacher_removed'] as $kind => $action) {
            foreach ($changes[$kind] as $id) {
                SecurityLog::record($action, details: ['class' => $this->id, 'account' => (string) $id]);
            }
        }
    }
}
