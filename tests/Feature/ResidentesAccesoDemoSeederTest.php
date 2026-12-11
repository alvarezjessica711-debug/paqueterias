<?php

use App\Models\Casa;
use App\Models\Paquete;
use App\Models\Residente;
use App\Models\User;
use Database\Seeders\ResidentesAccesoDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('demo resident seeder creates one linked login per active resident without changing existing users', function () {
    $residenteConCuenta = Residente::factory()->create(['nombre' => 'Residente con cuenta']);
    $cuentaExistente = User::factory()->create([
        'name' => 'Cuenta existente',
        'rol' => 'residente',
        'residente_id' => $residenteConCuenta->id,
        'email' => 'existente@demo.test',
    ]);
    $admin = User::factory()->create(['rol' => 'admin', 'residente_id' => null]);
    $residenteSinCuenta = Residente::factory()->create(['nombre' => 'Residente sin cuenta']);

    $this->seed(ResidentesAccesoDemoSeeder::class);
    $this->seed(ResidentesAccesoDemoSeeder::class);

    $cuentaDemo = User::query()->where('residente_id', $residenteSinCuenta->id)->sole();
    expect($cuentaDemo->rol)->toBe('residente')
        ->and($cuentaDemo->name)->toBe($residenteSinCuenta->nombre)
        ->and(Hash::check(ResidentesAccesoDemoSeeder::PASSWORD_DEMO, $cuentaDemo->password))->toBeTrue()
        ->and(User::query()->where('residente_id', $residenteConCuenta->id)->sole()->is($cuentaExistente))->toBeTrue()
        ->and(User::query()->findOrFail($admin->id)->rol)->toBe('admin')
        ->and(User::query()->where('residente_id', $residenteSinCuenta->id)->count())->toBe(1);
});

test('demo resident can log in and only sees their own package details and states', function () {
    $residente = Residente::factory()->create(['nombre' => 'Valentina Juliana Ríos Cárdenas']);
    $otroResidente = Residente::factory()->create(['nombre' => 'Laura Sofía Méndez Restrepo']);
    $casa = Casa::factory()->create(['codigo' => 'T-A1']);
    $otraCasa = Casa::factory()->create(['codigo' => 'T-A2']);
    $residente->casas()->attach($casa);
    $otroResidente->casas()->attach($otraCasa);

    Paquete::query()->create([
        'residente_id' => $residente->id,
        'casa_id' => $casa->id,
        'empresa' => 'Coordinadora',
        'destinatario' => $residente->nombre,
        'detalles' => 'Sobre de documentos de prueba',
        'estado' => 'Pendiente',
    ]);
    Paquete::query()->create([
        'residente_id' => $otroResidente->id,
        'casa_id' => $otraCasa->id,
        'empresa' => 'Servientrega',
        'destinatario' => $otroResidente->nombre,
        'detalles' => 'Paquete ajeno de prueba',
        'estado' => 'Entregado',
    ]);

    $this->seed(ResidentesAccesoDemoSeeder::class);
    $usuario = User::query()->where('residente_id', $residente->id)->firstOrFail();

    $this->post(route('login.store'), [
        'email' => $usuario->email,
        'password' => ResidentesAccesoDemoSeeder::PASSWORD_DEMO,
    ])->assertRedirect(route('dashboard-residente'));

    $this->get(route('mis-paquetes'))
        ->assertOk()
        ->assertSeeText('Sobre de documentos de prueba')
        ->assertSeeText('Pendiente')
        ->assertDontSeeText('Paquete ajeno de prueba');
});
