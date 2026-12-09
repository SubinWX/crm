<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Files attached to an announcement or a policy (a signed circular, a form, a scanned notice). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('office_attachments', function (Blueprint $table) {
            $table->id();
            $table->morphs('attachable');          // the announcement or policy it belongs to
            $table->string('path');                // on the private "local" disk
            $table->string('original_name');
            $table->string('mime', 120)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('office_attachments');
    }
};
