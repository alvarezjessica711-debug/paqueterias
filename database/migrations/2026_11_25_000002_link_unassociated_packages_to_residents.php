<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const VINCULOS = [
        43 => ['residente_id' => 3, 'casa_id' => 4, 'destinatario' => 'Laura Marcela Gómez'],
        46 => ['residente_id' => 3, 'casa_id' => 4, 'destinatario' => 'Laura Marcela Gómez'],
        72 => ['residente_id' => 3, 'casa_id' => 4, 'destinatario' => 'Laura Marcela Gómez'],
        73 => ['residente_id' => 3, 'casa_id' => 4, 'destinatario' => 'Laura Marcela Gómez'],
        74 => ['residente_id' => 1, 'casa_id' => 1, 'destinatario' => 'Mariana López Ramírez'],
    ];

    public function up(): void
    {
        foreach (self::VINCULOS as $paqueteId => $vinculo) {
            $residentePerteneceALaCasa = DB::table('casa_residente')
                ->where('casa_id', $vinculo['casa_id'])
                ->where('residente_id', $vinculo['residente_id'])
                ->exists();

            if (! $residentePerteneceALaCasa) {
                continue;
            }

            DB::table('paquetes')
                ->where('id', $paqueteId)
                ->where('casa_id', $vinculo['casa_id'])
                ->where('destinatario', $vinculo['destinatario'])
                ->whereNull('residente_id')
                ->update(['residente_id' => $vinculo['residente_id']]);
        }
    }

    public function down(): void
    {
        foreach (self::VINCULOS as $paqueteId => $vinculo) {
            DB::table('paquetes')
                ->where('id', $paqueteId)
                ->where('casa_id', $vinculo['casa_id'])
                ->where('destinatario', $vinculo['destinatario'])
                ->where('residente_id', $vinculo['residente_id'])
                ->update(['residente_id' => null]);
        }
    }
};
