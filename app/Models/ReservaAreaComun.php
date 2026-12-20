<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservaAreaComun extends Model
{
    use HasFactory;

    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_APROBADA = 'aprobada';
    public const ESTADO_RECHAZADA = 'rechazada';
    public const ESTADO_CANCELADA = 'cancelada';

    public const ESTADOS_ACTIVOS = [
        self::ESTADO_PENDIENTE,
        self::ESTADO_APROBADA,
    ];

    protected $table = 'reservas_areas_comunes';

    protected $fillable = [
        'area_comun_id',
        'condominio_id',
        'immobile_id',
        'user_id',
        'fecha',
        'hora_inicio',
        'hora_fin',
        'cantidad_invitados',
        'estado',
        'monto_tarifa',
        'notas_residente',
        'acepto_reglamento',
        'motivo_resolucion',
        'resuelto_por',
        'resuelto_en',
    ];

    protected $casts = [
        'area_comun_id' => 'integer',
        'condominio_id' => 'integer',
        'immobile_id' => 'integer',
        'user_id' => 'integer',
        'fecha' => 'date:Y-m-d',
        'cantidad_invitados' => 'integer',
        'monto_tarifa' => 'decimal:2',
        'acepto_reglamento' => 'boolean',
        'resuelto_por' => 'integer',
        'resuelto_en' => 'datetime',
    ];

    public function areaComun(): BelongsTo
    {
        return $this->belongsTo(AreaComun::class, 'area_comun_id');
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

    public function resueltoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resuelto_por');
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->whereIn('estado', self::ESTADOS_ACTIVOS);
    }

    public function scopeDelCondominio(Builder $query, int $condominioId): Builder
    {
        return $query->where('condominio_id', $condominioId);
    }

    public function esActiva(): bool
    {
        return in_array($this->estado, self::ESTADOS_ACTIVOS, true);
    }
}
