<?php

namespace Database\Seeders;

use App\Models\AsambleaAsistenciaRegistro;
use App\Models\AsambleaSesion;
use App\Models\Condominio;
use App\Models\Immobile;
use App\Models\User;
use Illuminate\Database\Seeder;

class AsambleaEjemplo27DicSeeder extends Seeder
{
    public function run(): void
    {
        $condominio = Condominio::query()
            ->where('codice_identificativo', 'MTD-001')
            ->first()
            ?? Condominio::query()->orderBy('id')->first();

        if (! $condominio) {
            return;
        }

        $admin = User::query()->where('email', 'jlaua@hotmail.com')->first()
            ?? User::query()->orderBy('id')->first();

        $sesion = AsambleaSesion::updateOrCreate(
            ['codigo_publico' => 'mambo-27dic-2026'],
            [
                'condominio_id' => $condominio->id,
                'titulo' => 'Asamblea General Extraordinaria — Condominio Mambo Top Doss',
                'descripcion' => 'Reunión virtual por Microsoft Teams para aprobación de presupuesto anual, mejoras de seguridad y elecciones de directiva. Registra tu asistencia para validar el quórum y acceder al enlace de la videollamada.',
                'fecha_hora' => '2026-12-27 11:00:00',
                'enlace_videollamada' => 'https://teams.live.com/meet/mambo-top-doss-20261227',
                'estado' => 'abierta',
                'creado_por' => $admin?->id,
            ]
        );

        $inmueble309 = Immobile::query()
            ->where('condominio_id', $condominio->id)
            ->where('interno', '309C')
            ->first();

        $inmueble101 = Immobile::query()
            ->where('condominio_id', $condominio->id)
            ->where('interno', '101A')
            ->first();

        AsambleaAsistenciaRegistro::updateOrCreate(
            [
                'sesion_id' => $sesion->id,
                'dni' => '42819034',
            ],
            [
                'immobile_id' => $inmueble309?->id,
                'unidad_texto' => '309C',
                'nombre_asistente' => 'Carlos Mendoza Paredes',
                'email' => 'cmendoza@ejemplo.pe',
                'tipo_participacion' => 'propietario',
                'alicuota_porcentaje' => 0.2901,
                'estado_validacion' => 'confirmado',
                'check_in_en' => '2026-12-27 10:42:00',
                'observaciones' => 'Registro de ejemplo pre-cargado',
            ]
        );

        AsambleaAsistenciaRegistro::updateOrCreate(
            [
                'sesion_id' => $sesion->id,
                'dni' => '45120987',
            ],
            [
                'immobile_id' => $inmueble101?->id,
                'unidad_texto' => '101A',
                'nombre_asistente' => 'Lucía Quispe Herrera',
                'email' => 'lquispe@ejemplo.pe',
                'tipo_participacion' => 'carta_poder',
                'alicuota_porcentaje' => 0.3150,
                'estado_validacion' => 'pendiente',
                'check_in_en' => '2026-12-27 10:48:00',
                'observaciones' => 'Representa al propietario titular con carta poder simple',
            ]
        );
    }
}
