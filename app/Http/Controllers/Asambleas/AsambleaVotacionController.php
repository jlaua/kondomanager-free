<?php

namespace App\Http\Controllers\Asambleas;

use App\Http\Controllers\Controller;
use App\Models\AsambleaVotacion;
use App\Models\AsambleaVotacionElector;
use App\Models\AsambleaVotacionOpcion;
use App\Models\AsambleaVotacionUrna;
use App\Models\Condominio;
use App\Models\Immobile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AsambleaVotacionController extends Controller
{
    public function index(): Response
    {
        $condominios = Condominio::query()
            ->orderBy('nome')
            ->get(['id', 'nome', 'codice_identificativo', 'modo_votacion_default', 'requerir_selfie_dni_default'])
            ->map(fn ($c) => [
                'id' => $c->id,
                'nome' => $c->nome,
                'codice_identificativo' => $c->codice_identificativo,
                'modo_votacion_default' => $c->modo_votacion_default ?? 'alicuota',
                'requerir_selfie_dni_default' => (bool) ($c->requerir_selfie_dni_default ?? false),
            ]);

        $votaciones = AsambleaVotacion::query()
            ->with([
                'condominio:id,nome,modo_votacion_default',
                'opciones',
                'electores' => fn ($q) => $q->orderBy('unidad_texto'),
                'urnas',
            ])
            ->orderByDesc('inicia_en')
            ->get()
            ->map(function (AsambleaVotacion $v) {
                $electores = $v->electores;
                $habilitados = $electores->where('habilitado', true);
                $votaron = $habilitados->whereNotNull('voto_emitido_en');
                $urnas = $v->urnas;

                $totalUnidadesEmitidas = (int) $urnas->sum('peso_unidad');
                $totalAlicuotaEmitida = round((float) $urnas->sum('peso_alicuota'), 4);
                $alicuotaHabilitada = round((float) $habilitados->sum('alicuota_porcentaje'), 4);

                $resultados = $v->opciones->map(function (AsambleaVotacionOpcion $op) use ($urnas, $totalUnidadesEmitidas, $totalAlicuotaEmitida) {
                    $votosOp = $urnas->where('opcion_id', $op->id);
                    $unidades = (int) $votosOp->sum('peso_unidad');
                    $alicuota = round((float) $votosOp->sum('peso_alicuota'), 4);

                    return [
                        'id' => $op->id,
                        'titulo' => $op->titulo,
                        'descripcion' => $op->descripcion,
                        'votos_unidad' => $unidades,
                        'votos_alicuota' => $alicuota,
                        'porcentaje_unidad' => $totalUnidadesEmitidas > 0 ? round(($unidades / $totalUnidadesEmitidas) * 100, 2) : 0,
                        'porcentaje_alicuota' => $totalAlicuotaEmitida > 0 ? round(($alicuota / $totalAlicuotaEmitida) * 100, 2) : 0,
                    ];
                })->values();

                return [
                    'id' => $v->id,
                    'condominio_id' => $v->condominio_id,
                    'condominio_nombre' => $v->condominio?->nome ?? 'Condominio',
                    'titulo' => $v->titulo,
                    'descripcion' => $v->descripcion,
                    'codigo_publico' => $v->codigo_publico,
                    'url_escrutinio' => url('/votacion/'.$v->codigo_publico.'/escrutinio'),
                    'modo_computo' => $v->modo_computo,
                    'inicia_en' => $v->inicia_en?->format('Y-m-d\TH:i'),
                    'termina_en' => $v->termina_en?->format('Y-m-d\TH:i'),
                    'inicia_en_legible' => $v->inicia_en?->format('d/m/Y H:i'),
                    'termina_en_legible' => $v->termina_en?->format('d/m/Y H:i'),
                    'ocultar_resultados_hasta_cierre' => (bool) $v->ocultar_resultados_hasta_cierre,
                    'requerir_selfie_dni' => (bool) $v->requerir_selfie_dni,
                    'puede_editar' => $urnas->count() === 0 && $v->estado !== 'cerrada',
                    'puede_mostrar_resultados' => $v->puedeMostrarResultados(),
                    'esta_en_ventana_activa' => $v->estaEnVentanaActiva(),
                    'estado' => $v->estado,
                    'total_habilitados' => $habilitados->count(),
                    'total_votaron' => $votaron->count(),
                    'alicuota_habilitada' => $alicuotaHabilitada,
                    'total_unidades_emitidas' => $totalUnidadesEmitidas,
                    'total_alicuota_emitida' => $totalAlicuotaEmitida,
                    'resultados' => $resultados,
                    'electores' => $electores->map(fn (AsambleaVotacionElector $e) => [
                        'id' => $e->id,
                        'unidad_texto' => $e->unidad_texto,
                        'nombre_elector' => $e->nombre_elector,
                        'email' => $e->email,
                        'alicuota_porcentaje' => $e->alicuota_porcentaje,
                        'habilitado' => (bool) $e->habilitado,
                        'url_voto' => url('/votacion/'.$v->codigo_publico.'/'.$e->token_acceso),
                        'invitacion_enviada_en' => $e->invitacion_enviada_en?->format('d/m/Y H:i'),
                        'voto_emitido_en' => $e->voto_emitido_en?->format('d/m/Y H:i'),
                        'tiene_selfie_dni' => ! empty($e->selfie_dni_path),
                        'selfie_dni_url' => $e->selfie_dni_path
                            ? route('asambleas.votaciones.electores.selfie-dni', $e->id)
                            : null,
                    ])->values(),
                    'recibos' => $urnas->sortByDesc('emitido_en')->map(fn (AsambleaVotacionUrna $u) => [
                        'codigo_recibo' => $u->codigo_recibo,
                        'opcion_id' => $u->opcion_id,
                        'peso_alicuota' => $u->peso_alicuota,
                        'peso_unidad' => $u->peso_unidad,
                        'emitido_en' => $u->emitido_en?->format('d/m/Y H:i:s'),
                    ])->values(),
                ];
            })
            ->values();

        return Inertia::render('asambleas/VotacionesAdmin', [
            'condominios' => $condominios,
            'votaciones' => $votaciones,
            'flash' => [
                'success' => session('success'),
                'error' => session('error'),
            ],
        ]);
    }

    public function updateCondominioModo(Request $request, Condominio $condominio): RedirectResponse
    {
        $validated = $request->validate([
            'modo_votacion_default' => ['sometimes', 'in:alicuota,unidad'],
            'requerir_selfie_dni_default' => ['sometimes', 'boolean'],
        ]);

        if (! empty($validated)) {
            DB::table('condomini')
                ->where('id', $condominio->id)
                ->update($validated);
        }

        return back()->with('success', 'Configuración de votación actualizada para '.$condominio->nome.'.');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'condominio_id' => ['required', 'integer', 'exists:condomini,id'],
            'titulo' => ['required', 'string', 'max:200'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'modo_computo' => ['required', 'in:alicuota,unidad'],
            'inicia_en' => ['required', 'date'],
            'termina_en' => ['required', 'date', 'after:inicia_en'],
            'ocultar_resultados_hasta_cierre' => ['boolean'],
            'requerir_selfie_dni' => ['boolean'],
            'codigo_publico' => ['nullable', 'string', 'max:60', 'alpha_dash', 'unique:asamblea_votaciones,codigo_publico'],
            'opciones' => ['required', 'array', 'min:2'],
            'opciones.*' => ['required', 'string', 'max:160'],
        ]);

        DB::transaction(function () use ($validated, $request) {
            $votacion = AsambleaVotacion::create([
                'condominio_id' => $validated['condominio_id'],
                'titulo' => $validated['titulo'],
                'descripcion' => $validated['descripcion'] ?? null,
                'codigo_publico' => ! empty($validated['codigo_publico'])
                    ? Str::lower($validated['codigo_publico'])
                    : AsambleaVotacion::generarCodigo(),
                'modo_computo' => $validated['modo_computo'],
                'inicia_en' => $validated['inicia_en'],
                'termina_en' => $validated['termina_en'],
                'ocultar_resultados_hasta_cierre' => (bool) ($validated['ocultar_resultados_hasta_cierre'] ?? true),
                'requerir_selfie_dni' => (bool) ($validated['requerir_selfie_dni'] ?? false),
                'estado' => 'abierta',
                'creado_por' => $request->user()?->id,
            ]);

            foreach (array_values($validated['opciones']) as $idx => $tituloOpcion) {
                $limpio = trim($tituloOpcion);
                if ($limpio === '') {
                    continue;
                }
                AsambleaVotacionOpcion::create([
                    'votacion_id' => $votacion->id,
                    'titulo' => $limpio,
                    'orden' => $idx + 1,
                ]);
            }
        });

        return back()->with('success', 'Votación creada correctamente.');
    }

    public function update(Request $request, AsambleaVotacion $votacion): RedirectResponse
    {
        if ($votacion->urnas()->exists() || $votacion->estado === 'cerrada') {
            return back()->withErrors([
                'titulo' => 'No se puede editar una votación que ya tiene votos emitidos o está cerrada.',
            ]);
        }

        $validated = $request->validate([
            'titulo' => ['required', 'string', 'max:200'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'modo_computo' => ['required', 'in:alicuota,unidad'],
            'inicia_en' => ['required', 'date'],
            'termina_en' => ['required', 'date', 'after:inicia_en'],
            'ocultar_resultados_hasta_cierre' => ['boolean'],
            'requerir_selfie_dni' => ['boolean'],
            'opciones' => ['required', 'array', 'min:2'],
            'opciones.*' => ['required', 'string', 'max:160'],
        ]);

        DB::transaction(function () use ($votacion, $validated) {
            $votacion->update([
                'titulo' => $validated['titulo'],
                'descripcion' => $validated['descripcion'] ?? null,
                'modo_computo' => $validated['modo_computo'],
                'inicia_en' => $validated['inicia_en'],
                'termina_en' => $validated['termina_en'],
                'ocultar_resultados_hasta_cierre' => (bool) ($validated['ocultar_resultados_hasta_cierre'] ?? true),
                'requerir_selfie_dni' => (bool) ($validated['requerir_selfie_dni'] ?? false),
            ]);

            $votacion->opciones()->delete();
            foreach (array_values($validated['opciones']) as $idx => $tituloOpcion) {
                $limpio = trim($tituloOpcion);
                if ($limpio === '') {
                    continue;
                }
                AsambleaVotacionOpcion::create([
                    'votacion_id' => $votacion->id,
                    'titulo' => $limpio,
                    'orden' => $idx + 1,
                ]);
            }
        });

        return back()->with('success', 'Votación actualizada correctamente.');
    }

    public function updateConfig(Request $request, AsambleaVotacion $votacion): RedirectResponse
    {
        $validated = $request->validate([
            'estado' => ['sometimes', 'in:borrador,abierta,cerrada'],
            'modo_computo' => ['sometimes', 'in:alicuota,unidad'],
            'ocultar_resultados_hasta_cierre' => ['sometimes', 'boolean'],
            'requerir_selfie_dni' => ['sometimes', 'boolean'],
        ]);

        $votacion->update($validated);

        return back()->with('success', 'Configuración de votación actualizada.');
    }

    public function verSelfieDni(AsambleaVotacionElector $elector)
    {
        if (empty($elector->selfie_dni_path) || ! Storage::disk('local')->exists($elector->selfie_dni_path)) {
            abort(404, 'Foto de verificación no encontrada.');
        }

        return Storage::disk('local')->response($elector->selfie_dni_path);
    }

    public function storeElector(Request $request, AsambleaVotacion $votacion): RedirectResponse
    {
        $validated = $request->validate([
            'unidad_texto' => ['required', 'string', 'max:40'],
            'nombre_elector' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:160'],
            'alicuota_porcentaje' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'habilitado' => ['boolean'],
        ]);

        $unidadLimpia = trim($validated['unidad_texto']);
        $immobile = Immobile::query()
            ->where('condominio_id', $votacion->condominio_id)
            ->where(function ($q) use ($unidadLimpia) {
                $q->whereRaw('LOWER(interno) = ?', [Str::lower($unidadLimpia)])
                    ->orWhereRaw('LOWER(nome) = ?', [Str::lower($unidadLimpia)]);
            })
            ->first();

        $alicuota = $validated['alicuota_porcentaje'] ?? null;
        if ($alicuota === null && $immobile) {
            try {
                $valor = DB::table('quote_tabella')
                    ->where('immobile_id', $immobile->id)
                    ->orderBy('id')
                    ->value('valore');
                if ($valor !== null) {
                    $alicuota = (float) $valor;
                }
            } catch (\Throwable $e) {
                Log::warning('No se pudo leer quote_tabella: '.$e->getMessage());
            }
        }

        $existente = AsambleaVotacionElector::query()
            ->where('votacion_id', $votacion->id)
            ->where('unidad_texto', $unidadLimpia)
            ->first();

        if ($existente) {
            $existente->update([
                'immobile_id' => $immobile?->id ?? $existente->immobile_id,
                'nombre_elector' => trim($validated['nombre_elector']),
                'email' => Str::lower(trim($validated['email'])),
                'alicuota_porcentaje' => $alicuota ?? $existente->alicuota_porcentaje,
                'habilitado' => array_key_exists('habilitado', $validated) ? (bool) $validated['habilitado'] : true,
            ]);
        } else {
            AsambleaVotacionElector::create([
                'votacion_id' => $votacion->id,
                'immobile_id' => $immobile?->id,
                'unidad_texto' => $unidadLimpia,
                'nombre_elector' => trim($validated['nombre_elector']),
                'email' => Str::lower(trim($validated['email'])),
                'alicuota_porcentaje' => (float) ($alicuota ?? 0),
                'habilitado' => array_key_exists('habilitado', $validated) ? (bool) $validated['habilitado'] : true,
                'token_acceso' => AsambleaVotacionElector::generarToken(),
            ]);
        }

        return back()->with('success', 'Elector guardado en el padrón.');
    }

    public function toggleElector(AsambleaVotacionElector $elector): RedirectResponse
    {
        $elector->update(['habilitado' => ! $elector->habilitado]);

        return back()->with('success', 'Estado de habilitación actualizado.');
    }

    public function enviarInvitacion(AsambleaVotacionElector $elector): RedirectResponse
    {
        $elector->load('votacion.condominio');
        $ok = $this->despacharCorreoInvitacion($elector);

        return back()->with($ok ? 'success' : 'error', $ok
            ? 'Enlace de votación enviado a '.$elector->email.'.'
            : 'No se pudo enviar el correo a '.$elector->email.'. Revisa la configuración SMTP.');
    }

    public function enviarInvitacionesMasivas(AsambleaVotacion $votacion): RedirectResponse
    {
        $votacion->load('condominio');
        $pendientes = $votacion->electores()
            ->where('habilitado', true)
            ->whereNull('voto_emitido_en')
            ->get();

        $enviados = 0;
        foreach ($pendientes as $elector) {
            $elector->setRelation('votacion', $votacion);
            if ($this->despacharCorreoInvitacion($elector)) {
                $enviados++;
            }
        }

        return back()->with('success', "Se enviaron {$enviados} invitaciones de votación por correo.");
    }

    public function exportCsv(AsambleaVotacion $votacion): StreamedResponse
    {
        $votacion->load(['opciones', 'urnas', 'electores']);
        $filename = 'escrutinio-'.$votacion->codigo_publico.'.csv';
        $opcionesMap = $votacion->opciones->pluck('titulo', 'id');

        return response()->streamDownload(function () use ($votacion, $opcionesMap) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($out, ['RESUMEN DE ESCRUTINIO', $votacion->titulo]);
            fputcsv($out, ['Regla oficial de cómputo', $votacion->modo_computo === 'alicuota' ? 'Ponderado por alícuota (%)' : '1 voto por unidad']);
            fputcsv($out, ['Opción', 'Votos (Unidades)', 'Peso Alícuota (%)']);

            foreach ($votacion->opciones as $op) {
                $votosOp = $votacion->urnas->where('opcion_id', $op->id);
                fputcsv($out, [
                    $op->titulo,
                    $votosOp->sum('peso_unidad'),
                    number_format((float) $votosOp->sum('peso_alicuota'), 4, '.', ''),
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['URNA ANÓNIMA VERIFICABLE (RECIBOS)']);
            fputcsv($out, ['Código Recibo', 'Opción elegida', 'Peso Unidad', 'Peso Alícuota (%)', 'Fecha/Hora emisión']);

            foreach ($votacion->urnas->sortBy('emitido_en') as $u) {
                fputcsv($out, [
                    $u->codigo_recibo,
                    $opcionesMap[$u->opcion_id] ?? ('Opción #'.$u->opcion_id),
                    $u->peso_unidad,
                    number_format((float) $u->peso_alicuota, 4, '.', ''),
                    $u->emitido_en?->format('d/m/Y H:i:s'),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function publicVoteForm(Request $request, string $codigo, string $token): Response
    {
        $votacion = AsambleaVotacion::query()
            ->with(['condominio:id,nome', 'opciones'])
            ->where('codigo_publico', $codigo)
            ->firstOrFail();

        $elector = AsambleaVotacionElector::query()
            ->where('votacion_id', $votacion->id)
            ->where('token_acceso', $token)
            ->firstOrFail();

        return Inertia::render('asambleas/VotacionPublica', [
            'votacion' => [
                'titulo' => $votacion->titulo,
                'descripcion' => $votacion->descripcion,
                'condominio_nombre' => $votacion->condominio?->nome ?? 'Condominio',
                'codigo_publico' => $votacion->codigo_publico,
                'modo_computo' => $votacion->modo_computo,
                'inicia_en_legible' => $votacion->inicia_en?->format('d/m/Y H:i'),
                'termina_en_legible' => $votacion->termina_en?->format('d/m/Y H:i'),
                'estado' => $votacion->estado,
                'estado_ventana' => $votacion->estadoVentana(),
                'requerir_selfie_dni' => (bool) $votacion->requerir_selfie_dni,
                'esta_en_ventana_activa' => $votacion->estaEnVentanaActiva(),
                'url_escrutinio' => url('/votacion/'.$votacion->codigo_publico.'/escrutinio'),
                'opciones' => $votacion->opciones->map(fn ($o) => [
                    'id' => $o->id,
                    'titulo' => $o->titulo,
                    'descripcion' => $o->descripcion,
                ])->values(),
            ],
            'elector' => [
                'unidad_texto' => $elector->unidad_texto,
                'nombre_elector' => $elector->nombre_elector,
                'alicuota_porcentaje' => $elector->alicuota_porcentaje,
                'habilitado' => (bool) $elector->habilitado,
                'ya_voto' => $elector->voto_emitido_en !== null,
                'voto_emitido_en' => $elector->voto_emitido_en?->format('d/m/Y H:i:s'),
                'token' => $token,
            ],
            'recibo' => $request->session()->get('voto_recibo'),
        ]);
    }

    public function publicVoteStore(Request $request, string $codigo, string $token): RedirectResponse
    {
        $votacion = AsambleaVotacion::query()
            ->with('condominio:id,nome')
            ->where('codigo_publico', $codigo)
            ->firstOrFail();

        if (! $votacion->estaEnVentanaActiva()) {
            return back()->withErrors([
                'opcion_id' => 'La votación no se encuentra abierta en este horario.',
            ]);
        }

        $rules = [
            'opcion_id' => ['required', 'integer', 'exists:asamblea_votacion_opciones,id'],
        ];
        if ($votacion->requerir_selfie_dni) {
            $rules['selfie_dni'] = ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'];
        }

        $validated = $request->validate($rules, [
            'opcion_id.required' => 'Debes seleccionar una opción para emitir tu voto.',
            'selfie_dni.required' => 'Debes tomarte o subir una foto (selfie) mostrando tu documento de identidad antes de votar.',
            'selfie_dni.image' => 'El archivo de verificación debe ser una imagen válida.',
            'selfie_dni.mimes' => 'La foto debe estar en formato JPG, PNG o WEBP.',
            'selfie_dni.max' => 'La foto no puede superar los 6 MB.',
        ]);

        $opcionValida = AsambleaVotacionOpcion::query()
            ->where('id', $validated['opcion_id'])
            ->where('votacion_id', $votacion->id)
            ->exists();

        if (! $opcionValida) {
            return back()->withErrors(['opcion_id' => 'La opción seleccionada no pertenece a esta votación.']);
        }

        $selfiePath = null;
        if ($votacion->requerir_selfie_dni && $request->hasFile('selfie_dni')) {
            $selfiePath = $request->file('selfie_dni')->store('votaciones/verificaciones/'.$votacion->id, 'local');
        }

        $reciboData = null;

        try {
            $reciboData = DB::transaction(function () use ($votacion, $token, $validated, $selfiePath) {
                $elector = AsambleaVotacionElector::query()
                    ->where('votacion_id', $votacion->id)
                    ->where('token_acceso', $token)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $elector->habilitado) {
                    throw new \RuntimeException('Tu unidad no figura como habilitada para votar en esta elección.');
                }

                if ($elector->voto_emitido_en !== null) {
                    throw new \RuntimeException('Ya se registró un voto para esta unidad. Cada unidad habilitada solo puede votar una vez.');
                }

                $ahora = now();
                $updateElector = ['voto_emitido_en' => $ahora];
                if ($selfiePath !== null) {
                    $updateElector['selfie_dni_path'] = $selfiePath;
                }
                $elector->update($updateElector);

                $urna = AsambleaVotacionUrna::create([
                    'votacion_id' => $votacion->id,
                    'opcion_id' => $validated['opcion_id'],
                    'peso_alicuota' => $elector->alicuota_porcentaje,
                    'peso_unidad' => 1,
                    'codigo_recibo' => AsambleaVotacionUrna::generarCodigoRecibo(),
                    'emitido_en' => $ahora,
                ]);

                return [
                    'codigo_recibo' => $urna->codigo_recibo,
                    'emitido_en' => $ahora->format('d/m/Y H:i:s'),
                    'unidad_texto' => $elector->unidad_texto,
                    'email' => $elector->email,
                    'nombre_elector' => $elector->nombre_elector,
                ];
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['opcion_id' => $e->getMessage()]);
        }

        try {
            $escrutinioUrl = url('/votacion/'.$votacion->codigo_publico.'/escrutinio');
            $html = '
                <div style="font-family:Arial,sans-serif;max-width:600px;margin:0 auto;color:#1e293b;">
                    <div style="background:#0f172a;color:#ffffff;padding:18px 24px;border-radius:10px 10px 0 0;">
                        <h2 style="margin:0;font-size:18px;">'.e($votacion->condominio?->nome ?? 'Condominio').'</h2>
                    </div>
                    <div style="border:1px solid #e2e8f0;border-top:none;padding:24px;border-radius:0 0 10px 10px;">
                        <h3 style="margin-top:0;">¡Tu voto secreto ha sido registrado!</h3>
                        <p>Hola <strong>'.e($reciboData['nombre_elector']).'</strong> (Unidad '.e($reciboData['unidad_texto']).'),</p>
                        <p>Confirmamos la recepción de tu voto en <strong>'.e($votacion->titulo).'</strong>.</p>
                        <div style="background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;padding:14px;margin:16px 0;">
                            <div style="font-size:12px;color:#64748b;">Código recibo verificable (voto secreto):</div>
                            <div style="font-size:20px;font-weight:700;font-family:monospace;color:#0f172a;margin-top:4px;">'.e($reciboData['codigo_recibo']).'</div>
                            <div style="font-size:12px;color:#64748b;margin-top:6px;">Fecha y hora: '.e($reciboData['emitido_en']).'</div>
                        </div>
                        <p style="font-size:13px;color:#475569;">Por secreto de voto, este correo no indica la opción elegida. Puedes verificar que tu código recibo figure en el escrutinio público aquí:</p>
                        <p><a href="'.e($escrutinioUrl).'" style="color:#2563eb;">Ver escrutinio y verificador de recibos</a></p>
                    </div>
                </div>';

            Mail::html($html, function ($message) use ($reciboData, $votacion) {
                $message->to($reciboData['email'], $reciboData['nombre_elector'])
                    ->subject('Recibo de voto verificable — '.$votacion->titulo);
            });
        } catch (\Throwable $e) {
            Log::warning('Error enviando correo de recibo de voto: '.$e->getMessage());
        }

        return back()->with('voto_recibo', [
            'codigo_recibo' => $reciboData['codigo_recibo'],
            'emitido_en' => $reciboData['emitido_en'],
            'email' => $reciboData['email'],
        ]);
    }

    public function publicEscrutinio(string $codigo): Response
    {
        $votacion = AsambleaVotacion::query()
            ->with(['condominio:id,nome', 'opciones', 'electores', 'urnas'])
            ->where('codigo_publico', $codigo)
            ->firstOrFail();

        $habilitados = $votacion->electores->where('habilitado', true);
        $votaron = $habilitados->whereNotNull('voto_emitido_en');
        $puedeVer = $votacion->puedeMostrarResultados();

        $totalUnidadesEmitidas = (int) $votacion->urnas->sum('peso_unidad');
        $totalAlicuotaEmitida = round((float) $votacion->urnas->sum('peso_alicuota'), 4);
        $opcionesMap = $votacion->opciones->pluck('titulo', 'id');

        $resultados = $puedeVer
            ? $votacion->opciones->map(function (AsambleaVotacionOpcion $op) use ($votacion, $totalUnidadesEmitidas, $totalAlicuotaEmitida) {
                $votosOp = $votacion->urnas->where('opcion_id', $op->id);
                $unidades = (int) $votosOp->sum('peso_unidad');
                $alicuota = round((float) $votosOp->sum('peso_alicuota'), 4);

                return [
                    'id' => $op->id,
                    'titulo' => $op->titulo,
                    'votos_unidad' => $unidades,
                    'votos_alicuota' => $alicuota,
                    'porcentaje_unidad' => $totalUnidadesEmitidas > 0 ? round(($unidades / $totalUnidadesEmitidas) * 100, 2) : 0,
                    'porcentaje_alicuota' => $totalAlicuotaEmitida > 0 ? round(($alicuota / $totalAlicuotaEmitida) * 100, 2) : 0,
                ];
            })->values()
            : [];

        $recibos = $puedeVer
            ? $votacion->urnas->sortBy('codigo_recibo')->map(fn (AsambleaVotacionUrna $u) => [
                'codigo_recibo' => $u->codigo_recibo,
                'opcion_titulo' => $opcionesMap[$u->opcion_id] ?? ('Opción #'.$u->opcion_id),
                'peso_unidad' => $u->peso_unidad,
                'peso_alicuota' => $u->peso_alicuota,
                'emitido_en' => $u->emitido_en?->format('d/m/Y H:i:s'),
            ])->values()
            : [];

        return Inertia::render('asambleas/VotacionEscrutinio', [
            'votacion' => [
                'titulo' => $votacion->titulo,
                'descripcion' => $votacion->descripcion,
                'condominio_nombre' => $votacion->condominio?->nome ?? 'Condominio',
                'modo_computo' => $votacion->modo_computo,
                'inicia_en_legible' => $votacion->inicia_en?->format('d/m/Y H:i'),
                'termina_en_legible' => $votacion->termina_en?->format('d/m/Y H:i'),
                'estado' => $votacion->estado,
                'puede_mostrar_resultados' => $puedeVer,
                'total_habilitados' => $habilitados->count(),
                'total_votaron' => $votaron->count(),
                'total_unidades_emitidas' => $totalUnidadesEmitidas,
                'total_alicuota_emitida' => $totalAlicuotaEmitida,
            ],
            'resultados' => $resultados,
            'recibos' => $recibos,
        ]);
    }

    private function despacharCorreoInvitacion(AsambleaVotacionElector $elector): bool
    {
        $votacion = $elector->votacion;
        $urlVoto = url('/votacion/'.$votacion->codigo_publico.'/'.$elector->token_acceso);
        $regla = $votacion->modo_computo === 'alicuota'
            ? 'Ponderado por alícuota (tu alícuota: '.number_format((float) $elector->alicuota_porcentaje, 4).'%)'
            : '1 voto por unidad / departamento';

        try {
            $html = '
                <div style="font-family:Arial,sans-serif;max-width:600px;margin:0 auto;color:#1e293b;">
                    <div style="background:#0f172a;color:#ffffff;padding:18px 24px;border-radius:10px 10px 0 0;">
                        <h2 style="margin:0;font-size:18px;">'.e($votacion->condominio?->nome ?? 'Condominio').'</h2>
                    </div>
                    <div style="border:1px solid #e2e8f0;border-top:none;padding:24px;border-radius:0 0 10px 10px;">
                        <h3 style="margin-top:0;">Enlace personal de votación virtual</h3>
                        <p>Hola <strong>'.e($elector->nombre_elector).'</strong> (Unidad <strong>'.e($elector->unidad_texto).'</strong>),</p>
                        <p>Estás habilitado(a) para emitir tu voto secreto en:</p>
                        <ul style="line-height:1.7;">
                            <li><strong>Elección:</strong> '.e($votacion->titulo).'</li>
                            <li><strong>Horario:</strong> '.e($votacion->inicia_en?->format('d/m/Y H:i')).' al '.e($votacion->termina_en?->format('d/m/Y H:i')).'</li>
                            <li><strong>Modalidad de cómputo:</strong> '.e($regla).'</li>
                        </ul>
                        <p style="margin:24px 0;">
                            <a href="'.e($urlVoto).'" style="background:#4f46e5;color:#ffffff;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:600;display:inline-block;">
                                Emitir mi voto secreto
                            </a>
                        </p>
                        <p style="font-size:12px;color:#64748b;">Este enlace es personal y de un solo uso. Al votar recibirás un código recibo verificable para auditar tu voto en el escrutinio público.</p>
                    </div>
                </div>';

            Mail::html($html, function ($message) use ($elector, $votacion) {
                $message->to($elector->email, $elector->nombre_elector)
                    ->subject('Enlace de votación — '.$votacion->titulo);
            });

            $elector->update(['invitacion_enviada_en' => now()]);

            return true;
        } catch (\Throwable $e) {
            Log::warning('Error enviando invitación de votación a '.$elector->email.': '.$e->getMessage());

            return false;
        }
    }
}
