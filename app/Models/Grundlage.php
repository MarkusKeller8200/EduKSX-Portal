<?php

namespace App\Models;

use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Haupttabelle nach DB-Standard A3a: UUID, Vermerk «angelegt und geändert von», Schutz vor gleichzeitiger Bearbeitung.
 *
 * @property string $id
 * @property string|null $external_ref
 * @property string|null $created_by_id
 * @property int $lock_version
 */
abstract class Grundlage extends Model
{
    use HasUuids, OptimisticLocking;

    protected $guarded = ['id', 'lock_version', 'created_by_id', 'updated_by_id'];

    /** @var array<string, mixed> */
    protected $attributes = ['lock_version' => 1];

    protected static function booted(): void
    {
        static::creating(function (Grundlage $model): void {
            $model->setAttribute('created_by_id', Auth::id());
            $model->setAttribute('updated_by_id', Auth::id());
        });
        static::updating(function (Grundlage $model): void {
            $model->setAttribute('updated_by_id', Auth::id());
        });
    }
}
