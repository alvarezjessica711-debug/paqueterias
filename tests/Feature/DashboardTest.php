<?php

use App\Models\Casa;
use App\Models\Paquete;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the dashboard displays recently registered packages', function () {
    $user = User::factory()->create();
    $casa = Casa::factory()->create(['codigo' => 'A20']);

    Paquete::query()->create([
        'casa_id' => $casa->id,
        'empresa' => 'Servientrega',
        'detalles' => 'Caja mediana',
        'estado' => 'Pendiente',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeText('A20')
        ->assertSeeText('Servientrega')
        ->assertSeeText('Pendiente')
        ->assertDontSeeText('María Fernanda López');
});

test('the superadmin dashboard greets the authenticated account and points to public assets on the current host', function () {
    $superadmin = User::factory()->create(['rol' => 'superadmin', 'name' => 'Camila Propietaria']);

    $this->actingAs($superadmin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeText('¡Hola, Camila Propietaria!')
        ->assertSee('href="/estilos.css"', false)
        ->assertSee('src="/Imagenes/logo.png"', false)
        ->assertDontSeeText('¡Hola, Superadministrador!');
});

test('the dashboard shows a readable label for the authenticated user role', function (string $role, string $label) {
    $user = User::factory()->create(['rol' => $role, 'name' => 'Nombre Verificado']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeText('¡Hola, Nombre Verificado!')
        ->assertSeeText($label);
})->with([
    'vigilante' => ['vigilante', 'Vigilante'],
    'administrador' => ['admin', 'Administrador'],
    'superadministrador' => ['superadmin', 'Superadministrador'],
]);

test('the demo vigilante accounts keep unique identities and the real vigilante keeps her own name', function () {
    $this->seed('Database\\Seeders\\DemoUserSeeder');

    $vigilantes = User::query()->where('rol', 'vigilante')->orderBy('email')->get();

    expect($vigilantes->pluck('email')->all())->toContain('vigilante@valledesanremo.test', 'test@example.com', 'vigilante.prueba@example.test');
    expect($vigilantes->firstWhere('email', 'vigilante@valledesanremo.test')->name)->toBe('Evelin Arias');
    expect($vigilantes->firstWhere('email', 'test@example.com')->name)->toBe('Carlos Andrés Ramírez');
    expect($vigilantes->firstWhere('email', 'vigilante.prueba@example.test')->name)->toBe('Andrés Felipe Torres');
    expect($vigilantes->pluck('name')->unique()->count())->toBe(3);
});

test('the authenticated admin and vigilante keep distinct identities in the dashboard', function () {
    $admin = User::factory()->create(['rol' => 'admin', 'name' => 'Juan Piedradita', 'email' => 'juan.piedradita@valledesanremo.test']);
    $vigilante = User::factory()->create(['rol' => 'vigilante', 'name' => 'Evelin Arias', 'email' => 'vigilante@valledesanremo.test']);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeText('¡Hola, Juan Piedradita!')
        ->assertSeeText('Administrador')
        ->assertDontSeeText('Evelin Arias');

    $this->actingAs($vigilante)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeText('¡Hola, Evelin Arias!')
        ->assertSeeText('Vigilante')
        ->assertDontSeeText('Juan Piedradita');
});
