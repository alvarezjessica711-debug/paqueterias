<?php

namespace Database\Seeders;

use App\Models\Casa;
use App\Models\Paquete;
use App\Models\Residente;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MariaPaquetesDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $residente = Residente::query()->firstOrCreate(
                ['nombre' => 'Mariana López Ramírez'],
                ['telefono' => '3101234567', 'activo' => true],
            );

            $casa = Casa::query()->firstOrCreate(['codigo' => 'C1'], ['activo' => true]);
            $residente->casas()->syncWithoutDetaching([$casa->id]);

            $usuario = User::query()->updateOrCreate(
                ['email' => 'maria.lopez@valledesanremo.test'],
                [
                    'name' => $residente->nombre,
                    'password' => bcrypt('ValleSanRemo2026!'),
                    'rol' => 'residente',
                    'residente_id' => $residente->id,
                    'activo' => true,
                ],
            );

            if ($usuario->rol !== 'residente' || ! $usuario->activo || ! $residente->activo) {
                throw new \RuntimeException('La cuenta de Mariana no corresponde a la residente activa esperada.');
            }

            $vigilante = User::query()->where('email', 'vigilante@valledesanremo.test')
                ->where('rol', 'vigilante')
                ->where('activo', true)
                ->firstOrFail();

            // These historical demo values are Colombia wall time, not UTC instants.
            $registros = [
                ['2026-01-08 09:15:00', 'Servientrega', 'Caja pequeña de cosméticos', 'Entregado', '2026-01-08 18:40:00'],
                ['2026-01-20 11:00:00', 'Coordinadora', 'Paquete de ropa', 'Entregado', '2026-01-20 20:15:00'],
                ['2026-02-03 08:45:00', 'Inter Rapidísimo', 'Pedido de farmacia', 'Entregado', '2026-02-03 17:20:00'],
                ['2026-02-18 14:20:00', 'Envía', 'Caja con libros', 'Entregado', '2026-02-18 22:05:00'],
                ['2026-03-12 10:30:00', 'TCC', 'Paquete de oficina', 'Entregado', '2026-03-12 19:10:00'],
                ['2026-06-09 16:05:00', 'DHL', 'Envío de ropa y calzado', 'Entregado', '2026-06-09 21:40:00'],
                ['2026-08-04 09:50:00', 'Mercado Libre', 'Pedido de accesorios', 'Pendiente', null],
                ['2026-08-18 13:10:00', 'FedEx', 'Caja de productos de aseo', 'Pendiente', null],
                ['2026-10-02 12:35:00', 'Servientrega', 'Envío de medicamentos', 'Pendiente', null],
                ['2026-10-16 08:00:00', 'Coordinadora', 'Pedido de artículos para el hogar', 'Pendiente', null],
            ];

            foreach ($registros as [$recepcion, $empresa, $detalles, $estado, $fechaEntrega]) {
                $datos = [
                    'residente_id' => $residente->id,
                    'casa_id' => $casa->id,
                    'empresa' => $empresa,
                    'destinatario' => $residente->nombre,
                    'detalles' => 'DEMO académica: '.$detalles,
                    'estado' => $estado,
                    'fecha_entrega' => $fechaEntrega,
                    'recibido_por' => $estado === 'Entregado' ? $residente->nombre : null,
                    'entregado_por' => $estado === 'Entregado' ? $vigilante->id : null,
                    'created_at' => $recepcion,
                    'updated_at' => $fechaEntrega ?? $recepcion,
                ];

                DB::table('paquetes')->updateOrInsert(
                    [
                        'residente_id' => $residente->id,
                        'casa_id' => $casa->id,
                        'empresa' => $empresa,
                        'detalles' => 'DEMO académica: '.$detalles,
                        'created_at' => $recepcion,
                    ],
                    $datos,
                );
            }
        });
    }
}
