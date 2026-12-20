<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class InvitacionVisita extends Model
{
    use HasFactory;

    public const ESTADO_ACTIVA = 'activa';
    public const ESTADO_USADA = 'usada';
    public const ESTADO_CANCELADA = 'cancelada';
    public const ESTADO_VENCIDA = 'vencida';

    public const ESTADOS = [
        self::ESTADO_ACTIVA,
        self::ESTADO_USADA,
        self::ESTADO_CANCELADA,
        self::ESTADO_VENCIDA,
    ];

    public const TIPOS_DOCUMENTO = [
        'DNI',
        'CE',
        'Pasaporte',
    ];

    public const MOTIVOS = [
        'Visita',
        'Airbnb',
        'Trabajo',
        'Empleado',
        'Reunión social',
        'Salud',
        'Entrega',
        'Otros',
    ];

    protected $table = 'invitaciones_visitas';

    protected $fillable = [
        'condominio_id',
        'immobile_id',
        'user_id',
        'codigo_acceso',
        'nombre_visitante',
        'tipo_documento',
        'numero_documento',
        'empresa',
        'fecha_inicio',
        'fecha_fin',
        'motivo',
        'requiere_estacionamiento',
        'placa_vehiculo',
        'acompanantes',
        'observacion',
        'estado',
        'asistio_en',
        'registrado_por',
    ];

    protected $casts = [
        'condominio_id' => 'integer',
        'immobile_id' => 'integer',
        'user_id' => 'integer',
        'fecha_inicio' => 'datetime',
        'fecha_fin' => 'datetime',
        'requiere_estacionamiento' => 'boolean',
        'acompanantes' => 'array',
        'asistio_en' => 'datetime',
        'registrado_por' => 'integer',
    ];

    public static function generarCodigoAcceso(): string
    {
        do {
            $codigo = 'VIS-'.strtoupper(Str::random(8));
        } while (self::where('codigo_acceso', $codigo)->exists());

        return $codigo;
    }

    public function condominio(): BelongsTo
    {
        return $this->belongsTo(Condominio::class, 'condominio_id');
    }

    public function immobile(): BelongsTo
    {
        return $this->belongsTo(Immobile::class, 'immobile_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    public function scopeDelCondominio(Builder $query, int $condominioId): Builder
    {
        return $query->where('condominio_id', $condominioId);
    }

    public function estadoEfectivo(): string
    {
        if ($this->estado === self::ESTADO_ACTIVA && $this->fecha_fin !== null && $this->fecha_fin->isPast()) {
            return self::ESTADO_VENCIDA;
        }

        return (string) $this->estado;
    }

    public function puedeMarcarAsistencia(): bool
    {
        return $this->estado === self::ESTADO_ACTIVA;
    }

    public function puedeCancelar(): bool
    {
        return $this->estado === self::ESTADO_ACTIVA;
    }
}
