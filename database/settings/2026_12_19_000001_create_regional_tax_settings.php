<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Configuración regional y tributaria administrable (`regional_tax`).
 *
 * Valores por defecto orientados a Perú (PEN, S/, es-PE, RUC, DNI / CE, IGV 18%)
 * con módulos fiscales italianos (F24, PEC, ATECO) desactivados.
 * Idempotente: si una clave ya existe, se conserva su valor actual.
 */
return new class extends SettingsMigration
{
    /**
     * @var array<string, string|int|float|bool>
     */
    private const DEFAULTS = [
        'pais_codigo' => 'PE',
        'pais_nombre' => 'Perú',
        'moneda_codigo' => 'PEN',
        'moneda_simbolo' => 'S/',
        'formato_locale' => 'es-PE',
        'etiqueta_id_fiscal' => 'RUC',
        'longitud_id_fiscal' => 11,
        'etiqueta_doc_identidad' => 'DNI / CE',
        'nombre_impuesto' => 'IGV',
        'tasa_impuesto_defecto' => 18.0,
        'mostrar_f24' => false,
        'mostrar_pec' => false,
        'mostrar_ateco' => false,
    ];

    public function up(): void
    {
        foreach (self::DEFAULTS as $key => $value) {
            $property = 'regional_tax.' . $key;
            if (! $this->migrator->exists($property)) {
                $this->migrator->add($property, $value);
            }
        }
    }

    public function down(): void
    {
        foreach (array_reverse(array_keys(self::DEFAULTS)) as $key) {
            $this->migrator->deleteIfExists('regional_tax.' . $key);
        }
    }
};
