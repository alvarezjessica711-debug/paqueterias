<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $catalogo = [];

        foreach (range('A', 'F') as $manzana) {
            foreach (range(1, 5) as $numero) {
                $catalogo[] = [
                    'codigo' => $manzana.$numero,
                    'activo' => true,
                    // This migration predates the Bogotá timezone migration and stores UTC.
                    'created_at' => now('UTC'),
                    'updated_at' => now('UTC'),
                ];
            }
        }

        foreach ($catalogo as $casa) {
            DB::table('casas')->updateOrInsert(
                ['codigo' => $casa['codigo']],
                ['activo' => $casa['activo'], 'created_at' => $casa['created_at'], 'updated_at' => $casa['updated_at']],
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Catalogue rows may have acquired related data; preserve them on rollback.
    }
};
