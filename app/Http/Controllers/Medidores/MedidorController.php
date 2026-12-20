<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Http\Controllers\Medidores;

use App\Http\Controllers\Controller;
use App\Models\Condominio;
use App\Models\Immobile;
use App\Models\LecturaMedidor;
use App\Models\Medidor;
use App\Traits\HandleFlashMessages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MedidorController extends Controller
{
    use HandleFlashMessages;

    /**
     * Listado de medidores por condominio (o todos los condominios si no se filtra).
     */
    public function index(Request $request, ?Condominio $condominio = null): Response
    {
        $condominioId = $condominio?->id ?? ($request->filled('condominio_id') ? (int) $request->input('condominio_id') : null);
        $tipo = $request->filled('tipo') ? (string) $request->input('tipo') : null;
        $estado = $request->filled('activo') ? (string) $request->input('activo') : null;
        $search = trim((string) $request->input('search', ''));

        $condomini = Condominio::query()
            ->orderBy('nome')
            ->get(['id', 'nome']);

        $query = Medidor::query()
            ->with([
                'condominio:id,nome',
                'immobile:id,condominio_id,nome,interno,codice_immobile',
                'ultimaLecturaValidada',
            ])
            ->withCount([
                'lecturas',
                'lecturas as lecturas_pendientes_count' => fn ($q) => $q->where('estado', 'pendiente'),
            ]);

        if ($condominioId !== null) {
            $query->where('condominio_id', $condominioId);
        }

        if ($tipo !== null && in_array($tipo, Medidor::TIPOS, true)) {
            $query->where('tipo', $tipo);
        }

        if ($estado === '1' || $estado === 'true') {
            $query->where('activo', true);
        } elseif ($estado === '0' || $estado === 'false') {
            $query->where('activo', false);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('codigo', 'like', "%{$search}%")
                    ->orWhereHas('immobile', function ($iq) use ($search) {
                        $iq->where('nome', 'like', "%{$search}%")
                            ->orWhere('interno', 'like', "%{$search}%")
                            ->orWhere('codice_immobile', 'like', "%{$search}%");
                    });
            });
        }

        $medidores = $query
            ->orderBy('condominio_id')
            ->orderBy('immobile_id')
            ->orderBy('tipo')
            ->orderBy('codigo')
            ->get()
            ->map(function (Medidor $m): array {
                $ultima = $m->ultimaLecturaValidada;

                return [
                    'id' => $m->id,
                    'condominio_id' => $m->condominio_id,
                    'condominio_nome' => $m->condominio?->nome,
                    'immobile_id' => $m->immobile_id,
                    'immobile_label' => $m->immobile?->etichetta_estesa ?? ('Unidad #' . $m->immobile_id),
                    'tipo' => $m->tipo,
                    'codigo' => $m->codigo,
                    'unidad_medida' => $m->unidad_medida,
                    'lectura_inicial' => (float) $m->lectura_inicial,
                    'ultima_lectura' => $ultima ? (float) $ultima->lectura_actual : (float) $m->lectura_inicial,
                    'ultima_fecha' => $ultima?->fecha_lectura?->format('Y-m-d'),
                    'ultimo_periodo' => $ultima?->periodo,
                    'ultimo_consumo' => $ultima ? (float) $ultima->consumo : null,
                    'ultimo_precio_unitario' => $ultima ? (float) ($ultima->precio_unitario ?? LecturaMedidor::DEFAULT_PRECIO_UNITARIO) : null,
                    'ultimo_monto_calculado' => $ultima ? (float) ($ultima->monto_calculado ?? 0) : null,
                    'lecturas_count' => (int) ($m->lecturas_count ?? 0),
                    'lecturas_pendientes_count' => (int) ($m->lecturas_pendientes_count ?? 0),
                    'activo' => (bool) $m->activo,
                    'notas' => $m->notas,
                ];
            })
            ->values();

        $immobiliQuery = Immobile::query()
            ->orderBy('condominio_id')
            ->orderBy('interno')
            ->orderBy('nome');

        if ($condominioId !== null) {
            $immobiliQuery->where('condominio_id', $condominioId);
        }

        $immobili = $immobiliQuery
            ->get(['id', 'condominio_id', 'nome', 'interno', 'codice_immobile'])
            ->map(fn (Immobile $im): array => [
                'id' => $im->id,
                'condominio_id' => $im->condominio_id,
                'label' => $im->etichetta_estesa,
            ])
            ->values();

        return Inertia::render('medidores/MedidoresIndex', [
            'condomini' => $condomini,
            'immobili' => $immobili,
            'medidores' => $medidores,
            'filters' => [
                'condominio_id' => $condominioId,
                'tipo' => $tipo,
                'activo' => $estado,
                'search' => $search,
            ],
            'periodoActual' => now()->format('Y-m'),
            'fechaActual' => now()->format('Y-m-d'),
            'defaultPrecioUnitario' => LecturaMedidor::DEFAULT_PRECIO_UNITARIO,
        ]);
    }

    /**
     * Crea un nuevo medidor asociado a una unidad inmobiliaria.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'condominio_id' => ['required', 'integer', 'exists:condomini,id'],
            'immobile_id' => ['required', 'integer', 'exists:immobili,id'],
            'tipo' => ['required', 'string', Rule::in(Medidor::TIPOS)],
            'codigo' => ['required', 'string', 'max:100'],
            'unidad_medida' => ['required', 'string', 'max:20'],
            'lectura_inicial' => ['required', 'numeric', 'min:0'],
            'activo' => ['sometimes', 'boolean'],
            'notas' => ['nullable', 'string', 'max:1000'],
        ], [
            'condominio_id.required' => 'Debe seleccionar un condominio.',
            'immobile_id.required' => 'Debe seleccionar una unidad inmobiliaria.',
            'tipo.in' => 'El tipo de medidor debe ser agua, luz o gas.',
            'codigo.required' => 'Debe ingresar el código o número de serie del medidor.',
            'lectura_inicial.min' => 'La lectura inicial no puede ser negativa.',
        ]);

        $pertenece = Immobile::query()
            ->where('id', (int) $validated['immobile_id'])
            ->where('condominio_id', (int) $validated['condominio_id'])
            ->exists();

        if (! $pertenece) {
            throw ValidationException::withMessages([
                'immobile_id' => 'La unidad seleccionada no pertenece al condominio indicado.',
            ]);
        }

        Medidor::create([
            'condominio_id' => (int) $validated['condominio_id'],
            'immobile_id' => (int) $validated['immobile_id'],
            'tipo' => $validated['tipo'],
            'codigo' => trim($validated['codigo']),
            'unidad_medida' => trim($validated['unidad_medida']),
            'lectura_inicial' => round((float) $validated['lectura_inicial'], 3),
            'activo' => array_key_exists('activo', $validated) ? (bool) $validated['activo'] : true,
            'notas' => isset($validated['notas']) && trim((string) $validated['notas']) !== ''
                ? trim((string) $validated['notas'])
                : null,
        ]);

        return redirect()->back()->with($this->flashSuccess('Medidor registrado correctamente.'));
    }

    /**
     * Actualiza un medidor existente.
     */
    public function update(Request $request, Medidor $medidor): RedirectResponse
    {
        $validated = $request->validate([
            'immobile_id' => ['sometimes', 'integer', 'exists:immobili,id'],
            'tipo' => ['required', 'string', Rule::in(Medidor::TIPOS)],
            'codigo' => ['required', 'string', 'max:100'],
            'unidad_medida' => ['required', 'string', 'max:20'],
            'lectura_inicial' => ['required', 'numeric', 'min:0'],
            'activo' => ['sometimes', 'boolean'],
            'notas' => ['nullable', 'string', 'max:1000'],
        ], [
            'tipo.in' => 'El tipo de medidor debe ser agua, luz o gas.',
            'codigo.required' => 'Debe ingresar el código o número de serie del medidor.',
            'lectura_inicial.min' => 'La lectura inicial no puede ser negativa.',
        ]);

        $immobileId = isset($validated['immobile_id']) ? (int) $validated['immobile_id'] : $medidor->immobile_id;
        if ($immobileId !== $medidor->immobile_id) {
            $pertenece = Immobile::query()
                ->where('id', $immobileId)
                ->where('condominio_id', $medidor->condominio_id)
                ->exists();

            if (! $pertenece) {
                throw ValidationException::withMessages([
                    'immobile_id' => 'La unidad seleccionada no pertenece al condominio del medidor.',
                ]);
            }
        }

        $medidor->update([
            'immobile_id' => $immobileId,
            'tipo' => $validated['tipo'],
            'codigo' => trim($validated['codigo']),
            'unidad_medida' => trim($validated['unidad_medida']),
            'lectura_inicial' => round((float) $validated['lectura_inicial'], 3),
            'activo' => array_key_exists('activo', $validated) ? (bool) $validated['activo'] : $medidor->activo,
            'notas' => isset($validated['notas']) && trim((string) $validated['notas']) !== ''
                ? trim((string) $validated['notas'])
                : null,
        ]);

        return redirect()->back()->with($this->flashSuccess('Medidor actualizado correctamente.'));
    }

    /**
     * Elimina (soft delete) un medidor.
     */
    public function destroy(Medidor $medidor): RedirectResponse
    {
        $medidor->delete();

        return redirect()->back()->with($this->flashSuccess('Medidor eliminado correctamente.'));
    }
}
