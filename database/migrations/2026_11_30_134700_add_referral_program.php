<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Programa de referidos: cada firma tiene un codigo; la firma invitada obtiene 10 % en su
     * primer pago y la que invita gana 1 mes gratis cuando ese pago se aprueba.
     */
    public function up(): void
    {
        Schema::table('firms', function (Blueprint $table) {
            $table->string('referral_code', 12)->nullable()->unique();
            $table->foreignId('referred_by_firm_id')->nullable()->constrained('firms')->nullOnDelete();
            // Meses ganados que se suman al proximo pago (cuando la firma aun no tiene plan de pago).
            $table->unsignedTinyInteger('referral_credit_months')->default(0);
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->boolean('is_referral_discount')->default(false);
        });

        Schema::create('referral_rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_firm_id')->constrained('firms')->cascadeOnDelete();
            // Una firma invitada genera un solo premio.
            $table->foreignId('referred_firm_id')->unique()->constrained('firms')->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('months')->default(1);
            // applied: se sumo al plan de pago vigente; banked: queda guardado para el proximo pago.
            $table->string('status', 20);
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_rewards');

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn('is_referral_discount');
        });

        Schema::table('firms', function (Blueprint $table) {
            $table->dropConstrainedForeignId('referred_by_firm_id');
            $table->dropUnique(['referral_code']);
            $table->dropColumn(['referral_code', 'referral_credit_months']);
        });
    }
};
