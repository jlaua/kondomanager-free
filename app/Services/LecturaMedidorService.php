<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Services;

use App\Models\Condominio;
use App\Models\LecturaMedidor;
use App\Models\Medidor;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LecturaMedidorService
{
    /**
     * Resuelve el disco privado para almacenar fotos de evidencia.
     * En Laravel 11+, el disco `local` apunta a `storage/app/private`;
     * si existe un disco explícito `private`, se prioriza ese.
     */
    public function diskName(): string
    {
        return config('filesystems.disks.private') !== null ? 'private' : 'local';
    }

    /**
     * Obtiene el valor de la última lectura registrada del medidor
     * (por defecto solo lecturas validadas) o su lectura inicial si no existen lecturas previas.
     */
    public function ultimaLectura(Medidor $medidor, bool $soloValidadas = true): float
    {
        $query = LecturaMedidor::query()
            ->where('medidor_id', $medidor->id)
            ->orderByDesc('fecha_lectura')
            ->orderByDesc('id');

        if ($soloValidadas) {
            $query->where('estado', LecturaMedidor::ESTADO_VALIDADA);
        }

        $ultima = $query->first();

        return $ultima ? round((float) $ultima->lectura_actual, 3) : round((float) $medidor->lectura_inicial, 3);
    }

    /**
     * Registra una lectura individual para un medidor, validando monotonicidad,
     * calculando el consumo y almacenando la foto opcional en disco privado.
     *
     * @param  array<string, mixed>  $data
     * @throws ValidationException
     */
    public function registrarLectura(
        Medidor $medidor,
        array $data,
        ?User $usuario = null,
        ?UploadedFile $foto = null
    ): LecturaMedidor {
        $lecturaAnterior = isset($data['lectura_anterior']) && $data['lectura_anterior'] !== ''
            ? round((float) $data['lectura_anterior'], 3)
            : $this->ultimaLectura($medidor, true);

        $lecturaActual = round((float) $data['lectura_actual'], 3);
        $esReemplazo = (bool) ($data['es_reemplazo_medidor'] ?? false);

        if (! $esReemplazo && $lecturaActual < $lecturaAnterior) {
            throw ValidationException::withMessages([
                'lectura_actual' => sprintf(
                    'La lectura actual (%.3f) no puede ser menor que la lectura anterior (%.3f). Si el medidor fue reemplazado o reiniciado, marque la opción de reemplazo de medidor.',
                    $lecturaActual,
                    $lecturaAnterior
                ),
            ]);
        }

        $consumo = ($esReemplazo && $lecturaActual < $lecturaAnterior)
            ? $lecturaActual
            : round($lecturaActual - $lecturaAnterior, 3);

        $precioUnitario = isset($data['precio_unitario']) && $data['precio_unitario'] !== '' && $data['precio_unitario'] !== null
            ? round((float) $data['precio_unitario'], 4)
            : LecturaMedidor::DEFAULT_PRECIO_UNITARIO;

        $montoCalculado = round($consumo * $precioUnitario, 2);

        $fotoPath = null;
        if ($foto !== null) {
            $fotoPath = $foto->store(
                sprintf('medidores/%d/%d', $medidor->condominio_id, $medidor->id),
                $this->diskName()
            );
        }

        $estado = (string) ($data['estado'] ?? LecturaMedidor::ESTADO_VALIDADA);
        if (! in_array($estado, LecturaMedidor::ESTADOS, true)) {
            $estado = LecturaMedidor::ESTADO_VALIDADA;
        }

        return LecturaMedidor::create([
            'medidor_id' => $medidor->id,
            'periodo' => (string) $data['periodo'],
            'fecha_lectura' => (string) $data['fecha_lectura'],
            'lectura_anterior' => $lecturaAnterior,
            'lectura_actual' => $lecturaActual,
            'consumo' => $consumo,
            'precio_unitario' => $precioUnitario,
            'monto_calculado' => $montoCalculado,
            'es_reemplazo_medidor' => $esReemplazo,
            'estado' => $estado,
            'foto_path' => $fotoPath,
            'registrado_por' => $usuario?->id,
            'observaciones' => isset($data['observaciones']) && trim((string) $data['observaciones']) !== ''
                ? trim((string) $data['observaciones'])
                : null,
        ]);
    }

    /**
     * Registra un lote de lecturas para un condominio y periodo de forma transaccional.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, LecturaMedidor>
     * @throws ValidationException
     */
    public function registrarLecturasMasivas(
        Condominio $condominio,
        string $periodo,
        string $fechaLectura,
        array $items,
        ?User $usuario = null,
        ?float $precioUnitarioDefault = null
    ): array {
        return DB::transaction(function () use ($condominio, $periodo, $fechaLectura, $items, $usuario, $precioUnitarioDefault): array {
            $creadas = [];

            foreach ($items as $index => $item) {
                $rawActual = $item['lectura_actual'] ?? null;
                if ($rawActual === null || $rawActual === '') {
                    continue;
                }

                $medidor = Medidor::query()
                    ->where('id', (int) ($item['medidor_id'] ?? 0))
                    ->where('condominio_id', $condominio->id)
                    ->first();

                if (! $medidor) {
                    throw ValidationException::withMessages([
                        "lecturas.{$index}.medidor_id" => 'El medidor seleccionado no pertenece al condominio indicado.',
                    ]);
                }

                if (! $medidor->activo) {
                    throw ValidationException::withMessages([
                        "lecturas.{$index}.medidor_id" => sprintf('El medidor %s se encuentra inactivo.', $medidor->codigo),
                    ]);
                }

                try {
                    $creadas[] = $this->registrarLectura($medidor, [
                        'periodo' => $periodo,
                        'fecha_lectura' => $fechaLectura,
                        'lectura_actual' => $rawActual,
                        'precio_unitario' => $item['precio_unitario'] ?? $precioUnitarioDefault ?? LecturaMedidor::DEFAULT_PRECIO_UNITARIO,
                        'es_reemplazo_medidor' => (bool) ($item['es_reemplazo_medidor'] ?? false),
                        'observaciones' => $item['observaciones'] ?? null,
                        'estado' => LecturaMedidor::ESTADO_VALIDADA,
                    ], $usuario);
                } catch (ValidationException $e) {
                    $mensajes = $e->errors();
                    $primerMensaje = $mensajes['lectura_actual'][0] ?? 'Error de validación en la lectura.';

                    throw ValidationException::withMessages([
                        "lecturas.{$index}.lectura_actual" => sprintf('[%s] %s', $medidor->codigo, $primerMensaje),
                    ]);
                }
            }

            if ($creadas === []) {
                throw ValidationException::withMessages([
                    'lecturas' => 'Debe ingresar al menos una lectura actual para registrar.',
                ]);
            }

            return $creadas;
        });
    }

    /**
     * Cambia el estado de una lectura (por ejemplo, validar o rechazar un autorreporte de residente).
     *
     * @throws ValidationException
     */
    public function actualizarEstado(LecturaMedidor $lectura, string $nuevoEstado, ?string $observaciones = null): LecturaMedidor
    {
        if (! in_array($nuevoEstado, [LecturaMedidor::ESTADO_VALIDADA, LecturaMedidor::ESTADO_RECHAZADA], true)) {
            throw ValidationException::withMessages([
                'estado' => 'Estado de lectura no válido.',
            ]);
        }

        if ($nuevoEstado === LecturaMedidor::ESTADO_VALIDADA && $lectura->estado !== LecturaMedidor::ESTADO_VALIDADA) {
            $medidor = $lectura->medidor;
            $ultima = LecturaMedidor::query()
                ->where('medidor_id', $medidor->id)
                ->where('id', '!=', $lectura->id)
                ->where('estado', LecturaMedidor::ESTADO_VALIDADA)
                ->orderByDesc('fecha_lectura')
                ->orderByDesc('id')
                ->first();

            $lecturaAnterior = $ultima ? round((float) $ultima->lectura_actual, 3) : round((float) $medidor->lectura_inicial, 3);
            $lecturaActual = round((float) $lectura->lectura_actual, 3);

            if (! $lectura->es_reemplazo_medidor && $lecturaActual < $lecturaAnterior) {
                throw ValidationException::withMessages([
                    'estado' => sprintf(
                        'No se puede validar: la lectura (%.3f) es menor que la última lectura validada (%.3f).',
                        $lecturaActual,
                        $lecturaAnterior
                    ),
                ]);
            }

            $lectura->lectura_anterior = $lecturaAnterior;
            $lectura->consumo = ($lectura->es_reemplazo_medidor && $lecturaActual < $lecturaAnterior)
                ? $lecturaActual
                : round($lecturaActual - $lecturaAnterior, 3);
            $precioUnitario = (float) ($lectura->precio_unitario ?? LecturaMedidor::DEFAULT_PRECIO_UNITARIO);
            if ($precioUnitario <= 0) {
                $precioUnitario = LecturaMedidor::DEFAULT_PRECIO_UNITARIO;
            }
            $lectura->precio_unitario = $precioUnitario;
            $lectura->monto_calculado = round((float) $lectura->consumo * $precioUnitario, 2);
        }

        $lectura->estado = $nuevoEstado;

        if ($observaciones !== null && trim($observaciones) !== '') {
            $lectura->observaciones = trim($observaciones);
        }

        $lectura->save();

        return $lectura->refresh();
    }
}
