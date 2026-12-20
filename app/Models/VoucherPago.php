<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VoucherPago extends Model
{
    use HasFactory;

    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_PROCESADO = 'procesado';
    public const ESTADO_RECHAZADO = 'rechazado';

    /** @var array<int, string> */
    public const ESTADOS = [
        self::ESTADO_PENDIENTE,
        self::ESTADO_PROCESADO,
        self::ESTADO_RECHAZADO,
    ];

    /** @var array<int, string> */
    public const BANCOS = [
        'BCP',
        'BBVA',
        'Interbank',
        'Scotiabank',
        'Yape',
        'Plin',
        'Otro',
    ];

    protected $table = 'vouchers_pago';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'condominio_id',
        'immobile_id',
        'user_id',
        'periodo',
        'banco',
        'numero_operacion',
        'fecha_pago',
        'monto',
        'comprobante_path',
        'estado',
        'comentario_residente',
        'comentario_admin',
        'revisado_por',
        'revisado_en',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'condominio_id' => 'integer',
        'immobile_id' => 'integer',
        'user_id' => 'integer',
        'fecha_pago' => 'date:Y-m-d',
        'monto' => 'decimal:2',
        'revisado_por' => 'integer',
        'revisado_en' => 'datetime',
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

    public function revisadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revisado_por');
    }
}
