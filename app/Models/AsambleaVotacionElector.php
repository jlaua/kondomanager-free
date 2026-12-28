<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AsambleaVotacionElector extends Model
{
    protected $table = 'asamblea_votacion_electores';

    protected $fillable = [
        'votacion_id',
        'immobile_id',
        'unidad_texto',
        'nombre_elector',
        'email',
        'alicuota_porcentaje',
        'habilitado',
        'token_acceso',
        'invitacion_enviada_en',
        'voto_emitido_en',
        'selfie_dni_path',
    ];

    protected $casts = [
        'alicuota_porcentaje' => 'float',
        'habilitado' => 'boolean',
        'invitacion_enviada_en' => 'datetime',
        'voto_emitido_en' => 'datetime',
    ];

    public static function generarToken(): string
    {
        do {
            $token = Str::lower(Str::random(32));
        } while (self::where('token_acceso', $token)->exists());

        return $token;
    }

    public function votacion(): BelongsTo
    {
        return $this->belongsTo(AsambleaVotacion::class, 'votacion_id');
    }

    public function immobile(): BelongsTo
    {
        return $this->belongsTo(Immobile::class, 'immobile_id');
    }
}
