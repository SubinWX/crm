<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Announcements and policies can be kept for managers only: "Everyone can read this" unticked. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['announcements', 'policies'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->boolean('visible_to_all')->default(true));
        }
    }

    public function down(): void
    {
        foreach (['announcements', 'policies'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('visible_to_all'));
        }
    }
};
