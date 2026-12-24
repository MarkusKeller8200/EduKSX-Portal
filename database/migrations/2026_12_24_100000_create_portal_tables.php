<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tabellen des Portals (docs/KONZEPT-PORTAL.md §4–§6). Spalten «…_encrypted» sind mit dem APP_KEY verschlüsselt. */
return new class extends Migration
{
    public function up(): void
    {
        $this->people();
        $this->records();
        $this->documents();
        $this->messages();
        $this->notifications();
    }

    private function people(): void
    {
        Schema::create('school_classes', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('external_ref', 120)->nullable()->unique();
            $t->string('name', 80);
            $t->unsignedSmallInteger('school_year');
            $t->boolean('is_active')->default(true);
            $this->origin($t);
        });
        Schema::create('class_teachers', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('school_class_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('user_id')->index()->constrained()->cascadeOnDelete();
            $t->timestampTz('created_at')->nullable();
            $t->uuid('created_by_id')->nullable();
            $t->unique(['school_class_id', 'user_id']);
        });
        Schema::create('students', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('external_ref', 120)->nullable()->unique();
            $t->string('first_name', 80);
            $t->string('last_name', 80);
            $t->foreignUuid('school_class_id')->nullable()->index()->constrained()->nullOnDelete();
            $t->foreignUuid('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $t->date('of_age_on')->nullable();   // nur das Datum der Volljährigkeit, kein Geburtsdatum
            $t->boolean('is_active')->default(true);
            $this->origin($t);
        });
        Schema::create('guardianships', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('external_ref', 120)->nullable()->unique();
            $t->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('student_id')->index()->constrained()->cascadeOnDelete();
            $t->string('relation', 20)->default('parent');
            $t->boolean('can_view')->default(false);
            $t->boolean('can_act')->default(false);
            $t->date('ends_on')->nullable();
            $this->origin($t);
            $t->unique(['user_id', 'student_id']);
        });
        StrictSchema::harden('guardianships', [
            'guardianships_relation_check' => "\"relation\" in ('parent', 'legal_guardian', 'foster_parent', 'other')",
        ]);
    }

    private function records(): void
    {
        Schema::create('absences', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('external_ref', 120)->nullable()->unique();
            $t->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 20);
            $t->date('starts_on');
            $t->date('ends_on');
            $t->string('day_part', 20)->default('full_day');
            $t->text('note_encrypted')->nullable();
            $t->string('status', 20)->default('reported');
            $t->foreignUuid('reported_by_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $t->foreignUuid('decided_by_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $t->timestampTz('decided_at')->nullable();
            $t->text('decision_note_encrypted')->nullable();
            $this->origin($t);
            $t->index(['student_id', 'starts_on']);
            $t->index(['status', 'starts_on']);
        });
        StrictSchema::harden('absences', [
            'absences_kind_check' => "\"kind\" in ('illness', 'appointment', 'free_day', 'leave_request', 'other')",
            'absences_day_part_check' => "\"day_part\" in ('full_day', 'morning', 'afternoon')",
            'absences_status_check' => "\"status\" in ('reported', 'confirmed', 'rejected', 'withdrawn')",
            'absences_period_check' => '"ends_on" >= "starts_on"',
        ]);

        Schema::create('assessments', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('external_ref', 120)->nullable()->unique();
            $t->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 20)->default('exam');
            $t->string('subject', 80);
            $t->string('title', 160);
            $t->date('assessed_on');
            $t->unsignedSmallInteger('grade_hundredths')->nullable();   // 525 = 5.25
            $t->string('points', 40)->nullable();
            $t->text('comment_encrypted')->nullable();
            $t->timestampTz('published_at')->nullable();
            $this->origin($t);
            $t->index(['student_id', 'assessed_on']);
        });
        StrictSchema::harden('assessments', [
            'assessments_kind_check' => "\"kind\" in ('exam', 'grade')",
            'assessments_grade_check' => '"grade_hundredths" is null or "grade_hundredths" between 100 and 600',
        ]);

        Schema::create('journal_entries', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('external_ref', 120)->nullable()->unique();
            $t->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $t->string('category', 20);
            $t->string('title', 160);
            $t->text('body_encrypted');
            $t->date('occurred_on');
            $t->boolean('is_visible_to_student')->default(false);
            $t->string('author_name', 120);
            $this->origin($t);
            $t->index(['student_id', 'occurred_on']);
        });
        StrictSchema::harden('journal_entries', [
            'journal_entries_category_check' => "\"category\" in ('observation', 'praise', 'agreement', 'incident', 'information')",
        ]);

        Schema::create('acknowledgements', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('user_id')->index()->constrained()->cascadeOnDelete();
            $t->foreignUuid('assessment_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignUuid('journal_entry_id')->nullable()->constrained()->cascadeOnDelete();
            $t->timestampTz('acknowledged_at');
            $t->unique(['assessment_id', 'user_id']);
            $t->unique(['journal_entry_id', 'user_id']);
        });
        StrictSchema::harden('acknowledgements', [
            'acknowledgements_target_check' => '("assessment_id" is null) <> ("journal_entry_id" is null)',
        ]);

        Schema::create('assignments', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('external_ref', 120)->nullable()->unique();
            $t->foreignUuid('school_class_id')->nullable()->index()->constrained()->cascadeOnDelete();
            $t->foreignUuid('student_id')->nullable()->index()->constrained()->cascadeOnDelete();
            $t->string('subject', 80);
            $t->string('title', 160);
            $t->text('body')->nullable();
            $t->date('due_on');
            $this->origin($t);
            $t->index('due_on');
        });
        StrictSchema::harden('assignments', [
            'assignments_target_check' => '("school_class_id" is null) <> ("student_id" is null)',
        ]);
        Schema::create('assignment_completions', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('assignment_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('student_id')->index()->constrained()->cascadeOnDelete();
            $t->timestampTz('created_at')->nullable();
            $t->uuid('created_by_id')->nullable();
            $t->unique(['assignment_id', 'student_id']);
        });
    }

    private function documents(): void
    {
        Schema::create('documents', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('title', 160);
            $t->text('description')->nullable();
            $t->string('file_name', 200);
            $t->string('storage_path', 200);
            $t->unsignedInteger('file_size');
            $t->char('file_sha256', 64);
            $t->string('signer_rule', 20)->default('one');
            $t->string('signature_level', 20)->default('simple');
            $t->date('due_on')->nullable();
            $this->origin($t);
        });
        StrictSchema::harden('documents', [
            'documents_signer_rule_check' => "\"signer_rule\" in ('one', 'all')",
            'documents_signature_level_check' => "\"signature_level\" in ('simple', 'advanced', 'qualified')",
            'documents_sha256_check' => 'length("file_sha256") = 64',
        ]);
        Schema::create('signature_requests', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('document_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('student_id')->index()->constrained()->cascadeOnDelete();
            $t->string('status', 20)->default('open');
            $t->timestampTz('closed_at')->nullable();
            $this->origin($t);
            $t->unique(['document_id', 'student_id']);
            $t->index('status');
        });
        StrictSchema::harden('signature_requests', [
            'signature_requests_status_check' => "\"status\" in ('open', 'signed', 'declined', 'withdrawn')",
        ]);
        Schema::create('signatures', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('signature_request_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('user_id')->nullable()->index()->constrained()->nullOnDelete();
            $t->string('decision', 20);
            $t->string('method', 20);
            $t->string('signer_name', 120);
            $t->text('image_encrypted')->nullable();
            $t->char('document_sha256', 64);
            $t->timestampTz('signed_at');
            $t->unique(['signature_request_id', 'user_id']);
        });
        StrictSchema::harden('signatures', [
            'signatures_decision_check' => "\"decision\" in ('signed', 'declined')",
            'signatures_method_check' => "\"method\" in ('drawn', 'typed', 'sign')",
        ]);
    }

    private function messages(): void
    {
        Schema::create('conversations', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('kind', 20);
            $t->text('subject_encrypted');
            $t->foreignUuid('student_id')->nullable()->index()->constrained()->cascadeOnDelete();
            $t->foreignUuid('school_class_id')->nullable()->index()->constrained()->nullOnDelete();
            $t->timestampTz('last_message_at')->index();
            $this->origin($t);
        });
        StrictSchema::harden('conversations', [
            'conversations_kind_check' => "\"kind\" in ('direct', 'announcement')",
        ]);
        Schema::create('conversation_participants', function (Blueprint $t) {
            $t->id();
            $t->foreignUuid('conversation_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('user_id')->index()->constrained()->cascadeOnDelete();
            $t->timestampTz('last_read_at', 6)->nullable();
            $t->timestampTz('created_at')->nullable();
            $t->uuid('created_by_id')->nullable();
            $t->unique(['conversation_id', 'user_id']);
        });
        Schema::create('messages', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('conversation_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('sender_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $t->text('body_encrypted');
            $t->timestampTz('sent_at', 6);
            $t->index(['conversation_id', 'sent_at']);
        });
    }

    private function notifications(): void
    {
        Schema::create('notices', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $t->foreignUuid('student_id')->nullable()->index()->constrained()->cascadeOnDelete();
            $t->string('kind', 40);
            $t->uuid('target_id')->nullable()->index();
            $t->timestampTz('created_at', 6);
            $t->timestampTz('read_at')->nullable();
            $t->timestampTz('sent_at')->nullable()->index();   // Push bzw. E-Mail; leer = wartet (Ruhezeit)
            $t->index(['user_id', 'created_at']);
        });
        Schema::create('push_subscriptions', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('user_id')->index()->constrained()->cascadeOnDelete();
            $t->char('endpoint_hash', 64)->unique();
            $t->text('endpoint_encrypted');
            $t->string('label', 60);
            $t->timestampTz('created_at');
            $t->timestampTz('last_success_at')->nullable();
            $t->unsignedSmallInteger('failures')->default(0);
        });
        foreach (['school_classes', 'class_teachers', 'students', 'assignment_completions', 'conversation_participants', 'messages', 'notices', 'push_subscriptions'] as $table) {
            StrictSchema::harden($table);
        }
    }

    /** Pflichtspalten einer Haupttabelle (DB-Standard A3a) */
    private function origin(Blueprint $t): void
    {
        $t->timestampTz('created_at')->nullable();
        $t->uuid('created_by_id')->nullable();
        $t->timestampTz('updated_at')->nullable();
        $t->uuid('updated_by_id')->nullable();
        $t->unsignedInteger('lock_version')->default(1);
    }

    public function down(): void
    {
        foreach (['push_subscriptions', 'notices', 'messages', 'conversation_participants', 'conversations', 'signatures', 'signature_requests', 'documents', 'assignment_completions', 'assignments', 'acknowledgements', 'journal_entries', 'assessments', 'absences', 'guardianships', 'students', 'class_teachers', 'school_classes'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
