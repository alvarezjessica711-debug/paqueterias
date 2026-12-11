<?php

use App\Models\Casa;
use App\Models\Paquete;
use App\Models\PaqueteAuditoria;
use App\Models\Residente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

function paqueteParaAuditoria(): Paquete
{
    $residente = Residente::factory()->create();
    $casa = Casa::factory()->create();
    $residente->casas()->attach($casa);

    return Paquete::query()->create([
        'residente_id' => $residente->id,
        'casa_id' => $casa->id,
        'empresa' => 'Servientrega',
        'destinatario' => 'Laura',
        'direccion' => 'A1',
        'estado' => 'Pendiente',
    ]);
}

test('history keeps delivery links for vigilantes and edit links only for superadmins', function () {
    $package = paqueteParaAuditoria();
    $vigilante = User::factory()->create(['rol' => 'vigilante']);
    $vigilanteView = $this->actingAs($vigilante)->get(route('historial'))
        ->assertOk()
        ->assertSee('class="historial-tabla-scroll"', false)
        ->assertSee('class="acciones-historial"', false)
        ->assertSee(route('entrega', $package), false)
        ->assertDontSee(route('paquetes.edit', $package), false)
        ->assertSee(route('paquetes.auditoria', $package), false);

    $admin = User::factory()->create(['rol' => 'admin']);
    $this->actingAs($admin)->get(route('historial'))
        ->assertOk()
        ->assertSee(route('paquetes.auditoria', $package), false)
        ->assertDontSee(route('entrega', $package), false)
        ->assertDontSee(route('paquetes.edit', $package), false);

    $superadmin = User::factory()->create(['rol' => 'superadmin']);
    $this->actingAs($superadmin)->get(route('historial'))
        ->assertOk()
        ->assertSee(route('paquetes.edit', $package), false)
        ->assertDontSee(route('entrega', $package), false);
});

test('administrator reads package and audit history but cannot change or deliver packages', function () {
    $admin = User::factory()->create(['rol' => 'admin']);
    $package = paqueteParaAuditoria();
    PaqueteAuditoria::query()->create([
        'paquete_id' => $package->id,
        'user_id' => $admin->id,
        'accion' => 'modificado',
        'campo' => 'destinatario',
        'valor_anterior' => 'Laura',
        'valor_nuevo' => 'Laura Torres',
        'created_at' => now(),
    ]);

    $this->actingAs($admin)->get(route('historial'))->assertOk()->assertSee('Auditoría de modificaciones y entregas')->assertSee('Laura Torres');
    $this->actingAs($admin)->get(route('paquetes.auditoria', $package))->assertOk()->assertSee('Laura Torres');
    $this->actingAs($admin)->get(route('paquetes.edit', $package))->assertForbidden();
    $this->actingAs($admin)->patch(route('paquetes.update', $package), ['destinatario' => 'Modificado'])->assertForbidden();
    $this->actingAs($admin)->post(route('entrega.confirmar', $package), [])->assertForbidden();
});

test('only superadmin can use the web package edit and update routes', function () {
    $package = paqueteParaAuditoria();

    foreach (['vigilante', 'admin', 'residente'] as $role) {
        $user = User::factory()->create(['rol' => $role]);
        $this->actingAs($user)->get(route('paquetes.edit', $package))->assertForbidden();
        $this->actingAs($user)->patch(route('paquetes.update', $package), ['destinatario' => 'FORBIDDEN'])->assertForbidden();
    }

    expect($package->fresh()->destinatario)->toBe('Laura');
});

test('superadmin correction records each changed field and audit records cannot be edited or deleted', function () {
    $superadmin = User::factory()->create(['rol' => 'superadmin', 'name' => 'Superadmin Auditor']);
    $package = paqueteParaAuditoria();
    $modificationTime = Carbon::parse('2026-11-14 17:00:00');

    $this->actingAs($superadmin)->get(route('paquetes.edit', $package))->assertOk();
    $this->travelTo($modificationTime);
    $this->actingAs($superadmin)->patch(route('paquetes.update', $package), [
        'empresa' => 'Coordinadora',
        'destinatario' => 'Maria',
        'direccion' => 'B2',
        'detalles' => 'Caja pequeña',
    ])->assertRedirect(route('historial'));

    $this->assertDatabaseHas('paquete_auditorias', ['paquete_id' => $package->id, 'user_id' => $superadmin->id, 'campo' => 'empresa', 'valor_anterior' => 'Servientrega', 'valor_nuevo' => 'Coordinadora']);
    $this->assertDatabaseHas('paquete_auditorias', ['paquete_id' => $package->id, 'user_id' => $superadmin->id, 'campo' => 'destinatario', 'valor_anterior' => 'Laura', 'valor_nuevo' => 'Maria']);
    $audits = $package->auditorias()->whereIn('campo', ['empresa', 'destinatario'])->get();
    expect($audits)->toHaveCount(2);
    expect($audits->every(fn (PaqueteAuditoria $entry): bool => $entry->created_at->equalTo($modificationTime)))->toBeTrue();
    $audit = $package->auditorias()->where('campo', 'empresa')->firstOrFail();
    expect($audit->usuario->is($superadmin))->toBeTrue()
        ->and($audit->valor_anterior)->toBe('Servientrega')
        ->and($audit->valor_nuevo)->toBe('Coordinadora');
    $this->actingAs($superadmin)->get(route('paquetes.auditoria', $package))
        ->assertOk()
        ->assertSee('Superadmin Auditor')
        ->assertSee('Servientrega')
        ->assertSee('Coordinadora');
    expect(fn () => $audit->update(['valor_nuevo' => 'manipulado']))->toThrow(\LogicException::class);
    expect(fn () => $audit->delete())->toThrow(\LogicException::class);
});

test('no delete route exists and direct package deletion requests are rejected for each existing role', function () {
    $package = paqueteParaAuditoria();

    foreach (['admin', 'vigilante', 'residente', 'superadmin'] as $role) {
        $user = User::factory()->create(['rol' => $role, 'residente_id' => $role === 'residente' ? $package->residente_id : null]);
        $this->actingAs($user)->deleteJson('/api/paquetes/'.$package->id)->assertMethodNotAllowed();
    }

    expect($package->fresh())->not->toBeNull();
});
