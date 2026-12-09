<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Codigos para el programa de alianzas (un uso por firma, en su primer pago con el codigo).
     * Se pueden editar o desactivar en Super Admin > Codigos de descuento.
     */
    private const CODES = [
        'ALIADO-COLEGIO' => [20, 'Alianzas: miembros de colegios y asociaciones de abogados. 20 % en un pago por firma.'],
        'ALIADO-POSGRADO' => [20, 'Alianzas: estudiantes y egresados de especializaciones y posgrados en derecho. 20 % en un pago por firma.'],
        'ALIADO-CONSULTORIO' => [30, 'Alianzas: egresados de consultorios juridicos aliados (abogados recien graduados). 30 % en un pago por firma.'],
    ];

    public function up(): void
    {
        foreach (self::CODES as $code => [$percent, $description]) {
            if (DB::table('discount_codes')->where('code', $code)->exists()) {
                continue;
            }

            DB::table('discount_codes')->insert([
                'code' => $code,
                'description' => $description,
                'type' => 'percent',
                'amount' => $percent,
                'max_uses' => null,
                'current_uses' => 0,
                'valid_from' => now(),
                'valid_until' => now()->addYear(),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('discount_codes')
            ->whereIn('code', array_keys(self::CODES))
            ->where('current_uses', 0)
            ->delete();
    }
};
