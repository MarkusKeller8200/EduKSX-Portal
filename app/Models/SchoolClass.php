<?php

namespace App\Models;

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
}
