<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Http\Controllers\Vouchers;

use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Condominio;
use App\Models\VoucherPago;
use App\Traits\HandleFlashMessages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VoucherPagoController extends Controller
{
    use HandleFlashMessages;

    public static function diskName(): string
    {
        return config('filesystems.disks.private') !== null ? 'private' : 'local';
    }

    /**
     * Cola de conciliación de comprobantes de pago para la administración.
     */
    public function index(Request $request): Response
    {
        $this->autorizarGestion($request);

        $condominioId = $request->integer('condominio_id') ?: null;
        $periodo = $request->filled('periodo') && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->input('periodo'))
            ? (string) $request->input('periodo')
            : null;
        $estado = $request->filled('estado') && in_array((string) $request->input('estado'), VoucherPago::ESTADOS, true)
            ? (string) $request->input('estado')
            : null;
        $banco = $request->filled('banco') && in_array((string) $request->input('banco'), VoucherPago::BANCOS, true)
            ? (string) $request->input('banco')
            : null;
        $search = trim((string) $request->input('search', ''));

        $query = VoucherPago::query()
            ->with([
                'condominio:id,nome',
                'immobile:id,condominio_id,nome,interno,codice_immobile',
                'user:id,name,email',
                'revisadoPor:id,name',
            ])
            ->orderByRaw("CASE estado WHEN 'pendiente' THEN 0 WHEN 'procesado' THEN 1 ELSE 2 END")
            ->orderByDesc('fecha_pago')
            ->orderByDesc('id');

        if ($condominioId !== null) {
            $query->where('condominio_id', $condominioId);
        }

        if ($periodo !== null) {
            $query->where('periodo', $periodo);
        }

        if ($estado !== null) {
            $query->where('estado', $estado);
        }

        if ($banco !== null) {
            $query->where('banco', $banco);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('numero_operacion', 'like', "%{$search}%")
                    ->orWhereHas('immobile', function ($iq) use ($search) {
                        $iq->where('nome', 'like', "%{$search}%")
                            ->orWhere('interno', 'like', "%{$search}%")
                            ->orWhere('codice_immobile', 'like', "%{$search}%");
                    })
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $vouchers = $query->get()->map(fn (VoucherPago $v): array => [
            'id' => $v->id,
            'condominio_id' => $v->condominio_id,
            'condominio_nome' => $v->condominio?->nome ?? '—',
            'immobile_id' => $v->immobile_id,
            'immobile_label' => $v->immobile?->etichetta_estesa ?? ('Unidad #' . $v->immobile_id),
            'user_id' => $v->user_id,
            'residente_nombre' => $v->user?->name ?? '—',
            'residente_email' => $v->user?->email ?? '',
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
            'created_at' => $v->created_at?->format('d/m/Y H:i'),
        ])->values()->all();

        $statsBase = VoucherPago::query()
            ->when($condominioId !== null, fn ($q) => $q->where('condominio_id', $condominioId))
            ->when($periodo !== null, fn ($q) => $q->where('periodo', $periodo));

        $stats = [
            'pendientes' => (clone $statsBase)->where('estado', VoucherPago::ESTADO_PENDIENTE)->count(),
            'procesados' => (clone $statsBase)->where('estado', VoucherPago::ESTADO_PROCESADO)->count(),
            'rechazados' => (clone $statsBase)->where('estado', VoucherPago::ESTADO_RECHAZADO)->count(),
            'monto_pendiente' => (float) ((clone $statsBase)->where('estado', VoucherPago::ESTADO_PENDIENTE)->sum('monto') ?? 0),
            'monto_procesado' => (float) ((clone $statsBase)->where('estado', VoucherPago::ESTADO_PROCESADO)->sum('monto') ?? 0),
        ];

        $condomini = Condominio::query()
            ->orderBy('nome')
            ->get(['id', 'nome'])
            ->map(fn (Condominio $c): array => ['id' => $c->id, 'nome' => $c->nome])
            ->values()
            ->all();

        return Inertia::render('vouchers/VouchersIndex', [
            'vouchers' => $vouchers,
            'stats' => $stats,
            'condomini' => $condomini,
            'bancos' => VoucherPago::BANCOS,
            'filters' => [
                'condominio_id' => $condominioId,
                'periodo' => $periodo,
                'estado' => $estado,
                'banco' => $banco,
                'search' => $search,
            ],
            'periodoActual' => now()->format('Y-m'),
        ]);
    }

    /**
     * Marca un comprobante pendiente como procesado/conciliado.
     */
    public function procesar(Request $request, VoucherPago $voucher): RedirectResponse
    {
        $this->autorizarGestion($request);

        $validated = $request->validate([
            'comentario_admin' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($voucher->estado !== VoucherPago::ESTADO_PENDIENTE) {
            return redirect()->back()->with($this->flashError('Solo se pueden procesar comprobantes en estado pendiente.'));
        }

        $voucher->update([
            'estado' => VoucherPago::ESTADO_PROCESADO,
            'comentario_admin' => isset($validated['comentario_admin']) && trim((string) $validated['comentario_admin']) !== ''
                ? trim((string) $validated['comentario_admin'])
                : null,
            'revisado_por' => $request->user()->id,
            'revisado_en' => now(),
        ]);

        return redirect()->back()->with($this->flashSuccess('Comprobante marcado como procesado correctamente.'));
    }

    /**
     * Marca un comprobante pendiente como rechazado.
     */
    public function rechazar(Request $request, VoucherPago $voucher): RedirectResponse
    {
        $this->autorizarGestion($request);

        $validated = $request->validate([
            'comentario_admin' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($voucher->estado !== VoucherPago::ESTADO_PENDIENTE) {
            return redirect()->back()->with($this->flashError('Solo se pueden rechazar comprobantes en estado pendiente.'));
        }

        $voucher->update([
            'estado' => VoucherPago::ESTADO_RECHAZADO,
            'comentario_admin' => isset($validated['comentario_admin']) && trim((string) $validated['comentario_admin']) !== ''
                ? trim((string) $validated['comentario_admin'])
                : null,
            'revisado_por' => $request->user()->id,
            'revisado_en' => now(),
        ]);

        return redirect()->back()->with($this->flashSuccess('Comprobante rechazado correctamente.'));
    }

    /**
     * Transmite el archivo adjunto del comprobante desde disco privado
     * si el usuario es administrador/colaborador o propietario de la unidad.
     */
    public function showComprobante(Request $request, VoucherPago $voucher): StreamedResponse
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }

        $esAdmin = $user->hasAnyRole([Role::AMMINISTRATORE->value, Role::COLLABORATORE->value])
            || $user->can(Permission::ACCESS_ADMIN_PANEL->value);

        if (! $esAdmin) {
            $anagrafica = $user->anagrafica;
            $perteneceAlResidente = $anagrafica !== null
                && $anagrafica->immobili()->where('immobili.id', $voucher->immobile_id)->exists();

            if (! $perteneceAlResidente) {
                abort(403, 'No tienes permisos para ver este comprobante.');
            }
        }

        $disk = self::diskName();
        if (! filled($voucher->comprobante_path) || ! Storage::disk($disk)->exists($voucher->comprobante_path)) {
            abort(404, 'Comprobante no encontrado.');
        }

        return Storage::disk($disk)->response($voucher->comprobante_path);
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
            abort(403, 'No tienes permisos para gestionar los comprobantes de pago.');
        }
    }
}
