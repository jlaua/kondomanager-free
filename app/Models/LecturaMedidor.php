<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LecturaMedidor extends Model
{
    use HasFactory;

    public const ESTADO_VALIDADA = 'validada';
    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_RECHAZADA = 'rechazada';

    public const DEFAULT_PRECIO_UNITARIO = 4.0750;

    /** @var array<int, string> */
    public const ESTADOS = [
        self::ESTADO_VALIDADA,
        self::ESTADO_PENDIENTE,
        self::ESTADO_RECHAZADA,
    ];

    protected $table = 'lecturas_medidores';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'medidor_id',
        'periodo',
        'fecha_lectura',
        'lectura_anterior',
        'lectura_actual',
        'consumo',
        'precio_unitario',
        'monto_calculado',
        'es_reemplazo_medidor',
        'estado',
        'foto_path',
        'registrado_por',
        'observaciones',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'medidor_id' => 'integer',
        'registrado_por' => 'integer',
        'fecha_lectura' => 'date:Y-m-d',
        'lectura_anterior' => 'decimal:3',
        'lectura_actual' => 'decimal:3',
        'consumo' => 'decimal:3',
        'precio_unitario' => 'decimal:4',
        'monto_calculado' => 'decimal:2',
        'es_reemplazo_medidor' => 'boolean',
    ];

    public function medidor(): BelongsTo
    {
        return $this->belongsTo(Medidor::class, 'medidor_id');
    }

    public function registrador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }
}
