<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Settings;

/**
 * Configuración regional y tributaria administrable para toda la administración.
 *
 * Permite adaptar país, moneda, formato regional, etiquetas de identificación fiscal y personal,
 * impuesto principal y visibilidad de módulos fiscales específicos de Italia (F24, PEC, ATECO)
 * sin tocar código. Por defecto parte configurado para Perú (PEN, S/, RUC, DNI / CE, IGV 18%).
 */
class RegionalTaxSettings extends ImpostazioniDelRegistro
{
    public string $pais_codigo = 'PE';

    public string $pais_nombre = 'Perú';

    public string $moneda_codigo = 'PEN';

    public string $moneda_simbolo = 'S/';

    public string $formato_locale = 'es-PE';

    public string $etiqueta_id_fiscal = 'RUC';

    public int $longitud_id_fiscal = 11;

    public string $etiqueta_doc_identidad = 'DNI / CE';

    public string $nombre_impuesto = 'IGV';

    public float $tasa_impuesto_defecto = 18.0;

    public bool $mostrar_f24 = false;

    public bool $mostrar_pec = false;

    public bool $mostrar_ateco = false;

    public static function group(): string
    {
        return 'regional_tax';
    }

    /**
     * Valores por defecto (Perú) para fallback seguro cuando la tabla aún no fue migrada.
     *
     * @return array<string, string|int|float|bool>
     */
    public static function defaults(): array
    {
        return [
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
    }

    /**
     * Representación serializable para Inertia y vistas.
     *
     * @return array<string, string|int|float|bool>
     */
    public function toPublicArray(): array
    {
        return [
            'pais_codigo' => $this->pais_codigo,
            'pais_nombre' => $this->pais_nombre,
            'moneda_codigo' => $this->moneda_codigo,
            'moneda_simbolo' => $this->moneda_simbolo,
            'formato_locale' => $this->formato_locale,
            'etiqueta_id_fiscal' => $this->etiqueta_id_fiscal,
            'longitud_id_fiscal' => $this->longitud_id_fiscal,
            'etiqueta_doc_identidad' => $this->etiqueta_doc_identidad,
            'nombre_impuesto' => $this->nombre_impuesto,
            'tasa_impuesto_defecto' => $this->tasa_impuesto_defecto,
            'mostrar_f24' => $this->mostrar_f24,
            'mostrar_pec' => $this->mostrar_pec,
            'mostrar_ateco' => $this->mostrar_ateco,
        ];
    }

    /**
     * Perfiles regionales predefinidos de un clic para la interfaz administrable.
     *
     * @return array<string, array<string, string|int|float|bool>>
     */
    public static function perfilesPredefinidos(): array
    {
        return [
            'PE' => [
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
            ],
            'IT' => [
                'pais_codigo' => 'IT',
                'pais_nombre' => 'Italia',
                'moneda_codigo' => 'EUR',
                'moneda_simbolo' => '€',
                'formato_locale' => 'it-IT',
                'etiqueta_id_fiscal' => 'Partita IVA',
                'longitud_id_fiscal' => 11,
                'etiqueta_doc_identidad' => 'Codice Fiscale',
                'nombre_impuesto' => 'IVA',
                'tasa_impuesto_defecto' => 22.0,
                'mostrar_f24' => true,
                'mostrar_pec' => true,
                'mostrar_ateco' => true,
            ],
            'ES' => [
                'pais_codigo' => 'ES',
                'pais_nombre' => 'España',
                'moneda_codigo' => 'EUR',
                'moneda_simbolo' => '€',
                'formato_locale' => 'es-ES',
                'etiqueta_id_fiscal' => 'NIF / CIF',
                'longitud_id_fiscal' => 9,
                'etiqueta_doc_identidad' => 'DNI / NIE',
                'nombre_impuesto' => 'IVA',
                'tasa_impuesto_defecto' => 21.0,
                'mostrar_f24' => false,
                'mostrar_pec' => false,
                'mostrar_ateco' => false,
            ],
            'CO' => [
                'pais_codigo' => 'CO',
                'pais_nombre' => 'Colombia',
                'moneda_codigo' => 'COP',
                'moneda_simbolo' => '$',
                'formato_locale' => 'es-CO',
                'etiqueta_id_fiscal' => 'NIT',
                'longitud_id_fiscal' => 10,
                'etiqueta_doc_identidad' => 'Cédula de Ciudadanía',
                'nombre_impuesto' => 'IVA',
                'tasa_impuesto_defecto' => 19.0,
                'mostrar_f24' => false,
                'mostrar_pec' => false,
                'mostrar_ateco' => false,
            ],
            'MX' => [
                'pais_codigo' => 'MX',
                'pais_nombre' => 'México',
                'moneda_codigo' => 'MXN',
                'moneda_simbolo' => '$',
                'formato_locale' => 'es-MX',
                'etiqueta_id_fiscal' => 'RFC',
                'longitud_id_fiscal' => 13,
                'etiqueta_doc_identidad' => 'CURP / INE',
                'nombre_impuesto' => 'IVA',
                'tasa_impuesto_defecto' => 16.0,
                'mostrar_f24' => false,
                'mostrar_pec' => false,
                'mostrar_ateco' => false,
            ],
            'CL' => [
                'pais_codigo' => 'CL',
                'pais_nombre' => 'Chile',
                'moneda_codigo' => 'CLP',
                'moneda_simbolo' => '$',
                'formato_locale' => 'es-CL',
                'etiqueta_id_fiscal' => 'RUT',
                'longitud_id_fiscal' => 9,
                'etiqueta_doc_identidad' => 'RUN / RUT',
                'nombre_impuesto' => 'IVA',
                'tasa_impuesto_defecto' => 19.0,
                'mostrar_f24' => false,
                'mostrar_pec' => false,
                'mostrar_ateco' => false,
            ],
            'INT' => [
                'pais_codigo' => 'INT',
                'pais_nombre' => 'Genérico',
                'moneda_codigo' => 'USD',
                'moneda_simbolo' => '$',
                'formato_locale' => 'es-ES',
                'etiqueta_id_fiscal' => 'ID Fiscal',
                'longitud_id_fiscal' => 15,
                'etiqueta_doc_identidad' => 'Documento de Identidad',
                'nombre_impuesto' => 'Impuesto',
                'tasa_impuesto_defecto' => 0.0,
                'mostrar_f24' => false,
                'mostrar_pec' => false,
                'mostrar_ateco' => false,
            ],
        ];
    }
}
