<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cuenta de cobro que incluye cada entrada de facturacion (para no cobrarla dos veces).
     */
    public function up(): void
    {
        Schema::table('billing_entries', function (Blueprint $table) {
            $table->foreignId('collection_account_id')->nullable()->after('is_billed')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('billing_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('collection_account_id');
        });
    }
};
