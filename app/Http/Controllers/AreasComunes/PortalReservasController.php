<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Http\Controllers\AreasComunes;

use App\Http\Controllers\Controller;
use App\Models\AreaComun;
use App\Models\Immobile;
use App\Models\ReservaAreaComun;
use App\Models\User;
use App\Services\ReservaAreaComunService;
use App\Traits\HandleFlashMessages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class PortalReservasController extends Controller
{
    use HandleFlashMessages;

    public function __construct(
        private ReservaAreaComunService $reservaService
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $immobiliUsuario = $this->immobiliDelResidente($user);
        $immobileIds = $immobiliUsuario->pluck('id')->all();
        $condominioIds = $this->condominioIdsDelResidente($user, $immobiliUsuario);

        $areas = AreaComun::query()
            ->activas()
            ->whereIn('condominio_id', $condominioIds)
            ->with('condominio:id,nome')
            ->orderBy('condominio_id')
            ->orderBy('nombre')
            ->get()
            ->map(fn (AreaComun $a): array => [
                'id' => $a->id,
                'condominio_id' => $a->condominio_id,
                'condominio_nome' => $a->condominio?->nome ?? '—',
                'nombre' => $a->nombre,
                'tipo_espacio' => $a->tipo_espacio ?? AreaComun::TIPO_OTRO,
                'descripcion' => $a->descripcion,
                'aforo_maximo' => $a->aforo_maximo,
                'hora_apertura' => substr((string) $a->hora_apertura, 0, 5),
                'hora_cierre' => substr((string) $a->hora_cierre, 0, 5),
                'duracion_maxima_minutos' => $a->duracion_maxima_minutos,
                'anticipacion_maxima_dias' => $a->anticipacion_maxima_dias,
                'max_reservas_activas_unidad' => $a->max_reservas_activas_unidad,
                'tarifa' => (float) $a->tarifa,
                'requiere_aprobacion' => (bool) $a->requiere_aprobacion,
                'reglamento' => $a->reglamento,
            ])
            ->values()
            ->all();

        $misReservas = ReservaAreaComun::query()
            ->with([
                'areaComun:id,nombre',
                'condominio:id,nome',
                'immobile:id,interno,nome,codice_immobile',
            ])
            ->where(function ($q) use ($user, $immobileIds) {
                $q->where('user_id', $user->id);
                if ($immobileIds !== []) {
                    $q->orWhereIn('immobile_id', $immobileIds);
                }
            })
            ->orderByDesc('fecha')
            ->orderByDesc('hora_inicio')
            ->get()
            ->map(function (ReservaAreaComun $r): array {
                $fechaStr = $r->fecha->format('Y-m-d');
                $horaInicio = substr((string) $r->hora_inicio, 0, 5);
                $esFutura = \Carbon\Carbon::parse("{$fechaStr} {$horaInicio}:00")->isFuture();

                return [
                    'id' => $r->id,
                    'area_comun_id' => $r->area_comun_id,
                    'area_nombre' => $r->areaComun?->nombre ?? '—',
                    'condominio_nome' => $r->condominio?->nome ?? '—',
                    'immobile_id' => $r->immobile_id,
                    'immobile_label' => $r->immobile?->etichetta_estesa ?? '—',
                    'fecha' => $fechaStr,
                    'fecha_label' => $r->fecha->format('d/m/Y'),
                    'hora_inicio' => $horaInicio,
                    'hora_fin' => substr((string) $r->hora_fin, 0, 5),
                    'cantidad_invitados' => $r->cantidad_invitados,
                    'estado' => $r->estado,
                    'monto_tarifa' => (float) $r->monto_tarifa,
                    'notas_residente' => $r->notas_residente,
                    'acepto_reglamento' => (bool) $r->acepto_reglamento,
                    'motivo_resolucion' => $r->motivo_resolucion,
                    'puede_cancelar' => $r->esActiva() && $esFutura,
                ];
            })
            ->values()
            ->all();

        $areaSeleccionadaId = $request->integer('area_comun_id') ?: null;
        $fechaSeleccionada = $request->filled('fecha')
            ? (string) $request->input('fecha')
            : now()->format('Y-m-d');

        $disponibilidad = null;
        if ($areaSeleccionadaId !== null) {
            $area = AreaComun::query()
                ->activas()
                ->whereIn('condominio_id', $condominioIds)
                ->find($areaSeleccionadaId);

            if ($area !== null) {
                $disponibilidad = $this->reservaService->disponibilidadPorFecha($area, $fechaSeleccionada);
            }
        }

        return Inertia::render('areasComunes/PortalReservas', [
            'areas' => $areas,
            'immobili' => $immobiliUsuario->map(fn (Immobile $i): array => [
                'id' => $i->id,
                'condominio_id' => $i->condominio_id,
                'condominio_nome' => $i->condominio?->nome ?? '—',
                'label' => $i->etichetta_estesa,
            ])->values()->all(),
            'mis_reservas' => $misReservas,
            'disponibilidad' => $disponibilidad,
            'filters' => [
                'area_comun_id' => $areaSeleccionadaId,
                'fecha' => $fechaSeleccionada,
            ],
        ]);
    }

    public function disponibilidad(Request $request, AreaComun $areaComun): JsonResponse
    {
        $user = $request->user();
        $immobiliUsuario = $this->immobiliDelResidente($user);
        $condominioIds = $this->condominioIdsDelResidente($user, $immobiliUsuario);

        if (! $areaComun->activa || ! in_array((int) $areaComun->condominio_id, $condominioIds, true)) {
            abort(403, 'No tienes acceso a esta área común.');
        }

        $validated = $request->validate([
            'fecha' => ['required', 'date'],
        ]);

        return response()->json(
            $this->reservaService->disponibilidadPorFecha($areaComun, (string) $validated['fecha'])
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'area_comun_id' => ['required', 'integer', 'exists:areas_comunes,id'],
            'immobile_id' => ['required', 'integer', 'exists:immobili,id'],
            'fecha' => ['required', 'date'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
            'cantidad_invitados' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'notas_residente' => ['nullable', 'string', 'max:1000'],
            'acepto_reglamento' => ['required', 'accepted'],
        ], [
            'acepto_reglamento.required' => 'Debes aceptar el reglamento de uso del área común.',
            'acepto_reglamento.accepted' => 'Debes leer y aceptar el reglamento de uso del área común antes de reservar.',
        ]);

        $validated['acepto_reglamento'] = true;

        $immobileIds = $this->immobiliDelResidente($user)->pluck('id')->all();
        if (! in_array((int) $validated['immobile_id'], $immobileIds, true)) {
            abort(403, 'Solo puedes crear reservas para una de tus unidades asignadas.');
        }

        $reserva = $this->reservaService->crearReserva($validated, $user, false);

        $mensaje = $reserva->estado === ReservaAreaComun::ESTADO_APROBADA
            ? 'Tu reserva fue confirmada automáticamente.'
            : 'Tu solicitud de reserva fue enviada y está pendiente de aprobación.';

        return redirect()->back()->with($this->flashSuccess($mensaje));
    }

    public function cancelar(Request $request, ReservaAreaComun $reserva): RedirectResponse
    {
        $user = $request->user();
        $immobileIds = $this->immobiliDelResidente($user)->pluck('id')->all();

        $esPropia = (int) $reserva->user_id === (int) $user->id
            || in_array((int) $reserva->immobile_id, $immobileIds, true);

        if (! $esPropia) {
            abort(403, 'No puedes cancelar una reserva que no pertenece a tu unidad.');
        }

        $validated = $request->validate([
            'motivo_resolucion' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->reservaService->cancelar(
            $reserva,
            $user,
            $validated['motivo_resolucion'] ?? 'Cancelada por el residente.',
            false
        );

        return redirect()->back()->with($this->flashSuccess('Tu reserva ha sido cancelada.'));
    }

    /**
     * @return Collection<int, Immobile>
     */
    protected function immobiliDelResidente(User $user): Collection
    {
        $anagrafica = $user->anagrafica;
        if ($anagrafica === null) {
            return collect();
        }

        return $anagrafica->immobili()
            ->with('condominio:id,nome')
            ->get()
            ->unique('id')
            ->values();
    }

    /**
     * @param  Collection<int, Immobile>  $immobiliUsuario
     * @return array<int, int>
     */
    protected function condominioIdsDelResidente(User $user, Collection $immobiliUsuario): array
    {
        $ids = $immobiliUsuario->pluck('condominio_id')->map(fn ($id) => (int) $id)->all();

        if ($user->anagrafica !== null) {
            $condominiAnagrafica = $user->anagrafica->condomini()->pluck('condomini.id')->map(fn ($id) => (int) $id)->all();
            $ids = array_merge($ids, $condominiAnagrafica);
        }

        return array_values(array_unique($ids));
    }
}
