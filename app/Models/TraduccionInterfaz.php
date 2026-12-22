<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class TraduccionInterfaz extends Model
{
    protected $table = 'traducciones_interfaz';

    protected $fillable = ['locale', 'texto_original', 'texto_traducido', 'modulo', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    public const CACHE_PREFIX = 'traducciones_interfaz_';

    protected static function booted(): void
    {
        static::saved(fn (self $t) => Cache::forget(self::CACHE_PREFIX.$t->locale));
        static::deleted(fn (self $t) => Cache::forget(self::CACHE_PREFIX.$t->locale));
    }

    /** Mapa texto_original => texto_traducido para el idioma indicado (cacheado). */
    public static function mapa(string $locale): array
    {
        try {
            if (! Schema::hasTable('traducciones_interfaz')) {
                return [];
            }

            return Cache::rememberForever(self::CACHE_PREFIX.$locale, fn () => self::query()
                ->where('locale', $locale)
                ->where('activo', true)
                ->pluck('texto_traducido', 'texto_original')
                ->all());
        } catch (\Throwable) {
            return [];
        }
    }
}
