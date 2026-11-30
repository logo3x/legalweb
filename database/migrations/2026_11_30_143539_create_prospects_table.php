<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Prospectos y aliados para la prospeccion uno a uno (LinkedIn, correo institucional,
     * presencial). Solo datos minimos de contacto profesional.
     */
    public function up(): void
    {
        Schema::create('prospects', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type', 20)->default('abogado');
            $table->string('organization')->nullable();
            $table->string('city', 80)->nullable();
            $table->string('specialty', 120)->nullable();
            $table->string('channel', 20)->default('linkedin');
            $table->string('profile_url', 500)->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('status', 20)->default('por_contactar')->index();
            $table->text('notes')->nullable();
            $table->string('discount_code', 40)->nullable();
            $table->unsignedTinyInteger('contact_count')->default(0);
            $table->timestamp('last_contacted_at')->nullable();
            // Por contactar: no antes de esta fecha. Contactado: fecha del siguiente seguimiento.
            $table->date('next_follow_up_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prospects');
    }
};
