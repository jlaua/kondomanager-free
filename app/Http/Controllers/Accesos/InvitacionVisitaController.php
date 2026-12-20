<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Http\Controllers\Accesos;

use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Condominio;
use App\Models\Immobile;
use App\Models\InvitacionVisita;
use App\Traits\HandleFlashMessages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InvitacionVisitaController extends Controller
{
    use HandleFlashMessages;

    public function index(Request $request): Response
    {
        $this->autorizarGestion($request);

        $condominioId = $request->integer('condominio_id') ?: null;
        $estado = $request->filled('estado') ? (string) $request->input('estado') : null;
        $motivo = $request->filled('motivo') ? (string) $request->input('motivo') : null;
        $fecha = $request->filled('fecha') ? (string) $request->input('fecha') : null;
        $search = trim((string) $request->input('search', ''));

        $now = now();

        $query = InvitacionVisita::query()
            ->with([
                'condominio:id,nome',
                'immobile:id,condominio_id,interno,nome,codice_immobile',
                'user:id,name,email',
                'registradoPor:id,name',
            ])
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id');

        if ($condominioId !== null) {
            $query->where('condominio_id', $condominioId);
        }

        if ($motivo !== null) {
            $query->where('motivo', $motivo);
        }

        if ($fecha !== null) {
            $query->whereDate('fecha_inicio', '<=', $fecha)
                ->whereDate('fecha_fin', '>=', $fecha);
        }

        if ($estado !== null) {
            if ($estado === InvitacionVisita::ESTADO_ACTIVA) {
                $query->where('estado', InvitacionVisita::ESTADO_ACTIVA)
                    ->where('fecha_fin', '>=', $now);
            } elseif ($estado === InvitacionVisita::ESTADO_VENCIDA) {
                $query->where(function ($q) use ($now) {
                    $q->where('estado', InvitacionVisita::ESTADO_VENCIDA)
                        ->orWhere(function ($q2) use ($now) {
                            $q2->where('estado', InvitacionVisita::ESTADO_ACTIVA)
                                ->where('fecha_fin', '<', $now);
                        });
                });
            } else {
                $query->where('estado', $estado);
            }
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like) {
                $q->where('codigo_acceso', 'like', $like)
                    ->orWhere('numero_documento', 'like', $like)
                    ->orWhere('nombre_visitante', 'like', $like)
                    ->orWhere('placa_vehiculo', 'like', $like)
                    ->orWhere('empresa', 'like', $like);
            });
        }

        $invitaciones = $query->get()->map(fn (InvitacionVisita $inv): array => $this->serializeInvitacion($inv))->values()->all();

        $statsBase = InvitacionVisita::query()
            ->when($condominioId !== null, fn ($q) => $q->where('condominio_id', $condominioId));

        $stats = [
            'activas' => (clone $statsBase)
                ->where('estado', InvitacionVisita::ESTADO_ACTIVA)
                ->where('fecha_fin', '>=', $now)
                ->count(),
            'usadas' => (clone $statsBase)
                ->where('estado', InvitacionVisita::ESTADO_USADA)
                ->count(),
            'canceladas' => (clone $statsBase)
                ->where('estado', InvitacionVisita::ESTADO_CANCELADA)
                ->count(),
            'vencidas' => (clone $statsBase)
                ->where(function ($q) use ($now) {
                    $q->where('estado', InvitacionVisita::ESTADO_VENCIDA)
                        ->orWhere(function ($q2) use ($now) {
                            $q2->where('estado', InvitacionVisita::ESTADO_ACTIVA)
                                ->where('fecha_fin', '<', $now);
                        });
                })
                ->count(),
            'hoy' => (clone $statsBase)
                ->whereDate('fecha_inicio', '<=', $now->toDateString())
                ->whereDate('fecha_fin', '>=', $now->toDateString())
                ->count(),
        ];

        $condominios = Condominio::query()
            ->orderBy('nome')
            ->get(['id', 'nome'])
            ->map(fn (Condominio $c): array => ['id' => $c->id, 'nome' => $c->nome])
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

        return Inertia::render('accesos/InvitacionesIndex', [
            'invitaciones' => $invitaciones,
            'stats' => $stats,
            'condominios' => $condominios,
            'immobili' => $immobili,
            'tipos_documento' => InvitacionVisita::TIPOS_DOCUMENTO,
            'motivos' => InvitacionVisita::MOTIVOS,
            'filters' => [
                'condominio_id' => $condominioId,
                'estado' => $estado,
                'motivo' => $motivo,
                'fecha' => $fecha,
                'search' => $search,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->autorizarGestion($request);

        $validated = $request->validate([
            'immobile_id' => ['required', 'integer', 'exists:immobili,id'],
            'nombre_visitante' => ['required', 'string', 'max:255'],
            'tipo_documento' => ['required', 'string', Rule::in(InvitacionVisita::TIPOS_DOCUMENTO)],
            'numero_documento' => ['required', 'string', 'max:40'],
            'empresa' => ['nullable', 'string', 'max:255'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'motivo' => ['required', 'string', Rule::in(InvitacionVisita::MOTIVOS)],
            'requiere_estacionamiento' => ['sometimes', 'boolean'],
            'placa_vehiculo' => ['nullable', 'string', 'max:20'],
            'acompanantes' => ['nullable', 'array', 'max:20'],
            'acompanantes.*.nombre' => ['required', 'string', 'max:255'],
            'acompanantes.*.documento' => ['required', 'string', 'max:40'],
            'observacion' => ['nullable', 'string', 'max:1000'],
        ]);

        $immobile = Immobile::findOrFail($validated['immobile_id']);
        $acompanantes = $this->normalizarAcompanantes($validated['acompanantes'] ?? []);
        $placa = isset($validated['placa_vehiculo']) && trim((string) $validated['placa_vehiculo']) !== ''
            ? strtoupper(trim((string) $validated['placa_vehiculo']))
            : null;

        $invitacion = InvitacionVisita::create([
            'condominio_id' => $immobile->condominio_id,
            'immobile_id' => $immobile->id,
            'user_id' => $request->user()->id,
            'codigo_acceso' => InvitacionVisita::generarCodigoAcceso(),
            'nombre_visitante' => trim($validated['nombre_visitante']),
            'tipo_documento' => $validated['tipo_documento'],
            'numero_documento' => trim($validated['numero_documento']),
            'empresa' => isset($validated['empresa']) && trim((string) $validated['empresa']) !== '' ? trim((string) $validated['empresa']) : null,
            'fecha_inicio' => $validated['fecha_inicio'],
            'fecha_fin' => $validated['fecha_fin'],
            'motivo' => $validated['motivo'],
            'requiere_estacionamiento' => (bool) ($validated['requiere_estacionamiento'] ?? false),
            'placa_vehiculo' => $placa,
            'acompanantes' => $acompanantes !== [] ? $acompanantes : null,
            'observacion' => isset($validated['observacion']) && trim((string) $validated['observacion']) !== '' ? trim((string) $validated['observacion']) : null,
            'estado' => InvitacionVisita::ESTADO_ACTIVA,
            'registrado_por' => $request->user()->id,
        ]);

        return redirect()->back()->with(
            $this->flashSuccess("Invitación registrada con código {$invitacion->codigo_acceso}.")
        );
    }

    public function marcarAsistencia(Request $request, InvitacionVisita $invitacion): RedirectResponse
    {
        $this->autorizarGestion($request);

        if ($invitacion->estado === InvitacionVisita::ESTADO_CANCELADA) {
            return redirect()->back()->with($this->flashError('No se puede registrar el ingreso de una invitación cancelada.'));
        }

        if ($invitacion->estado === InvitacionVisita::ESTADO_USADA) {
            return redirect()->back()->with($this->flashError('Esta invitación ya registró su ingreso previamente.'));
        }

        $invitacion->update([
            'estado' => InvitacionVisita::ESTADO_USADA,
            'asistio_en' => now(),
            'registrado_por' => $request->user()->id,
        ]);

        return redirect()->back()->with(
            $this->flashSuccess("Ingreso registrado para {$invitacion->nombre_visitante} ({$invitacion->codigo_acceso}).")
        );
    }

    public function cancelar(Request $request, InvitacionVisita $invitacion): RedirectResponse
    {
        $this->autorizarGestion($request);

        if ($invitacion->estado === InvitacionVisita::ESTADO_USADA) {
            return redirect()->back()->with($this->flashError('No se puede cancelar una invitación que ya fue utilizada.'));
        }

        $invitacion->update([
            'estado' => InvitacionVisita::ESTADO_CANCELADA,
        ]);

        return redirect()->back()->with($this->flashSuccess('Invitación cancelada correctamente.'));
    }

    /**
     * @param  array<int, array<string, mixed>>  $acompanantes
     * @return array<int, array{nombre: string, documento: string}>
     */
    protected function normalizarAcompanantes(array $acompanantes): array
    {
        $resultado = [];
        foreach ($acompanantes as $item) {
            $nombre = trim((string) ($item['nombre'] ?? ''));
            $documento = trim((string) ($item['documento'] ?? ''));
            if ($nombre !== '' && $documento !== '') {
                $resultado[] = [
                    'nombre' => $nombre,
                    'documento' => $documento,
                ];
            }
        }

        return $resultado;
    }

    /**
     * @return array<string, mixed>
     */
    protected function serializeInvitacion(InvitacionVisita $inv): array
    {
        $estadoEfectivo = $inv->estadoEfectivo();

        return [
            'id' => $inv->id,
            'condominio_id' => $inv->condominio_id,
            'condominio_nome' => $inv->condominio?->nome ?? '—',
            'immobile_id' => $inv->immobile_id,
            'immobile_label' => $inv->immobile?->etichetta_estesa ?? '—',
            'user_id' => $inv->user_id,
            'usuario_nombre' => $inv->user?->name ?? '—',
            'codigo_acceso' => $inv->codigo_acceso,
            'nombre_visitante' => $inv->nombre_visitante,
            'tipo_documento' => $inv->tipo_documento,
            'numero_documento' => $inv->numero_documento,
            'empresa' => $inv->empresa,
            'fecha_inicio' => $inv->fecha_inicio?->format('Y-m-d\TH:i'),
            'fecha_inicio_label' => $inv->fecha_inicio?->format('d/m/Y H:i') ?? '—',
            'fecha_fin' => $inv->fecha_fin?->format('Y-m-d\TH:i'),
            'fecha_fin_label' => $inv->fecha_fin?->format('d/m/Y H:i') ?? '—',
            'motivo' => $inv->motivo,
            'requiere_estacionamiento' => (bool) $inv->requiere_estacionamiento,
            'placa_vehiculo' => $inv->placa_vehiculo,
            'acompanantes' => is_array($inv->acompanantes) ? $inv->acompanantes : [],
            'observacion' => $inv->observacion,
            'estado' => $estadoEfectivo,
            'estado_db' => $inv->estado,
            'asistio_en' => $inv->asistio_en?->format('d/m/Y H:i'),
            'registrado_por' => $inv->registradoPor?->name,
            'puede_marcar_asistencia' => $inv->estado === InvitacionVisita::ESTADO_ACTIVA,
            'puede_cancelar' => $inv->estado === InvitacionVisita::ESTADO_ACTIVA,
        ];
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
            abort(403, 'No tienes permisos para administrar el control de accesos.');
        }
    }
}
