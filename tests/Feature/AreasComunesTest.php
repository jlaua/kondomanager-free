<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

use App\Enums\Role;
use App\Models\Anagrafica;
use App\Models\AreaComun;
use App\Models\BloqueoAreaComun;
use App\Models\Condominio;
use App\Models\Immobile;
use App\Models\ReservaAreaComun;
use App\Models\User;
use App\Services\ReservaAreaComunService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->admin = User::factory()->create(['email_verified_at' => now()]);
    $this->admin->assignRole(Role::AMMINISTRATORE->value);

    $this->condominio = Condominio::factory()->create(['nome' => 'Edificio Los Pinos']);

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
        'indirizzo' => 'Av. Principal 101',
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
        'indirizzo' => 'Av. Principal 202',
    ]);
    $anagraficaB->condomini()->attach($this->condominio->id);
    $anagraficaB->immobili()->attach($this->unidadB->id, [
        'tipologia' => 'proprietario',
        'quota' => 100,
        'attivo' => true,
    ]);
});

test('el administrador puede crear, actualizar y eliminar un área común y gestionar bloqueos', function () {
    $this->actingAs($this->admin)
        ->post('/areas-comunes', [
            'condominio_id' => $this->condominio->id,
            'nombre' => 'Zona de Parrillas',
            'descripcion' => 'Azotea piso 10',
            'aforo_maximo' => 15,
            'hora_apertura' => '10:00',
            'hora_cierre' => '22:00',
            'duracion_maxima_minutos' => 240,
            'anticipacion_maxima_dias' => 30,
            'max_reservas_activas_unidad' => 2,
            'tarifa' => 50.00,
            'requiere_aprobacion' => true,
            'reglamento' => 'Dejar limpio el espacio.',
            'activa' => true,
        ])
        ->assertRedirect();

    $area = AreaComun::where('nombre', 'Zona de Parrillas')->firstOrFail();
    expect((float) $area->tarifa)->toBe(50.0);
    expect($area->requiere_aprobacion)->toBeTrue();

    $this->actingAs($this->admin)
        ->put("/areas-comunes/{$area->id}", [
            'condominio_id' => $this->condominio->id,
            'nombre' => 'Zona de Parrillas Norte',
            'descripcion' => 'Actualizada',
            'aforo_maximo' => 20,
            'hora_apertura' => '09:00',
            'hora_cierre' => '23:00',
            'duracion_maxima_minutos' => 300,
            'anticipacion_maxima_dias' => 45,
            'max_reservas_activas_unidad' => 3,
            'tarifa' => 60.00,
            'requiere_aprobacion' => false,
            'reglamento' => 'Reglamento actualizado.',
            'activa' => true,
        ])
        ->assertRedirect();

    $area->refresh();
    expect($area->nombre)->toBe('Zona de Parrillas Norte');
    expect($area->requiere_aprobacion)->toBeFalse();

    $inicio = now()->addDays(5)->setTime(8, 0)->format('Y-m-d H:i:s');
    $fin = now()->addDays(5)->setTime(14, 0)->format('Y-m-d H:i:s');

    $this->actingAs($this->admin)
        ->post("/areas-comunes/{$area->id}/bloqueos", [
            'fecha_inicio' => $inicio,
            'fecha_fin' => $fin,
            'motivo' => 'Fumigación programada',
        ])
        ->assertRedirect();

    $bloqueo = BloqueoAreaComun::where('area_comun_id', $area->id)->firstOrFail();
    expect($bloqueo->motivo)->toBe('Fumigación programada');

    $this->actingAs($this->admin)
        ->delete("/bloqueos-areas-comunes/{$bloqueo->id}")
        ->assertRedirect();

    expect(BloqueoAreaComun::find($bloqueo->id))->toBeNull();

    $this->actingAs($this->admin)
        ->delete("/areas-comunes/{$area->id}")
        ->assertRedirect();

    expect(AreaComun::find($area->id))->toBeNull();
    expect(AreaComun::withTrashed()->find($area->id))->not->toBeNull();
});

test('un residente no puede administrar el catálogo de áreas comunes', function () {
    $this->actingAs($this->residenteA)
        ->post('/areas-comunes', [
            'condominio_id' => $this->condominio->id,
            'nombre' => 'Intento no autorizado',
            'hora_apertura' => '08:00',
            'hora_cierre' => '20:00',
            'duracion_maxima_minutos' => 120,
            'anticipacion_maxima_dias' => 15,
            'max_reservas_activas_unidad' => 1,
            'tarifa' => 0,
            'requiere_aprobacion' => true,
            'activa' => true,
        ])
        ->assertForbidden();
});

test('aprobación automática vs manual según configuración del área', function () {
    $service = app(ReservaAreaComunService::class);
    $fecha = now()->addDays(3)->format('Y-m-d');

    $areaAuto = AreaComun::create([
        'condominio_id' => $this->condominio->id,
        'nombre' => 'Sala Coworking',
        'hora_apertura' => '08:00:00',
        'hora_cierre' => '22:00:00',
        'duracion_maxima_minutos' => 240,
        'anticipacion_maxima_dias' => 30,
        'max_reservas_activas_unidad' => 2,
        'tarifa' => 0,
        'requiere_aprobacion' => false,
        'activa' => true,
    ]);

    $areaManual = AreaComun::create([
        'condominio_id' => $this->condominio->id,
        'nombre' => 'SUM',
        'hora_apertura' => '08:00:00',
        'hora_cierre' => '22:00:00',
        'duracion_maxima_minutos' => 240,
        'anticipacion_maxima_dias' => 30,
        'max_reservas_activas_unidad' => 2,
        'tarifa' => 100,
        'requiere_aprobacion' => true,
        'activa' => true,
    ]);

    $reservaAuto = $service->crearReserva([
        'area_comun_id' => $areaAuto->id,
        'immobile_id' => $this->unidadA->id,
        'fecha' => $fecha,
        'hora_inicio' => '10:00',
        'hora_fin' => '12:00',
    ], $this->residenteA, false);

    $reservaManual = $service->crearReserva([
        'area_comun_id' => $areaManual->id,
        'immobile_id' => $this->unidadA->id,
        'fecha' => $fecha,
        'hora_inicio' => '14:00',
        'hora_fin' => '16:00',
    ], $this->residenteA, false);

    expect($reservaAuto->estado)->toBe(ReservaAreaComun::ESTADO_APROBADA);
    expect($reservaManual->estado)->toBe(ReservaAreaComun::ESTADO_PENDIENTE);
    expect((float) $reservaManual->monto_tarifa)->toBe(100.0);
});

test('rechaza solapamiento estricto de horarios pero permite franjas adyacentes', function () {
    $service = app(ReservaAreaComunService::class);
    $fecha = now()->addDays(4)->format('Y-m-d');

    $area = AreaComun::create([
        'condominio_id' => $this->condominio->id,
        'nombre' => 'Zona de Parrillas',
        'hora_apertura' => '10:00:00',
        'hora_cierre' => '22:00:00',
        'duracion_maxima_minutos' => 240,
        'anticipacion_maxima_dias' => 30,
        'max_reservas_activas_unidad' => 3,
        'tarifa' => 50,
        'requiere_aprobacion' => false,
        'activa' => true,
    ]);

    $service->crearReserva([
        'area_comun_id' => $area->id,
        'immobile_id' => $this->unidadA->id,
        'fecha' => $fecha,
        'hora_inicio' => '14:00',
        'hora_fin' => '18:00',
    ], $this->residenteA, false);

    // Intento solapado 17:00 - 20:00 debe fallar
    expect(fn () => $service->crearReserva([
        'area_comun_id' => $area->id,
        'immobile_id' => $this->unidadB->id,
        'fecha' => $fecha,
        'hora_inicio' => '17:00',
        'hora_fin' => '20:00',
    ], $this->residenteB, false))->toThrow(ValidationException::class);

    // Franja adyacente 18:00 - 21:00 debe permitirse
    $adyacente = $service->crearReserva([
        'area_comun_id' => $area->id,
        'immobile_id' => $this->unidadB->id,
        'fecha' => $fecha,
        'hora_inicio' => '18:00',
        'hora_fin' => '21:00',
    ], $this->residenteB, false);

    expect($adyacente->estado)->toBe(ReservaAreaComun::ESTADO_APROBADA);
});

test('rechaza reservas que coincidan con un bloqueo por mantenimiento', function () {
    $service = app(ReservaAreaComunService::class);
    $fechaCarbon = now()->addDays(6);
    $fecha = $fechaCarbon->format('Y-m-d');

    $area = AreaComun::create([
        'condominio_id' => $this->condominio->id,
        'nombre' => 'Piscina',
        'hora_apertura' => '08:00:00',
        'hora_cierre' => '20:00:00',
        'duracion_maxima_minutos' => 180,
        'anticipacion_maxima_dias' => 30,
        'max_reservas_activas_unidad' => 2,
        'tarifa' => 0,
        'requiere_aprobacion' => false,
        'activa' => true,
    ]);

    BloqueoAreaComun::create([
        'area_comun_id' => $area->id,
        'fecha_inicio' => $fechaCarbon->copy()->setTime(9, 0),
        'fecha_fin' => $fechaCarbon->copy()->setTime(13, 0),
        'motivo' => 'Mantenimiento de bomba',
        'creado_por' => $this->admin->id,
    ]);

    expect(fn () => $service->crearReserva([
        'area_comun_id' => $area->id,
        'immobile_id' => $this->unidadA->id,
        'fecha' => $fecha,
        'hora_inicio' => '11:00',
        'hora_fin' => '12:30',
    ], $this->residenteA, false))->toThrow(ValidationException::class);
});

test('transiciones de aprobar, rechazar y cancelar funcionan correctamente', function () {
    $service = app(ReservaAreaComunService::class);
    $fecha = now()->addDays(5)->format('Y-m-d');

    $area = AreaComun::create([
        'condominio_id' => $this->condominio->id,
        'nombre' => 'Terraza',
        'hora_apertura' => '08:00:00',
        'hora_cierre' => '22:00:00',
        'duracion_maxima_minutos' => 240,
        'anticipacion_maxima_dias' => 30,
        'max_reservas_activas_unidad' => 3,
        'tarifa' => 30,
        'requiere_aprobacion' => true,
        'activa' => true,
    ]);

    $r1 = $service->crearReserva([
        'area_comun_id' => $area->id,
        'immobile_id' => $this->unidadA->id,
        'fecha' => $fecha,
        'hora_inicio' => '10:00',
        'hora_fin' => '12:00',
    ], $this->residenteA, false);

    $r2 = $service->crearReserva([
        'area_comun_id' => $area->id,
        'immobile_id' => $this->unidadB->id,
        'fecha' => $fecha,
        'hora_inicio' => '14:00',
        'hora_fin' => '16:00',
    ], $this->residenteB, false);

    // Aprobar r1
    $this->actingAs($this->admin)
        ->post("/reservas-areas-comunes/{$r1->id}/aprobar", ['motivo_resolucion' => 'Aprobada sin observaciones'])
        ->assertRedirect();

    $r1->refresh();
    expect($r1->estado)->toBe(ReservaAreaComun::ESTADO_APROBADA);
    expect($r1->resuelto_por)->toBe($this->admin->id);

    // Rechazar r2
    $this->actingAs($this->admin)
        ->post("/reservas-areas-comunes/{$r2->id}/rechazar", ['motivo_resolucion' => 'Evento del edificio'])
        ->assertRedirect();

    $r2->refresh();
    expect($r2->estado)->toBe(ReservaAreaComun::ESTADO_RECHAZADA);

    // No se puede aprobar una ya rechazada
    expect(fn () => $service->aprobar($r2, $this->admin))->toThrow(ValidationException::class);

    // Cancelar r1
    $this->actingAs($this->admin)
        ->post("/reservas-areas-comunes/{$r1->id}/cancelar", ['motivo_resolucion' => 'Cancelada por administración'])
        ->assertRedirect();

    $r1->refresh();
    expect($r1->estado)->toBe(ReservaAreaComun::ESTADO_CANCELADA);
});

test('el residente solo puede reservar y cancelar para sus propias unidades', function () {
    $fecha = now()->addDays(4)->format('Y-m-d');

    $area = AreaComun::create([
        'condominio_id' => $this->condominio->id,
        'nombre' => 'Gimnasio Privado',
        'hora_apertura' => '07:00:00',
        'hora_cierre' => '21:00:00',
        'duracion_maxima_minutos' => 120,
        'anticipacion_maxima_dias' => 30,
        'max_reservas_activas_unidad' => 2,
        'tarifa' => 0,
        'requiere_aprobacion' => false,
        'activa' => true,
    ]);

    // Residente A intenta reservar con unidad de Residente B -> 403
    $this->actingAs($this->residenteA)
        ->post('/portal/reservas', [
            'area_comun_id' => $area->id,
            'immobile_id' => $this->unidadB->id,
            'fecha' => $fecha,
            'hora_inicio' => '09:00',
            'hora_fin' => '10:00',
            'acepto_reglamento' => true,
        ])
        ->assertForbidden();

    // Residente A reserva con su propia unidad -> OK
    $this->actingAs($this->residenteA)
        ->post('/portal/reservas', [
            'area_comun_id' => $area->id,
            'immobile_id' => $this->unidadA->id,
            'fecha' => $fecha,
            'hora_inicio' => '09:00',
            'hora_fin' => '10:00',
            'acepto_reglamento' => true,
        ])
        ->assertRedirect();

    $reservaA = ReservaAreaComun::where('immobile_id', $this->unidadA->id)->firstOrFail();
    expect($reservaA->estado)->toBe(ReservaAreaComun::ESTADO_APROBADA);

    // Residente B intenta cancelar la reserva de Residente A -> 403
    $this->actingAs($this->residenteB)
        ->post("/portal/reservas/{$reservaA->id}/cancelar")
        ->assertForbidden();

    // Residente A cancela su propia reserva futura -> OK
    $this->actingAs($this->residenteA)
        ->post("/portal/reservas/{$reservaA->id}/cancelar")
        ->assertRedirect();

    $reservaA->refresh();
    expect($reservaA->estado)->toBe(ReservaAreaComun::ESTADO_CANCELADA);
});
