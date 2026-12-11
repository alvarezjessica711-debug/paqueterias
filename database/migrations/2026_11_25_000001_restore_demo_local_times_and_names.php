<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const MARCADOR_ACADEMICO = 'DEMO académica: registro histórico simulado; firma DEMO sin valor probatorio.';

    private const MARCADOR_CONSULTA = 'Dato ficticio para probar consultas; no es un registro real de entrega.';

    /** @var array<string, array{recepcion: string, entrega: ?string}> */
    private const PAQUETES_MARIA = [
        'DEMO-MARIA-2026-001' => ['recepcion' => '2026-02-05 09:00:00', 'entrega' => '2026-02-05 17:00:00'],
        'DEMO-MARIA-2026-002' => ['recepcion' => '2026-02-20 10:00:00', 'entrega' => null],
        'DEMO-MARIA-2026-003' => ['recepcion' => '2026-03-10 08:30:00', 'entrega' => '2026-03-11 10:30:00'],
        'DEMO-MARIA-2026-004' => ['recepcion' => '2026-04-15 11:00:00', 'entrega' => '2026-04-17 16:00:00'],
        'DEMO-MARIA-2026-005' => ['recepcion' => '2026-05-08 14:00:00', 'entrega' => null],
        'DEMO-MARIA-2026-006' => ['recepcion' => '2026-06-12 09:00:00', 'entrega' => '2026-06-15 18:00:00'],
        'DEMO-MARIA-2026-007' => ['recepcion' => '2026-07-21 10:00:00', 'entrega' => '2026-07-26 12:00:00'],
        'DEMO-MARIA-2026-008' => ['recepcion' => '2026-08-25 15:00:00', 'entrega' => null],
        'DEMO-MARIA-2026-009' => ['recepcion' => '2026-09-03 08:00:00', 'entrega' => '2026-09-03 15:00:00'],
        'DEMO-MARIA-2026-010' => ['recepcion' => '2026-09-07 10:00:00', 'entrega' => null],
        'DEMO-MARIA-2026-011' => ['recepcion' => '2026-09-08 14:00:00', 'entrega' => null],
    ];

    /** @var list<array{casa: string, anterior: string, nombre: string, empresa: string, fecha: string, entregado: bool}> */
    private const PAQUETES_CONSULTA = [
        ['casa' => 'A1', 'anterior' => 'Valentina Ríos', 'nombre' => 'Valentina Juliana Ríos Cárdenas', 'empresa' => 'Coordinadora', 'fecha' => '2026-09-01 09:15:00', 'entregado' => false],
        ['casa' => 'A1', 'anterior' => 'Laura Méndez', 'nombre' => 'Laura Sofía Méndez Restrepo', 'empresa' => 'Servientrega', 'fecha' => '2026-09-02 10:30:00', 'entregado' => true],
        ['casa' => 'A2', 'anterior' => 'Santiago Pardo', 'nombre' => 'Santiago Andrés Pardo Vélez', 'empresa' => 'Inter Rapidísimo', 'fecha' => '2026-09-03 11:45:00', 'entregado' => false],
        ['casa' => 'B1', 'anterior' => 'Bruno Salazar', 'nombre' => 'Bruno Esteban Salazar Gómez', 'empresa' => 'Envía', 'fecha' => '2026-09-04 08:20:00', 'entregado' => false],
        ['casa' => 'B1', 'anterior' => 'Bruno Salazar', 'nombre' => 'Bruno Esteban Salazar Gómez', 'empresa' => 'TCC', 'fecha' => '2026-09-05 13:00:00', 'entregado' => true],
        ['casa' => 'B2', 'anterior' => 'Juliana Acosta', 'nombre' => 'Juliana Marcela Acosta Rincón', 'empresa' => 'DHL', 'fecha' => '2026-09-06 14:10:00', 'entregado' => false],
        ['casa' => 'C1', 'anterior' => 'Nora Castillo', 'nombre' => 'Nora Isabel Castillo Mejía', 'empresa' => 'Coordinadora', 'fecha' => '2026-09-07 09:40:00', 'entregado' => false],
        ['casa' => 'C1', 'anterior' => 'Nora Castillo', 'nombre' => 'Nora Isabel Castillo Mejía', 'empresa' => 'FedEx', 'fecha' => '2026-09-08 16:25:00', 'entregado' => true],
        ['casa' => 'C2', 'anterior' => 'Tomás Herrera', 'nombre' => 'Tomás Alejandro Herrera Osorio', 'empresa' => 'Servientrega', 'fecha' => '2026-09-09 12:05:00', 'entregado' => false],
        ['casa' => 'D1', 'anterior' => 'Sara Beltrán', 'nombre' => 'Sara Lucía Beltrán Giraldo', 'empresa' => 'Mercado Libre', 'fecha' => '2026-09-10 10:00:00', 'entregado' => true],
        ['casa' => 'D2', 'anterior' => 'Nicolás Vega', 'nombre' => 'Nicolás David Vega Montoya', 'empresa' => 'Coordinadora', 'fecha' => '2026-09-11 15:30:00', 'entregado' => false],
        ['casa' => 'E1', 'anterior' => 'Gabriela Ortiz', 'nombre' => 'Gabriela Fernanda Ortiz Salazar', 'empresa' => 'TCC', 'fecha' => '2026-09-12 08:45:00', 'entregado' => false],
        ['casa' => 'E2', 'anterior' => 'Mateo Cárdenas', 'nombre' => 'Mateo Sebastián Cárdenas Ruiz', 'empresa' => 'Envía', 'fecha' => '2026-09-13 11:10:00', 'entregado' => true],
        ['casa' => 'F1', 'anterior' => 'Isabella Cruz', 'nombre' => 'Isabella Camila Cruz Pineda', 'empresa' => 'DHL', 'fecha' => '2026-09-14 13:55:00', 'entregado' => false],
        ['casa' => 'F2', 'anterior' => 'Samuel Rojas', 'nombre' => 'Samuel Felipe Rojas Quintero', 'empresa' => 'Inter Rapidísimo', 'fecha' => '2026-09-15 09:25:00', 'entregado' => false],
    ];

    public function up(): void
    {
        foreach (self::PAQUETES_MARIA as $guia => $fechas) {
            $this->restaurarPaquetePorGuia($guia, $fechas['recepcion'], $fechas['entrega']);
        }

        $this->actualizarResidentesDeConsulta();

        foreach (self::PAQUETES_CONSULTA as $paqueteDemo) {
            $this->restaurarPaqueteDeConsulta($paqueteDemo);
        }

        $this->reemplazarDestinatariosGenericos();
    }

    public function down(): void
    {
        foreach (self::PAQUETES_MARIA as $guia => $fechas) {
            $this->deshacerPaquetePorGuia($guia, $fechas['recepcion'], $fechas['entrega']);
        }

        foreach (self::PAQUETES_CONSULTA as $paqueteDemo) {
            $this->deshacerPaqueteDeConsulta($paqueteDemo);
        }

        foreach (self::PAQUETES_CONSULTA as $paqueteDemo) {
            DB::table('residentes')->where('nombre', $paqueteDemo['nombre'])->update(['nombre' => $paqueteDemo['anterior']]);
            DB::table('paquetes')
                ->where('detalles', self::MARCADOR_CONSULTA)
                ->where('destinatario', $paqueteDemo['nombre'])
                ->update(['destinatario' => $paqueteDemo['anterior']]);
        }

        foreach (DB::table('paquetes')->where('detalles', 'caja grande')->where('destinatario', 'Mariana López Ramírez')->get(['id']) as $paquete) {
            DB::table('paquetes')->where('id', $paquete->id)->update(['destinatario' => 'Residente de Prueba 1']);
            DB::table('paquete_auditorias')->where('paquete_id', $paquete->id)->where('campo', 'destinatario')
                ->where('valor_nuevo', 'Mariana López Ramírez')->update(['valor_nuevo' => 'Residente de Prueba 1']);
        }
    }

    private function actualizarResidentesDeConsulta(): void
    {
        foreach (self::PAQUETES_CONSULTA as $paqueteDemo) {
            $residente = DB::table('residentes')->where('nombre', $paqueteDemo['anterior'])->first();

            if ($residente === null) {
                continue;
            }

            $tienePaqueteDeDemo = DB::table('paquetes')
                ->where('residente_id', $residente->id)
                ->where('detalles', self::MARCADOR_CONSULTA)
                ->exists();
            $tieneCuenta = DB::table('users')->where('residente_id', $residente->id)->exists();

            if ($tienePaqueteDeDemo && ! $tieneCuenta) {
                DB::table('residentes')->where('id', $residente->id)->update(['nombre' => $paqueteDemo['nombre']]);
            }
        }
    }

    /** Restore known raw-seeder times, while retaining later app-generated updates. */
    private function restaurarPaquetePorGuia(string $guia, string $recepcion, ?string $entrega): void
    {
        $paquete = DB::table('paquetes')->where('guia', $guia)->where('detalles', self::MARCADOR_ACADEMICO)->first();

        if ($paquete === null) {
            return;
        }

        $actualizaciones = [];
        $this->restaurarColumna($actualizaciones, $paquete->created_at, $recepcion, 'created_at');

        if ($entrega !== null) {
            $this->restaurarColumna($actualizaciones, $paquete->updated_at, $entrega, 'updated_at');
            $this->restaurarColumna($actualizaciones, $paquete->fecha_entrega, $entrega, 'fecha_entrega');
        } else {
            $this->restaurarColumna($actualizaciones, $paquete->updated_at, $recepcion, 'updated_at');
        }

        if ($actualizaciones !== []) {
            DB::table('paquetes')->where('id', $paquete->id)->update($actualizaciones);
        }
    }

    private function restaurarPaqueteDeConsulta(array $datos): void
    {
        $casaId = DB::table('casas')->where('codigo', $datos['casa'])->value('id');
        $residenteId = DB::table('residentes')
            ->whereIn('nombre', [$datos['anterior'], $datos['nombre']])
            ->value('id');

        if ($casaId === null || $residenteId === null) {
            return;
        }

        $paquete = DB::table('paquetes')
            ->where('casa_id', $casaId)
            ->where('residente_id', $residenteId)
            ->where('empresa', $datos['empresa'])
            ->where('detalles', self::MARCADOR_CONSULTA)
            ->first();

        if ($paquete === null) {
            return;
        }

        $actualizaciones = ['destinatario' => $datos['nombre']];
        $this->restaurarColumna($actualizaciones, $paquete->created_at, $datos['fecha'], 'created_at');
        $this->restaurarColumna($actualizaciones, $paquete->updated_at, $datos['fecha'], 'updated_at');

        if ($datos['entregado']) {
            $this->restaurarColumna($actualizaciones, $paquete->fecha_entrega, $datos['fecha'], 'fecha_entrega');
        }

        DB::table('paquetes')->where('id', $paquete->id)->update($actualizaciones);
    }

    private function deshacerPaquetePorGuia(string $guia, string $recepcion, ?string $entrega): void
    {
        $paquete = DB::table('paquetes')->where('guia', $guia)->where('detalles', self::MARCADOR_ACADEMICO)->first();

        if ($paquete === null) {
            return;
        }

        $actualizaciones = [];
        $this->deshacerColumna($actualizaciones, $paquete->created_at, $recepcion, 'created_at');

        if ($entrega !== null) {
            $this->deshacerColumna($actualizaciones, $paquete->updated_at, $entrega, 'updated_at');
            $this->deshacerColumna($actualizaciones, $paquete->fecha_entrega, $entrega, 'fecha_entrega');
        } else {
            $this->deshacerColumna($actualizaciones, $paquete->updated_at, $recepcion, 'updated_at');
        }

        if ($actualizaciones !== []) {
            DB::table('paquetes')->where('id', $paquete->id)->update($actualizaciones);
        }
    }

    private function deshacerPaqueteDeConsulta(array $datos): void
    {
        $casaId = DB::table('casas')->where('codigo', $datos['casa'])->value('id');
        $residenteId = DB::table('residentes')->where('nombre', $datos['nombre'])->value('id');

        if ($casaId === null || $residenteId === null) {
            return;
        }

        $paquete = DB::table('paquetes')
            ->where('casa_id', $casaId)
            ->where('residente_id', $residenteId)
            ->where('empresa', $datos['empresa'])
            ->where('detalles', self::MARCADOR_CONSULTA)
            ->first();

        if ($paquete === null) {
            return;
        }

        $actualizaciones = [];
        $this->deshacerColumna($actualizaciones, $paquete->created_at, $datos['fecha'], 'created_at');
        $this->deshacerColumna($actualizaciones, $paquete->updated_at, $datos['fecha'], 'updated_at');

        if ($datos['entregado']) {
            $this->deshacerColumna($actualizaciones, $paquete->fecha_entrega, $datos['fecha'], 'fecha_entrega');
        }

        if ($actualizaciones !== []) {
            DB::table('paquetes')->where('id', $paquete->id)->update($actualizaciones);
        }
    }

    private function reemplazarDestinatariosGenericos(): void
    {
        $paquetes = DB::table('paquetes')->where('destinatario', 'Residente de Prueba 1')->whereNotNull('residente_id')->get(['id', 'residente_id']);

        foreach ($paquetes as $paquete) {
            $nombre = DB::table('residentes')->where('id', $paquete->residente_id)->value('nombre');

            if (! is_string($nombre) || $nombre === '') {
                continue;
            }

            DB::table('paquetes')->where('id', $paquete->id)->update(['destinatario' => $nombre]);
            $auditorias = DB::table('paquete_auditorias')
                ->where('paquete_id', $paquete->id)
                ->where('campo', 'destinatario')
                ->where(function ($query): void {
                    $query->where('valor_anterior', 'Residente de Prueba 1')
                        ->orWhere('valor_nuevo', 'Residente de Prueba 1');
                })
                ->get(['id', 'valor_anterior', 'valor_nuevo']);

            foreach ($auditorias as $auditoria) {
                DB::table('paquete_auditorias')->where('id', $auditoria->id)->update([
                    'valor_anterior' => $auditoria->valor_anterior === 'Residente de Prueba 1' ? $nombre : $auditoria->valor_anterior,
                    'valor_nuevo' => $auditoria->valor_nuevo === 'Residente de Prueba 1' ? $nombre : $auditoria->valor_nuevo,
                ]);
            }
        }
    }

    private function restaurarColumna(array &$actualizaciones, ?string $actual, string $local, string $columna): void
    {
        if ($actual === $this->horaUTCRepresentadaComoLocal($local)) {
            $actualizaciones[$columna] = $local;
        }
    }

    private function deshacerColumna(array &$actualizaciones, ?string $actual, string $local, string $columna): void
    {
        if ($actual === $local) {
            $actualizaciones[$columna] = $this->horaUTCRepresentadaComoLocal($local);
        }
    }

    private function horaUTCRepresentadaComoLocal(string $local): string
    {
        return (new \DateTimeImmutable($local, new \DateTimeZone('America/Bogota')))
            ->setTimezone(new \DateTimeZone('UTC'))
            ->format('Y-m-d H:i:s');
    }
};
