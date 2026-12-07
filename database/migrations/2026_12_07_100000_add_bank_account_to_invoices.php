<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The bank account whose details are printed on an invoice, so the client knows where to pay. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', fn (Blueprint $table) => $table->foreignId('bank_account_id')->nullable()->after('recurring_invoice_id')->constrained()->nullOnDelete());
        Schema::table('recurring_invoices', fn (Blueprint $table) => $table->foreignId('bank_account_id')->nullable()->after('client_id')->constrained()->nullOnDelete());
    }

    public function down(): void
    {
        Schema::table('recurring_invoices', fn (Blueprint $table) => $table->dropConstrainedForeignId('bank_account_id'));
        Schema::table('invoices', fn (Blueprint $table) => $table->dropConstrainedForeignId('bank_account_id'));
    }
};
