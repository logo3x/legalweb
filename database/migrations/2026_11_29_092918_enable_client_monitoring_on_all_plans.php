<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * La vigilancia de clientes (avisar si un cliente aparece en un proceso nuevo) queda en todos los planes.
     */
    public function up(): void
    {
        DB::table('plans')->update(['has_client_monitoring' => true]);
    }

    public function down(): void
    {
        DB::table('plans')->whereIn('slug', ['gratuito', 'basico', 'individual'])->update(['has_client_monitoring' => false]);
    }
};
