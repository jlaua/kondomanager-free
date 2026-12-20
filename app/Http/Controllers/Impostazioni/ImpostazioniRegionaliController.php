<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Http\Controllers\Impostazioni;

use App\Http\Controllers\Controller;
use App\Services\RegistroModifiche\AccessoAlRegistro;
use App\Settings\RegionalTaxSettings;
use App\Traits\HandleFlashMessages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Administración de la configuración regional y tributaria del sistema.
 * Solo accesible para usuarios con rol administrador.
 */
class ImpostazioniRegionaliController extends Controller
{
    use HandleFlashMessages;

    public function edit(Request $request, RegionalTaxSettings $settings): Response
    {
        Gate::allowIf(
            $request->user() !== null && AccessoAlRegistro::eAmministratore($request->user()),
            __('errors.403_message')
        );

        return Inertia::render('impostazioni/impostazioniRegionali', [
            'impostazioni' => $settings->toPublicArray(),
            'perfiles' => RegionalTaxSettings::perfilesPredefinidos(),
        ]);
    }

    public function update(Request $request, RegionalTaxSettings $settings): RedirectResponse
    {
        Gate::allowIf(
            $request->user() !== null && AccessoAlRegistro::eAmministratore($request->user()),
            __('errors.403_message')
        );

        $validated = $request->validate([
            'pais_codigo' => ['required', 'string', 'min:2', 'max:5'],
            'pais_nombre' => ['required', 'string', 'max:80'],
            'moneda_codigo' => ['required', 'string', 'size:3'],
            'moneda_simbolo' => ['required', 'string', 'max:10'],
            'formato_locale' => ['required', 'string', 'max:15', 'regex:/^[a-z]{2}(-[A-Z]{2})?$/'],
            'etiqueta_id_fiscal' => ['required', 'string', 'max:40'],
            'longitud_id_fiscal' => ['required', 'integer', 'min:4', 'max:32'],
            'etiqueta_doc_identidad' => ['required', 'string', 'max:40'],
            'nombre_impuesto' => ['required', 'string', 'max:30'],
            'tasa_impuesto_defecto' => ['required', 'numeric', 'min:0', 'max:100'],
            'mostrar_f24' => ['required', 'boolean'],
            'mostrar_pec' => ['required', 'boolean'],
            'mostrar_ateco' => ['required', 'boolean'],
        ], [
            'pais_codigo.required' => 'El código de país es obligatorio.',
            'pais_codigo.min' => 'El código de país debe tener al menos 2 caracteres.',
            'pais_codigo.max' => 'El código de país no puede superar 5 caracteres.',
            'pais_nombre.required' => 'El nombre del país es obligatorio.',
            'moneda_codigo.required' => 'El código ISO de la moneda es obligatorio.',
            'moneda_codigo.size' => 'El código de moneda debe tener exactamente 3 letras (ej. PEN, EUR, USD).',
            'moneda_simbolo.required' => 'El símbolo de la moneda es obligatorio.',
            'formato_locale.required' => 'El formato regional es obligatorio.',
            'formato_locale.regex' => 'El formato regional debe seguir el estándar BCP 47 (ej. es-PE, it-IT, es-ES).',
            'etiqueta_id_fiscal.required' => 'La etiqueta de identificación fiscal es obligatoria.',
            'longitud_id_fiscal.required' => 'La longitud de la identificación fiscal es obligatoria.',
            'longitud_id_fiscal.integer' => 'La longitud de la identificación fiscal debe ser un número entero.',
            'longitud_id_fiscal.min' => 'La longitud mínima de la identificación fiscal es 4 caracteres.',
            'longitud_id_fiscal.max' => 'La longitud máxima de la identificación fiscal es 32 caracteres.',
            'etiqueta_doc_identidad.required' => 'La etiqueta del documento de identidad es obligatoria.',
            'nombre_impuesto.required' => 'El nombre del impuesto principal es obligatorio.',
            'tasa_impuesto_defecto.required' => 'La tasa de impuesto por defecto es obligatoria.',
            'tasa_impuesto_defecto.numeric' => 'La tasa de impuesto debe ser un valor numérico.',
            'tasa_impuesto_defecto.min' => 'La tasa de impuesto no puede ser negativa.',
            'tasa_impuesto_defecto.max' => 'La tasa de impuesto no puede superar el 100%.',
        ]);

        $settings->pais_codigo = strtoupper(trim((string) $validated['pais_codigo']));
        $settings->pais_nombre = trim((string) $validated['pais_nombre']);
        $settings->moneda_codigo = strtoupper(trim((string) $validated['moneda_codigo']));
        $settings->moneda_simbolo = trim((string) $validated['moneda_simbolo']);
        $settings->formato_locale = trim((string) $validated['formato_locale']);
        $settings->etiqueta_id_fiscal = trim((string) $validated['etiqueta_id_fiscal']);
        $settings->longitud_id_fiscal = (int) $validated['longitud_id_fiscal'];
        $settings->etiqueta_doc_identidad = trim((string) $validated['etiqueta_doc_identidad']);
        $settings->nombre_impuesto = trim((string) $validated['nombre_impuesto']);
        $settings->tasa_impuesto_defecto = round((float) $validated['tasa_impuesto_defecto'], 2);
        $settings->mostrar_f24 = (bool) $validated['mostrar_f24'];
        $settings->mostrar_pec = (bool) $validated['mostrar_pec'];
        $settings->mostrar_ateco = (bool) $validated['mostrar_ateco'];

        $settings->save();

        return back()->with($this->flashSuccess('Configuración regional y tributaria guardada correctamente.'));
    }
}
