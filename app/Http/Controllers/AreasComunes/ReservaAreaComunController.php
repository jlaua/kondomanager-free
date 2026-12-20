<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Http\Controllers\AreasComunes;

use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AreaComun;
use App\Models\Condominio;
use App\Models\Immobile;
use App\Models\ReservaAreaComun;
use App\Services\ReservaAreaComunService;
use App\Traits\HandleFlashMessages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReservaAreaComunController extends Controller
{
    use HandleFlashMessages;

    public function __construct(
        private ReservaAreaComunService $reservaService
    ) {}

    public function index(Request $request): Response
    {
        $this->autorizarGestion($request);

        $condominioId = $request->integer('condominio_id') ?: null;
        $areaComunId = $request->integer('area_comun_id') ?: null;
        $estado = $request->filled('estado') ? (string) $request->input('estado') : null;
        $fecha = $request->filled('fecha') ? (string) $request->input('fecha') : null;
        $fechaDesde = $request->filled('fecha_desde') ? (string) $request->input('fecha_desde') : null;
        $fechaHasta = $request->filled('fecha_hasta') ? (string) $request->input('fecha_hasta') : null;

        $query = ReservaAreaComun::query()
            ->with([
                'areaComun:id,nombre,tipo_espacio,condominio_id,hora_apertura,hora_cierre,tarifa,requiere_aprobacion',
                'condominio:id,nome',
                'immobile:id,condominio_id,interno,nome,codice_immobile',
                'user:id,name,email',
                'resueltoPor:id,name',
            ])
            ->orderByDesc('fecha')
            ->orderBy('hora_inicio');

        if ($condominioId !== null) {
            $query->where('condominio_id', $condominioId);
        }

        if ($areaComunId !== null) {
            $query->where('area_comun_id', $areaComunId);
        }

        if ($estado !== null) {
            $query->where('estado', $estado);
        }

        if ($fecha !== null) {
            $query->whereDate('fecha', $fecha);
        } else {
            if ($fechaDesde !== null) {
                $query->whereDate('fecha', '>=', $fechaDesde);
            }
            if ($fechaHasta !== null) {
                $query->whereDate('fecha', '<=', $fechaHasta);
            }
        }

        $reservas = $query->get()->map(fn (ReservaAreaComun $r): array => [
            'id' => $r->id,
            'area_comun_id' => $r->area_comun_id,
            'area_nombre' => $r->areaComun?->nombre ?? '—',
            'area_tipo_espacio' => $r->areaComun?->tipo_espacio ?? AreaComun::TIPO_OTRO,
            'condominio_id' => $r->condominio_id,
            'condominio_nome' => $r->condominio?->nome ?? '—',
            'immobile_id' => $r->immobile_id,
            'immobile_label' => $r->immobile?->etichetta_estesa ?? '—',
            'user_id' => $r->user_id,
            'usuario_nombre' => $r->user?->name ?? '—',
            'usuario_email' => $r->user?->email ?? '',
            'fecha' => $r->fecha->format('Y-m-d'),
            'fecha_label' => $r->fecha->format('d/m/Y'),
            'hora_inicio' => substr((string) $r->hora_inicio, 0, 5),
            'hora_fin' => substr((string) $r->hora_fin, 0, 5),
            'cantidad_invitados' => $r->cantidad_invitados,
            'estado' => $r->estado,
            'monto_tarifa' => (float) $r->monto_tarifa,
            'notas_residente' => $r->notas_residente,
            'acepto_reglamento' => (bool) $r->acepto_reglamento,
            'motivo_resolucion' => $r->motivo_resolucion,
            'resuelto_por' => $r->resueltoPor?->name,
            'resuelto_en' => $r->resuelto_en?->format('d/m/Y H:i'),
        ])->values()->all();

        $statsBase = ReservaAreaComun::query()
            ->when($condominioId !== null, fn ($q) => $q->where('condominio_id', $condominioId));

        $stats = [
            'pendientes' => (clone $statsBase)->where('estado', ReservaAreaComun::ESTADO_PENDIENTE)->count(),
            'aprobadas' => (clone $statsBase)->where('estado', ReservaAreaComun::ESTADO_APROBADA)->count(),
            'rechazadas' => (clone $statsBase)->where('estado', ReservaAreaComun::ESTADO_RECHAZADA)->count(),
            'canceladas' => (clone $statsBase)->where('estado', ReservaAreaComun::ESTADO_CANCELADA)->count(),
        ];

        $condominios = Condominio::query()
            ->orderBy('nome')
            ->get(['id', 'nome'])
            ->map(fn (Condominio $c): array => ['id' => $c->id, 'nome' => $c->nome])
            ->values()
            ->all();

        $areas = AreaComun::query()
            ->orderBy('nombre')
            ->get()
            ->map(fn (AreaComun $a): array => [
                'id' => $a->id,
                'condominio_id' => $a->condominio_id,
                'nombre' => $a->nombre,
                'tipo_espacio' => $a->tipo_espacio ?? AreaComun::TIPO_OTRO,
                'hora_apertura' => substr((string) $a->hora_apertura, 0, 5),
                'hora_cierre' => substr((string) $a->hora_cierre, 0, 5),
                'aforo_maximo' => $a->aforo_maximo,
                'tarifa' => (float) $a->tarifa,
                'requiere_aprobacion' => (bool) $a->requiere_aprobacion,
                'activa' => (bool) $a->activa,
            ])
            ->values()
            ->all();

        $immobili = Immobile::query()
            ->orderBy('condominio_id')
            ->orderBy('interno')
            ->orderBy('nome')
            ->get(['id', 'condominio_id', 'interno', 'nome', 'codice_immobile'])
            ->map(fn (Immobile $i): array => [
                'id' => $i->id,
                'condominio_id' => $i->condominio_id,
                'label' => $i->etichetta_estesa,
            ])
            ->values()
            ->all();

        return Inertia::render('areasComunes/ReservasCalendario', [
            'reservas' => $reservas,
            'stats' => $stats,
            'condominios' => $condominios,
            'areas' => $areas,
            'immobili' => $immobili,
            'filters' => [
                'condominio_id' => $condominioId,
                'area_comun_id' => $areaComunId,
                'estado' => $estado,
                'fecha' => $fecha,
                'fecha_desde' => $fechaDesde,
                'fecha_hasta' => $fechaHasta,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->autorizarGestion($request);

        $validated = $request->validate([
            'area_comun_id' => ['required', 'integer', 'exists:areas_comunes,id'],
            'immobile_id' => ['required', 'integer', 'exists:immobili,id'],
            'fecha' => ['required', 'date'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
            'cantidad_invitados' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'notas_residente' => ['nullable', 'string', 'max:1000'],
        ]);

        $reserva = $this->reservaService->crearReserva($validated, $request->user(), true);

        $mensaje = $reserva->estado === ReservaAreaComun::ESTADO_APROBADA
            ? 'Reserva registrada y aprobada automáticamente.'
            : 'Reserva registrada en estado pendiente de aprobación.';

        return redirect()->back()->with($this->flashSuccess($mensaje));
    }

    public function aprobar(Request $request, ReservaAreaComun $reserva): RedirectResponse
    {
        $this->autorizarGestion($request);

        $validated = $request->validate([
            'motivo_resolucion' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->reservaService->aprobar($reserva, $request->user(), $validated['motivo_resolucion'] ?? null);

        return redirect()->back()->with($this->flashSuccess('Reserva aprobada correctamente.'));
    }

    public function rechazar(Request $request, ReservaAreaComun $reserva): RedirectResponse
    {
        $this->autorizarGestion($request);

        $validated = $request->validate([
            'motivo_resolucion' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->reservaService->rechazar($reserva, $request->user(), $validated['motivo_resolucion'] ?? null);

        return redirect()->back()->with($this->flashSuccess('Reserva rechazada correctamente.'));
    }

    public function cancelar(Request $request, ReservaAreaComun $reserva): RedirectResponse
    {
        $this->autorizarGestion($request);

        $validated = $request->validate([
            'motivo_resolucion' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->reservaService->cancelar($reserva, $request->user(), $validated['motivo_resolucion'] ?? null, true);

        return redirect()->back()->with($this->flashSuccess('Reserva cancelada correctamente.'));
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
            abort(403, 'No tienes permisos para administrar las reservas de áreas comunes.');
        }
    }
}
