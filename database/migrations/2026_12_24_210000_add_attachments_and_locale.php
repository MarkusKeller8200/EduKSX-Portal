<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Anhänge und Ende der Teilnahme im Messenger (KONZEPT-PORTAL §5.6), Sprache der Bedienung (§9) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_attachments', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('message_id')->index()->constrained()->cascadeOnDelete();
            $t->text('file_name_encrypted');
            $t->string('media_type', 40);
            $t->unsignedInteger('file_size');
            $t->string('storage_path', 200)->index();
            $t->timestampTz('created_at')->nullable();
        });
        StrictSchema::harden('message_attachments', [
            'message_attachments_media_type_check' => "\"media_type\" in ('application/pdf', 'image/jpeg', 'image/png')",
        ]);
        Schema::table('conversation_participants', fn (Blueprint $t) => $t->timestampTz('ends_at', 6)->nullable());
        Schema::table('users', fn (Blueprint $t) => $t->string('locale', 5)->nullable());
    }

    public function down(): void
    {
        Schema::dropIfExists('message_attachments');
        Schema::table('conversation_participants', fn (Blueprint $t) => $t->dropColumn('ends_at'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('locale'));
    }
};
