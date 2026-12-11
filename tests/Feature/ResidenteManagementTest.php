<?php

use App\Models\Casa;
use App\Models\Residente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the residents page shows residents stored in the database', function () {
    $user = User::factory()->create(['rol' => 'admin']);
    $residente = Residente::factory()->create([
        'nombre' => 'Laura Gomez',
    ]);

    $this->actingAs($user)
        ->get(route('residentes'))
        ->assertOk()
        ->assertSeeText('Laura Gomez')
        ->assertSeeText('Sin casa asociada');
});

test('an admin can read the resident directory but cannot create or modify residents', function () {
    $admin = User::factory()->create(['rol' => 'admin']);
    $residente = Residente::factory()->create(['nombre' => 'Daniela Rojas']);
    $casas = Casa::factory()->count(2)->create();

    $this->actingAs($admin)
        ->get(route('residentes'))
        ->assertOk()
        ->assertSeeText('Daniela Rojas');

    $this->actingAs($admin)
        ->post(route('residentes.store'), [
            'nombre' => 'Otro residente',
            'telefono' => '312 555 6677',
            'correo' => 'daniela@example.test',
            'casas' => $casas->pluck('id')->all(),
        ])
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('residentes.edit', $residente))
        ->assertForbidden();

    $this->actingAs($admin)
        ->patch(route('residentes.update', $residente), [
            'nombre' => 'Residente actualizado',
            'casas' => $casas->pluck('id')->all(),
        ])
        ->assertForbidden();

    $this->actingAs($admin)
        ->patch(route('residentes.toggle', $residente))
        ->assertForbidden();
});

test('a superadmin can register a resident and must select at least one house', function () {
    $superadmin = User::factory()->create(['rol' => 'superadmin']);
    $casas = Casa::factory()->count(2)->create();

    $this->actingAs($superadmin)
        ->post(route('residentes.store'), [
            'nombre' => 'Daniela Rojas',
            'telefono' => '312 555 6677',
            'correo' => 'daniela@example.test',
            'casas' => $casas->pluck('id')->all(),
        ])
        ->assertRedirect(route('residentes'))
        ->assertSessionHas('success', 'Residente registrado correctamente.');

    $this->assertDatabaseHas('residentes', [
        'nombre' => 'Daniela Rojas',
        'telefono' => '312 555 6677',
        'correo' => 'daniela@example.test',
    ]);

    $residente = Residente::query()->where('correo', 'daniela@example.test')->firstOrFail();

    expect($residente->casas()->pluck('casas.id')->all())
        ->toEqualCanonicalizing($casas->pluck('id')->all());

    $this->actingAs($superadmin)
        ->from(route('residentes'))
        ->post(route('residentes.store'), [
            'nombre' => 'Andres Ramirez',
            'telefono' => '300 111 2233',
            'correo' => 'andres@example.test',
            'casas' => [],
        ])
        ->assertRedirect(route('residentes'))
        ->assertSessionHasErrors('casas');
});
