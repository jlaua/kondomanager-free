<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Http\Controllers\Accesos;

use App\Http\Controllers\Controller;
use App\Models\Immobile;
use App\Models\InvitacionVisita;
use App\Models\PaqueteConserjeria;
use App\Models\User;
use App\Models\VehiculoResidente;
use App\Traits\HandleFlashMessages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PortalAccesosController extends Controller
{
    use HandleFlashMessages;

    public function miQr(Request $request): Response
    {
        $user = $request->user();
        $immobiliUsuario = $this->immobiliDelResidente($user);
        $immobileIds = $immobiliUsuario->pluck('id')->all();

        $vehiculos = VehiculoResidente::query()
            ->with([
                'condominio:id,nome',
                'immobile:id,condominio_id,interno,nome,codice_immobile',
            ])
            ->where(function ($q) use ($user, $immobileIds) {
                $q->where('user_id', $user->id);
                if ($immobileIds !== []) {
                    $q->orWhereIn('immobile_id', $immobileIds);
                }
            })
            ->orderByDesc('activo')
            ->orderBy('placa')
            ->get()
            ->map(fn (VehiculoResidente $v): array => [
                'id' => $v->id,
                'condominio_id' => $v->condominio_id,
                'condominio_nome' => $v->condominio?->nome ?? '—',
                'immobile_id' => $v->immobile_id,
                'immobile_label' => $v->immobile?->etichetta_estesa ?? '—',
                'placa' => $v->placa,
                'marca' => $v->marca,
                'modelo' => $v->modelo,
                'color' => $v->color,
                'tipo' => $v->tipo,
                'activo' => (bool) $v->activo,
            ])
            ->values()
            ->all();

        return Inertia::render('accesos/PerfilQr', [
            'codigo_residente' => "KM-RES-{$user->id}",
            'residente' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'immobili' => $this->serializeImmobili($immobiliUsuario),
            'vehiculos' => $vehiculos,
            'tipos_vehiculo' => VehiculoResidente::TIPOS,
        ]);
    }

    public function storeVehiculo(Request $request): RedirectResponse
    {
        $user = $request->user();
        $immobiliUsuario = $this->immobiliDelResidente($user);
        $immobileIds = $immobiliUsuario->pluck('id')->all();

        $validated = $request->validate([
            'immobile_id' => ['required', 'integer', 'exists:immobili,id'],
            'placa' => ['required', 'string', 'max:20'],
            'marca' => ['nullable', 'string', 'max:100'],
            'modelo' => ['nullable', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:60'],
            'tipo' => ['required', 'string', Rule::in(VehiculoResidente::TIPOS)],
            'activo' => ['sometimes', 'boolean'],
        ]);

        if (! in_array((int) $validated['immobile_id'], $immobileIds, true)) {
            abort(403, 'Solo puedes registrar vehículos en tus unidades asignadas.');
        }

        $immobile = $immobiliUsuario->firstWhere('id', (int) $validated['immobile_id']);

        VehiculoResidente::create([
            'condominio_id' => $immobile->condominio_id,
            'immobile_id' => $immobile->id,
            'user_id' => $user->id,
            'placa' => strtoupper(trim($validated['placa'])),
            'marca' => isset($validated['marca']) && trim((string) $validated['marca']) !== '' ? trim((string) $validated['marca']) : null,
            'modelo' => isset($validated['modelo']) && trim((string) $validated['modelo']) !== '' ? trim((string) $validated['modelo']) : null,
            'color' => isset($validated['color']) && trim((string) $validated['color']) !== '' ? trim((string) $validated['color']) : null,
            'tipo' => $validated['tipo'],
            'activo' => (bool) ($validated['activo'] ?? true),
        ]);

        return redirect()->back()->with($this->flashSuccess('Vehículo registrado correctamente.'));
    }

    public function updateVehiculo(Request $request, VehiculoResidente $vehiculo): RedirectResponse
    {
        $user = $request->user();
        $immobiliUsuario = $this->immobiliDelResidente($user);
        $immobileIds = $immobiliUsuario->pluck('id')->all();

        $esPropio = (int) $vehiculo->user_id === (int) $user->id
            || in_array((int) $vehiculo->immobile_id, $immobileIds, true);

        if (! $esPropio) {
            abort(403, 'No tienes permisos para modificar este vehículo.');
        }

        $validated = $request->validate([
            'immobile_id' => ['required', 'integer', 'exists:immobili,id'],
            'placa' => ['required', 'string', 'max:20'],
            'marca' => ['nullable', 'string', 'max:100'],
            'modelo' => ['nullable', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:60'],
            'tipo' => ['required', 'string', Rule::in(VehiculoResidente::TIPOS)],
            'activo' => ['sometimes', 'boolean'],
        ]);

        if (! in_array((int) $validated['immobile_id'], $immobileIds, true)) {
            abort(403, 'Solo puedes asignar vehículos a tus unidades.');
        }

        $immobile = $immobiliUsuario->firstWhere('id', (int) $validated['immobile_id']);

        $vehiculo->update([
            'condominio_id' => $immobile->condominio_id,
            'immobile_id' => $immobile->id,
            'placa' => strtoupper(trim($validated['placa'])),
            'marca' => isset($validated['marca']) && trim((string) $validated['marca']) !== '' ? trim((string) $validated['marca']) : null,
            'modelo' => isset($validated['modelo']) && trim((string) $validated['modelo']) !== '' ? trim((string) $validated['modelo']) : null,
            'color' => isset($validated['color']) && trim((string) $validated['color']) !== '' ? trim((string) $validated['color']) : null,
            'tipo' => $validated['tipo'],
            'activo' => (bool) ($validated['activo'] ?? true),
        ]);

        return redirect()->back()->with($this->flashSuccess('Vehículo actualizado correctamente.'));
    }

    public function destroyVehiculo(Request $request, VehiculoResidente $vehiculo): RedirectResponse
    {
        $user = $request->user();
        $immobileIds = $this->immobiliDelResidente($user)->pluck('id')->all();

        $esPropio = (int) $vehiculo->user_id === (int) $user->id
            || in_array((int) $vehiculo->immobile_id, $immobileIds, true);

        if (! $esPropio) {
            abort(403, 'No tienes permisos para eliminar este vehículo.');
        }

        $vehiculo->delete();

        return redirect()->back()->with($this->flashSuccess('Vehículo eliminado correctamente.'));
    }

    public function invitaciones(Request $request): Response
    {
        $user = $request->user();
        $immobiliUsuario = $this->immobiliDelResidente($user);
        $immobileIds = $immobiliUsuario->pluck('id')->all();

        $invitaciones = InvitacionVisita::query()
            ->with([
                'condominio:id,nome',
                'immobile:id,condominio_id,interno,nome,codice_immobile',
            ])
            ->where(function ($q) use ($user, $immobileIds) {
                $q->where('user_id', $user->id);
                if ($immobileIds !== []) {
                    $q->orWhereIn('immobile_id', $immobileIds);
                }
            })
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id')
            ->get()
            ->map(function (InvitacionVisita $inv): array {
                return [
                    'id' => $inv->id,
                    'condominio_nome' => $inv->condominio?->nome ?? '—',
                    'immobile_id' => $inv->immobile_id,
                    'immobile_label' => $inv->immobile?->etichetta_estesa ?? '—',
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
                    'estado' => $inv->estadoEfectivo(),
                    'asistio_en' => $inv->asistio_en?->format('d/m/Y H:i'),
                    'puede_cancelar' => $inv->estado === InvitacionVisita::ESTADO_ACTIVA,
                ];
            })
            ->values()
            ->all();

        return Inertia::render('accesos/PortalInvitaciones', [
            'invitaciones' => $invitaciones,
            'immobili' => $this->serializeImmobili($immobiliUsuario),
            'tipos_documento' => InvitacionVisita::TIPOS_DOCUMENTO,
            'motivos' => InvitacionVisita::MOTIVOS,
        ]);
    }

    public function storeInvitacion(Request $request): RedirectResponse
    {
        $user = $request->user();
        $immobiliUsuario = $this->immobiliDelResidente($user);
        $immobileIds = $immobiliUsuario->pluck('id')->all();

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

        if (! in_array((int) $validated['immobile_id'], $immobileIds, true)) {
            abort(403, 'Solo puedes crear invitaciones para tus unidades asignadas.');
        }

        $immobile = $immobiliUsuario->firstWhere('id', (int) $validated['immobile_id']);

        $acompanantes = [];
        foreach (($validated['acompanantes'] ?? []) as $item) {
            $nombre = trim((string) ($item['nombre'] ?? ''));
            $documento = trim((string) ($item['documento'] ?? ''));
            if ($nombre !== '' && $documento !== '') {
                $acompanantes[] = [
                    'nombre' => $nombre,
                    'documento' => $documento,
                ];
            }
        }

        $placa = isset($validated['placa_vehiculo']) && trim((string) $validated['placa_vehiculo']) !== ''
            ? strtoupper(trim((string) $validated['placa_vehiculo']))
            : null;

        $invitacion = InvitacionVisita::create([
            'condominio_id' => $immobile->condominio_id,
            'immobile_id' => $immobile->id,
            'user_id' => $user->id,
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
            'registrado_por' => $user->id,
        ]);

        return redirect()->back()->with(
            $this->flashSuccess("Invitación creada. Código de acceso: {$invitacion->codigo_acceso}")
        );
    }

    public function cancelarInvitacion(Request $request, InvitacionVisita $invitacion): RedirectResponse
    {
        $user = $request->user();
        $immobileIds = $this->immobiliDelResidente($user)->pluck('id')->all();

        $esPropia = (int) $invitacion->user_id === (int) $user->id
            || in_array((int) $invitacion->immobile_id, $immobileIds, true);

        if (! $esPropia) {
            abort(403, 'No tienes permisos para cancelar esta invitación.');
        }

        if ($invitacion->estado === InvitacionVisita::ESTADO_USADA) {
            return redirect()->back()->with($this->flashError('No puedes cancelar una invitación que ya fue utilizada.'));
        }

        $invitacion->update([
            'estado' => InvitacionVisita::ESTADO_CANCELADA,
        ]);

        return redirect()->back()->with($this->flashSuccess('Tu invitación ha sido cancelada.'));
    }

    public function paquetes(Request $request): Response
    {
        $user = $request->user();
        $immobiliUsuario = $this->immobiliDelResidente($user);
        $immobileIds = $immobiliUsuario->pluck('id')->all();

        $paquetes = $immobileIds === []
            ? []
            : PaqueteConserjeria::query()
                ->with([
                    'condominio:id,nome',
                    'immobile:id,condominio_id,interno,nome,codice_immobile',
                ])
                ->whereIn('immobile_id', $immobileIds)
                ->orderByRaw("CASE WHEN estado = 'en_conserjeria' THEN 0 ELSE 1 END")
                ->orderByDesc('hora_llegada')
                ->orderByDesc('id')
                ->get()
                ->map(fn (PaqueteConserjeria $p): array => [
                    'id' => $p->id,
                    'condominio_nome' => $p->condominio?->nome ?? '—',
                    'immobile_id' => $p->immobile_id,
                    'immobile_label' => $p->immobile?->etichetta_estesa ?? '—',
                    'descripcion' => $p->descripcion,
                    'remitente' => $p->remitente,
                    'recibido_por' => $p->recibido_por,
                    'hora_llegada_label' => $p->hora_llegada?->format('d/m/Y H:i') ?? '—',
                    'estado' => $p->estado,
                    'hora_entrega_label' => $p->hora_entrega?->format('d/m/Y H:i'),
                    'recogido_por' => $p->recogido_por,
                    'observaciones' => $p->observaciones,
                ])
                ->values()
                ->all();

        return Inertia::render('conserjeria/PortalPaquetes', [
            'paquetes' => $paquetes,
            'immobili' => $this->serializeImmobili($immobiliUsuario),
        ]);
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
     * @return array<int, array{id: int, condominio_id: int, condominio_nome: string, label: string}>
     */
    protected function serializeImmobili(Collection $immobiliUsuario): array
    {
        return $immobiliUsuario->map(fn (Immobile $i): array => [
            'id' => $i->id,
            'condominio_id' => $i->condominio_id,
            'condominio_nome' => $i->condominio?->nome ?? '—',
            'label' => $i->etichetta_estesa,
        ])->values()->all();
    }
}
