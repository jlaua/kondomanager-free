<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace Tests\Feature;

use App\Enums\Role as RoleEnum;
use App\Http\Controllers\Vouchers\VoucherPagoController;
use App\Models\Anagrafica;
use App\Models\Condominio;
use App\Models\Immobile;
use App\Models\User;
use App\Models\VoucherPago;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VouchersPagoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $residenteA;

    private User $residenteB;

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

        $this->condominio = Condominio::factory()->create(['nome' => 'Residencial Las Flores']);

        $this->immobileA = Immobile::create([
            'condominio_id' => $this->condominio->id,
            'nome' => 'Departamento 101',
            'descrizione' => 'Unidad A',
            'interno' => '101',
            'attivo' => true,
        ]);

        $this->immobileB = Immobile::create([
            'condominio_id' => $this->condominio->id,
            'nome' => 'Departamento 202',
            'descrizione' => 'Unidad B',
            'interno' => '202',
            'attivo' => true,
        ]);

        $this->residenteA = User::factory()->create(['email_verified_at' => now()]);
        $this->residenteA->assignRole(RoleEnum::UTENTE->value);
        $anagraficaA = Anagrafica::create([
            'user_id' => $this->residenteA->id,
            'nome' => 'Residente A',
            'indirizzo' => 'Av. Principal 101',
        ]);
        $anagraficaA->condomini()->attach($this->condominio->id);
        $anagraficaA->immobili()->attach($this->immobileA->id, [
            'tipologia' => 'proprietario',
            'quota' => 100,
            'attivo' => true,
        ]);

        $this->residenteB = User::factory()->create(['email_verified_at' => now()]);
        $this->residenteB->assignRole(RoleEnum::UTENTE->value);
        $anagraficaB = Anagrafica::create([
            'user_id' => $this->residenteB->id,
            'nome' => 'Residente B',
            'indirizzo' => 'Av. Principal 202',
        ]);
        $anagraficaB->condomini()->attach($this->condominio->id);
        $anagraficaB->immobili()->attach($this->immobileB->id, [
            'tipologia' => 'proprietario',
            'quota' => 100,
            'attivo' => true,
        ]);
    }

    public function test_resident_can_submit_voucher_with_private_file(): void
    {
        $disk = VoucherPagoController::diskName();
        Storage::fake($disk);

        $file = UploadedFile::fake()->create('voucher-bcp.pdf', 120, 'application/pdf');

        $response = $this->actingAs($this->residenteA)
            ->post('/portal/vouchers', [
                'immobile_id' => $this->immobileA->id,
                'periodo' => '2026-12',
                'banco' => 'BCP',
                'numero_operacion' => 'OP-998877',
                'fecha_pago' => '2026-12-15',
                'monto' => 350.50,
                'comentario_residente' => 'Pago cuota diciembre',
                'comprobante' => $file,
            ]);

        $response->assertRedirect();

        $voucher = VoucherPago::where('numero_operacion', 'OP-998877')->firstOrFail();
        $this->assertSame($this->condominio->id, $voucher->condominio_id);
        $this->assertSame($this->immobileA->id, $voucher->immobile_id);
        $this->assertSame($this->residenteA->id, $voucher->user_id);
        $this->assertSame('BCP', $voucher->banco);
        $this->assertSame(VoucherPago::ESTADO_PENDIENTE, $voucher->estado);
        $this->assertEquals(350.50, (float) $voucher->monto);
        $this->assertNotNull($voucher->comprobante_path);
        Storage::disk($disk)->assertExists($voucher->comprobante_path);

        // Owner and admin can download the private comprobante
        $this->actingAs($this->residenteA)
            ->get("/vouchers/{$voucher->id}/comprobante")
            ->assertOk();

        $this->actingAs($this->admin)
            ->get("/vouchers/{$voucher->id}/comprobante")
            ->assertOk();
    }

    public function test_admin_can_procesar_and_rechazar_vouchers(): void
    {
        $voucherA = VoucherPago::create([
            'condominio_id' => $this->condominio->id,
            'immobile_id' => $this->immobileA->id,
            'user_id' => $this->residenteA->id,
            'periodo' => '2026-12',
            'banco' => 'Yape',
            'numero_operacion' => 'YAPE-1001',
            'fecha_pago' => '2026-12-10',
            'monto' => 280.00,
            'estado' => VoucherPago::ESTADO_PENDIENTE,
        ]);

        $voucherB = VoucherPago::create([
            'condominio_id' => $this->condominio->id,
            'immobile_id' => $this->immobileB->id,
            'user_id' => $this->residenteB->id,
            'periodo' => '2026-12',
            'banco' => 'Plin',
            'numero_operacion' => 'PLIN-2002',
            'fecha_pago' => '2026-12-11',
            'monto' => 280.00,
            'estado' => VoucherPago::ESTADO_PENDIENTE,
        ]);

        $this->actingAs($this->admin)
            ->post("/admin/vouchers/{$voucherA->id}/procesar", [
                'comentario_admin' => 'Conciliado en cuenta BCP',
            ])
            ->assertRedirect();

        $voucherA->refresh();
        $this->assertSame(VoucherPago::ESTADO_PROCESADO, $voucherA->estado);
        $this->assertSame('Conciliado en cuenta BCP', $voucherA->comentario_admin);
        $this->assertSame($this->admin->id, $voucherA->revisado_por);
        $this->assertNotNull($voucherA->revisado_en);

        $this->actingAs($this->admin)
            ->post("/admin/vouchers/{$voucherB->id}/rechazar", [
                'comentario_admin' => 'Operación duplicada',
            ])
            ->assertRedirect();

        $voucherB->refresh();
        $this->assertSame(VoucherPago::ESTADO_RECHAZADO, $voucherB->estado);
        $this->assertSame('Operación duplicada', $voucherB->comentario_admin);
        $this->assertSame($this->admin->id, $voucherB->revisado_por);
        $this->assertNotNull($voucherB->revisado_en);
    }

    public function test_unit_isolation_prevents_cross_unit_submission_and_access(): void
    {
        $disk = VoucherPagoController::diskName();
        Storage::fake($disk);

        // Resident A cannot submit voucher for Resident B's unit
        $this->actingAs($this->residenteA)
            ->post('/portal/vouchers', [
                'immobile_id' => $this->immobileB->id,
                'periodo' => '2026-12',
                'banco' => 'BBVA',
                'numero_operacion' => 'OP-NOAUTH',
                'fecha_pago' => '2026-12-12',
                'monto' => 150.00,
            ])
            ->assertForbidden();

        // Resident B uploads a voucher with private file
        $path = Storage::disk($disk)->putFile('vouchers/test', UploadedFile::fake()->create('sec.pdf', 50, 'application/pdf'));
        $voucherB = VoucherPago::create([
            'condominio_id' => $this->condominio->id,
            'immobile_id' => $this->immobileB->id,
            'user_id' => $this->residenteB->id,
            'periodo' => '2026-12',
            'banco' => 'Interbank',
            'numero_operacion' => 'IBK-5555',
            'fecha_pago' => '2026-12-13',
            'monto' => 420.00,
            'comprobante_path' => $path,
            'estado' => VoucherPago::ESTADO_PENDIENTE,
        ]);

        // Resident A cannot view Resident B's comprobante file
        $this->actingAs($this->residenteA)
            ->get("/vouchers/{$voucherB->id}/comprobante")
            ->assertForbidden();

        // Resident A cannot access admin queue or process/reject
        $this->actingAs($this->residenteA)
            ->get('/admin/vouchers')
            ->assertForbidden();

        $this->actingAs($this->residenteA)
            ->post("/admin/vouchers/{$voucherB->id}/procesar")
            ->assertForbidden();

        $this->actingAs($this->residenteA)
            ->post("/admin/vouchers/{$voucherB->id}/rechazar")
            ->assertForbidden();
    }
}
