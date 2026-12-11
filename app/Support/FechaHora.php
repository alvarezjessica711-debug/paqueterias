<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Throwable;

final class FechaHora
{
    private const CAMPOS_FECHA = [
        'created_at',
        'updated_at',
        'fecha_entrega',
        'codigo_entrega_validado_at',
        'codigo_entrega_usado_en',
        'codigo_entrega_whatsapp_aceptado_at',
    ];

    public static function valorAuditoriaVista(?string $campo, ?string $valor): ?string
    {
        if ($valor === null || trim($valor) === '' || ! in_array($campo, self::CAMPOS_FECHA, true)) {
            return $valor;
        }

        try {
            return Carbon::parse($valor)->setTimezone(config('app.timezone'))->format('d/m/Y H:i');
        } catch (Throwable) {
            return $valor;
        }
    }

    public static function valorAuditoriaApi(?string $campo, ?string $valor): ?string
    {
        if ($valor === null || trim($valor) === '' || ! in_array($campo, self::CAMPOS_FECHA, true)) {
            return $valor;
        }

        try {
            return Carbon::parse($valor)->setTimezone(config('app.timezone'))->toIso8601String();
        } catch (Throwable) {
            return $valor;
        }
    }
}
