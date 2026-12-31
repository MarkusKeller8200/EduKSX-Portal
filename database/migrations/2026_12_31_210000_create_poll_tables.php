<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Umfragen und Termine an einer Mitteilung (KONZEPT-PORTAL §5.6, F13, #34) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('polls', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('conversation_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('kind', 20);
            $t->date('closes_on');
            $t->timestampTz('closed_at')->nullable();
            $t->timestampTz('created_at')->nullable();
            $t->uuid('created_by_id')->nullable();
            $t->timestampTz('updated_at')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->unsignedInteger('lock_version')->default(1);
        });
        StrictSchema::harden('polls', ['polls_kind_check' => "\"kind\" in ('choice', 'appointment')"]);
        Schema::create('poll_options', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('poll_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('position');
            $t->text('label_encrypted')->nullable();
            $t->timestampTz('starts_at')->nullable();
            $t->timestampTz('ends_at')->nullable();
            $t->unique(['poll_id', 'position']);
        });
        StrictSchema::harden('poll_options', ['poll_options_content_check' => '(label_encrypted is not null and starts_at is null and ends_at is null) or (label_encrypted is null and starts_at < ends_at and starts_at is not null and ends_at is not null)']);
        Schema::create('poll_answers', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('poll_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('poll_option_id')->index()->constrained()->cascadeOnDelete();
            $t->foreignUuid('student_id')->index()->constrained()->cascadeOnDelete();
            $t->foreignUuid('user_id')->index()->constrained()->cascadeOnDelete();
            $t->boolean('is_booking');
            $t->timestampTz('answered_at');
            $t->unique(['poll_id', 'student_id', 'user_id']);
        });
        StrictSchema::harden('poll_answers');
        // Letzte Sicherung gegen doppelte Buchung, falls die Sperre in App\Dienste\Umfragen je umgangen würde
        DB::statement('CREATE UNIQUE INDEX poll_answers_booking_unique ON poll_answers (poll_option_id) WHERE is_booking');
    }

    public function down(): void
    {
        foreach (['poll_answers', 'poll_options', 'polls'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
