<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Contactos que dejan su correo en las herramientas publicas (con autorizacion, Ley 1581).
     */
    public function up(): void
    {
        Schema::create('marketing_leads', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('name')->nullable();
            $table->string('source', 60);
            $table->timestamp('consent_at');
            $table->string('consent_text', 500);
            $table->string('ip_address', 45)->nullable();
            $table->unsignedInteger('uses_count')->default(1);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_leads');
    }
};
