<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AsambleaVotacionOpcion extends Model
{
    protected $table = 'asamblea_votacion_opciones';

    protected $fillable = [
        'votacion_id',
        'titulo',
        'descripcion',
        'orden',
    ];

    public function votacion(): BelongsTo
    {
        return $this->belongsTo(AsambleaVotacion::class, 'votacion_id');
    }

    public function urnas(): HasMany
    {
        return $this->hasMany(AsambleaVotacionUrna::class, 'opcion_id');
    }
}
