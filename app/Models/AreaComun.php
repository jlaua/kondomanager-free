<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AreaComun extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'areas_comunes';

    protected $fillable = [
        'condominio_id',
        'nombre',
        'descripcion',
        'aforo_maximo',
        'hora_apertura',
        'hora_cierre',
        'duracion_maxima_minutos',
        'anticipacion_maxima_dias',
        'max_reservas_activas_unidad',
        'tarifa',
        'requiere_aprobacion',
        'reglamento',
        'activa',
    ];

    protected $casts = [
        'condominio_id' => 'integer',
        'aforo_maximo' => 'integer',
        'duracion_maxima_minutos' => 'integer',
        'anticipacion_maxima_dias' => 'integer',
        'max_reservas_activas_unidad' => 'integer',
        'tarifa' => 'decimal:2',
        'requiere_aprobacion' => 'boolean',
        'activa' => 'boolean',
    ];

    public function condominio(): BelongsTo
    {
        return $this->belongsTo(Condominio::class, 'condominio_id');
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(ReservaAreaComun::class, 'area_comun_id');
    }

    public function bloqueos(): HasMany
    {
        return $this->hasMany(BloqueoAreaComun::class, 'area_comun_id');
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('activa', true);
    }

    public function scopeDelCondominio(Builder $query, int $condominioId): Builder
    {
        return $query->where('condominio_id', $condominioId);
    }
}
