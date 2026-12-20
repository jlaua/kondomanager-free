<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace Tests\Feature;

use App\Enums\Role as RoleEnum;
use App\Models\Anagrafica;
use App\Models\Condominio;
use App\Models\Immobile;
use App\Models\LecturaMedidor;
use App\Models\Medidor;
use App\Models\User;
use App\Services\LecturaMedidorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MedidoresTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Condominio $condominio;

    private Immobile $immobileA;

    private Immobile $immobileB;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => RoleEnum::AMMINISTRATORE->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleEnum::UTENTE->value, 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'Accesso pannello amministratore', 'guard_name' => 'web']);

        $this->admin = User::factory()->create(['email_verified_at' => now()]);
        $this->admin->assignRole(RoleEnum::AMMINISTRATORE->value);
        $this->admin->givePermissionTo('Accesso pannello amministratore');

        $this->condominio = Condominio::factory()->create(['nome' => 'Edificio Los Pinos']);

        $this->immobileA = Immobile::create([
            'condominio_id' => $this->condominio->id,
            'nome' => 'Departamento 101',
            'descrizione' => 'Dpto primer piso',
            'interno' => '101',
            'attivo' => true,
        ]);

        $this->immobileB = Immobile::create([
            'condominio_id' => $this->condominio->id,
            'nome' => 'Departamento 202',
            'descrizione' => 'Dpto segundo piso',
            'interno' => '202',
            'attivo' => true,
        ]);
    }

    public function test_admin_can_crud_medidores(): void
    {
        $this->actingAs($this->admin);

        // Create
        $response = $this->post('/admin/medidores', [
            'condominio_id' => $this->condominio->id,
            'immobile_id' => $this->immobileA->id,
            'tipo' => Medidor::TIPO_AGUA,
            'codigo' => 'AG-101',
            'unidad_medida' => 'm3',
            'lectura_inicial' => 120.5,
            'activo' => true,
            'notas' => 'Ubicado en ducto principal',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('medidores', [
            'condominio_id' => $this->condominio->id,
            'immobile_id' => $this->immobileA->id,
            'tipo' => 'agua',
            'codigo' => 'AG-101',
            'unidad_medida' => 'm3',
        ]);

        $medidor = Medidor::where('codigo', 'AG-101')->firstOrFail();

        // Update
        $updateResponse = $this->put("/admin/medidores/{$medidor->id}", [
            'immobile_id' => $this->immobileA->id,
            'tipo' => Medidor::TIPO_AGUA,
            'codigo' => 'AG-101-REV',
            'unidad_medida' => 'm3',
            'lectura_inicial' => 125.0,
            'activo' => false,
            'notas' => 'Actualizado',
        ]);

        $updateResponse->assertRedirect();
        $this->assertDatabaseHas('medidores', [
            'id' => $medidor->id,
            'codigo' => 'AG-101-REV',
            'activo' => false,
        ]);

        // Delete (soft delete)
        $deleteResponse = $this->delete("/admin/medidores/{$medidor->id}");
        $deleteResponse->assertRedirect();
        $this->assertSoftDeleted('medidores', ['id' => $medidor->id]);
    }

    public function test_reading_calculates_consumption_and_stores_private_photo(): void
    {
        $service = app(LecturaMedidorService::class);
        Storage::fake($service->diskName());

        $medidor = Medidor::create([
            'condominio_id' => $this->condominio->id,
            'immobile_id' => $this->immobileA->id,
            'tipo' => Medidor::TIPO_AGUA,
            'codigo' => 'AG-101',
            'unidad_medida' => 'm3',
            'lectura_inicial' => 120.500,
            'activo' => true,
        ]);

        $this->actingAs($this->admin);

        $photo = UploadedFile::fake()->image('medidor_101.jpg', 640, 480);

        $response = $this->post("/admin/medidores/{$medidor->id}/lecturas", [
            'periodo' => '2026-04',
            'fecha_lectura' => '2026-04-30',
            'lectura_actual' => 134.200,
            'observaciones' => 'Lectura mensual normal',
            'foto' => $photo,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $lectura = LecturaMedidor::where('medidor_id', $medidor->id)->firstOrFail();
        $this->assertEquals(120.5, (float) $lectura->lectura_anterior);
        $this->assertEquals(134.2, (float) $lectura->lectura_actual);
        $this->assertEquals(13.7, (float) $lectura->consumo);
        $this->assertSame(LecturaMedidor::ESTADO_VALIDADA, $lectura->estado);
        $this->assertNotNull($lectura->foto_path);
        Storage::disk($service->diskName())->assertExists($lectura->foto_path);
    }

    public function test_decreasing_reading_is_rejected_without_replacement_flag_and_allowed_with_flag(): void
    {
        $medidor = Medidor::create([
            'condominio_id' => $this->condominio->id,
            'immobile_id' => $this->immobileA->id,
            'tipo' => Medidor::TIPO_AGUA,
            'codigo' => 'AG-101',
            'unidad_medida' => 'm3',
            'lectura_inicial' => 200.000,
            'activo' => true,
        ]);

        $this->actingAs($this->admin);

        // Decreasing reading without replacement flag must fail validation
        $rejected = $this->post("/admin/medidores/{$medidor->id}/lecturas", [
            'periodo' => '2026-04',
            'fecha_lectura' => '2026-04-30',
            'lectura_actual' => 150.000,
            'es_reemplazo_medidor' => false,
        ]);

        $rejected->assertSessionHasErrors('lectura_actual');
        $this->assertDatabaseCount('lecturas_medidores', 0);

        // With replacement flag it must succeed and record consumo = nueva lectura
        $accepted = $this->post("/admin/medidores/{$medidor->id}/lecturas", [
            'periodo' => '2026-04',
            'fecha_lectura' => '2026-04-30',
            'lectura_actual' => 12.500,
            'es_reemplazo_medidor' => true,
            'observaciones' => 'Cambio de medidor averiado',
        ]);

        $accepted->assertRedirect();
        $accepted->assertSessionHasNoErrors();

        $lectura = LecturaMedidor::where('medidor_id', $medidor->id)->firstOrFail();
        $this->assertTrue($lectura->es_reemplazo_medidor);
        $this->assertEquals(12.5, (float) $lectura->consumo);
    }

    public function test_bulk_registration_records_multiple_meters_in_one_batch(): void
    {
        $medidorA = Medidor::create([
            'condominio_id' => $this->condominio->id,
            'immobile_id' => $this->immobileA->id,
            'tipo' => Medidor::TIPO_AGUA,
            'codigo' => 'AG-101',
            'unidad_medida' => 'm3',
            'lectura_inicial' => 100.000,
            'activo' => true,
        ]);

        $medidorB = Medidor::create([
            'condominio_id' => $this->condominio->id,
            'immobile_id' => $this->immobileB->id,
            'tipo' => Medidor::TIPO_LUZ,
            'codigo' => 'LZ-202',
            'unidad_medida' => 'kWh',
            'lectura_inicial' => 500.000,
            'activo' => true,
        ]);

        $this->actingAs($this->admin);

        $response = $this->post('/admin/medidores/masivo', [
            'condominio_id' => $this->condominio->id,
            'periodo' => '2026-05',
            'fecha_lectura' => '2026-05-31',
            'lecturas' => [
                [
                    'medidor_id' => $medidorA->id,
                    'lectura_actual' => 115.250,
                    'es_reemplazo_medidor' => false,
                ],
                [
                    'medidor_id' => $medidorB->id,
                    'lectura_actual' => 620.000,
                    'es_reemplazo_medidor' => false,
                ],
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('lecturas_medidores', [
            'medidor_id' => $medidorA->id,
            'periodo' => '2026-05',
            'consumo' => 15.250,
        ]);
        $this->assertDatabaseHas('lecturas_medidores', [
            'medidor_id' => $medidorB->id,
            'periodo' => '2026-05',
            'consumo' => 120.000,
        ]);
    }

    public function test_csv_export_returns_readings_for_condominio_and_period(): void
    {
        $medidor = Medidor::create([
            'condominio_id' => $this->condominio->id,
            'immobile_id' => $this->immobileA->id,
            'tipo' => Medidor::TIPO_AGUA,
            'codigo' => 'AG-101',
            'unidad_medida' => 'm3',
            'lectura_inicial' => 50.000,
            'activo' => true,
        ]);

        app(LecturaMedidorService::class)->registrarLectura($medidor, [
            'periodo' => '2026-06',
            'fecha_lectura' => '2026-06-30',
            'lectura_actual' => 68.500,
        ], $this->admin);

        $this->actingAs($this->admin);

        $response = $this->get("/admin/medidores/exportar?condominio_id={$this->condominio->id}&periodo=2026-06");

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $content = $response->streamedContent();
        $this->assertStringContainsString('Codigo Medidor', $content);
        $this->assertStringContainsString('AG-101', $content);
        $this->assertStringContainsString('18.500', $content);
    }

    public function test_resident_only_sees_own_units_meters_and_cannot_report_for_other_units(): void
    {
        $residenteA = User::factory()->create(['email_verified_at' => now()]);
        $residenteA->assignRole(RoleEnum::UTENTE->value);

        $anagraficaA = Anagrafica::factory()->create([
            'user_id' => $residenteA->id,
            'nome' => 'Carlos Residente',
        ]);
        $anagraficaA->immobili()->attach($this->immobileA->id, [
            'tipologia' => 'proprietario',
            'quota' => 100,
            'attivo' => true,
        ]);

        $medidorPropio = Medidor::create([
            'condominio_id' => $this->condominio->id,
            'immobile_id' => $this->immobileA->id,
            'tipo' => Medidor::TIPO_AGUA,
            'codigo' => 'AG-PROPIO-101',
            'unidad_medida' => 'm3',
            'lectura_inicial' => 10.000,
            'activo' => true,
        ]);

        $medidorAjeno = Medidor::create([
            'condominio_id' => $this->condominio->id,
            'immobile_id' => $this->immobileB->id,
            'tipo' => Medidor::TIPO_AGUA,
            'codigo' => 'AG-AJENO-202',
            'unidad_medida' => 'm3',
            'lectura_inicial' => 20.000,
            'activo' => true,
        ]);

        $this->actingAs($residenteA);

        // Portal index shows only own meter
        $portalResponse = $this->get('/user/medidores');
        $portalResponse->assertOk();
        $portalResponse->assertInertia(fn ($page) => $page
            ->component('medidores/PortalMedidores')
            ->has('medidores', 1)
            ->where('medidores.0.codigo', 'AG-PROPIO-101')
        );

        // Resident can self-report for own meter (saved as pendiente)
        $ownReport = $this->post("/user/medidores/{$medidorPropio->id}/reportar", [
            'periodo' => '2026-07',
            'fecha_lectura' => '2026-07-30',
            'lectura_actual' => 19.500,
        ]);
        $ownReport->assertRedirect();
        $this->assertDatabaseHas('lecturas_medidores', [
            'medidor_id' => $medidorPropio->id,
            'estado' => LecturaMedidor::ESTADO_PENDIENTE,
            'consumo' => 9.500,
        ]);

        // Resident cannot report for another unit's meter
        $otherReport = $this->post("/user/medidores/{$medidorAjeno->id}/reportar", [
            'periodo' => '2026-07',
            'fecha_lectura' => '2026-07-30',
            'lectura_actual' => 25.000,
        ]);
        $otherReport->assertForbidden();
    }
}
