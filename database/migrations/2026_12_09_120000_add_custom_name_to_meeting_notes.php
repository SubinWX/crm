<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A meeting note can be about someone outside the team: a typed name instead of a team member. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meeting_notes', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->string('custom_name')->nullable()->after('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('meeting_notes', fn (Blueprint $table) => $table->dropColumn('custom_name'));
    }
};
