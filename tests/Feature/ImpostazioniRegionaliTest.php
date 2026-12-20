<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

use App\Enums\Role as RoleEnum;
use App\Models\User;
use App\Settings\RegionalTaxSettings;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->withoutVite();
});

function regionalTaxUserWithRole(string $roleName): User
{
    $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole($role);

    return $user;
}

it('expone los valores por defecto configurados para Perú', function () {
    $settings = app(RegionalTaxSettings::class);

    expect($settings->pais_codigo)->toBe('PE')
        ->and($settings->pais_nombre)->toBe('Perú')
        ->and($settings->moneda_codigo)->toBe('PEN')
        ->and($settings->moneda_simbolo)->toBe('S/')
        ->and($settings->formato_locale)->toBe('es-PE')
        ->and($settings->etiqueta_id_fiscal)->toBe('RUC')
        ->and($settings->longitud_id_fiscal)->toBe(11)
        ->and($settings->etiqueta_doc_identidad)->toBe('DNI / CE')
        ->and($settings->nombre_impuesto)->toBe('IGV')
        ->and($settings->tasa_impuesto_defecto)->toBe(18.0)
        ->and($settings->mostrar_f24)->toBeFalse()
        ->and($settings->mostrar_pec)->toBeFalse()
        ->and($settings->mostrar_ateco)->toBeFalse();
});

it('permite al administrador consultar y actualizar la configuración regional y tributaria', function () {
    $admin = regionalTaxUserWithRole(RoleEnum::AMMINISTRATORE->value);

    $this->actingAs($admin)
        ->get(route('impostazioni.regionale'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('impostazioni/impostazioniRegionali', false)
            ->where('impostazioni.pais_codigo', 'PE')
            ->where('impostazioni.moneda_codigo', 'PEN')
            ->where('impostazioni.nombre_impuesto', 'IGV')
            ->has('perfiles.PE')
            ->has('perfiles.IT')
            ->has('perfiles.ES')
            ->has('perfiles.CO')
            ->has('perfiles.MX')
            ->has('perfiles.CL')
            ->has('perfiles.INT')
        );

    $payload = [
        'pais_codigo' => 'it',
        'pais_nombre' => 'Italia',
        'moneda_codigo' => 'eur',
        'moneda_simbolo' => '€',
        'formato_locale' => 'it-IT',
        'etiqueta_id_fiscal' => 'Partita IVA',
        'longitud_id_fiscal' => 11,
        'etiqueta_doc_identidad' => 'Codice Fiscale',
        'nombre_impuesto' => 'IVA',
        'tasa_impuesto_defecto' => 22,
        'mostrar_f24' => true,
        'mostrar_pec' => true,
        'mostrar_ateco' => true,
    ];

    $this->actingAs($admin)
        ->put(route('impostazioni.regionale.update'), $payload)
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    app()->forgetInstance(RegionalTaxSettings::class);
    $updated = app(RegionalTaxSettings::class);

    expect($updated->pais_codigo)->toBe('IT')
        ->and($updated->pais_nombre)->toBe('Italia')
        ->and($updated->moneda_codigo)->toBe('EUR')
        ->and($updated->moneda_simbolo)->toBe('€')
        ->and($updated->formato_locale)->toBe('it-IT')
        ->and($updated->etiqueta_id_fiscal)->toBe('Partita IVA')
        ->and($updated->longitud_id_fiscal)->toBe(11)
        ->and($updated->etiqueta_doc_identidad)->toBe('Codice Fiscale')
        ->and($updated->nombre_impuesto)->toBe('IVA')
        ->and($updated->tasa_impuesto_defecto)->toBe(22.0)
        ->and($updated->mostrar_f24)->toBeTrue()
        ->and($updated->mostrar_pec)->toBeTrue()
        ->and($updated->mostrar_ateco)->toBeTrue();
});

it('valida estrictamente los campos al guardar la configuración regional', function () {
    $admin = regionalTaxUserWithRole(RoleEnum::AMMINISTRATORE->value);

    $this->actingAs($admin)
        ->put(route('impostazioni.regionale.update'), [
            'pais_codigo' => 'P',
            'pais_nombre' => '',
            'moneda_codigo' => 'SOLES',
            'moneda_simbolo' => '',
            'formato_locale' => 'formato-invalido',
            'etiqueta_id_fiscal' => '',
            'longitud_id_fiscal' => 2,
            'etiqueta_doc_identidad' => '',
            'nombre_impuesto' => '',
            'tasa_impuesto_defecto' => 150,
            'mostrar_f24' => 'no-bool',
            'mostrar_pec' => false,
            'mostrar_ateco' => false,
        ])
        ->assertSessionHasErrors([
            'pais_codigo',
            'pais_nombre',
            'moneda_codigo',
            'moneda_simbolo',
            'formato_locale',
            'etiqueta_id_fiscal',
            'longitud_id_fiscal',
            'etiqueta_doc_identidad',
            'nombre_impuesto',
            'tasa_impuesto_defecto',
            'mostrar_f24',
        ]);
});

it('impide el acceso con 403 a usuarios que no son administradores', function (string $rol) {
    $user = regionalTaxUserWithRole($rol);

    $this->actingAs($user)
        ->get(route('impostazioni.regionale'))
        ->assertForbidden();

    $this->actingAs($user)
        ->put(route('impostazioni.regionale.update'), RegionalTaxSettings::defaults())
        ->assertForbidden();
})->with([
    RoleEnum::COLLABORATORE->value,
    RoleEnum::UTENTE->value,
    RoleEnum::FORNITORE->value,
]);
