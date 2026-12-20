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
use App\Models\PaqueteConserjeria;
use App\Traits\HandleFlashMessages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaqueteConserjeriaController extends Controller
{
    use HandleFlashMessages;

    public function index(Request $request): Response
    {
        $this->autorizarGestion($request);

        $condominioId = $request->integer('condominio_id') ?: null;
        $estado = $request->filled('estado') ? (string) $request->input('estado') : null;
        $search = trim((string) $request->input('search', ''));

        $query = PaqueteConserjeria::query()
            ->with([
                'condominio:id,nome',
                'immobile:id,condominio_id,interno,nome,codice_immobile',
                'registradoPor:id,name',
            ])
            ->orderByRaw("CASE WHEN estado = 'en_conserjeria' THEN 0 ELSE 1 END")
            ->orderByDesc('hora_llegada')
            ->orderByDesc('id');

        if ($condominioId !== null) {
            $query->where('condominio_id', $condominioId);
        }

        if ($estado !== null) {
            $query->where('estado', $estado);
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like) {
                $q->where('descripcion', 'like', $like)
                    ->orWhere('remitente', 'like', $like)
                    ->orWhere('recibido_por', 'like', $like)
                    ->orWhere('recogido_por', 'like', $like)
                    ->orWhereHas('immobile', function ($qi) use ($like) {
                        $qi->where('interno', 'like', $like)
                            ->orWhere('nome', 'like', $like)
                            ->orWhere('codice_immobile', 'like', $like);
                    });
            });
        }

        $paquetes = $query->get()->map(fn (PaqueteConserjeria $p): array => [
            'id' => $p->id,
            'condominio_id' => $p->condominio_id,
            'condominio_nome' => $p->condominio?->nome ?? '—',
            'immobile_id' => $p->immobile_id,
            'immobile_label' => $p->immobile?->etichetta_estesa ?? '—',
            'descripcion' => $p->descripcion,
            'remitente' => $p->remitente,
            'recibido_por' => $p->recibido_por,
            'hora_llegada' => $p->hora_llegada?->format('Y-m-d\TH:i'),
            'hora_llegada_label' => $p->hora_llegada?->format('d/m/Y H:i') ?? '—',
            'estado' => $p->estado,
            'hora_entrega' => $p->hora_entrega?->format('d/m/Y H:i'),
            'recogido_por' => $p->recogido_por,
            'observaciones' => $p->observaciones,
            'registrado_por' => $p->registradoPor?->name ?? '—',
        ])->values()->all();

        $statsBase = PaqueteConserjeria::query()
            ->when($condominioId !== null, fn ($q) => $q->where('condominio_id', $condominioId));

        $stats = [
            'en_conserjeria' => (clone $statsBase)->where('estado', PaqueteConserjeria::ESTADO_EN_CONSERJERIA)->count(),
            'entregados' => (clone $statsBase)->where('estado', PaqueteConserjeria::ESTADO_ENTREGADO)->count(),
            'hoy' => (clone $statsBase)->whereDate('hora_llegada', now()->toDateString())->count(),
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

        return Inertia::render('conserjeria/PaquetesIndex', [
            'paquetes' => $paquetes,
            'stats' => $stats,
            'condominios' => $condominios,
            'immobili' => $immobili,
            'usuario_actual' => $request->user()?->name ?? '',
            'filters' => [
                'condominio_id' => $condominioId,
                'estado' => $estado,
                'search' => $search,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->autorizarGestion($request);

        $validated = $request->validate([
            'immobile_id' => ['required', 'integer', 'exists:immobili,id'],
            'descripcion' => ['required', 'string', 'max:255'],
            'remitente' => ['nullable', 'string', 'max:255'],
            'recibido_por' => ['required', 'string', 'max:255'],
            'hora_llegada' => ['nullable', 'date'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ]);

        $immobile = Immobile::findOrFail($validated['immobile_id']);

        PaqueteConserjeria::create([
            'condominio_id' => $immobile->condominio_id,
            'immobile_id' => $immobile->id,
            'descripcion' => trim($validated['descripcion']),
            'remitente' => isset($validated['remitente']) && trim((string) $validated['remitente']) !== '' ? trim((string) $validated['remitente']) : null,
            'recibido_por' => trim($validated['recibido_por']),
            'hora_llegada' => $validated['hora_llegada'] ?? now(),
            'estado' => PaqueteConserjeria::ESTADO_EN_CONSERJERIA,
            'observaciones' => isset($validated['observaciones']) && trim((string) $validated['observaciones']) !== '' ? trim((string) $validated['observaciones']) : null,
            'registrado_por' => $request->user()->id,
        ]);

        return redirect()->back()->with($this->flashSuccess('Paquete registrado en conserjería correctamente.'));
    }

    public function marcarEntregado(Request $request, PaqueteConserjeria $paquete): RedirectResponse
    {
        $this->autorizarGestion($request);

        if (! $paquete->estaEnConserjeria()) {
            return redirect()->back()->with($this->flashError('Este paquete ya fue marcado como entregado.'));
        }

        $validated = $request->validate([
            'recogido_por' => ['required', 'string', 'max:255'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ]);

        $paquete->update([
            'estado' => PaqueteConserjeria::ESTADO_ENTREGADO,
            'hora_entrega' => now(),
            'recogido_por' => trim($validated['recogido_por']),
            'observaciones' => array_key_exists('observaciones', $validated) && trim((string) $validated['observaciones']) !== ''
                ? trim((string) $validated['observaciones'])
                : $paquete->observaciones,
        ]);

        return redirect()->back()->with($this->flashSuccess('Entrega de paquete registrada correctamente.'));
    }

    public function destroy(Request $request, PaqueteConserjeria $paquete): RedirectResponse
    {
        $this->autorizarGestion($request);

        $paquete->delete();

        return redirect()->back()->with($this->flashSuccess('Registro de paquete eliminado.'));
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
            abort(403, 'No tienes permisos para administrar la paquetería de conserjería.');
        }
    }
}
