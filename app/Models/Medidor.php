<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Medidor extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const TIPO_AGUA = 'agua';
    public const TIPO_LUZ = 'luz';
    public const TIPO_GAS = 'gas';

    /** @var array<int, string> */
    public const TIPOS = [
        self::TIPO_AGUA,
        self::TIPO_LUZ,
        self::TIPO_GAS,
    ];

    /** @var array<string, string> */
    public const UNIDADES_POR_TIPO = [
        self::TIPO_AGUA => 'm3',
        self::TIPO_LUZ => 'kWh',
        self::TIPO_GAS => 'm3',
    ];

    protected $table = 'medidores';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'condominio_id',
        'immobile_id',
        'tipo',
        'codigo',
        'unidad_medida',
        'lectura_inicial',
        'activo',
        'notas',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'condominio_id' => 'integer',
        'immobile_id' => 'integer',
        'lectura_inicial' => 'decimal:3',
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

    public function lecturas(): HasMany
    {
        return $this->hasMany(LecturaMedidor::class, 'medidor_id');
    }

    public function ultimaLecturaValidada(): HasOne
    {
        return $this->hasOne(LecturaMedidor::class, 'medidor_id')
            ->where('estado', LecturaMedidor::ESTADO_VALIDADA)
            ->orderByDesc('fecha_lectura')
            ->orderByDesc('id');
    }

    public function ultimaLectura(): HasOne
    {
        return $this->hasOne(LecturaMedidor::class, 'medidor_id')
            ->orderByDesc('fecha_lectura')
            ->orderByDesc('id');
    }

    /**
     * Valor numérico de referencia para la próxima lectura.
     */
    public function valorUltimaLectura(): float
    {
        if ($this->relationLoaded('ultimaLecturaValidada')) {
            $ultima = $this->ultimaLecturaValidada;
        } else {
            $ultima = $this->ultimaLecturaValidada()->first();
        }

        return $ultima ? (float) $ultima->lectura_actual : (float) $this->lectura_inicial;
    }
}
