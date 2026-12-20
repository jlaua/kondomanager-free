<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Http\Controllers\Medidores;

use App\Http\Controllers\Controller;
use App\Models\LecturaMedidor;
use App\Models\Medidor;
use App\Services\LecturaMedidorService;
use App\Traits\HandleFlashMessages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PortalMedidoresController extends Controller
{
    use HandleFlashMessages;

    public function __construct(
        private LecturaMedidorService $service
    ) {}

    /**
     * Vista del portal de residentes: muestra únicamente los medidores y lecturas
     * de las unidades inmobiliarias vinculadas a la Anagrafica del usuario autenticado.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $anagrafica = $user?->anagrafica;

        if (! $anagrafica) {
            return Inertia::render('medidores/PortalMedidores', [
                'medidores' => [],
                'periodoActual' => now()->format('Y-m'),
                'fechaActual' => now()->format('Y-m-d'),
                'sinAnagrafica' => true,
            ]);
        }

        $immobiliIds = $anagrafica->immobili()
            ->pluck('immobili.id')
            ->unique()
            ->values();

        if ($immobiliIds->isEmpty()) {
            return Inertia::render('medidores/PortalMedidores', [
                'medidores' => [],
                'periodoActual' => now()->format('Y-m'),
                'fechaActual' => now()->format('Y-m-d'),
                'sinAnagrafica' => false,
            ]);
        }

        $medidores = Medidor::query()
            ->whereIn('immobile_id', $immobiliIds)
            ->with([
                'condominio:id,nome',
                'immobile:id,condominio_id,nome,interno,codice_immobile',
                'ultimaLecturaValidada',
                'lecturas' => fn ($q) => $q->orderByDesc('fecha_lectura')->orderByDesc('id'),
            ])
            ->orderBy('condominio_id')
            ->orderBy('immobile_id')
            ->orderBy('tipo')
            ->get()
            ->map(function (Medidor $m): array {
                $ultima = $m->ultimaLecturaValidada;

                return [
                    'id' => $m->id,
                    'condominio_nome' => $m->condominio?->nome,
                    'immobile_id' => $m->immobile_id,
                    'immobile_label' => $m->immobile?->etichetta_estesa ?? ('Unidad #' . $m->immobile_id),
                    'tipo' => $m->tipo,
                    'codigo' => $m->codigo,
                    'unidad_medida' => $m->unidad_medida,
                    'lectura_inicial' => (float) $m->lectura_inicial,
                    'ultima_lectura' => $ultima ? (float) $ultima->lectura_actual : (float) $m->lectura_inicial,
                    'activo' => (bool) $m->activo,
                    'lecturas' => $m->lecturas->map(fn (LecturaMedidor $l): array => [
                        'id' => $l->id,
                        'periodo' => $l->periodo,
                        'fecha_lectura' => $l->fecha_lectura?->format('Y-m-d'),
                        'lectura_anterior' => (float) $l->lectura_anterior,
                        'lectura_actual' => (float) $l->lectura_actual,
                        'consumo' => (float) $l->consumo,
                        'precio_unitario' => (float) ($l->precio_unitario ?? LecturaMedidor::DEFAULT_PRECIO_UNITARIO),
                        'monto_calculado' => (float) ($l->monto_calculado ?? round((float) $l->consumo * (float) ($l->precio_unitario ?? LecturaMedidor::DEFAULT_PRECIO_UNITARIO), 2)),
                        'es_reemplazo_medidor' => (bool) $l->es_reemplazo_medidor,
                        'estado' => $l->estado,
                        'has_foto' => filled($l->foto_path),
                        'foto_url' => filled($l->foto_path) ? url("/medidores/lecturas/{$l->id}/foto") : null,
                        'observaciones' => $l->observaciones,
                    ])->values(),
                ];
            })
            ->values();

        return Inertia::render('medidores/PortalMedidores', [
            'medidores' => $medidores,
            'periodoActual' => now()->format('Y-m'),
            'fechaActual' => now()->format('Y-m-d'),
            'sinAnagrafica' => false,
        ]);
    }

    /**
     * Permite al residente autorreportar una lectura en estado `pendiente`
     * únicamente para medidores de sus propias unidades.
     */
    public function reportarLectura(Request $request, Medidor $medidor): RedirectResponse
    {
        $user = $request->user();
        $anagrafica = $user?->anagrafica;

        $perteneceAlResidente = $anagrafica !== null
            && $anagrafica->immobili()->where('immobili.id', $medidor->immobile_id)->exists();

        if (! $perteneceAlResidente) {
            abort(403, 'No tiene permisos para reportar lecturas en este medidor.');
        }

        if (! $medidor->activo) {
            return redirect()->back()->with($this->flashError('Este medidor se encuentra inactivo y no admite nuevas lecturas.'));
        }

        $validated = $request->validate([
            'periodo' => ['required', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'fecha_lectura' => ['required', 'date'],
            'lectura_actual' => ['required', 'numeric', 'min:0'],
            'observaciones' => ['nullable', 'string', 'max:500'],
            'foto' => ['nullable', 'image', 'max:5120'],
        ], [
            'periodo.regex' => 'El periodo debe tener el formato AAAA-MM (ejemplo: 2026-04).',
            'fecha_lectura.required' => 'Debe indicar la fecha de lectura.',
            'lectura_actual.required' => 'Debe ingresar la lectura actual del medidor.',
            'lectura_actual.min' => 'La lectura actual no puede ser negativa.',
            'foto.image' => 'La evidencia debe ser una imagen válida (JPG, PNG o WebP).',
            'foto.max' => 'La imagen no puede superar los 5 MB.',
        ]);

        $this->service->registrarLectura(
            $medidor,
            [
                'periodo' => $validated['periodo'],
                'fecha_lectura' => $validated['fecha_lectura'],
                'lectura_actual' => $validated['lectura_actual'],
                'es_reemplazo_medidor' => false,
                'estado' => LecturaMedidor::ESTADO_PENDIENTE,
                'observaciones' => $validated['observaciones'] ?? null,
            ],
            $user,
            $request->file('foto')
        );

        return redirect()->back()->with(
            $this->flashSuccess('Lectura reportada correctamente. Queda pendiente de validación por la administración.')
        );
    }
}
