<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Datos para el pago y notas que se imprimen en las cuentas de cobro.
     */
    public function up(): void
    {
        Schema::table('firms', function (Blueprint $table) {
            $table->string('bank_name')->nullable()->after('description');
            $table->string('bank_account_type', 20)->nullable()->after('bank_name');
            $table->string('bank_account_number', 40)->nullable()->after('bank_account_type');
            $table->string('bank_account_holder')->nullable()->after('bank_account_number');
            $table->text('billing_notes')->nullable()->after('bank_account_holder');
        });
    }

    public function down(): void
    {
        Schema::table('firms', function (Blueprint $table) {
            $table->dropColumn(['bank_name', 'bank_account_type', 'bank_account_number', 'bank_account_holder', 'billing_notes']);
        });
    }
};
