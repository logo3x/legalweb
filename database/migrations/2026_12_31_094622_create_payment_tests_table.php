<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pagos de prueba de la pasarela (Super Admin > Prueba de pasarela): cobros reales de monto bajo
 * para comprobar Wompi de punta a punta sin activar ningun plan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference')->unique();
            $table->unsignedBigInteger('amount_in_cents');
            $table->string('environment', 10);
            $table->string('status', 20)->default('pending');
            $table->string('wompi_transaction_id')->nullable();
            $table->string('payment_method')->nullable();
            $table->string('status_message')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_tests');
    }
};
