<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Services;

use App\Models\AreaComun;
use App\Models\BloqueoAreaComun;
use App\Models\Immobile;
use App\Models\ReservaAreaComun;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservaAreaComunService
{
    /**
     * Crea una reserva de área común de forma transaccional validando horarios,
     * duración, anticipación, aforo, límite por unidad, bloqueos y solapamientos.
     *
     * @param  array<string, mixed>  $datos
     */
    public function crearReserva(array $datos, User $usuario, bool $esAdmin = false): ReservaAreaComun
    {
        return DB::transaction(function () use ($datos, $usuario, $esAdmin): ReservaAreaComun {
            /** @var AreaComun $area */
            $area = AreaComun::query()
                ->whereKey((int) $datos['area_comun_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! $area->activa) {
                throw ValidationException::withMessages([
                    'area_comun_id' => 'El área común seleccionada no se encuentra activa para reservas.',
                ]);
            }

            /** @var Immobile $immobile */
            $immobile = Immobile::query()
                ->whereKey((int) $datos['immobile_id'])
                ->firstOrFail();

            if ((int) $immobile->condominio_id !== (int) $area->condominio_id) {
                throw ValidationException::withMessages([
                    'immobile_id' => 'La unidad seleccionada no pertenece al condominio del área común.',
                ]);
            }

            $fechaCarbon = Carbon::parse((string) $datos['fecha'])->startOfDay();
            $fechaStr = $fechaCarbon->format('Y-m-d');
            $hoy = now()->startOfDay();

            if ($fechaCarbon->lt($hoy)) {
                throw ValidationException::withMessages([
                    'fecha' => 'No se pueden registrar reservas en fechas pasadas.',
                ]);
            }

            $diasAnticipacion = (int) $hoy->diffInDays($fechaCarbon, false);
            if ($diasAnticipacion > (int) $area->anticipacion_maxima_dias) {
                throw ValidationException::withMessages([
                    'fecha' => "Solo se permite reservar con un máximo de {$area->anticipacion_maxima_dias} días de anticipación.",
                ]);
            }

            $horaInicio = $this->normalizarHora((string) $datos['hora_inicio']);
            $horaFin = $this->normalizarHora((string) $datos['hora_fin']);

            if ($horaInicio >= $horaFin) {
                throw ValidationException::withMessages([
                    'hora_fin' => 'La hora de fin debe ser posterior a la hora de inicio.',
                ]);
            }

            $inicioDt = Carbon::parse("{$fechaStr} {$horaInicio}");
            $finDt = Carbon::parse("{$fechaStr} {$horaFin}");

            if (! $esAdmin && $inicioDt->isPast()) {
                throw ValidationException::withMessages([
                    'hora_inicio' => 'No es posible reservar en un horario que ya ha comenzado.',
                ]);
            }

            $horaApertura = $this->normalizarHora((string) $area->hora_apertura);
            $horaCierre = $this->normalizarHora((string) $area->hora_cierre);

            if ($horaInicio < $horaApertura || $horaFin > $horaCierre) {
                $aperturaCorta = substr($horaApertura, 0, 5);
                $cierreCorta = substr($horaCierre, 0, 5);

                throw ValidationException::withMessages([
                    'hora_inicio' => "El horario debe estar comprendido entre {$aperturaCorta} y {$cierreCorta}.",
                ]);
            }

            $duracionMinutos = (int) $inicioDt->diffInMinutes($finDt);
            if ($duracionMinutos > (int) $area->duracion_maxima_minutos) {
                throw ValidationException::withMessages([
                    'hora_fin' => "La duración máxima permitida para esta área es de {$area->duracion_maxima_minutos} minutos.",
                ]);
            }

            $cantidadInvitados = isset($datos['cantidad_invitados']) && $datos['cantidad_invitados'] !== ''
                ? (int) $datos['cantidad_invitados']
                : null;

            if ($area->aforo_maximo !== null && $cantidadInvitados !== null && $cantidadInvitados > (int) $area->aforo_maximo) {
                throw ValidationException::withMessages([
                    'cantidad_invitados' => "La cantidad de invitados supera el aforo máximo permitido ({$area->aforo_maximo}).",
                ]);
            }

            $reservasActivasUnidad = ReservaAreaComun::query()
                ->where('area_comun_id', $area->id)
                ->where('immobile_id', $immobile->id)
                ->whereIn('estado', ReservaAreaComun::ESTADOS_ACTIVOS)
                ->whereDate('fecha', '>=', $hoy->format('Y-m-d'))
                ->count();

            if ($reservasActivasUnidad >= (int) $area->max_reservas_activas_unidad) {
                throw ValidationException::withMessages([
                    'immobile_id' => "La unidad ya alcanzó el límite de {$area->max_reservas_activas_unidad} reserva(s) activa(s) para esta área común.",
                ]);
            }

            $this->validarSinBloqueos($area->id, $inicioDt, $finDt);
            $this->validarSinSolapamiento($area->id, $fechaStr, $horaInicio, $horaFin);

            $autoAprobada = ! $area->requiere_aprobacion;

            return ReservaAreaComun::create([
                'area_comun_id' => $area->id,
                'condominio_id' => $area->condominio_id,
                'immobile_id' => $immobile->id,
                'user_id' => $usuario->id,
                'fecha' => $fechaStr,
                'hora_inicio' => $horaInicio,
                'hora_fin' => $horaFin,
                'cantidad_invitados' => $cantidadInvitados,
                'estado' => $autoAprobada
                    ? ReservaAreaComun::ESTADO_APROBADA
                    : ReservaAreaComun::ESTADO_PENDIENTE,
                'monto_tarifa' => $area->tarifa,
                'notas_residente' => $datos['notas_residente'] ?? null,
                'acepto_reglamento' => array_key_exists('acepto_reglamento', $datos) ? (bool) $datos['acepto_reglamento'] : true,
                'resuelto_por' => $autoAprobada ? $usuario->id : null,
                'resuelto_en' => $autoAprobada ? now() : null,
            ]);
        });
    }

    /**
     * Aprueba una reserva pendiente verificando nuevamente que no existan conflictos.
     */
    public function aprobar(ReservaAreaComun $reserva, User $admin, ?string $motivo = null): ReservaAreaComun
    {
        return DB::transaction(function () use ($reserva, $admin, $motivo): ReservaAreaComun {
            AreaComun::query()
                ->whereKey($reserva->area_comun_id)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var ReservaAreaComun $bloqueada */
            $bloqueada = ReservaAreaComun::query()
                ->whereKey($reserva->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($bloqueada->estado !== ReservaAreaComun::ESTADO_PENDIENTE) {
                throw ValidationException::withMessages([
                    'estado' => 'Solo se pueden aprobar reservas que se encuentren en estado pendiente.',
                ]);
            }

            $fechaStr = $bloqueada->fecha->format('Y-m-d');
            $horaInicio = $this->normalizarHora((string) $bloqueada->hora_inicio);
            $horaFin = $this->normalizarHora((string) $bloqueada->hora_fin);
            $inicioDt = Carbon::parse("{$fechaStr} {$horaInicio}");
            $finDt = Carbon::parse("{$fechaStr} {$horaFin}");

            $this->validarSinBloqueos($bloqueada->area_comun_id, $inicioDt, $finDt);
            $this->validarSinSolapamiento($bloqueada->area_comun_id, $fechaStr, $horaInicio, $horaFin, $bloqueada->id);

            $bloqueada->update([
                'estado' => ReservaAreaComun::ESTADO_APROBADA,
                'motivo_resolucion' => $motivo,
                'resuelto_por' => $admin->id,
                'resuelto_en' => now(),
            ]);

            return $bloqueada->fresh();
        });
    }

    /**
     * Rechaza una reserva pendiente.
     */
    public function rechazar(ReservaAreaComun $reserva, User $admin, ?string $motivo = null): ReservaAreaComun
    {
        return DB::transaction(function () use ($reserva, $admin, $motivo): ReservaAreaComun {
            /** @var ReservaAreaComun $bloqueada */
            $bloqueada = ReservaAreaComun::query()
                ->whereKey($reserva->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($bloqueada->estado !== ReservaAreaComun::ESTADO_PENDIENTE) {
                throw ValidationException::withMessages([
                    'estado' => 'Solo se pueden rechazar reservas que se encuentren en estado pendiente.',
                ]);
            }

            $bloqueada->update([
                'estado' => ReservaAreaComun::ESTADO_RECHAZADA,
                'motivo_resolucion' => $motivo,
                'resuelto_por' => $admin->id,
                'resuelto_en' => now(),
            ]);

            return $bloqueada->fresh();
        });
    }

    /**
     * Cancela una reserva activa (pendiente o aprobada).
     * Los residentes solo pueden cancelar reservas futuras.
     */
    public function cancelar(ReservaAreaComun $reserva, User $actor, ?string $motivo = null, bool $esAdmin = false): ReservaAreaComun
    {
        return DB::transaction(function () use ($reserva, $actor, $motivo, $esAdmin): ReservaAreaComun {
            /** @var ReservaAreaComun $bloqueada */
            $bloqueada = ReservaAreaComun::query()
                ->whereKey($reserva->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $bloqueada->esActiva()) {
                throw ValidationException::withMessages([
                    'estado' => 'Solo se pueden cancelar reservas en estado pendiente o aprobada.',
                ]);
            }

            if (! $esAdmin) {
                $fechaStr = $bloqueada->fecha->format('Y-m-d');
                $horaInicio = $this->normalizarHora((string) $bloqueada->hora_inicio);
                $inicioDt = Carbon::parse("{$fechaStr} {$horaInicio}");

                if ($inicioDt->isPast()) {
                    throw ValidationException::withMessages([
                        'fecha' => 'Solo es posible cancelar reservas futuras que aún no hayan comenzado.',
                    ]);
                }
            }

            $bloqueada->update([
                'estado' => ReservaAreaComun::ESTADO_CANCELADA,
                'motivo_resolucion' => $motivo,
                'resuelto_por' => $actor->id,
                'resuelto_en' => now(),
            ]);

            return $bloqueada->fresh();
        });
    }

    /**
     * Devuelve las reservas activas y bloqueos de mantenimiento para un área y fecha.
     *
     * @return array{reservas: array<int, array<string, mixed>>, bloqueos: array<int, array<string, mixed>>}
     */
    public function disponibilidadPorFecha(AreaComun $area, string $fecha): array
    {
        $fechaCarbon = Carbon::parse($fecha);
        $fechaStr = $fechaCarbon->format('Y-m-d');
        $inicioDia = $fechaCarbon->copy()->startOfDay();
        $finDia = $fechaCarbon->copy()->endOfDay();

        $reservas = ReservaAreaComun::query()
            ->where('area_comun_id', $area->id)
            ->whereDate('fecha', $fechaStr)
            ->whereIn('estado', ReservaAreaComun::ESTADOS_ACTIVOS)
            ->orderBy('hora_inicio')
            ->get()
            ->map(fn (ReservaAreaComun $r): array => [
                'id' => $r->id,
                'hora_inicio' => substr((string) $r->hora_inicio, 0, 5),
                'hora_fin' => substr((string) $r->hora_fin, 0, 5),
                'estado' => $r->estado,
            ])
            ->values()
            ->all();

        $bloqueos = BloqueoAreaComun::query()
            ->where('area_comun_id', $area->id)
            ->where('fecha_inicio', '<=', $finDia)
            ->where('fecha_fin', '>=', $inicioDia)
            ->orderBy('fecha_inicio')
            ->get()
            ->map(fn (BloqueoAreaComun $b): array => [
                'id' => $b->id,
                'fecha_inicio' => $b->fecha_inicio->format('Y-m-d H:i'),
                'fecha_fin' => $b->fecha_fin->format('Y-m-d H:i'),
                'motivo' => $b->motivo,
            ])
            ->values()
            ->all();

        return [
            'reservas' => $reservas,
            'bloqueos' => $bloqueos,
        ];
    }

    protected function validarSinBloqueos(int $areaComunId, Carbon $inicioDt, Carbon $finDt): void
    {
        $bloqueo = BloqueoAreaComun::query()
            ->where('area_comun_id', $areaComunId)
            ->where('fecha_inicio', '<', $finDt)
            ->where('fecha_fin', '>', $inicioDt)
            ->first();

        if ($bloqueo !== null) {
            throw ValidationException::withMessages([
                'hora_inicio' => "El área común está bloqueada por mantenimiento en ese horario ({$bloqueo->motivo}).",
            ]);
        }
    }

    protected function validarSinSolapamiento(
        int $areaComunId,
        string $fechaStr,
        string $horaInicio,
        string $horaFin,
        ?int $excluirReservaId = null
    ): void {
        $query = ReservaAreaComun::query()
            ->where('area_comun_id', $areaComunId)
            ->whereDate('fecha', $fechaStr)
            ->whereIn('estado', ReservaAreaComun::ESTADOS_ACTIVOS)
            ->where('hora_inicio', '<', $horaFin)
            ->where('hora_fin', '>', $horaInicio);

        if ($excluirReservaId !== null) {
            $query->where('id', '!=', $excluirReservaId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'hora_inicio' => 'El horario seleccionado se solapa con otra reserva activa para esta área común.',
            ]);
        }
    }

    protected function normalizarHora(string $hora): string
    {
        $hora = trim($hora);
        if (preg_match('/^\d{2}:\d{2}$/', $hora) === 1) {
            return $hora.':00';
        }

        return Carbon::parse($hora)->format('H:i:s');
    }
}
