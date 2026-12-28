<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class AsambleaVotacion extends Model
{
    protected $table = 'asamblea_votaciones';

    protected $fillable = [
        'condominio_id',
        'titulo',
        'descripcion',
        'codigo_publico',
        'modo_computo',
        'inicia_en',
        'termina_en',
        'ocultar_resultados_hasta_cierre',
        'requerir_selfie_dni',
        'estado',
        'creado_por',
    ];

    protected $casts = [
        'inicia_en' => 'datetime',
        'termina_en' => 'datetime',
        'ocultar_resultados_hasta_cierre' => 'boolean',
        'requerir_selfie_dni' => 'boolean',
    ];

    public const MODOS = ['alicuota', 'unidad'];
    public const ESTADOS = ['borrador', 'abierta', 'cerrada'];

    public static function generarCodigo(): string
    {
        do {
            $codigo = 'vot-'.Str::lower(Str::random(8));
        } while (self::where('codigo_publico', $codigo)->exists());

        return $codigo;
    }

    public function condominio(): BelongsTo
    {
        return $this->belongsTo(Condominio::class, 'condominio_id');
    }

    public function opciones(): HasMany
    {
        return $this->hasMany(AsambleaVotacionOpcion::class, 'votacion_id')->orderBy('orden');
    }

    public function electores(): HasMany
    {
        return $this->hasMany(AsambleaVotacionElector::class, 'votacion_id');
    }

    public function urnas(): HasMany
    {
        return $this->hasMany(AsambleaVotacionUrna::class, 'votacion_id');
    }

    public function estaEnVentanaActiva(): bool
    {
        return $this->estadoVentana() === 'activa';
    }

    public function estadoVentana(): string
    {
        if ($this->estado === 'cerrada') {
            return 'cerrada';
        }

        if ($this->estado !== 'abierta') {
            return 'borrador';
        }

        $ahora = now();

        if ($this->inicia_en && $ahora->lessThan($this->inicia_en)) {
            return 'antes_de_inicio';
        }

        if ($this->termina_en && $ahora->greaterThan($this->termina_en)) {
            return 'finalizada';
        }

        return 'activa';
    }

    public function puedeMostrarResultados(): bool
    {
        if (! $this->ocultar_resultados_hasta_cierre) {
            return true;
        }

        return $this->estado === 'cerrada' || now()->greaterThan($this->termina_en);
    }
}
