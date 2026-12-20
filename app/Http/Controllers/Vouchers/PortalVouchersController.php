<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Http\Controllers\Vouchers;

use App\Http\Controllers\Controller;
use App\Models\Immobile;
use App\Models\User;
use App\Models\VoucherPago;
use App\Traits\HandleFlashMessages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PortalVouchersController extends Controller
{
    use HandleFlashMessages;

    /**
     * Portal de residentes: listado de comprobantes de pago de sus propias unidades.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $anagrafica = $user?->anagrafica;

        if (! $anagrafica) {
            return Inertia::render('vouchers/PortalVouchers', [
                'vouchers' => [],
                'immobili' => [],
                'bancos' => VoucherPago::BANCOS,
                'periodoActual' => now()->format('Y-m'),
                'fechaActual' => now()->format('Y-m-d'),
                'sinAnagrafica' => true,
            ]);
        }

        $immobiliUsuario = $this->immobiliDelResidente($user);
        $immobileIds = $immobiliUsuario->pluck('id')->all();

        $vouchers = [];
        if ($immobileIds !== []) {
            $vouchers = VoucherPago::query()
                ->whereIn('immobile_id', $immobileIds)
                ->with([
                    'condominio:id,nome',
                    'immobile:id,condominio_id,nome,interno,codice_immobile',
                    'revisadoPor:id,name',
                ])
                ->orderByDesc('fecha_pago')
                ->orderByDesc('id')
                ->get()
                ->map(fn (VoucherPago $v): array => [
                    'id' => $v->id,
                    'condominio_nome' => $v->condominio?->nome ?? '—',
                    'immobile_id' => $v->immobile_id,
                    'immobile_label' => $v->immobile?->etichetta_estesa ?? ('Unidad #' . $v->immobile_id),
                    'periodo' => $v->periodo,
                    'banco' => $v->banco,
                    'numero_operacion' => $v->numero_operacion,
                    'fecha_pago' => $v->fecha_pago?->format('Y-m-d'),
                    'fecha_pago_label' => $v->fecha_pago?->format('d/m/Y') ?? '—',
                    'monto' => (float) $v->monto,
                    'has_comprobante' => filled($v->comprobante_path),
                    'comprobante_url' => filled($v->comprobante_path) ? url("/vouchers/{$v->id}/comprobante") : null,
                    'estado' => $v->estado,
                    'comentario_residente' => $v->comentario_residente,
                    'comentario_admin' => $v->comentario_admin,
                    'revisado_por_nombre' => $v->revisadoPor?->name,
                    'revisado_en' => $v->revisado_en?->format('d/m/Y H:i'),
                ])
                ->values()
                ->all();
        }

        return Inertia::render('vouchers/PortalVouchers', [
            'vouchers' => $vouchers,
            'immobili' => $immobiliUsuario->map(fn (Immobile $i): array => [
                'id' => $i->id,
                'condominio_id' => $i->condominio_id,
                'condominio_nome' => $i->condominio?->nome ?? '—',
                'label' => $i->etichetta_estesa,
            ])->values()->all(),
            'bancos' => VoucherPago::BANCOS,
            'periodoActual' => now()->format('Y-m'),
            'fechaActual' => now()->format('Y-m-d'),
            'sinAnagrafica' => false,
        ]);
    }

    /**
     * Registra un nuevo comprobante de pago para una unidad perteneciente al residente.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'immobile_id' => ['required', 'integer', 'exists:immobili,id'],
            'periodo' => ['required', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'banco' => ['required', 'string', Rule::in(VoucherPago::BANCOS)],
            'numero_operacion' => ['required', 'string', 'max:100'],
            'fecha_pago' => ['required', 'date'],
            'monto' => ['required', 'numeric', 'gt:0', 'max:999999999.99'],
            'comentario_residente' => ['nullable', 'string', 'max:1000'],
            'comprobante' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'immobile_id.required' => 'Debe seleccionar una unidad inmobiliaria.',
            'periodo.regex' => 'El periodo debe tener el formato AAAA-MM (ejemplo: 2026-12).',
            'banco.in' => 'Seleccione una entidad bancaria o billetera válida.',
            'numero_operacion.required' => 'Debe ingresar el número de operación.',
            'fecha_pago.required' => 'Debe indicar la fecha del pago.',
            'monto.gt' => 'El monto debe ser mayor a cero.',
            'comprobante.mimes' => 'El comprobante debe ser una imagen (JPG, PNG, WebP) o PDF.',
            'comprobante.max' => 'El archivo no puede superar los 5 MB.',
        ]);

        $immobiliUsuario = $this->immobiliDelResidente($user);
        /** @var Immobile|null $immobile */
        $immobile = $immobiliUsuario->firstWhere('id', (int) $validated['immobile_id']);

        if (! $immobile) {
            abort(403, 'Solo puedes registrar comprobantes para tus unidades asignadas.');
        }

        $comprobantePath = null;
        if ($request->hasFile('comprobante')) {
            $comprobantePath = $request->file('comprobante')->store(
                sprintf('vouchers/%d/%d', $immobile->condominio_id, $immobile->id),
                VoucherPagoController::diskName()
            );
        }

        VoucherPago::create([
            'condominio_id' => $immobile->condominio_id,
            'immobile_id' => $immobile->id,
            'user_id' => $user->id,
            'periodo' => (string) $validated['periodo'],
            'banco' => (string) $validated['banco'],
            'numero_operacion' => trim((string) $validated['numero_operacion']),
            'fecha_pago' => (string) $validated['fecha_pago'],
            'monto' => round((float) $validated['monto'], 2),
            'comprobante_path' => $comprobantePath,
            'estado' => VoucherPago::ESTADO_PENDIENTE,
            'comentario_residente' => isset($validated['comentario_residente']) && trim((string) $validated['comentario_residente']) !== ''
                ? trim((string) $validated['comentario_residente'])
                : null,
        ]);

        return redirect()->back()->with(
            $this->flashSuccess('Comprobante registrado correctamente. Queda pendiente de revisión por la administración.')
        );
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
}
