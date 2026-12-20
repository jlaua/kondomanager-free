<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BloqueoAreaComun extends Model
{
    use HasFactory;

    protected $table = 'bloqueos_areas_comunes';

    protected $fillable = [
        'area_comun_id',
        'fecha_inicio',
        'fecha_fin',
        'motivo',
        'creado_por',
    ];

    protected $casts = [
        'area_comun_id' => 'integer',
        'fecha_inicio' => 'datetime',
        'fecha_fin' => 'datetime',
        'creado_por' => 'integer',
    ];

    public function areaComun(): BelongsTo
    {
        return $this->belongsTo(AreaComun::class, 'area_comun_id');
    }

    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function scopeVigentes(Builder $query): Builder
    {
        return $query->where('fecha_fin', '>=', now());
    }
}
