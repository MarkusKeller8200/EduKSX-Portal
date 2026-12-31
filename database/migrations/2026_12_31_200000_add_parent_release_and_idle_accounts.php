<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Zustimmung volljähriger Lernender je Elternteil (F5), Elternkonten ohne Kind (F21). Nur neue, leere Spalten. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guardianships', fn (Blueprint $t) => $t->timestampTz('consented_at')->nullable());
        Schema::table('users', function (Blueprint $t): void {
            $t->date('without_child_since')->nullable();
            $t->date('lock_announced_on')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('guardianships', fn (Blueprint $t) => $t->dropColumn('consented_at'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['without_child_since', 'lock_announced_on']));
    }
};
