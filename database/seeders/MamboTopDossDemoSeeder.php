<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Anagrafica;
use App\Models\AreaComun;
use App\Models\CategoriaDocumento;
use App\Models\Condominio;
use App\Models\Immobile;
use App\Models\LecturaMedidor;
use App\Models\Medidor;
use App\Models\Palazzina;
use App\Models\QuotaTabella;
use App\Models\ReservaAreaComun;
use App\Models\Tabella;
use App\Models\User;
use App\Services\CondominioService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Seeder demostrativo 100% idempotente modelado sobre el caso real de
 * Condominio Mambo Top Doss (Santiago de Surco, Lima, Perú).
 *
 * Todos los datos personales, RUC, DNI, placas y correos son ficticios/anonimizados
 * (cero PII de terceros). Puede ejecutarse múltiples veces sin duplicar registros
 * y tolera de forma segura la presencia o ausencia de las tablas de módulos nuevos
 * (`vouchers_pago`, `invitaciones_visitas`, `paquetes_conserjeria`, `vehiculos_residentes`).
 */
class MamboTopDossDemoSeeder extends Seeder
{
    private const TARIFA_AGUA_M3 = 4.0750;

    public function run(): void
    {
        [$adminUser, $residentUser] = $this->seedUsuariosDemo();

        $condominio = $this->seedCondominio();
        $torres = $this->seedTorres($condominio);
        $unidades = $this->seedUnidadesYParticipacion($condominio, $torres, $residentUser, $adminUser);

        $this->seedCategoriasDocumentales();

        $areas = $this->seedAreasComunes($condominio);
        $this->seedReservasAreasComunes($condominio, $areas, $unidades, $residentUser, $adminUser);

        $this->seedMedidoresYLecturas($condominio, $unidades, $adminUser);

        $this->seedVouchersPago($condominio, $unidades, $residentUser, $adminUser);
        $this->seedInvitacionesVisitas($condominio, $unidades, $residentUser, $adminUser);
        $this->seedPaquetesConserjeria($condominio, $unidades, $adminUser);
        $this->seedVehiculosResidentes($condominio, $unidades, $residentUser);

        $this->command?->info('MamboTopDossDemoSeeder ejecutado correctamente (100% idempotente).');
    }

    /**
     * Obtiene o crea los usuarios de referencia (administrador y residente demo anonimizado).
     *
     * @return array{0: User, 1: User}
     */
    private function seedUsuariosDemo(): array
    {
        $admin = User::query()->orderBy('id')->first();

        if (! $admin) {
            $admin = User::firstOrCreate(
                ['email' => 'admin@km.com'],
                [
                    'name' => 'Administrador Demo',
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            );

            if (method_exists($admin, 'hasRole') && ! $admin->hasRole(Role::AMMINISTRATORE->value)) {
                try {
                    $admin->assignRole(Role::AMMINISTRATORE->value);
                } catch (\Throwable) {
                    // Si aún no se sembraron roles, continuar sin fallar.
                }
            }
        }

        $resident = User::firstOrCreate(
            ['email' => 'residente.309c@mambotopdoss.pe.test'],
            [
                'name' => 'Carlos Mendoza (Dpto. 309C)',
                'password' => Hash::make('DemoResidente2026!'),
                'email_verified_at' => now(),
            ]
        );

        return [$admin, $resident];
    }

    /**
     * Crea o actualiza el Condominio Mambo Top Doss usando CondominioService en la primera ejecución.
     */
    private function seedCondominio(): Condominio
    {
        $datos = [
            'codice_identificativo' => 'MTD-001',
            'is_demo' => true,
            'nome' => 'Condominio Mambo Top Doss',
            'indirizzo' => 'Av. Guardia Civil Sur 325, Santiago de Surco, Lima',
            'comune' => 'Santiago de Surco',
            'provincia' => 'LI',
            'cap' => '15038',
            'email' => 'administracion@mambotopdoss.pe.test',
            'codice_fiscale' => '20601234567',
            'anno_costruzione' => 2021,
            'anno_acquisizione' => 2024,
            'numero_piani' => 16,
            'note' => 'Condominio residencial demostrativo en Santiago de Surco, Lima, Perú (datos anonimizados).',
        ];

        $condominio = Condominio::query()
            ->where('codice_fiscale', $datos['codice_fiscale'])
            ->orWhere('codice_identificativo', $datos['codice_identificativo'])
            ->orWhere('nome', $datos['nome'])
            ->first();

        if ($condominio) {
            $condominio->fill($datos);
            $condominio->save();

            return $condominio;
        }

        return app(CondominioService::class)->createCondominioWithEsercizio($datos);
    }

    /**
     * Crea o actualiza las 3 torres (Palazzina): Torre A, Torre B, Torre C.
     *
     * @return array<string, Palazzina>
     */
    private function seedTorres(Condominio $condominio): array
    {
        $definiciones = [
            'Torre A' => [
                'description' => 'Torre residencial A (16 pisos, ingreso principal por Av. Guardia Civil Sur)',
                'note' => 'Cuenta con 5 zonas de parrilla en azotea y Sala SUM Torre A.',
            ],
            'Torre B' => [
                'description' => 'Torre residencial B (16 pisos, bloque central)',
                'note' => 'Acceso directo a jardines interiores y sótano de cocheras de visita.',
            ],
            'Torre C' => [
                'description' => 'Torre residencial C (16 pisos, bloque posterior)',
                'note' => 'Cuenta con 4 zonas de parrilla en azotea y Sala SUM Torre C.',
            ],
        ];

        $torres = [];
        foreach ($definiciones as $nombre => $meta) {
            $torres[$nombre] = Palazzina::updateOrCreate(
                [
                    'condominio_id' => $condominio->id,
                    'name' => $nombre,
                ],
                [
                    'description' => $meta['description'],
                    'note' => $meta['note'],
                ]
            );
        }

        return $torres;
    }

    /**
     * Crea o actualiza las 12 unidades inmobiliarias distribuidas en las 3 torres,
     * su tabla de alícuotas de participación (incluyendo 309C = 0.2901) y un propietario demo en 309C.
     *
     * @param  array<string, Palazzina>  $torres
     * @return array<string, Immobile>
     */
    private function seedUnidadesYParticipacion(
        Condominio $condominio,
        array $torres,
        User $residentUser,
        User $adminUser
    ): array {
        $tipologiaVivienda = DB::table('tipologie_immobili')->where('nome', 'Abitazione')->value('id')
            ?? DB::table('tipologie_immobili')->value('id');
        $tipologiaComercial = DB::table('tipologie_immobili')->where('nome', 'Locale commerciale')->value('id')
            ?? $tipologiaVivienda;

        $definiciones = [
            '101A' => [
                'torre' => 'Torre A',
                'nome' => 'Departamento 101A',
                'descrizione' => 'Departamento residencial de 3 dormitorios - Torre A, Piso 1',
                'piano' => '1',
                'superficie' => 84.50,
                'numero_vani' => 4,
                'tipologia_id' => $tipologiaVivienda,
                'participacion' => 0.3120,
            ],
            '202A' => [
                'torre' => 'Torre A',
                'nome' => 'Departamento 202A',
                'descrizione' => 'Departamento residencial de 2 dormitorios - Torre A, Piso 2',
                'piano' => '2',
                'superficie' => 72.00,
                'numero_vani' => 3,
                'tipologia_id' => $tipologiaVivienda,
                'participacion' => 0.2655,
            ],
            '504A' => [
                'torre' => 'Torre A',
                'nome' => 'Departamento 504A',
                'descrizione' => 'Departamento residencial de 3 dormitorios - Torre A, Piso 5',
                'piano' => '5',
                'superficie' => 86.20,
                'numero_vani' => 4,
                'tipologia_id' => $tipologiaVivienda,
                'participacion' => 0.3180,
            ],
            '801A' => [
                'torre' => 'Torre A',
                'nome' => 'Departamento 801A',
                'descrizione' => 'Departamento residencial de 3 dormitorios con vista exterior - Torre A, Piso 8',
                'piano' => '8',
                'superficie' => 92.40,
                'numero_vani' => 4,
                'tipologia_id' => $tipologiaVivienda,
                'participacion' => 0.3410,
            ],
            '304B' => [
                'torre' => 'Torre B',
                'nome' => 'Departamento 304B',
                'descrizione' => 'Departamento residencial de 2 dormitorios - Torre B, Piso 3',
                'piano' => '3',
                'superficie' => 74.80,
                'numero_vani' => 3,
                'tipologia_id' => $tipologiaVivienda,
                'participacion' => 0.2760,
            ],
            '608B' => [
                'torre' => 'Torre B',
                'nome' => 'Departamento 608B',
                'descrizione' => 'Departamento residencial de 3 dormitorios - Torre B, Piso 6',
                'piano' => '6',
                'superficie' => 88.10,
                'numero_vani' => 4,
                'tipologia_id' => $tipologiaVivienda,
                'participacion' => 0.3250,
            ],
            '902B' => [
                'torre' => 'Torre B',
                'nome' => 'Departamento 902B',
                'descrizione' => 'Departamento residencial de 2 dormitorios - Torre B, Piso 9',
                'piano' => '9',
                'superficie' => 76.50,
                'numero_vani' => 3,
                'tipologia_id' => $tipologiaVivienda,
                'participacion' => 0.2825,
            ],
            '309C' => [
                'torre' => 'Torre C',
                'nome' => 'Departamento 309C',
                'descrizione' => 'Departamento residencial de 3 dormitorios - Torre C, Piso 3',
                'piano' => '3',
                'superficie' => 78.60,
                'numero_vani' => 4,
                'tipologia_id' => $tipologiaVivienda,
                'participacion' => 0.2901,
            ],
            '805C' => [
                'torre' => 'Torre C',
                'nome' => 'Departamento 805C',
                'descrizione' => 'Departamento residencial de 3 dormitorios - Torre C, Piso 8',
                'piano' => '8',
                'superficie' => 85.00,
                'numero_vani' => 4,
                'tipologia_id' => $tipologiaVivienda,
                'participacion' => 0.3135,
            ],
            '1201C' => [
                'torre' => 'Torre C',
                'nome' => 'Departamento 1201C',
                'descrizione' => 'Departamento residencial de 3 dormitorios - Torre C, Piso 12',
                'piano' => '12',
                'superficie' => 94.00,
                'numero_vani' => 4,
                'tipologia_id' => $tipologiaVivienda,
                'participacion' => 0.3470,
            ],
            '1610C' => [
                'torre' => 'Torre C',
                'nome' => 'Departamento 1610C',
                'descrizione' => 'Departamento dúplex en último piso - Torre C, Piso 16',
                'piano' => '16',
                'superficie' => 112.50,
                'numero_vani' => 5,
                'tipologia_id' => $tipologiaVivienda,
                'participacion' => 0.4150,
            ],
            'Minimarket' => [
                'torre' => 'Torre A',
                'nome' => 'Minimarket',
                'descrizione' => 'Local comercial en primer nivel con acceso desde fachada principal',
                'piano' => '1',
                'superficie' => 64.00,
                'numero_vani' => 2,
                'tipologia_id' => $tipologiaComercial,
                'participacion' => 0.2360,
            ],
        ];

        $unidades = [];
        foreach ($definiciones as $interno => $def) {
            $unidades[$interno] = Immobile::updateOrCreate(
                [
                    'condominio_id' => $condominio->id,
                    'interno' => $interno,
                ],
                [
                    'palazzina_id' => $torres[$def['torre']]->id,
                    'tipologia_id' => $def['tipologia_id'],
                    'nome' => $def['nome'],
                    'descrizione' => $def['descrizione'],
                    'piano' => $def['piano'],
                    'superficie' => $def['superficie'],
                    'numero_vani' => $def['numero_vani'],
                    'attivo' => true,
                    'note' => 'Participación porcentual referencial: ' . number_format($def['participacion'], 4, '.', '') . '%',
                ]
            );
        }

        // Tabla de alícuotas de participación (4 decimales para reflejar 0.2901 en 309C)
        $tabella = Tabella::updateOrCreate(
            [
                'condominio_id' => $condominio->id,
                'nome' => 'Alícuotas de Participación',
            ],
            [
                'tipo' => 'standard',
                'quota' => 'quote',
                'numero_decimali' => 4,
                'descrizione' => 'Porcentaje de participación por unidad inmobiliaria según reglamento interno.',
                'attiva' => true,
                'created_by' => $adminUser->id,
                'updated_by' => $adminUser->id,
            ]
        );

        foreach ($definiciones as $interno => $def) {
            QuotaTabella::updateOrCreate(
                [
                    'tabella_id' => $tabella->id,
                    'immobile_id' => $unidades[$interno]->id,
                ],
                [
                    'valore' => $def['participacion'],
                    'escluso' => false,
                    'created_by' => $adminUser->id,
                    'updated_by' => $adminUser->id,
                ]
            );
        }

        if (Schema::hasColumn('condomini', 'tabella_proprieta_id') && ! $condominio->tabella_proprieta_id) {
            $condominio->forceFill(['tabella_proprieta_id' => $tabella->id])->saveQuietly();
        }

        // Propietario demo anonimizado vinculado al Dpto. 309C para pruebas del portal de residentes
        $anagrafica = Anagrafica::updateOrCreate(
            ['email' => 'residente.309c@mambotopdoss.pe.test'],
            [
                'user_id' => $residentUser->id,
                'nome' => 'Carlos Mendoza Paredes',
                'indirizzo' => 'Av. Guardia Civil Sur 325, Dpto. 309C, Santiago de Surco, Lima',
                'codice_fiscale' => '40123456',
                'tipologia_documento' => 'id_card',
                'numero_documento' => '40123456',
                'luogo_nascita' => 'Lima',
                'data_nascita' => '1986-05-14',
                'telefono' => '01 4450100',
                'cellulare' => '999000309',
                'note' => 'Propietario ficticio de demostración para la unidad 309C.',
            ]
        );

        $anagrafica->condomini()->syncWithoutDetaching([$condominio->id]);

        $existeTitolarita = DB::table('anagrafica_immobile')
            ->where('anagrafica_id', $anagrafica->id)
            ->where('immobile_id', $unidades['309C']->id)
            ->where('tipologia', 'proprietario')
            ->exists();

        if (! $existeTitolarita) {
            DB::table('anagrafica_immobile')->insert([
                'anagrafica_id' => $anagrafica->id,
                'immobile_id' => $unidades['309C']->id,
                'tipologia' => 'proprietario',
                'quota' => 100,
                'attivo' => true,
                'data_inizio' => '2024-01-01',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $unidades;
    }

    /**
     * Crea o actualiza las 12 categorías documentales estándar del condominio.
     */
    private function seedCategoriasDocumentales(): void
    {
        $categorias = [
            '1. Plan Calendarizado de Trabajo' => 'Plan operativo anual y programación mensual de actividades de administración.',
            '2. Cronograma de Mantenimiento de Equipos' => 'Calendario preventivo y correctivo de ascensores, bombas, cisternas y tableros.',
            '3. Reglamento Interno' => 'Reglamento interno inscrito en SUNARP y modificatorias vigentes.',
            '4. Normas de Convivencia y Protocolos' => 'Lineamientos de convivencia, mudanzas, mascotas, visitas y uso de áreas comunes.',
            '5. Estados de Cuenta' => 'Estados de cuenta mensuales, recibos de mantenimiento y balances de tesorería.',
            '6. Documentos del Personal' => 'Contratos, SCTR, carnés y documentación del personal de portería y limpieza.',
            '7. Boletín Informativo' => 'Comunicados, avisos mensuales y boletines de gestión para propietarios y residentes.',
            '8. Presupuesto Anual' => 'Presupuesto anual aprobado por la Junta de Propietarios y proyecciones de gasto.',
            '9. Contrato de Servicios' => 'Contratos vigentes con proveedores de vigilancia, limpieza, mantenimiento y terceros.',
            '10. Consolidado de Ingresos de Alquileres y Multas' => 'Reportes consolidados de ingresos por reservas de áreas comunes, alquileres y multas.',
            '11. Actas de Sesiones de Junta de Propietarios' => 'Actas de asambleas ordinarias y extraordinarias de la Junta de Propietarios.',
            '12. Cronograma de Trabajo de Vigilancia y Limpieza' => 'Turnos, rondas y rutinas operativas de conserjería, seguridad y limpieza.',
        ];

        foreach ($categorias as $nombre => $descripcion) {
            CategoriaDocumento::updateOrCreate(
                ['name' => $nombre],
                ['description' => $descripcion]
            );
        }
    }

    /**
     * Crea o actualiza las áreas comunes reales: 8 cocheras de visita, 9 parrillas y 3 salas SUM.
     *
     * @return array<string, AreaComun>
     */
    private function seedAreasComunes(Condominio $condominio): array
    {
        $tieneTipoEspacio = Schema::hasColumn('areas_comunes', 'tipo_espacio');
        $areas = [];

        $cocheras = [
            'COCHERA 23',
            'COCHERA 24',
            'COCHERA 65',
            'COCHERA 66',
            'COCHERA 107',
            'COCHERA 108',
            'COCHERA 151',
            'COCHERA 152',
        ];

        foreach ($cocheras as $nombre) {
            $attrs = [
                'descripcion' => 'Estacionamiento temporal para visitas registrado en portería.',
                'aforo_maximo' => 1,
                'hora_apertura' => '08:00:00',
                'hora_cierre' => '23:59:00',
                'duracion_maxima_minutos' => 240,
                'anticipacion_maxima_dias' => 15,
                'max_reservas_activas_unidad' => 2,
                'tarifa' => 0.00,
                'requiere_aprobacion' => false,
                'reglamento' => 'Uso exclusivo para visitas registradas. Máximo 4 horas continuas. Prohibido pernoctar sin autorización.',
                'activa' => true,
            ];

            $area = AreaComun::withTrashed()->updateOrCreate(
                [
                    'condominio_id' => $condominio->id,
                    'nombre' => $nombre,
                ],
                $attrs
            );

            if ($tieneTipoEspacio && $area->getAttribute('tipo_espacio') !== 'cochera_visita') {
                $area->forceFill(['tipo_espacio' => 'cochera_visita'])->saveQuietly();
            }

            if ($area->trashed()) {
                $area->restore();
            }

            $areas[$nombre] = $area;
        }

        $parrillas = [
            'PARRILLA 01 - TORRE A',
            'PARRILLA 02 - TORRE A',
            'PARRILLA 03 - TORRE A',
            'PARRILLA 04 - TORRE A',
            'PARRILLA 05 - TORRE A',
            'PARRILLA 01 - TORRE C',
            'PARRILLA 02 - TORRE C',
            'PARRILLA 03 - TORRE C',
            'PARRILLA 04 - TORRE C',
        ];

        foreach ($parrillas as $nombre) {
            $attrs = [
                'descripcion' => 'Estación equipada con parrilla, lavadero y mesas en zona social de azotea.',
                'aforo_maximo' => 15,
                'hora_apertura' => '10:00:00',
                'hora_cierre' => '22:00:00',
                'duracion_maxima_minutos' => 240,
                'anticipacion_maxima_dias' => 30,
                'max_reservas_activas_unidad' => 2,
                'tarifa' => 40.00,
                'requiere_aprobacion' => true,
                'reglamento' => 'Aforo máximo 15 personas. Mantener volumen moderado. Entregar el espacio limpio y sin brasas encendidas.',
                'activa' => true,
            ];

            $area = AreaComun::withTrashed()->updateOrCreate(
                [
                    'condominio_id' => $condominio->id,
                    'nombre' => $nombre,
                ],
                $attrs
            );

            if ($tieneTipoEspacio && $area->getAttribute('tipo_espacio') !== 'parrilla') {
                $area->forceFill(['tipo_espacio' => 'parrilla'])->saveQuietly();
            }

            if ($area->trashed()) {
                $area->restore();
            }

            $areas[$nombre] = $area;
        }

        $salasSum = [
            'SALA SUM TORRE A' => [
                'descripcion' => 'Salón de Usos Múltiples principal ubicado en Torre A con kitchenette y servicios higiénicos.',
                'tarifa' => 120.00,
                'duracion_maxima_minutos' => 360,
            ],
            'SALA SUM TORRE C' => [
                'descripcion' => 'Salón de Usos Múltiples ubicado en Torre C ideal para reuniones familiares y eventos.',
                'tarifa' => 120.00,
                'duracion_maxima_minutos' => 360,
            ],
            'SUM A X HORAS' => [
                'descripcion' => 'Reserva fraccionada por horas de la Sala SUM Torre A para reuniones breves o talleres.',
                'tarifa' => 60.00,
                'duracion_maxima_minutos' => 180,
            ],
        ];

        foreach ($salasSum as $nombre => $meta) {
            $attrs = [
                'descripcion' => $meta['descripcion'],
                'aforo_maximo' => 40,
                'hora_apertura' => '09:00:00',
                'hora_cierre' => '23:00:00',
                'duracion_maxima_minutos' => $meta['duracion_maxima_minutos'],
                'anticipacion_maxima_dias' => 45,
                'max_reservas_activas_unidad' => 2,
                'tarifa' => $meta['tarifa'],
                'requiere_aprobacion' => true,
                'reglamento' => 'Aforo máximo 40 personas. Presentar lista de invitados 24 horas antes. Respetar horario de cierre a las 23:00.',
                'activa' => true,
            ];

            $area = AreaComun::withTrashed()->updateOrCreate(
                [
                    'condominio_id' => $condominio->id,
                    'nombre' => $nombre,
                ],
                $attrs
            );

            if ($tieneTipoEspacio && $area->getAttribute('tipo_espacio') !== 'sum') {
                $area->forceFill(['tipo_espacio' => 'sum'])->saveQuietly();
            }

            if ($area->trashed()) {
                $area->restore();
            }

            $areas[$nombre] = $area;
        }

        return $areas;
    }

    /**
     * Crea 4 reservas de ejemplo (aprobadas y pendientes) de forma idempotente.
     *
     * @param  array<string, AreaComun>  $areas
     * @param  array<string, Immobile>  $unidades
     */
    private function seedReservasAreasComunes(
        Condominio $condominio,
        array $areas,
        array $unidades,
        User $residentUser,
        User $adminUser
    ): void {
        $tieneAceptoReglamento = Schema::hasColumn('reservas_areas_comunes', 'acepto_reglamento');

        $reservas = [
            [
                'area' => 'PARRILLA 01 - TORRE C',
                'unidad' => '309C',
                'fecha' => '2026-12-22',
                'hora_inicio' => '13:00:00',
                'hora_fin' => '17:00:00',
                'cantidad_invitados' => 10,
                'estado' => ReservaAreaComun::ESTADO_APROBADA,
                'monto_tarifa' => 40.00,
                'notas_residente' => 'Almuerzo familiar de fin de semana.',
                'motivo_resolucion' => 'Reserva aprobada y tarifa validada.',
                'resuelto_por' => $adminUser->id,
                'resuelto_en' => '2026-12-18 10:30:00',
            ],
            [
                'area' => 'COCHERA 23',
                'unidad' => '101A',
                'fecha' => '2026-12-23',
                'hora_inicio' => '18:00:00',
                'hora_fin' => '21:30:00',
                'cantidad_invitados' => 1,
                'estado' => ReservaAreaComun::ESTADO_APROBADA,
                'monto_tarifa' => 0.00,
                'notas_residente' => 'Visita familiar con vehículo particular.',
                'motivo_resolucion' => 'Aprobación automática de cochera de visita.',
                'resuelto_por' => $adminUser->id,
                'resuelto_en' => '2026-12-19 09:15:00',
            ],
            [
                'area' => 'SALA SUM TORRE A',
                'unidad' => '504A',
                'fecha' => '2026-12-27',
                'hora_inicio' => '16:00:00',
                'hora_fin' => '21:00:00',
                'cantidad_invitados' => 28,
                'estado' => ReservaAreaComun::ESTADO_PENDIENTE,
                'monto_tarifa' => 120.00,
                'notas_residente' => 'Celebración de cumpleaños infantil.',
                'motivo_resolucion' => null,
                'resuelto_por' => null,
                'resuelto_en' => null,
            ],
            [
                'area' => 'SUM A X HORAS',
                'unidad' => '608B',
                'fecha' => '2026-12-29',
                'hora_inicio' => '19:00:00',
                'hora_fin' => '21:00:00',
                'cantidad_invitados' => 12,
                'estado' => ReservaAreaComun::ESTADO_PENDIENTE,
                'monto_tarifa' => 60.00,
                'notas_residente' => 'Reunión de coordinación de vecinos de Torre B.',
                'motivo_resolucion' => null,
                'resuelto_por' => null,
                'resuelto_en' => null,
            ],
        ];

        foreach ($reservas as $item) {
            $attrs = [
                'condominio_id' => $condominio->id,
                'user_id' => $residentUser->id,
                'hora_fin' => $item['hora_fin'],
                'cantidad_invitados' => $item['cantidad_invitados'],
                'estado' => $item['estado'],
                'monto_tarifa' => $item['monto_tarifa'],
                'notas_residente' => $item['notas_residente'],
                'motivo_resolucion' => $item['motivo_resolucion'],
                'resuelto_por' => $item['resuelto_por'],
                'resuelto_en' => $item['resuelto_en'],
            ];

            $reserva = ReservaAreaComun::updateOrCreate(
                [
                    'area_comun_id' => $areas[$item['area']]->id,
                    'immobile_id' => $unidades[$item['unidad']]->id,
                    'fecha' => $item['fecha'],
                    'hora_inicio' => $item['hora_inicio'],
                ],
                $attrs
            );

            if ($tieneAceptoReglamento && ! $reserva->getAttribute('acepto_reglamento')) {
                $reserva->forceFill(['acepto_reglamento' => true])->saveQuietly();
            }
        }
    }

    /**
     * Crea o actualiza los 12 medidores de agua y 3 meses de lecturas (2026-09, 2026-10, 2026-11)
     * con tarifa S/ 4.0750 por m³ y consumos domiciliarios realistas (8 a 22 m³/mes).
     *
     * @param  array<string, Immobile>  $unidades
     */
    private function seedMedidoresYLecturas(Condominio $condominio, array $unidades, User $adminUser): void
    {
        $tienePrecioUnitario = Schema::hasColumn('lecturas_medidores', 'precio_unitario');
        $tieneMontoCalculado = Schema::hasColumn('lecturas_medidores', 'monto_calculado');

        // [unidad => [codigo, lectura_inicial, [2026-09, 2026-10, 2026-11]]]
        $series = [
            '101A' => ['AG-101A', 142.500, [14.200, 15.800, 13.600]],
            '202A' => ['AG-202A', 98.000, [9.400, 10.100, 8.900]],
            '504A' => ['AG-504A', 215.300, [16.500, 17.200, 15.900]],
            '801A' => ['AG-801A', 184.700, [18.100, 16.400, 19.000]],
            '304B' => ['AG-304B', 110.200, [11.300, 10.800, 12.100]],
            '608B' => ['AG-608B', 260.000, [15.000, 16.300, 14.700]],
            '902B' => ['AG-902B', 131.400, [10.500, 9.800, 11.200]],
            '309C' => ['AG-309C', 175.600, [13.400, 14.600, 12.900]],
            '805C' => ['AG-805C', 204.800, [15.700, 14.900, 16.200]],
            '1201C' => ['AG-1201C', 289.100, [19.200, 18.500, 20.400]],
            '1610C' => ['AG-1610C', 320.000, [21.000, 19.800, 21.600]],
            'Minimarket' => ['AG-MINIMARKET', 410.500, [18.400, 20.100, 19.500]],
        ];

        $periodos = [
            ['periodo' => '2026-09', 'fecha' => '2026-09-28'],
            ['periodo' => '2026-10', 'fecha' => '2026-10-28'],
            ['periodo' => '2026-11', 'fecha' => '2026-11-28'],
        ];

        foreach ($series as $unidad => [$codigo, $lecturaInicial, $consumos]) {
            $medidor = Medidor::withTrashed()->updateOrCreate(
                [
                    'condominio_id' => $condominio->id,
                    'codigo' => $codigo,
                ],
                [
                    'immobile_id' => $unidades[$unidad]->id,
                    'tipo' => Medidor::TIPO_AGUA,
                    'unidad_medida' => 'm3',
                    'lectura_inicial' => $lecturaInicial,
                    'activo' => true,
                    'notas' => 'Medidor domiciliario de agua potable instalado en gabinete de piso.',
                ]
            );

            if ($medidor->trashed()) {
                $medidor->restore();
            }

            $anterior = $lecturaInicial;
            foreach ($periodos as $idx => $infoPeriodo) {
                $consumo = $consumos[$idx];
                $actual = round($anterior + $consumo, 3);
                $monto = round($consumo * self::TARIFA_AGUA_M3, 2);

                $attrs = [
                    'fecha_lectura' => $infoPeriodo['fecha'],
                    'lectura_anterior' => $anterior,
                    'lectura_actual' => $actual,
                    'consumo' => $consumo,
                    'es_reemplazo_medidor' => false,
                    'estado' => LecturaMedidor::ESTADO_VALIDADA,
                    'registrado_por' => $adminUser->id,
                    'observaciones' => 'Lectura mensual de cierre validada por administración.',
                ];

                $lectura = LecturaMedidor::updateOrCreate(
                    [
                        'medidor_id' => $medidor->id,
                        'periodo' => $infoPeriodo['periodo'],
                    ],
                    $attrs
                );

                $extrasLectura = [];
                if ($tienePrecioUnitario) {
                    $extrasLectura['precio_unitario'] = self::TARIFA_AGUA_M3;
                }
                if ($tieneMontoCalculado) {
                    $extrasLectura['monto_calculado'] = $monto;
                }
                if ($extrasLectura !== []) {
                    $lectura->forceFill($extrasLectura)->saveQuietly();
                }

                $anterior = $actual;
            }
        }
    }

    /**
     * Crea comprobantes de pago (vouchers) si existe la tabla `vouchers_pago`.
     *
     * @param  array<string, Immobile>  $unidades
     */
    private function seedVouchersPago(
        Condominio $condominio,
        array $unidades,
        User $residentUser,
        User $adminUser
    ): void {
        if (! Schema::hasTable('vouchers_pago')) {
            return;
        }

        $now = now();
        $vouchers = [
            [
                'unidad' => '309C',
                'periodo' => '2026-10',
                'banco' => 'BCP',
                'numero_operacion' => 'BCP-202610-309001',
                'fecha_pago' => '2026-10-05',
                'monto' => 285.40,
                'estado' => 'procesado',
                'comentario_residente' => 'Pago cuota ordinaria octubre + consumo de agua Dpto. 309C.',
                'comentario_admin' => 'Abono conciliado en estado de cuenta BCP.',
                'revisado_por' => $adminUser->id,
                'revisado_en' => '2026-10-06 09:40:00',
            ],
            [
                'unidad' => '101A',
                'periodo' => '2026-10',
                'banco' => 'BBVA',
                'numero_operacion' => 'BBVA-202610-101002',
                'fecha_pago' => '2026-10-07',
                'monto' => 310.00,
                'estado' => 'procesado',
                'comentario_residente' => 'Transferencia interbancaria cuota octubre Torre A 101A.',
                'comentario_admin' => 'Verificado y aplicado a cuenta corriente.',
                'revisado_por' => $adminUser->id,
                'revisado_en' => '2026-10-08 11:10:00',
            ],
            [
                'unidad' => '309C',
                'periodo' => '2026-11',
                'banco' => 'Interbank',
                'numero_operacion' => 'IBK-202611-309003',
                'fecha_pago' => '2026-11-04',
                'monto' => 292.80,
                'estado' => 'pendiente',
                'comentario_residente' => 'Pago mantenimiento noviembre Dpto. 309C.',
                'comentario_admin' => null,
                'revisado_por' => null,
                'revisado_en' => null,
            ],
            [
                'unidad' => '608B',
                'periodo' => '2026-11',
                'banco' => 'Yape',
                'numero_operacion' => 'YAPE-202611-608004',
                'fecha_pago' => '2026-11-06',
                'monto' => 40.00,
                'estado' => 'pendiente',
                'comentario_residente' => 'Pago de reserva de zona de parrilla Torre A.',
                'comentario_admin' => null,
                'revisado_por' => null,
                'revisado_en' => null,
            ],
            [
                'unidad' => '1201C',
                'periodo' => '2026-11',
                'banco' => 'BCP',
                'numero_operacion' => 'BCP-202611-120105',
                'fecha_pago' => '2026-11-05',
                'monto' => 348.50,
                'estado' => 'procesado',
                'comentario_residente' => 'Transferencia BCP cuota mensual noviembre 1201C.',
                'comentario_admin' => 'Conciliado correctamente.',
                'revisado_por' => $adminUser->id,
                'revisado_en' => '2026-11-06 15:20:00',
            ],
        ];

        foreach ($vouchers as $v) {
            DB::table('vouchers_pago')->updateOrInsert(
                [
                    'condominio_id' => $condominio->id,
                    'numero_operacion' => $v['numero_operacion'],
                ],
                [
                    'immobile_id' => $unidades[$v['unidad']]->id,
                    'user_id' => $residentUser->id,
                    'periodo' => $v['periodo'],
                    'banco' => $v['banco'],
                    'fecha_pago' => $v['fecha_pago'],
                    'monto' => $v['monto'],
                    'comprobante_path' => null,
                    'estado' => $v['estado'],
                    'comentario_residente' => $v['comentario_residente'],
                    'comentario_admin' => $v['comentario_admin'],
                    'revisado_por' => $v['revisado_por'],
                    'revisado_en' => $v['revisado_en'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    /**
     * Crea invitaciones de visitas de ejemplo si existe la tabla `invitaciones_visitas`.
     *
     * @param  array<string, Immobile>  $unidades
     */
    private function seedInvitacionesVisitas(
        Condominio $condominio,
        array $unidades,
        User $residentUser,
        User $adminUser
    ): void {
        if (! Schema::hasTable('invitaciones_visitas')) {
            return;
        }

        $now = now();
        $invitaciones = [
            [
                'codigo_acceso' => 'MTD-VIS-202601',
                'unidad' => '309C',
                'nombre_visitante' => 'Lucía Fernández Rojas',
                'tipo_documento' => 'DNI',
                'numero_documento' => '45891230',
                'empresa' => null,
                'fecha_inicio' => '2026-12-22 12:30:00',
                'fecha_fin' => '2026-12-22 20:00:00',
                'motivo' => 'Visita',
                'requiere_estacionamiento' => true,
                'placa_vehiculo' => 'F3K-412',
                'acompanantes' => [
                    ['nombre' => 'Diego Fernández Rojas', 'documento' => '72104589'],
                    ['nombre' => 'Sofía Quispe León', 'documento' => '46901234'],
                ],
                'observacion' => 'Autorizar ingreso a cochera de visita y azotea Torre C.',
                'estado' => 'activa',
                'asistio_en' => null,
                'registrado_por' => null,
            ],
            [
                'codigo_acceso' => 'MTD-AIR-202602',
                'unidad' => '805C',
                'nombre_visitante' => 'Mateo Silva Andrade',
                'tipo_documento' => 'Pasaporte',
                'numero_documento' => 'PE9081726',
                'empresa' => null,
                'fecha_inicio' => '2026-12-23 14:00:00',
                'fecha_fin' => '2026-12-26 11:00:00',
                'motivo' => 'Airbnb',
                'requiere_estacionamiento' => false,
                'placa_vehiculo' => null,
                'acompanantes' => [
                    ['nombre' => 'Camila Torres Vega', 'documento' => 'PE9081727'],
                ],
                'observacion' => 'Huéspedes de estadía corta registrados con anticipación.',
                'estado' => 'activa',
                'asistio_en' => null,
                'registrado_por' => null,
            ],
            [
                'codigo_acceso' => 'MTD-TRB-202603',
                'unidad' => '504A',
                'nombre_visitante' => 'Jorge Ramírez Ccahuana',
                'tipo_documento' => 'DNI',
                'numero_documento' => '41209876',
                'empresa' => 'Servicios Eléctricos del Sur SAC',
                'fecha_inicio' => '2026-12-21 09:00:00',
                'fecha_fin' => '2026-12-21 13:00:00',
                'motivo' => 'Trabajo',
                'requiere_estacionamiento' => false,
                'placa_vehiculo' => null,
                'acompanantes' => [
                    ['nombre' => 'Renzo Huamán Díaz', 'documento' => '43981205'],
                ],
                'observacion' => 'Revisión preventiva de tablero eléctrico interno. Portan SCTR vigente.',
                'estado' => 'usada',
                'asistio_en' => '2026-12-21 09:12:00',
                'registrado_por' => $adminUser->id,
            ],
        ];

        foreach ($invitaciones as $inv) {
            DB::table('invitaciones_visitas')->updateOrInsert(
                [
                    'codigo_acceso' => $inv['codigo_acceso'],
                ],
                [
                    'condominio_id' => $condominio->id,
                    'immobile_id' => $unidades[$inv['unidad']]->id,
                    'user_id' => $residentUser->id,
                    'nombre_visitante' => $inv['nombre_visitante'],
                    'tipo_documento' => $inv['tipo_documento'],
                    'numero_documento' => $inv['numero_documento'],
                    'empresa' => $inv['empresa'],
                    'fecha_inicio' => $inv['fecha_inicio'],
                    'fecha_fin' => $inv['fecha_fin'],
                    'motivo' => $inv['motivo'],
                    'requiere_estacionamiento' => $inv['requiere_estacionamiento'],
                    'placa_vehiculo' => $inv['placa_vehiculo'],
                    'acompanantes' => json_encode($inv['acompanantes'], JSON_UNESCAPED_UNICODE),
                    'observacion' => $inv['observacion'],
                    'estado' => $inv['estado'],
                    'asistio_en' => $inv['asistio_en'],
                    'registrado_por' => $inv['registrado_por'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    /**
     * Crea registros de paquetería en conserjería si existe la tabla `paquetes_conserjeria`.
     *
     * @param  array<string, Immobile>  $unidades
     */
    private function seedPaquetesConserjeria(
        Condominio $condominio,
        array $unidades,
        User $adminUser
    ): void {
        if (! Schema::hasTable('paquetes_conserjeria')) {
            return;
        }

        $now = now();
        $paquetes = [
            [
                'unidad' => '309C',
                'descripcion' => 'Caja mediana sellada (electrodoméstico menor)',
                'remitente' => 'Mercado Libre',
                'recibido_por' => 'Conserje Turno Mañana',
                'hora_llegada' => '2026-12-20 10:15:00',
                'estado' => 'en_conserjeria',
                'hora_entrega' => null,
                'recogido_por' => null,
                'observaciones' => 'Almacenado en estante B-04 de conserjería.',
            ],
            [
                'unidad' => '1201C',
                'descripcion' => 'Paquete internacional en sobre acolchado',
                'remitente' => 'Amazon',
                'recibido_por' => 'Conserje Turno Tarde',
                'hora_llegada' => '2026-12-20 15:40:00',
                'estado' => 'en_conserjeria',
                'hora_entrega' => null,
                'recogido_por' => null,
                'observaciones' => 'Entregado por courier DHL en buen estado.',
            ],
            [
                'unidad' => '101A',
                'descripcion' => 'Bolsa de supermercado y farmacia',
                'remitente' => 'Rappi',
                'recibido_por' => 'Conserje Turno Tarde',
                'hora_llegada' => '2026-12-19 19:05:00',
                'estado' => 'entregado',
                'hora_entrega' => '2026-12-19 19:22:00',
                'recogido_por' => 'Residente Dpto. 101A',
                'observaciones' => 'Recogido en recepción previa verificación.',
            ],
            [
                'unidad' => '309C',
                'descripcion' => 'Sobre manila con documentación bancaria',
                'remitente' => 'Olva Courier',
                'recibido_por' => 'Conserje Turno Mañana',
                'hora_llegada' => '2026-12-18 11:30:00',
                'estado' => 'entregado',
                'hora_entrega' => '2026-12-18 18:45:00',
                'recogido_por' => 'Carlos Mendoza Paredes',
                'observaciones' => 'Firmado en cuaderno de cargo.',
            ],
        ];

        foreach ($paquetes as $p) {
            DB::table('paquetes_conserjeria')->updateOrInsert(
                [
                    'condominio_id' => $condominio->id,
                    'immobile_id' => $unidades[$p['unidad']]->id,
                    'descripcion' => $p['descripcion'],
                    'remitente' => $p['remitente'],
                ],
                [
                    'recibido_por' => $p['recibido_por'],
                    'hora_llegada' => $p['hora_llegada'],
                    'estado' => $p['estado'],
                    'hora_entrega' => $p['hora_entrega'],
                    'recogido_por' => $p['recogido_por'],
                    'observaciones' => $p['observaciones'],
                    'registrado_por' => $adminUser->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    /**
     * Crea vehículos de residentes de ejemplo si existe la tabla `vehiculos_residentes`.
     *
     * @param  array<string, Immobile>  $unidades
     */
    private function seedVehiculosResidentes(
        Condominio $condominio,
        array $unidades,
        User $residentUser
    ): void {
        if (! Schema::hasTable('vehiculos_residentes')) {
            return;
        }

        $now = now();
        $vehiculos = [
            [
                'unidad' => '309C',
                'placa' => 'B4F-821',
                'marca' => 'Toyota',
                'modelo' => 'Corolla Cross',
                'color' => 'Gris Metálico',
                'tipo' => 'camioneta',
                'activo' => true,
            ],
            [
                'unidad' => '101A',
                'placa' => 'D7M-315',
                'marca' => 'Mazda',
                'modelo' => 'Mazda 3',
                'color' => 'Blanco Perla',
                'tipo' => 'auto',
                'activo' => true,
            ],
            [
                'unidad' => '608B',
                'placa' => 'F2K-490',
                'marca' => 'Hyundai',
                'modelo' => 'Tucson',
                'color' => 'Azul Marino',
                'tipo' => 'camioneta',
                'activo' => true,
            ],
            [
                'unidad' => '1201C',
                'placa' => 'C9R-104',
                'marca' => 'Honda',
                'modelo' => 'CB190R',
                'color' => 'Negro',
                'tipo' => 'moto',
                'activo' => true,
            ],
        ];

        foreach ($vehiculos as $veh) {
            DB::table('vehiculos_residentes')->updateOrInsert(
                [
                    'condominio_id' => $condominio->id,
                    'placa' => $veh['placa'],
                ],
                [
                    'immobile_id' => $unidades[$veh['unidad']]->id,
                    'user_id' => $residentUser->id,
                    'marca' => $veh['marca'],
                    'modelo' => $veh['modelo'],
                    'color' => $veh['color'],
                    'tipo' => $veh['tipo'],
                    'activo' => $veh['activo'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}
