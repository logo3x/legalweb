<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Planes por procesos vigilados (aprobado el 28 de noviembre de 2026).
 *
 * - Ningun proceso se borra al bajar de plan: los que pasan el limite quedan "sin vigilancia"
 *   (monitoring_paused_at) y no se consultan ni avisan hasta que el abogado los elija o mejore el plan.
 * - En el plan Gratuito solo se puede cambiar un proceso vigilado por semana (monitoring_swapped_at).
 * - Los usuarios que pasan el limite del plan quedan en pausa (access_paused_at); el administrador sigue entrando.
 * - Gratuito: 3 procesos vigilados con revision diaria y 5 consultas de IA al mes.
 * - Nuevo plan Basico: $29.900 al mes (o $149.500 por 6 meses), 20 procesos, 15 consultas de IA, 1 usuario.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('legal_cases', function (Blueprint $table) {
            $table->timestamp('monitoring_paused_at')->nullable()->after('sync_failures');
            $table->index(['firm_id', 'monitoring_paused_at'], 'lc_firm_monitoring_idx');
        });

        Schema::table('firms', function (Blueprint $table) {
            $table->timestamp('monitoring_swapped_at')->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('access_paused_at')->nullable();
        });

        // Solo donde existen los planes base (no en una base vacia de pruebas).
        if (! DB::table('plans')->whereIn('slug', ['gratuito', 'pro', 'profesional'])->exists()) {
            return;
        }

        DB::table('plans')->where('slug', 'gratuito')->update([
            'description' => '3 meses de prueba con todo incluido; despues, 3 procesos vigilados gratis para siempre',
            'max_cases' => 3,
            'ai_monthly_limit' => 5,
            'sync_every_days' => 1,
            'updated_at' => now(),
        ]);

        $basico = [
            'name' => 'Básico',
            'description' => 'Para el abogado que empieza: 1 usuario y hasta 20 procesos vigilados.',
            'price_monthly' => 29900,
            'price_yearly' => 149500,
            'currency' => 'COP',
            'max_cases' => 20,
            'max_users' => 1,
            'max_storage_mb' => 512,
            'ai_monthly_limit' => 15,
            'has_portal' => false,
            'has_notifications' => true,
            'has_whatsapp' => false,
            'has_client_monitoring' => false,
            'sync_every_days' => 1,
            'is_active' => true,
            'sort_order' => 2,
            'updated_at' => now(),
        ];

        if (DB::table('plans')->where('slug', 'basico')->exists()) {
            DB::table('plans')->where('slug', 'basico')->update($basico);
        } else {
            DB::table('plans')->insert($basico + ['slug' => 'basico', 'created_at' => now()]);
        }

        DB::table('plans')->where('slug', 'individual')->update(['sort_order' => 3, 'updated_at' => now()]);
        DB::table('plans')->whereIn('slug', ['pro', 'profesional'])->update(['sort_order' => 4, 'updated_at' => now()]);
        DB::table('plans')->where('slug', 'firma')->update(['sort_order' => 5, 'updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('legal_cases', function (Blueprint $table) {
            $table->dropIndex('lc_firm_monitoring_idx');
            $table->dropColumn('monitoring_paused_at');
        });

        Schema::table('firms', function (Blueprint $table) {
            $table->dropColumn('monitoring_swapped_at');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('access_paused_at');
        });

        DB::table('plans')->where('slug', 'basico')->update(['is_active' => false, 'updated_at' => now()]);
    }
};
