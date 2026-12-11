<?php

use App\Models\Paquete;
use App\Models\Residente;
use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\MariaPaquetesDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the resident demo seeder creates the required package distribution without duplicates', function () {
    $this->seed(DemoUserSeeder::class);
    $this->seed(MariaPaquetesDemoSeeder::class);

    $residente = Residente::query()->where('nombre', 'Mariana López Ramírez')->firstOrFail();
    $user = User::query()->where('email', 'maria.lopez@valledesanremo.test')->firstOrFail();

    expect($user->residente_id)->toBe($residente->id)
        ->and($user->rol)->toBe('residente');

    $paquetes = Paquete::query()->where('residente_id', $residente->id)->get();

    expect($paquetes)->toHaveCount(10)
        ->and($paquetes->where('estado', 'Entregado')->count())->toBe(6)
        ->and($paquetes->where('estado', 'Pendiente')->count())->toBe(4)
        ->and($paquetes->where('estado', 'Entregado')->whereNotNull('fecha_entrega')->count())->toBe(6)
        ->and($paquetes->where('estado', 'Pendiente')->whereNull('fecha_entrega')->count())->toBe(4)
        ->and(Paquete::query()->whereBetween('created_at', ['2026-01-01 00:00:00', '2026-01-31 23:59:59'])->count())->toBe(2)
        ->and(Paquete::query()->whereBetween('created_at', ['2026-02-01 00:00:00', '2026-02-28 23:59:59'])->count())->toBe(2)
        ->and(Paquete::query()->whereBetween('created_at', ['2026-03-01 00:00:00', '2026-03-31 23:59:59'])->count())->toBe(1)
        ->and(Paquete::query()->whereBetween('created_at', ['2026-06-01 00:00:00', '2026-06-30 23:59:59'])->count())->toBe(1)
        ->and(Paquete::query()->whereBetween('created_at', ['2026-08-01 00:00:00', '2026-08-31 23:59:59'])->count())->toBe(2)
        ->and(Paquete::query()->whereBetween('created_at', ['2026-10-01 00:00:00', '2026-10-31 23:59:59'])->count())->toBe(2);

    $this->seed(MariaPaquetesDemoSeeder::class);

    expect(Paquete::query()->where('residente_id', $residente->id)->count())->toBe(10);
});
