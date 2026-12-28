<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AsambleaVotacionUrna extends Model
{
    protected $table = 'asamblea_votacion_urnas';

    protected $fillable = [
        'votacion_id',
        'opcion_id',
        'peso_alicuota',
        'peso_unidad',
        'codigo_recibo',
        'emitido_en',
    ];

    protected $casts = [
        'peso_alicuota' => 'float',
        'peso_unidad' => 'integer',
        'emitido_en' => 'datetime',
    ];

    public static function generarCodigoRecibo(): string
    {
        do {
            $hash = strtoupper(substr(hash('sha256', Str::uuid()->toString().microtime(true)), 0, 8));
            $codigo = 'VOT-'.substr($hash, 0, 4).'-'.substr($hash, 4, 4);
        } while (self::where('codigo_recibo', $codigo)->exists());

        return $codigo;
    }

    public function votacion(): BelongsTo
    {
        return $this->belongsTo(AsambleaVotacion::class, 'votacion_id');
    }

    public function opcion(): BelongsTo
    {
        return $this->belongsTo(AsambleaVotacionOpcion::class, 'opcion_id');
    }
}
