<?php

namespace App\Http\Controllers\Asambleas;

use App\Http\Controllers\Controller;
use App\Models\AsambleaAsistenciaRegistro;
use App\Models\AsambleaSesion;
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

class AsambleaAsistenciaController extends Controller
{
    public function index(Request $request): Response
    {
        $condominios = Condominio::query()
            ->orderBy('nome')
            ->get(['id', 'nome', 'codice_identificativo']);

        $sesiones = AsambleaSesion::query()
            ->with(['condominio:id,nome', 'registros' => fn ($q) => $q->orderByDesc('check_in_en')])
            ->orderByDesc('fecha_hora')
            ->get()
            ->map(function (AsambleaSesion $sesion) {
                $registros = $sesion->registros;
                $confirmados = $registros->where('estado_validacion', 'confirmado');
                $pendientes = $registros->where('estado_validacion', 'pendiente');

                return [
                    'id' => $sesion->id,
                    'condominio_id' => $sesion->condominio_id,
                    'condominio_nombre' => $sesion->condominio?->nome ?? 'Condominio',
                    'titulo' => $sesion->titulo,
                    'descripcion' => $sesion->descripcion,
                    'fecha_hora' => $sesion->fecha_hora?->format('Y-m-d\TH:i'),
                    'fecha_hora_legible' => $sesion->fecha_hora?->format('d/m/Y H:i'),
                    'enlace_videollamada' => $sesion->enlace_videollamada,
                    'codigo_publico' => $sesion->codigo_publico,
                    'url_publica' => url('/asamblea/'.$sesion->codigo_publico.'/asistencia'),
                    'estado' => $sesion->estado,
                    'total_asistentes' => $registros->count(),
                    'total_confirmados' => $confirmados->count(),
                    'total_pendientes' => $pendientes->count(),
                    'quorum_porcentaje' => round((float) $confirmados->sum('alicuota_porcentaje'), 4),
                    'quorum_total_registrado' => round((float) $registros->sum('alicuota_porcentaje'), 4),
                    'registros' => $registros->map(fn (AsambleaAsistenciaRegistro $r) => [
                        'id' => $r->id,
                        'unidad_texto' => $r->unidad_texto,
                        'immobile_id' => $r->immobile_id,
                        'nombre_asistente' => $r->nombre_asistente,
                        'dni' => $r->dni,
                        'email' => $r->email,
                        'telefono' => $r->telefono,
                        'tipo_participacion' => $r->tipo_participacion,
                        'modalidad_asistencia' => $r->modalidad_asistencia ?? 'virtual',
                        'propietario_representado' => $r->propietario_representado,
                        'alicuota_porcentaje' => $r->alicuota_porcentaje,
                        'tiene_carta_poder' => ! empty($r->carta_poder_path),
                        'carta_poder_url' => $r->carta_poder_path
                            ? route('asambleas.asistencia.carta-poder', $r->id)
                            : null,
                        'estado_validacion' => $r->estado_validacion,
                        'check_in_en' => $r->check_in_en?->format('d/m/Y H:i'),
                        'observaciones' => $r->observaciones,
                    ])->values(),
                ];
            })
            ->values();

        return Inertia::render('asambleas/AsistenciaAdmin', [
            'condominios' => $condominios,
            'sesiones' => $sesiones,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'condominio_id' => ['required', 'integer', 'exists:condomini,id'],
            'titulo' => ['required', 'string', 'max:200'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'fecha_hora' => ['required', 'date'],
            'enlace_videollamada' => ['nullable', 'url', 'max:500'],
            'codigo_publico' => ['nullable', 'string', 'max:64', 'alpha_dash', 'unique:asamblea_enlaces_sesion,codigo_publico'],
        ]);

        AsambleaSesion::create([
            'condominio_id' => $validated['condominio_id'],
            'titulo' => $validated['titulo'],
            'descripcion' => $validated['descripcion'] ?? null,
            'fecha_hora' => $validated['fecha_hora'],
            'enlace_videollamada' => $validated['enlace_videollamada'] ?? null,
            'codigo_publico' => ! empty($validated['codigo_publico'])
                ? Str::lower($validated['codigo_publico'])
                : AsambleaSesion::generarCodigo(),
            'estado' => 'abierta',
            'creado_por' => $request->user()?->id,
        ]);

        return back()->with('success', 'Sesión de asamblea creada correctamente.');
    }

    public function updateEstado(Request $request, AsambleaSesion $sesion): RedirectResponse
    {
        $validated = $request->validate([
            'estado' => ['required', 'in:abierta,en_curso,cerrada'],
            'enlace_videollamada' => ['nullable', 'url', 'max:500'],
        ]);

        $sesion->update([
            'estado' => $validated['estado'],
            'enlace_videollamada' => array_key_exists('enlace_videollamada', $validated)
                ? ($validated['enlace_videollamada'] ?: $sesion->enlace_videollamada)
                : $sesion->enlace_videollamada,
        ]);

        return back()->with('success', 'Estado de la sesión actualizado.');
    }

    public function validarRegistro(Request $request, AsambleaAsistenciaRegistro $registro): RedirectResponse
    {
        $validated = $request->validate([
            'estado_validacion' => ['required', 'in:confirmado,pendiente,observado'],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ]);

        $registro->update([
            'estado_validacion' => $validated['estado_validacion'],
            'observaciones' => $validated['observaciones'] ?? $registro->observaciones,
        ]);

        return back()->with('success', 'Registro de asistencia actualizado.');
    }

    public function descargarCartaPoder(AsambleaAsistenciaRegistro $registro)
    {
        if (empty($registro->carta_poder_path) || ! Storage::disk('local')->exists($registro->carta_poder_path)) {
            abort(404, 'Archivo de carta poder no encontrado.');
        }

        return Storage::disk('local')->download(
            $registro->carta_poder_path,
            'carta-poder-'.Str::slug($registro->unidad_texto).'-'.$registro->id.'.'.pathinfo($registro->carta_poder_path, PATHINFO_EXTENSION)
        );
    }

    public function exportCsv(AsambleaSesion $sesion): StreamedResponse
    {
        $sesion->load(['condominio', 'registros' => fn ($q) => $q->orderBy('check_in_en')]);
        $filename = 'asistencia-'.$sesion->codigo_publico.'.csv';

        return response()->streamDownload(function () use ($sesion) {
            $out = fopen('php://output', 'w');
            // BOM UTF-8 para abrir correctamente en Excel
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, [
                'Unidad / Dpto',
                'Nombre completo',
                'DNI / CE',
                'Correo',
                'Celular / WhatsApp',
                'Condición',
                'Modalidad',
                'Propietario representado',
                'Alícuota (%)',
                'Estado validación',
                'Fecha/Hora check-in',
                'Observaciones / Consultas',
            ]);

            foreach ($sesion->registros as $r) {
                fputcsv($out, [
                    $r->unidad_texto,
                    $r->nombre_asistente,
                    $r->dni,
                    $r->email,
                    $r->telefono ?? '',
                    $r->tipo_participacion,
                    $r->modalidad_asistencia ?? 'virtual',
                    $r->propietario_representado ?? '',
                    number_format((float) $r->alicuota_porcentaje, 4, '.', ''),
                    $r->estado_validacion,
                    $r->check_in_en?->format('d/m/Y H:i:s'),
                    $r->observaciones ?? '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function publicForm(Request $request, string $codigo): Response
    {
        $sesion = AsambleaSesion::query()
            ->with('condominio:id,nome')
            ->where('codigo_publico', $codigo)
            ->firstOrFail();

        $unidadesSugeridas = Immobile::query()
            ->where('condominio_id', $sesion->condominio_id)
            ->orderBy('interno')
            ->get(['id', 'interno', 'nome'])
            ->map(fn (Immobile $im) => trim((string) ($im->interno ?: $im->nome)))
            ->filter()
            ->unique()
            ->values();

        return Inertia::render('asambleas/AsistenciaPublica', [
            'sesion' => [
                'id' => $sesion->id,
                'codigo_publico' => $sesion->codigo_publico,
                'condominio_nombre' => $sesion->condominio?->nome ?? 'Condominio',
                'titulo' => $sesion->titulo,
                'descripcion' => $sesion->descripcion,
                'fecha_hora_legible' => $sesion->fecha_hora?->format('d/m/Y H:i'),
                'estado' => $sesion->estado,
                'tiene_videollamada' => ! empty($sesion->enlace_videollamada),
            ],
            'unidades_sugeridas' => $unidadesSugeridas,
            'confirmacion' => $request->session()->get('asistencia_confirmada'),
        ]);
    }

    public function publicStore(Request $request, string $codigo): RedirectResponse
    {
        $sesion = AsambleaSesion::query()
            ->with('condominio:id,nome')
            ->where('codigo_publico', $codigo)
            ->firstOrFail();

        if ($sesion->estado === 'cerrada') {
            return back()->withErrors([
                'unidad_texto' => 'El registro de asistencia para esta asamblea ya se encuentra cerrado.',
            ]);
        }

        $validated = $request->validate([
            'unidad_texto' => ['required', 'string', 'max:60'],
            'nombre_asistente' => ['required', 'string', 'max:150'],
            'dni' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:150'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'tipo_participacion' => ['required', 'in:propietario,copropietario,carta_poder,inquilino,invitado'],
            'modalidad_asistencia' => ['required', 'in:presencial,virtual'],
            'propietario_representado' => ['nullable', 'string', 'max:160'],
            'carta_poder' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ], [
            'unidad_texto.required' => 'Indica tu número de departamento o unidad.',
            'nombre_asistente.required' => 'Indica tu nombre completo.',
            'dni.required' => 'Indica tu número de DNI o Carné de Extranjería.',
            'email.required' => 'Indica un correo electrónico válido para enviarte la confirmación.',
            'email.email' => 'El formato del correo electrónico no es válido.',
            'modalidad_asistencia.required' => 'Indica si asistirás de forma presencial o virtual.',
            'carta_poder.mimes' => 'La carta poder debe ser un archivo PDF o imagen (JPG, PNG, WEBP).',
            'carta_poder.max' => 'La carta poder no puede superar los 5 MB.',
        ]);

        $unidadLimpia = trim($validated['unidad_texto']);
        $immobile = Immobile::query()
            ->where('condominio_id', $sesion->condominio_id)
            ->where(function ($q) use ($unidadLimpia) {
                $q->whereRaw('LOWER(interno) = ?', [Str::lower($unidadLimpia)])
                    ->orWhereRaw('LOWER(nome) = ?', [Str::lower($unidadLimpia)]);
            })
            ->first();

        $alicuota = 0.0;
        if ($immobile) {
            try {
                $valor = DB::table('quote_tabella')
                    ->where('immobile_id', $immobile->id)
                    ->orderBy('id')
                    ->value('valore');
                if ($valor !== null) {
                    $alicuota = (float) $valor;
                }
            } catch (\Throwable $e) {
                Log::warning('No se pudo leer quote_tabella para immobile '.$immobile->id.': '.$e->getMessage());
            }
        }

        $cartaPoderPath = null;
        if ($request->hasFile('carta_poder')) {
            $cartaPoderPath = $request->file('carta_poder')->store('asambleas/cartas-poder/'.$sesion->id, 'local');
        }

        $estadoValidacion = $validated['tipo_participacion'] === 'carta_poder' ? 'pendiente' : 'confirmado';

        $registro = AsambleaAsistenciaRegistro::create([
            'sesion_id' => $sesion->id,
            'immobile_id' => $immobile?->id,
            'unidad_texto' => $unidadLimpia,
            'nombre_asistente' => trim($validated['nombre_asistente']),
            'dni' => trim($validated['dni']),
            'email' => Str::lower(trim($validated['email'])),
            'telefono' => ! empty($validated['telefono']) ? trim($validated['telefono']) : null,
            'tipo_participacion' => $validated['tipo_participacion'],
            'modalidad_asistencia' => $validated['modalidad_asistencia'],
            'propietario_representado' => ! empty($validated['propietario_representado']) ? trim($validated['propietario_representado']) : null,
            'alicuota_porcentaje' => $alicuota,
            'carta_poder_path' => $cartaPoderPath,
            'estado_validacion' => $estadoValidacion,
            'check_in_en' => now(),
            'observaciones' => $validated['observaciones'] ?? null,
        ]);

        $codigoConfirmacion = 'ASM-'.str_pad((string) $registro->id, 4, '0', STR_PAD_LEFT);
        $correoEnviado = false;

        try {
            $condominioNombre = $sesion->condominio?->nome ?? 'Condominio';
            $fechaLegible = $sesion->fecha_hora?->format('d/m/Y H:i') ?? '';
            $teamsUrl = $sesion->enlace_videollamada;

            $botonTeams = $teamsUrl
                ? '<p style="margin:24px 0;"><a href="'.e($teamsUrl).'" style="background:#0f172a;color:#ffffff;padding:12px 22px;border-radius:8px;text-decoration:none;font-weight:600;display:inline-block;">Unirse a la reunión en Microsoft Teams</a></p>'
                : '';

            $html = '
                <div style="font-family:Arial,sans-serif;max-width:600px;margin:0 auto;color:#1e293b;">
                    <div style="background:#1e293b;color:#ffffff;padding:18px 24px;border-radius:10px 10px 0 0;">
                        <h2 style="margin:0;font-size:18px;">'.e($condominioNombre).'</h2>
                    </div>
                    <div style="border:1px solid #e2e8f0;border-top:none;padding:24px;border-radius:0 0 10px 10px;">
                        <h3 style="margin-top:0;">¡Asistencia registrada correctamente!</h3>
                        <p>Hola <strong>'.e($registro->nombre_asistente).'</strong>,</p>
                        <p>Hemos registrado tu asistencia para la sesión:</p>
                        <ul style="line-height:1.7;">
                            <li><strong>Asamblea:</strong> '.e($sesion->titulo).'</li>
                            <li><strong>Fecha y hora:</strong> '.e($fechaLegible).'</li>
                            <li><strong>Unidad / Departamento:</strong> '.e($registro->unidad_texto).'</li>
                            <li><strong>Modalidad:</strong> '.($registro->modalidad_asistencia === 'presencial' ? 'Presencial (SUM – Torre C)' : 'Virtual (Microsoft Teams)').'</li>
                            <li><strong>Código de registro:</strong> '.e($codigoConfirmacion).'</li>
                            <li><strong>Estado:</strong> '.($estadoValidacion === 'confirmado' ? 'Confirmado' : 'Pendiente de validación de Carta Poder').'</li>
                        </ul>
                        '.$botonTeams.'
                        <p style="font-size:12px;color:#64748b;margin-top:24px;">Enviado desde KondoManager — Gestión de Condominios.</p>
                    </div>
                </div>';

            Mail::html($html, function ($message) use ($registro, $sesion) {
                $message->to($registro->email, $registro->nombre_asistente)
                    ->subject('Confirmación de asistencia — '.$sesion->titulo);
            });
            $correoEnviado = true;
        } catch (\Throwable $e) {
            Log::warning('Error enviando correo de confirmación de asistencia: '.$e->getMessage());
        }

        return back()->with('asistencia_confirmada', [
            'codigo_confirmacion' => $codigoConfirmacion,
            'nombre_asistente' => $registro->nombre_asistente,
            'unidad_texto' => $registro->unidad_texto,
            'email' => $registro->email,
            'modalidad_asistencia' => $registro->modalidad_asistencia,
            'estado_validacion' => $registro->estado_validacion,
            'alicuota_porcentaje' => $registro->alicuota_porcentaje,
            'enlace_videollamada' => $sesion->enlace_videollamada,
            'fecha_hora_legible' => $sesion->fecha_hora?->format('d/m/Y H:i'),
            'correo_enviado' => $correoEnviado,
        ]);
    }
}
