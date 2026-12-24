<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Einmalpasswort für das erste Konto (KONZEPT-PORTAL §7): gilt bis zu diesem Zeitpunkt und nur zum Setzen des eigenen. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->timestampTz('one_time_password_until')->nullable());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('one_time_password_until'));
    }
};
