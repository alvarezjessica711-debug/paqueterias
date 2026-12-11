<?php

use App\Models\Casa;
use App\Models\Paquete;
use App\Models\Residente;
use App\Models\User;
use App\Notifications\NuevoPaqueteNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

test('registering a package notifies only the user assigned to its resident', function () {
    Notification::fake();

    $vigilante = User::factory()->create(['rol' => 'vigilante']);
    $residente = Residente::factory()->create(['nombre' => 'María Fernanda López']);
    $otroResidente = Residente::factory()->create();
    $casa = Casa::factory()->create(['codigo' => 'C10']);
    $residente->casas()->attach($casa);
    $usuarioResidente = User::factory()->create(['rol' => 'residente', 'residente_id' => $residente->id]);
    $otroUsuario = User::factory()->create(['rol' => 'residente', 'residente_id' => $otroResidente->id]);

    $this->actingAs($vigilante)
        ->post(route('paquetes.store'), [
            'casa_id' => $casa->id,
            'residente_id' => $residente->id,
            'empresa' => 'Servientrega',
            'destinatario' => $residente->nombre,
            'detalles' => 'Caja frágil',
        ])
        ->assertRedirect(route('confirmacion'))
        ->assertSessionHas('notificacion_enviada', true);

    $paquete = Paquete::query()->sole();

    expect($paquete->estado)->toBe('Pendiente')
        ->and($paquete->destinatario)->toBe($residente->nombre)
        ->and($paquete->residente_id)->toBe($residente->id);

    Notification::assertSentTo(
        $usuarioResidente,
        NuevoPaqueteNotification::class,
        function (NuevoPaqueteNotification $notification) use ($usuarioResidente, $residente): bool {
            $mail = $notification->toMail($usuarioResidente);

            return $mail->subject === 'Nuevo paquete recibido - Valle de San Remo'
                && in_array('Empresa: Servientrega', $mail->introLines, true)
                && in_array('Destinatario: '.$residente->nombre, $mail->introLines, true)
                && in_array('Casa: C10', $mail->introLines, true)
                && in_array('Estado: Pendiente', $mail->introLines, true)
                && in_array('Observación: Caja frágil', $mail->introLines, true);
        },
    );

    Notification::assertNotSentTo($otroUsuario, NuevoPaqueteNotification::class);
});

test('a package is still registered when its resident has no user account', function () {
    Notification::fake();

    $vigilante = User::factory()->create(['rol' => 'vigilante']);
    $residente = Residente::factory()->create();
    $casa = Casa::factory()->create();
    $residente->casas()->attach($casa);

    $this->actingAs($vigilante)
        ->post(route('paquetes.store'), [
            'casa_id' => $casa->id,
            'destinatario' => $residente->nombre,
            'empresa' => 'Coordinadora',
        ])
        ->assertRedirect(route('confirmacion'))
        ->assertSessionHas('notificacion_enviada', false);

    $this->assertDatabaseHas('paquetes', [
        'residente_id' => $residente->id,
        'casa_id' => $casa->id,
        'destinatario' => $residente->nombre,
        'direccion' => $casa->codigo,
        'estado' => 'Pendiente',
    ]);

    Notification::assertNothingSent();
});
