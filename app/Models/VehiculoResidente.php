<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehiculoResidente extends Model
{
    use HasFactory;

    public const TIPO_AUTO = 'auto';
    public const TIPO_CAMIONETA = 'camioneta';
    public const TIPO_MOTO = 'moto';
    public const TIPO_BICICLETA = 'bicicleta';

    public const TIPOS = [
        self::TIPO_AUTO,
        self::TIPO_CAMIONETA,
        self::TIPO_MOTO,
        self::TIPO_BICICLETA,
    ];

    protected $table = 'vehiculos_residentes';

    protected $fillable = [
        'condominio_id',
        'immobile_id',
        'user_id',
        'placa',
        'marca',
        'modelo',
        'color',
        'tipo',
        'activo',
    ];

    protected $casts = [
        'condominio_id' => 'integer',
        'immobile_id' => 'integer',
        'user_id' => 'integer',
        'activo' => 'boolean',
    ];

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

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }
}
