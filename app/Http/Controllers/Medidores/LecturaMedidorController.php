<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Http\Controllers\Medidores;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Condominio;
use App\Models\LecturaMedidor;
use App\Models\Medidor;
use App\Services\LecturaMedidorService;
use App\Traits\HandleFlashMessages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LecturaMedidorController extends Controller
{
    use HandleFlashMessages;

    public function __construct(
        private LecturaMedidorService $service
    ) {}

    /**
     * Registra una lectura individual para un medidor.
     */
    public function store(Request $request, Medidor $medidor): RedirectResponse
    {
        $validated = $request->validate([
            'periodo' => ['required', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'fecha_lectura' => ['required', 'date'],
            'lectura_actual' => ['required', 'numeric', 'min:0'],
            'precio_unitario' => ['nullable', 'numeric', 'min:0', 'max:999999.9999'],
            'es_reemplazo_medidor' => ['sometimes', 'boolean'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
            'foto' => ['nullable', 'image', 'max:5120'],
        ], [
            'periodo.regex' => 'El periodo debe tener el formato AAAA-MM (ejemplo: 2026-04).',
            'fecha_lectura.required' => 'Debe indicar la fecha de lectura.',
            'lectura_actual.required' => 'Debe ingresar la lectura actual.',
            'lectura_actual.min' => 'La lectura actual no puede ser negativa.',
            'foto.image' => 'La evidencia debe ser una imagen válida (JPG, PNG o WebP).',
            'foto.max' => 'La imagen de evidencia no puede superar los 5 MB.',
        ]);

        $this->service->registrarLectura(
            $medidor,
            $validated,
            $request->user(),
            $request->file('foto')
        );

        return redirect()->back()->with($this->flashSuccess('Lectura registrada correctamente.'));
    }

    /**
     * Muestra la pantalla de carga masiva mensual por condominio y periodo.
     */
    public function bulkForm(Request $request): Response
    {
        $condomini = Condominio::query()
            ->orderBy('nome')
            ->get(['id', 'nome']);

        $selectedCondominioId = $request->filled('condominio_id')
            ? (int) $request->input('condominio_id')
            : ($condomini->first()?->id);

        $periodo = $request->filled('periodo') && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->input('periodo'))
            ? (string) $request->input('periodo')
            : now()->format('Y-m');

        $tipo = $request->filled('tipo') && in_array((string) $request->input('tipo'), Medidor::TIPOS, true)
            ? (string) $request->input('tipo')
            : null;

        $medidores = collect();

        if ($selectedCondominioId !== null) {
            $query = Medidor::query()
                ->where('condominio_id', $selectedCondominioId)
                ->where('activo', true)
                ->with([
                    'immobile:id,condominio_id,nome,interno,codice_immobile',
                    'ultimaLecturaValidada',
                    'lecturas' => fn ($q) => $q->where('periodo', $periodo)->orderByDesc('id'),
                ]);

            if ($tipo !== null) {
                $query->where('tipo', $tipo);
            }

            $medidores = $query
                ->orderBy('immobile_id')
                ->orderBy('tipo')
                ->orderBy('codigo')
                ->get()
                ->map(function (Medidor $m): array {
                    $ultima = $m->ultimaLecturaValidada;
                    $lecturaDelPeriodo = $m->lecturas->first();

                    return [
                        'id' => $m->id,
                        'immobile_label' => $m->immobile?->etichetta_estesa ?? ('Unidad #' . $m->immobile_id),
                        'tipo' => $m->tipo,
                        'codigo' => $m->codigo,
                        'unidad_medida' => $m->unidad_medida,
                        'lectura_anterior' => $ultima ? (float) $ultima->lectura_actual : (float) $m->lectura_inicial,
                        'ultima_fecha' => $ultima?->fecha_lectura?->format('Y-m-d'),
                        'ya_registrado_periodo' => $lecturaDelPeriodo !== null,
                        'lectura_periodo_valor' => $lecturaDelPeriodo ? (float) $lecturaDelPeriodo->lectura_actual : null,
                    ];
                })
                ->values();
        }

        return Inertia::render('medidores/LecturasMasivas', [
            'condomini' => $condomini,
            'selectedCondominioId' => $selectedCondominioId,
            'periodo' => $periodo,
            'tipo' => $tipo,
            'fechaActual' => now()->format('Y-m-d'),
            'defaultPrecioUnitario' => LecturaMedidor::DEFAULT_PRECIO_UNITARIO,
            'medidores' => $medidores,
        ]);
    }

    /**
     * Registra un lote de lecturas mensuales para un condominio.
     */
    public function storeBatch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'condominio_id' => ['required', 'integer', 'exists:condomini,id'],
            'periodo' => ['required', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'fecha_lectura' => ['required', 'date'],
            'precio_unitario' => ['nullable', 'numeric', 'min:0', 'max:999999.9999'],
            'lecturas' => ['required', 'array', 'min:1'],
            'lecturas.*.medidor_id' => ['required', 'integer', 'exists:medidores,id'],
            'lecturas.*.lectura_actual' => ['nullable', 'numeric', 'min:0'],
            'lecturas.*.precio_unitario' => ['nullable', 'numeric', 'min:0', 'max:999999.9999'],
            'lecturas.*.es_reemplazo_medidor' => ['sometimes', 'boolean'],
            'lecturas.*.observaciones' => ['nullable', 'string', 'max:500'],
        ], [
            'condominio_id.required' => 'Debe seleccionar un condominio.',
            'periodo.regex' => 'El periodo debe tener el formato AAAA-MM.',
            'fecha_lectura.required' => 'Debe indicar la fecha de lectura.',
            'lecturas.required' => 'Debe enviar al menos una lectura.',
        ]);

        $condominio = Condominio::findOrFail((int) $validated['condominio_id']);

        $creadas = $this->service->registrarLecturasMasivas(
            $condominio,
            $validated['periodo'],
            $validated['fecha_lectura'],
            $validated['lecturas'],
            $request->user(),
            isset($validated['precio_unitario']) ? (float) $validated['precio_unitario'] : null
        );

        return redirect()->back()->with(
            $this->flashSuccess(sprintf(
                'Se registraron %d lectura(s) para el periodo %s.',
                count($creadas),
                $validated['periodo']
            ))
        );
    }

    /**
     * Muestra el historial cronológico de lecturas de un medidor.
     */
    public function showHistory(Request $request, Medidor $medidor): Response
    {
        $medidor->load([
            'condominio:id,nome',
            'immobile:id,condominio_id,nome,interno,codice_immobile',
            'ultimaLecturaValidada',
        ]);

        $periodo = $request->filled('periodo') ? (string) $request->input('periodo') : null;
        $estado = $request->filled('estado') ? (string) $request->input('estado') : null;

        $query = $medidor->lecturas()
            ->with('registrador:id,name')
            ->orderByDesc('fecha_lectura')
            ->orderByDesc('id');

        if ($periodo !== null) {
            $query->where('periodo', $periodo);
        }

        if ($estado !== null && in_array($estado, LecturaMedidor::ESTADOS, true)) {
            $query->where('estado', $estado);
        }

        $lecturas = $query->get()->map(fn (LecturaMedidor $l): array => [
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
            'registrado_por_nombre' => $l->registrador?->name ?? 'Sistema',
            'observaciones' => $l->observaciones,
            'created_at' => $l->created_at?->format('Y-m-d H:i'),
        ])->values();

        return Inertia::render('medidores/MedidorHistorial', [
            'medidor' => [
                'id' => $medidor->id,
                'condominio_id' => $medidor->condominio_id,
                'condominio_nome' => $medidor->condominio?->nome,
                'immobile_id' => $medidor->immobile_id,
                'immobile_label' => $medidor->immobile?->etichetta_estesa ?? ('Unidad #' . $medidor->immobile_id),
                'tipo' => $medidor->tipo,
                'codigo' => $medidor->codigo,
                'unidad_medida' => $medidor->unidad_medida,
                'lectura_inicial' => (float) $medidor->lectura_inicial,
                'ultima_lectura' => $medidor->valorUltimaLectura(),
                'activo' => (bool) $medidor->activo,
                'notas' => $medidor->notas,
            ],
            'lecturas' => $lecturas,
            'filters' => [
                'periodo' => $periodo,
                'estado' => $estado,
            ],
            'periodoActual' => now()->format('Y-m'),
            'fechaActual' => now()->format('Y-m-d'),
            'defaultPrecioUnitario' => LecturaMedidor::DEFAULT_PRECIO_UNITARIO,
        ]);
    }

    /**
     * Valida o rechaza una lectura pendiente (por ejemplo, reportada por un residente).
     */
    public function updateEstado(Request $request, LecturaMedidor $lectura): RedirectResponse
    {
        $validated = $request->validate([
            'estado' => ['required', 'string', Rule::in([LecturaMedidor::ESTADO_VALIDADA, LecturaMedidor::ESTADO_RECHAZADA])],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->service->actualizarEstado($lectura, $validated['estado'], $validated['observaciones'] ?? null);

        $mensaje = $validated['estado'] === LecturaMedidor::ESTADO_VALIDADA
            ? 'Lectura validada correctamente.'
            : 'Lectura rechazada.';

        return redirect()->back()->with($this->flashSuccess($mensaje));
    }

    /**
     * Exporta las lecturas y consumos filtrados en formato CSV (UTF-8 con BOM para Excel).
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $condominioId = $request->filled('condominio_id') ? (int) $request->input('condominio_id') : null;
        $periodo = $request->filled('periodo') ? (string) $request->input('periodo') : null;
        $tipo = $request->filled('tipo') && in_array((string) $request->input('tipo'), Medidor::TIPOS, true)
            ? (string) $request->input('tipo')
            : null;

        $query = LecturaMedidor::query()
            ->with([
                'medidor.condominio:id,nome',
                'medidor.immobile:id,condominio_id,nome,interno,codice_immobile',
            ])
            ->whereHas('medidor', function ($mq) use ($condominioId, $tipo) {
                if ($condominioId !== null) {
                    $mq->where('condominio_id', $condominioId);
                }
                if ($tipo !== null) {
                    $mq->where('tipo', $tipo);
                }
            })
            ->orderByDesc('periodo')
            ->orderByDesc('fecha_lectura')
            ->orderBy('medidor_id');

        if ($periodo !== null) {
            $query->where('periodo', $periodo);
        }

        $lecturas = $query->get();

        $parts = ['lecturas-medidores'];
        if ($condominioId !== null) {
            $parts[] = 'condominio-' . $condominioId;
        }
        if ($periodo !== null) {
            $parts[] = preg_replace('/[^0-9\-]/', '', $periodo);
        }
        $filename = implode('_', $parts) . '.csv';

        return response()->streamDownload(function () use ($lecturas): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // BOM UTF-8 para compatibilidad con Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Condominio',
                'Unidad',
                'Tipo',
                'Codigo Medidor',
                'Unidad Medida',
                'Periodo',
                'Fecha Lectura',
                'Lectura Anterior',
                'Lectura Actual',
                'Consumo',
                'Precio Unitario',
                'Monto Calculado',
                'Reemplazo Medidor',
                'Estado',
                'Observaciones',
            ]);

            foreach ($lecturas as $lectura) {
                $medidor = $lectura->medidor;
                fputcsv($handle, [
                    $medidor?->condominio?->nome ?? '',
                    $medidor?->immobile?->etichetta_estesa ?? '',
                    $medidor?->tipo ?? '',
                    $medidor?->codigo ?? '',
                    $medidor?->unidad_medida ?? '',
                    $lectura->periodo,
                    $lectura->fecha_lectura?->format('Y-m-d') ?? '',
                    number_format((float) $lectura->lectura_anterior, 3, '.', ''),
                    number_format((float) $lectura->lectura_actual, 3, '.', ''),
                    number_format((float) $lectura->consumo, 3, '.', ''),
                    number_format((float) ($lectura->precio_unitario ?? LecturaMedidor::DEFAULT_PRECIO_UNITARIO), 4, '.', ''),
                    number_format((float) ($lectura->monto_calculado ?? round((float) $lectura->consumo * (float) ($lectura->precio_unitario ?? LecturaMedidor::DEFAULT_PRECIO_UNITARIO), 2)), 2, '.', ''),
                    $lectura->es_reemplazo_medidor ? 'Si' : 'No',
                    $lectura->estado,
                    $lectura->observaciones ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Transmite la fotografía privada de evidencia si el usuario tiene permiso
     * (administrador/colaborador o residente propietario de la unidad).
     */
    public function showPhoto(Request $request, LecturaMedidor $lectura): StreamedResponse
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }

        $esAdmin = $user->hasAnyRole([Role::AMMINISTRATORE->value, Role::COLLABORATORE->value])
            || $user->can('Accesso pannello amministratore');

        if (! $esAdmin) {
            $lectura->loadMissing('medidor');
            $anagrafica = $user->anagrafica;
            $perteneceAlResidente = $anagrafica !== null
                && $lectura->medidor !== null
                && $anagrafica->immobili()->where('immobili.id', $lectura->medidor->immobile_id)->exists();

            if (! $perteneceAlResidente) {
                abort(403, 'No tiene permisos para ver esta fotografía.');
            }
        }

        $disk = $this->service->diskName();
        if (! filled($lectura->foto_path) || ! Storage::disk($disk)->exists($lectura->foto_path)) {
            abort(404, 'Fotografía no encontrada.');
        }

        return Storage::disk($disk)->response($lectura->foto_path);
    }
}
