<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class AsambleaSesion extends Model
{
    protected $table = 'asamblea_enlaces_sesion';

    protected $fillable = [
        'condominio_id',
        'titulo',
        'descripcion',
        'fecha_hora',
        'enlace_videollamada',
        'codigo_publico',
        'estado',
        'creado_por',
    ];

    protected $casts = [
        'fecha_hora' => 'datetime',
    ];

    public const ESTADOS = ['abierta', 'en_curso', 'cerrada'];

    public static function generarCodigo(): string
    {
        return 'asm-'.strtolower(Str::random(10));
    }

    public function condominio(): BelongsTo
    {
        return $this->belongsTo(Condominio::class, 'condominio_id');
    }

    public function registros(): HasMany
    {
        return $this->hasMany(AsambleaAsistenciaRegistro::class, 'sesion_id');
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }
}
