<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('keeps admin users in read-only mode for configuration data', function () {
    $user = User::factory()->create([
        'name' => 'Carlos Mendoza',
        'rol' => 'admin',
    ]);

    $this->actingAs($user)
        ->get(route('configuracion'))
        ->assertOk()
        ->assertSeeText('Configuración')
        ->assertSeeText('Perfil del Personal')
        ->assertDontSeeText('Actualizar Perfil')
        ->assertDontSeeText('Cambiar contraseña');

    $this->actingAs($user)
        ->post(route('configuracion.perfil'), [
            'nombre' => 'Carlos Mendoza Jr.',
            'turno' => 'Mañana (6:00 AM - 2:00 PM)',
        ])
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('configuracion.password'), [
            'password_actual' => 'wrong-password',
            'password_nueva' => 'NuevaPassword2026',
            'password_nueva_confirmation' => 'NuevaPassword2026',
        ])
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('configuracion.mensaje'), [
            'plantilla' => '¡Hola! Tienes un paquete esperando en portería.',
            'activar_wpp' => '1',
        ])
        ->assertForbidden();
});
