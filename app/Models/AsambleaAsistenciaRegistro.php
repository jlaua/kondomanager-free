<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AsambleaAsistenciaRegistro extends Model
{
    protected $table = 'asamblea_asistencias_registro';

    protected $fillable = [
        'sesion_id',
        'immobile_id',
        'unidad_texto',
        'nombre_asistente',
        'dni',
        'email',
        'telefono',
        'tipo_participacion',
        'modalidad_asistencia',
        'propietario_representado',
        'alicuota_porcentaje',
        'carta_poder_path',
        'estado_validacion',
        'check_in_en',
        'observaciones',
    ];

    protected $casts = [
        'alicuota_porcentaje' => 'float',
        'check_in_en' => 'datetime',
    ];

    public const TIPOS = ['propietario', 'copropietario', 'carta_poder', 'inquilino', 'invitado'];
    public const MODALIDADES = ['presencial', 'virtual'];
    public const ESTADOS_VALIDACION = ['confirmado', 'pendiente', 'observado'];

    public function sesion(): BelongsTo
    {
        return $this->belongsTo(AsambleaSesion::class, 'sesion_id');
    }

    public function immobile(): BelongsTo
    {
        return $this->belongsTo(Immobile::class, 'immobile_id');
    }
}
