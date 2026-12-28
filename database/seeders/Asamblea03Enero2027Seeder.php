<?php

namespace Database\Seeders;

use App\Models\AsambleaSesion;
use App\Models\Condominio;
use App\Models\User;
use Illuminate\Database\Seeder;

class Asamblea03Enero2027Seeder extends Seeder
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

        AsambleaSesion::updateOrCreate(
            ['codigo_publico' => 'mambo-03ene-2027'],
            [
                'condominio_id' => $condominio->id,
                'titulo' => 'Asamblea Ordinaria — Domingo 03 de enero de 2027',
                'descripcion' => 'Convocatoria a Asamblea Ordinaria del Condominio Top Mambo Doss. 1.ª convocatoria: 09:30 a. m. | 2.ª convocatoria: 10:00 a. m. | Lugar: SUM – Torre C (presencial) y modalidad virtual. Agenda: Exposición de empresas administradoras (Dragon, Copropiedad, Vision and Work y Company) y conclusiones. Recuerde regularizar sus cuotas hasta el 31/12/2026 para ejercer derecho a voz y voto.',
                'fecha_hora' => '2027-01-03 09:30:00',
                'enlace_videollamada' => 'https://teams.live.com/meet/9322538317031?p=W2dTiyAOFhCRdj1Km1',
                'estado' => 'abierta',
                'creado_por' => $admin?->id,
            ]
        );
    }
}
