<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaqueteConserjeria extends Model
{
    use HasFactory;

    public const ESTADO_EN_CONSERJERIA = 'en_conserjeria';
    public const ESTADO_ENTREGADO = 'entregado';

    public const ESTADOS = [
        self::ESTADO_EN_CONSERJERIA,
        self::ESTADO_ENTREGADO,
    ];

    protected $table = 'paquetes_conserjeria';

    protected $fillable = [
        'condominio_id',
        'immobile_id',
        'descripcion',
        'remitente',
        'recibido_por',
        'hora_llegada',
        'estado',
        'hora_entrega',
        'recogido_por',
        'observaciones',
        'registrado_por',
    ];

    protected $casts = [
        'condominio_id' => 'integer',
        'immobile_id' => 'integer',
        'hora_llegada' => 'datetime',
        'hora_entrega' => 'datetime',
        'registrado_por' => 'integer',
    ];

    public function condominio(): BelongsTo
    {
        return $this->belongsTo(Condominio::class, 'condominio_id');
    }

    public function immobile(): BelongsTo
    {
        return $this->belongsTo(Immobile::class, 'immobile_id');
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    public function scopeEnConserjeria(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_EN_CONSERJERIA);
    }

    public function scopeDelCondominio(Builder $query, int $condominioId): Builder
    {
        return $query->where('condominio_id', $condominioId);
    }

    public function estaEnConserjeria(): bool
    {
        return $this->estado === self::ESTADO_EN_CONSERJERIA;
    }
}
