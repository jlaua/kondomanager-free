<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

use App\Enums\Role;
use App\Models\Anagrafica;
use App\Models\Condominio;
use App\Models\Immobile;
use App\Models\InvitacionVisita;
use App\Models\PaqueteConserjeria;
use App\Models\User;
use App\Models\VehiculoResidente;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->admin = User::factory()->create(['email_verified_at' => now()]);
    $this->admin->assignRole(Role::AMMINISTRATORE->value);

    $this->condominio = Condominio::factory()->create(['nome' => 'Residencial Miraflores']);

    $this->unidadA = Immobile::create([
        'condominio_id' => $this->condominio->id,
        'nome' => 'Departamento 101',
        'descrizione' => 'Unidad A',
        'interno' => '101',
    ]);

    $this->unidadB = Immobile::create([
        'condominio_id' => $this->condominio->id,
        'nome' => 'Departamento 202',
        'descrizione' => 'Unidad B',
        'interno' => '202',
    ]);

    $this->residenteA = User::factory()->create(['email_verified_at' => now()]);
    $this->residenteA->assignRole(Role::UTENTE->value);
    $anagraficaA = Anagrafica::create([
        'user_id' => $this->residenteA->id,
        'nome' => 'Residente A',
        'indirizzo' => 'Av. Larco 101',
    ]);
    $anagraficaA->condomini()->attach($this->condominio->id);
    $anagraficaA->immobili()->attach($this->unidadA->id, [
        'tipologia' => 'proprietario',
        'quota' => 100,
        'attivo' => true,
    ]);

    $this->residenteB = User::factory()->create(['email_verified_at' => now()]);
    $this->residenteB->assignRole(Role::UTENTE->value);
    $anagraficaB = Anagrafica::create([
        'user_id' => $this->residenteB->id,
        'nome' => 'Residente B',
        'indirizzo' => 'Av. Larco 202',
    ]);
    $anagraficaB->condomini()->attach($this->condominio->id);
    $anagraficaB->immobili()->attach($this->unidadB->id, [
        'tipologia' => 'proprietario',
        'quota' => 100,
        'attivo' => true,
    ]);
});

test('el residente puede crear una invitación con acompañantes y portería puede buscarla y marcar ingreso', function () {
    $inicio = now()->addHour()->format('Y-m-d H:i:s');
    $fin = now()->addHours(5)->format('Y-m-d H:i:s');

    $this->actingAs($this->residenteA)
        ->post('/portal/invitaciones', [
            'immobile_id' => $this->unidadA->id,
            'nombre_visitante' => 'Carlos Mendoza',
            'tipo_documento' => 'DNI',
            'numero_documento' => '45678901',
            'empresa' => 'Técnico Fibra',
            'fecha_inicio' => $inicio,
            'fecha_fin' => $fin,
            'motivo' => 'Trabajo',
            'requiere_estacionamiento' => true,
            'placa_vehiculo' => 'abc-123',
            'acompanantes' => [
                ['nombre' => 'Luis Pérez', 'documento' => '70112233'],
                ['nombre' => 'Ana Torres', 'documento' => '70445566'],
            ],
            'observacion' => 'Trae escalera y herramientas',
        ])
        ->assertRedirect();

    $invitacion = InvitacionVisita::where('numero_documento', '45678901')->firstOrFail();
    expect($invitacion->codigo_acceso)->toStartWith('VIS-');
    expect($invitacion->placa_vehiculo)->toBe('ABC-123');
    expect($invitacion->requiere_estacionamiento)->toBeTrue();
    expect($invitacion->acompanantes)->toHaveCount(2);
    expect($invitacion->estado)->toBe(InvitacionVisita::ESTADO_ACTIVA);

    // Portería busca por código, DNI y placa
    $this->actingAs($this->admin)
        ->get('/accesos/invitaciones?search='.$invitacion->codigo_acceso)
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('accesos/InvitacionesIndex')
            ->has('invitaciones', 1)
            ->where('invitaciones.0.codigo_acceso', $invitacion->codigo_acceso)
        );

    $this->actingAs($this->admin)
        ->get('/accesos/invitaciones?search=ABC-123')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('invitaciones', 1));

    // Portería marca ingreso
    $this->actingAs($this->admin)
        ->post("/accesos/invitaciones/{$invitacion->id}/asistencia")
        ->assertRedirect();

    $invitacion->refresh();
    expect($invitacion->estado)->toBe(InvitacionVisita::ESTADO_USADA);
    expect($invitacion->asistio_en)->not->toBeNull();
    expect($invitacion->registrado_por)->toBe($this->admin->id);
});

test('conserjería puede registrar la llegada de un paquete, marcarlo como entregado y eliminarlo', function () {
    $this->actingAs($this->admin)
        ->post('/conserjeria/paquetes', [
            'immobile_id' => $this->unidadA->id,
            'descripcion' => 'Caja Amazon Prime',
            'remitente' => 'Amazon',
            'recibido_por' => 'Conserje Pedro',
            'observaciones' => 'Dejar en estante A2',
        ])
        ->assertRedirect();

    $paquete = PaqueteConserjeria::where('descripcion', 'Caja Amazon Prime')->firstOrFail();
    expect($paquete->estado)->toBe(PaqueteConserjeria::ESTADO_EN_CONSERJERIA);
    expect($paquete->condominio_id)->toBe($this->condominio->id);

    $this->actingAs($this->admin)
        ->post("/conserjeria/paquetes/{$paquete->id}/entregar", [
            'recogido_por' => 'Residente A',
            'observaciones' => 'Entregado conforme',
        ])
        ->assertRedirect();

    $paquete->refresh();
    expect($paquete->estado)->toBe(PaqueteConserjeria::ESTADO_ENTREGADO);
    expect($paquete->recogido_por)->toBe('Residente A');
    expect($paquete->hora_entrega)->not->toBeNull();

    $this->actingAs($this->admin)
        ->delete("/conserjeria/paquetes/{$paquete->id}")
        ->assertRedirect();

    expect(PaqueteConserjeria::find($paquete->id))->toBeNull();
});

test('el residente visualiza su código QR determinístico y gestiona el CRUD de sus vehículos', function () {
    $this->actingAs($this->residenteA)
        ->get('/portal/mi-qr')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('accesos/PerfilQr')
            ->where('codigo_residente', 'KM-RES-'.$this->residenteA->id)
        );

    // Crear vehículo
    $this->actingAs($this->residenteA)
        ->post('/portal/vehiculos', [
            'immobile_id' => $this->unidadA->id,
            'placa' => 'xyz-789',
            'marca' => 'Toyota',
            'modelo' => 'Corolla',
            'color' => 'Plata',
            'tipo' => 'auto',
            'activo' => true,
        ])
        ->assertRedirect();

    $vehiculo = VehiculoResidente::where('placa', 'XYZ-789')->firstOrFail();
    expect($vehiculo->user_id)->toBe($this->residenteA->id);

    // Actualizar vehículo
    $this->actingAs($this->residenteA)
        ->put("/portal/vehiculos/{$vehiculo->id}", [
            'immobile_id' => $this->unidadA->id,
            'placa' => 'xyz-789',
            'marca' => 'Toyota',
            'modelo' => 'Corolla Cross',
            'color' => 'Negro',
            'tipo' => 'camioneta',
            'activo' => false,
        ])
        ->assertRedirect();

    $vehiculo->refresh();
    expect($vehiculo->tipo)->toBe('camioneta');
    expect($vehiculo->activo)->toBeFalse();

    // Eliminar vehículo
    $this->actingAs($this->residenteA)
        ->delete("/portal/vehiculos/{$vehiculo->id}")
        ->assertRedirect();

    expect(VehiculoResidente::find($vehiculo->id))->toBeNull();
});

test('aislamiento de residentes: no pueden operar sobre unidades, invitaciones, vehículos o paquetes ajenos ni acceder a rutas de administración', function () {
    // No puede acceder a administración de accesos ni conserjería
    $this->actingAs($this->residenteA)->get('/accesos/invitaciones')->assertForbidden();
    $this->actingAs($this->residenteA)->get('/conserjeria/paquetes')->assertForbidden();

    // No puede crear invitación ni vehículo en la unidad B
    $this->actingAs($this->residenteA)
        ->post('/portal/invitaciones', [
            'immobile_id' => $this->unidadB->id,
            'nombre_visitante' => 'Intruso',
            'tipo_documento' => 'DNI',
            'numero_documento' => '99999999',
            'fecha_inicio' => now()->addHour()->format('Y-m-d H:i:s'),
            'fecha_fin' => now()->addHours(2)->format('Y-m-d H:i:s'),
            'motivo' => 'Visita',
        ])
        ->assertForbidden();

    $this->actingAs($this->residenteA)
        ->post('/portal/vehiculos', [
            'immobile_id' => $this->unidadB->id,
            'placa' => 'BAD-001',
            'tipo' => 'auto',
        ])
        ->assertForbidden();

    // Crear registros pertenecientes al residente B
    $invitacionB = InvitacionVisita::create([
        'condominio_id' => $this->condominio->id,
        'immobile_id' => $this->unidadB->id,
        'user_id' => $this->residenteB->id,
        'codigo_acceso' => InvitacionVisita::generarCodigoAcceso(),
        'nombre_visitante' => 'Invitado B',
        'tipo_documento' => 'DNI',
        'numero_documento' => '11223344',
        'fecha_inicio' => now()->addHour(),
        'fecha_fin' => now()->addHours(3),
        'motivo' => 'Visita',
        'estado' => InvitacionVisita::ESTADO_ACTIVA,
    ]);

    $vehiculoB = VehiculoResidente::create([
        'condominio_id' => $this->condominio->id,
        'immobile_id' => $this->unidadB->id,
        'user_id' => $this->residenteB->id,
        'placa' => 'BBB-222',
        'tipo' => 'auto',
        'activo' => true,
    ]);

    PaqueteConserjeria::create([
        'condominio_id' => $this->condominio->id,
        'immobile_id' => $this->unidadB->id,
        'descripcion' => 'Paquete privado unidad B',
        'recibido_por' => 'Conserje',
        'hora_llegada' => now(),
        'estado' => PaqueteConserjeria::ESTADO_EN_CONSERJERIA,
        'registrado_por' => $this->admin->id,
    ]);

    // Residente A no puede cancelar invitación B ni modificar/eliminar vehículo B
    $this->actingAs($this->residenteA)
        ->post("/portal/invitaciones/{$invitacionB->id}/cancelar")
        ->assertForbidden();

    $this->actingAs($this->residenteA)
        ->put("/portal/vehiculos/{$vehiculoB->id}", [
            'immobile_id' => $this->unidadA->id,
            'placa' => 'HACK-01',
            'tipo' => 'auto',
        ])
        ->assertForbidden();

    $this->actingAs($this->residenteA)
        ->delete("/portal/vehiculos/{$vehiculoB->id}")
        ->assertForbidden();

    // Residente A no ve los paquetes ni invitaciones de la unidad B
    $this->actingAs($this->residenteA)
        ->get('/portal/paquetes')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('conserjeria/PortalPaquetes')
            ->has('paquetes', 0)
        );

    $this->actingAs($this->residenteA)
        ->get('/portal/invitaciones')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('accesos/PortalInvitaciones')
            ->has('invitaciones', 0)
        );
});
