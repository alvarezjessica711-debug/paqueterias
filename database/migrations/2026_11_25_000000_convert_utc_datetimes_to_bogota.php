<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const COLUMNAS = [
        'password_reset_tokens' => ['created_at'],
        'failed_jobs' => ['failed_at'],
        'residentes' => ['created_at', 'updated_at'],
        'casas' => ['created_at', 'updated_at'],
        'casa_residente' => ['created_at', 'updated_at'],
        'users' => ['email_verified_at', 'created_at', 'updated_at'],
        'autorizaciones_retiro' => ['created_at', 'updated_at'],
        'paquete_auditorias' => ['created_at'],
        'paquetes' => [
            'created_at',
            'updated_at',
            'fecha_entrega',
            'codigo_entrega_validado_at',
            'codigo_entrega_usado_en',
            'codigo_entrega_whatsapp_aceptado_at',
        ],
    ];

    private const LLAVES = [
        'password_reset_tokens' => 'email',
        'failed_jobs' => 'id',
    ];

    public function up(): void
    {
        $this->convertirZonaHoraria('UTC', 'America/Bogota');
    }

    public function down(): void
    {
        $this->convertirZonaHoraria('America/Bogota', 'UTC');
    }

    private function convertirZonaHoraria(string $origen, string $destino): void
    {
        $zonaOrigen = new \DateTimeZone($origen);
        $zonaDestino = new \DateTimeZone($destino);

        foreach (self::COLUMNAS as $tabla => $columnas) {
            $llave = self::LLAVES[$tabla] ?? 'id';

            foreach ($columnas as $columna) {
                DB::table($tabla)
                    ->whereNotNull($columna)
                    ->orderBy($llave)
                    ->chunkById(500, function ($filas) use ($tabla, $llave, $columna, $zonaOrigen, $zonaDestino): void {
                        foreach ($filas as $fila) {
                            $valor = trim((string) $fila->{$columna});

                            if ($valor === '') {
                                continue;
                            }

                            try {
                                $fecha = new \DateTimeImmutable($valor, $zonaOrigen);
                            } catch (\Throwable $exception) {
                                throw new \UnexpectedValueException("No se pudo interpretar {$tabla}.{$columna} del registro {$fila->{$llave}}.", previous: $exception);
                            }

                            DB::table($tabla)
                                ->where($llave, $fila->{$llave})
                                ->update([$columna => $fecha->setTimezone($zonaDestino)->format('Y-m-d H:i:s')]);
                        }
                    }, $llave);
            }
        }
    }
};
