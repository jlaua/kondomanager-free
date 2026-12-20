<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Http\Controllers\AreasComunes;

use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AreaComun;
use App\Models\BloqueoAreaComun;
use App\Models\Condominio;
use App\Traits\HandleFlashMessages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AreaComunController extends Controller
{
    use HandleFlashMessages;

    public function index(Request $request): Response
    {
        $this->autorizarGestion($request);

        $condominioId = $request->integer('condominio_id') ?: null;
        $busqueda = trim((string) $request->input('search', ''));

        $areasQuery = AreaComun::query()
            ->with([
                'condominio:id,nome',
                'bloqueos' => fn ($q) => $q->with('creadoPor:id,name')->orderBy('fecha_inicio'),
            ])
            ->withCount([
                'reservas as reservas_activas_count' => fn ($q) => $q->activas()->whereDate('fecha', '>=', now()->toDateString()),
            ])
            ->orderBy('condominio_id')
            ->orderBy('nombre');

        if ($condominioId !== null) {
            $areasQuery->where('condominio_id', $condominioId);
        }

        if ($busqueda !== '') {
            $areasQuery->where(function ($q) use ($busqueda) {
                $q->where('nombre', 'like', "%{$busqueda}%")
                    ->orWhere('descripcion', 'like', "%{$busqueda}%");
            });
        }

        $areas = $areasQuery->get()->map(fn (AreaComun $area): array => [
            'id' => $area->id,
            'condominio_id' => $area->condominio_id,
            'condominio_nome' => $area->condominio?->nome ?? '—',
            'nombre' => $area->nombre,
            'tipo_espacio' => $area->tipo_espacio ?? AreaComun::TIPO_OTRO,
            'descripcion' => $area->descripcion,
            'aforo_maximo' => $area->aforo_maximo,
            'hora_apertura' => substr((string) $area->hora_apertura, 0, 5),
            'hora_cierre' => substr((string) $area->hora_cierre, 0, 5),
            'duracion_maxima_minutos' => $area->duracion_maxima_minutos,
            'anticipacion_maxima_dias' => $area->anticipacion_maxima_dias,
            'max_reservas_activas_unidad' => $area->max_reservas_activas_unidad,
            'tarifa' => (float) $area->tarifa,
            'requiere_aprobacion' => (bool) $area->requiere_aprobacion,
            'reglamento' => $area->reglamento,
            'activa' => (bool) $area->activa,
            'reservas_activas_count' => (int) $area->reservas_activas_count,
            'bloqueos' => $area->bloqueos->map(fn (BloqueoAreaComun $b): array => [
                'id' => $b->id,
                'area_comun_id' => $b->area_comun_id,
                'fecha_inicio' => $b->fecha_inicio->format('Y-m-d\TH:i'),
                'fecha_fin' => $b->fecha_fin->format('Y-m-d\TH:i'),
                'fecha_inicio_label' => $b->fecha_inicio->format('d/m/Y H:i'),
                'fecha_fin_label' => $b->fecha_fin->format('d/m/Y H:i'),
                'motivo' => $b->motivo,
                'creado_por' => $b->creadoPor?->name ?? '—',
            ])->values()->all(),
        ])->values()->all();

        $condominios = Condominio::query()
            ->orderBy('nome')
            ->get(['id', 'nome'])
            ->map(fn (Condominio $c): array => [
                'id' => $c->id,
                'nome' => $c->nome,
            ])
            ->values()
            ->all();

        return Inertia::render('areasComunes/AreasComunesIndex', [
            'areas' => $areas,
            'condominios' => $condominios,
            'filters' => [
                'condominio_id' => $condominioId,
                'search' => $busqueda,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->autorizarGestion($request);

        $validated = $this->validarArea($request);

        AreaComun::create($validated);

        return redirect()->back()->with($this->flashSuccess('Área común creada correctamente.'));
    }

    public function update(Request $request, AreaComun $areaComun): RedirectResponse
    {
        $this->autorizarGestion($request);

        $validated = $this->validarArea($request);

        $areaComun->update($validated);

        return redirect()->back()->with($this->flashSuccess('Área común actualizada correctamente.'));
    }

    public function destroy(Request $request, AreaComun $areaComun): RedirectResponse
    {
        $this->autorizarGestion($request);

        $areaComun->delete();

        return redirect()->back()->with($this->flashSuccess('Área común eliminada correctamente.'));
    }

    public function storeBloqueo(Request $request, AreaComun $areaComun): RedirectResponse
    {
        $this->autorizarGestion($request);

        $validated = $request->validate([
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after:fecha_inicio'],
            'motivo' => ['required', 'string', 'max:255'],
        ]);

        BloqueoAreaComun::create([
            'area_comun_id' => $areaComun->id,
            'fecha_inicio' => $validated['fecha_inicio'],
            'fecha_fin' => $validated['fecha_fin'],
            'motivo' => $validated['motivo'],
            'creado_por' => $request->user()->id,
        ]);

        return redirect()->back()->with($this->flashSuccess('Bloqueo por mantenimiento registrado correctamente.'));
    }

    public function destroyBloqueo(Request $request, BloqueoAreaComun $bloqueo): RedirectResponse
    {
        $this->autorizarGestion($request);

        $bloqueo->delete();

        return redirect()->back()->with($this->flashSuccess('Bloqueo eliminado correctamente.'));
    }

    /**
     * @return array<string, mixed>
     */
    protected function validarArea(Request $request): array
    {
        $validated = $request->validate([
            'condominio_id' => ['required', 'integer', 'exists:condomini,id'],
            'nombre' => ['required', 'string', 'max:150'],
            'tipo_espacio' => ['sometimes', 'string', Rule::in(AreaComun::TIPOS_ESPACIO)],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'aforo_maximo' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'hora_apertura' => ['required', 'date_format:H:i'],
            'hora_cierre' => ['required', 'date_format:H:i', 'after:hora_apertura'],
            'duracion_maxima_minutos' => ['required', 'integer', 'min:15', 'max:1440'],
            'anticipacion_maxima_dias' => ['required', 'integer', 'min:1', 'max:365'],
            'max_reservas_activas_unidad' => ['required', 'integer', 'min:1', 'max:50'],
            'tarifa' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'requiere_aprobacion' => ['required', 'boolean'],
            'reglamento' => ['nullable', 'string', 'max:5000'],
            'activa' => ['required', 'boolean'],
        ]);

        $validated['tipo_espacio'] = $validated['tipo_espacio'] ?? AreaComun::TIPO_OTRO;
        $validated['hora_apertura'] .= ':00';
        $validated['hora_cierre'] .= ':00';

        return $validated;
    }

    protected function autorizarGestion(Request $request): void
    {
        $user = $request->user();
        if (
            ! $user
            || (
                ! $user->hasAnyRole([Role::AMMINISTRATORE->value, Role::COLLABORATORE->value])
                && ! $user->can(Permission::ACCESS_ADMIN_PANEL->value)
            )
        ) {
            abort(403, 'No tienes permisos para gestionar las áreas comunes.');
        }
    }
}
