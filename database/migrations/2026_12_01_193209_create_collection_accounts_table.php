<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cuentas de cobro emitidas al cliente de un caso, con numero consecutivo por firma.
     */
    public function up(): void
    {
        Schema::create('collection_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('firm_id')->constrained()->cascadeOnDelete();
            $table->foreignId('legal_case_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('number');
            $table->date('issued_on');
            $table->date('due_on')->nullable();
            $table->string('concept');
            $table->decimal('total', 14, 2)->default(0);
            $table->enum('status', ['emitida', 'pagada', 'anulada'])->default('emitida');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('voided_at')->nullable();
            // Copia de los datos de la firma y del cliente al emitir: la cuenta no cambia si luego se editan.
            $table->json('issuer');
            $table->json('customer');
            $table->json('lines');
            $table->timestamps();

            $table->unique(['firm_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_accounts');
    }
};
