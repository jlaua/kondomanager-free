<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace Database\Seeders;

use App\Actions\Cassa\CreateCassaAction;
use App\Actions\Gestionale\Movimenti\StoreIncassoRateAction;
use App\Actions\PianoRate\GeneratePianoRateAction;
use App\Enums\Role;
use App\Enums\StatoPianoRate;
use App\Enums\TipoCassa;
use App\Http\Controllers\Gestionale\PianiRate\EmissioneRateController;
use App\Models\Anagrafica;
use App\Models\AreaComun;
use App\Models\AsambleaAsistenciaRegistro;
use App\Models\AsambleaSesion;
use App\Models\AsambleaVotacion;
use App\Models\AsambleaVotacionElector;
use App\Models\AsambleaVotacionOpcion;
use App\Models\AsambleaVotacionUrna;
use App\Models\CategoriaDocumento;
use App\Models\CategoriaEvento;
use App\Models\CategoriaFornitore;
use App\Models\Commento;
use App\Models\Comunicazione;
use App\Models\Condominio;
use App\Models\Documento;
use App\Models\Evento;
use App\Models\Fornitore;
use App\Models\Gestionale\Cassa;
use App\Models\Gestionale\Conto;
use App\Models\Gestionale\ContoContabile;
use App\Models\Gestionale\PianoConto;
use App\Models\Gestionale\PianoRate;
use App\Models\Gestionale\RataQuote;
use App\Models\Immobile;
use App\Models\LecturaMedidor;
use App\Models\Medidor;
use App\Models\Palazzina;
use App\Models\QuotaTabella;
use App\Models\ReservaAreaComun;
use App\Models\Segnalazione;
use App\Models\Tabella;
use App\Models\User;
use App\Models\UserPreference;
use App\Services\CondominioService;
use App\Services\Gestionale\FatturaPassivaService;
use Illuminate\Database\Seeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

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
        // Asegura que existan todos los roles/permisos (incluido `demo_viewer`)
        $this->call(RolesAndPermissionsSeeder::class);

        [$adminUser, $residentUser] = $this->seedUsuariosDemo();

        $condominio = $this->seedCondominio();
        $demoViewer = $this->seedUsuarioDemoVista($condominio, $residentUser);

        $torres = $this->seedTorres($condominio);
        [$unidades, $tabella, $anagraficas] = $this->seedUnidadesYParticipacion($condominio, $torres, $residentUser, $adminUser);

        $this->seedCategoriasDocumentales();
        $fornitori = $this->seedProveedoresDemo($condominio);
        $this->seedContabilidadDemo($condominio, $tabella, $anagraficas, $fornitori, $adminUser);

        $this->seedComunicadosDemo($condominio, $adminUser);
        $this->seedIncidenciasDemo($condominio, $adminUser, $residentUser);
        $this->seedDocumentosDemo($condominio, $adminUser);
        $this->seedAgendaEventosDemo($condominio, $adminUser);

        $areas = $this->seedAreasComunes($condominio);
        $this->seedReservasAreasComunes($condominio, $areas, $unidades, $residentUser, $adminUser);

        $this->seedMedidoresYLecturas($condominio, $unidades, $adminUser);

        $this->seedVouchersPago($condominio, $unidades, $residentUser, $adminUser);
        $this->seedInvitacionesVisitas($condominio, $unidades, $residentUser, $adminUser);
        $this->seedPaquetesConserjeria($condominio, $unidades, $adminUser);
        $this->seedVehiculosResidentes($condominio, $unidades, $residentUser);

        $this->seedAsambleaYVotacionDemo($condominio, $unidades, $anagraficas, $adminUser);

        $this->command?->info('MamboTopDossDemoSeeder ejecutado correctamente (100% idempotente).');
        $this->command?->info("  - Usuario Demo Vista (Solo lectura): {$demoViewer->email}");
        $this->command?->info("  - Usuario Demo Residente (Portal):   {$residentUser->email}");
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

        if (method_exists($resident, 'hasRole') && ! $resident->hasRole(Role::UTENTE->value)) {
            $resident->assignRole(Role::UTENTE->value);
        }

        return [$admin, $resident];
    }

    /**
     * Crea o actualiza el usuario demostrativo en modo vista (solo lectura) con acceso a todos
     * los módulos y vista segregada estrictamente a Condominio Mambo Top Doss.
     * También restringe al residente demo al mismo condominio en modo solo lectura.
     */
    private function seedUsuarioDemoVista(Condominio $condominio, User $residentUser): User
    {
        $demoViewer = User::updateOrCreate(
            ['email' => 'visitante@imaginart.io'],
            [
                'name' => 'Visitante Demo (Solo Lectura)',
                'password' => Hash::make('Pa$$w0rd!'),
                'email_verified_at' => now(),
                'suspended_at' => null,
            ]
        );

        if (Schema::hasColumn('users', 'restricted_condominio_id')) {
            $demoViewer->forceFill([
                'restricted_condominio_id' => $condominio->id,
                'is_read_only_demo' => true,
            ])->saveQuietly();

            $residentUser->forceFill([
                'restricted_condominio_id' => $condominio->id,
                'is_read_only_demo' => true,
            ])->saveQuietly();
        }

        $demoViewer->syncRoles([Role::DEMO_VIEWER->value]);

        if (Schema::hasTable('user_preferences')) {
            UserPreference::updateOrCreate(
                ['user_id' => $demoViewer->id],
                [
                    'open_condominio_on_login' => false,
                    'default_condominio_id' => $condominio->id,
                ]
            );
        }

        return $demoViewer;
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

        // Segunda tabla: Partes Iguales (valor 1 por unidad), ideal para servicios comunes como Internet común
        $tabellaPartesIguales = Tabella::updateOrCreate(
            [
                'condominio_id' => $condominio->id,
                'nome' => 'Partes Iguales',
            ],
            [
                'tipo' => 'standard',
                'quota' => 'quote',
                'numero_decimali' => 2,
                'descrizione' => 'Distribución equitativa en partes iguales entre todas las unidades del condominio (ej. Internet común).',
                'attiva' => true,
                'created_by' => $adminUser->id,
                'updated_by' => $adminUser->id,
            ]
        );

        foreach ($definiciones as $interno => $_def) {
            QuotaTabella::updateOrCreate(
                [
                    'tabella_id' => $tabellaPartesIguales->id,
                    'immobile_id' => $unidades[$interno]->id,
                ],
                [
                    'valore' => 1.00,
                    'escluso' => false,
                    'created_by' => $adminUser->id,
                    'updated_by' => $adminUser->id,
                ]
            );
        }

        // Corrige cualquier fila previa con typo en tipologia
        DB::table('anagrafica_immobile')
            ->where('tipologia', 'propietario')
            ->update(['tipologia' => 'proprietario']);

        // Directorio completo de propietarios e inquilinos ficticios en las 12 unidades
        $directorio = [
            '101A' => ['proprietario', 'Mariana Castillo Huerta', 'propietario.101a@mambotopdoss.pe.test', '41101101', '999000101', '1984-03-11'],
            '202A' => ['proprietario', 'Roberto Quispe Navarro', 'propietario.202a@mambotopdoss.pe.test', '41202202', '999000202', '1979-08-22'],
            '504A' => ['proprietario', 'Valeria Morales Ríos', 'propietario.504a@mambotopdoss.pe.test', '41504504', '999000504', '1988-11-04'],
            '801A' => ['proprietario', 'Fernando Delgado Campos', 'propietario.801a@mambotopdoss.pe.test', '41801801', '999000801', '1975-01-19'],
            '304B' => ['proprietario', 'Patricia Vargas León', 'propietario.304b@mambotopdoss.pe.test', '42304304', '999000304', '1982-06-30'],
            '608B' => ['proprietario', 'Andrés Salazar Pinedo', 'propietario.608b@mambotopdoss.pe.test', '42608608', '999000608', '1980-09-15'],
            '902B' => ['proprietario', 'Claudia Herrera Soto', 'propietario.902b@mambotopdoss.pe.test', '42902902', '999000902', '1991-04-27'],
            '309C' => ['proprietario', 'Carlos Mendoza Paredes', 'residente.309c@mambotopdoss.pe.test', '40123456', '999000309', '1986-05-14'],
            '805C' => ['proprietario', 'Luciana Paredes Gómez', 'propietario.805c@mambotopdoss.pe.test', '43805805', '999000805', '1983-12-08'],
            '1201C' => ['proprietario', 'Eduardo Flores Chumpitaz', 'propietario.1201c@mambotopdoss.pe.test', '43120120', '999001201', '1977-07-03'],
            '1610C' => ['proprietario', 'Gabriela Torres Espinoza', 'propietario.1610c@mambotopdoss.pe.test', '43161016', '999001610', '1985-10-12'],
            'Minimarket' => ['proprietario', 'Inversiones Surco Market S.A.C.', 'minimarket@mambotopdoss.pe.test', '20609988776', '999009001', '2019-02-01'],
        ];

        $anagraficas = [];
        foreach ($directorio as $interno => [$rol, $nombre, $email, $dni, $celular, $nacimiento]) {
            $anagrafica = Anagrafica::query()
                ->where('email', $email)
                ->orWhere('codice_fiscale', $dni)
                ->first();

            $attrs = [
                'email' => $email,
                'user_id' => $interno === '309C' ? $residentUser->id : null,
                'nome' => $nombre,
                'indirizzo' => "Av. Guardia Civil Sur 325, {$unidades[$interno]->nome}, Santiago de Surco, Lima",
                'codice_fiscale' => $dni,
                'tipologia_documento' => 'id_card',
                'numero_documento' => $dni,
                'luogo_nascita' => 'Lima',
                'data_nascita' => $nacimiento,
                'telefono' => '01 4450100',
                'cellulare' => $celular,
                'note' => "Propietario ficticio de demostración para la unidad {$interno}.",
            ];

            if ($anagrafica) {
                $anagrafica->fill($attrs)->save();
            } else {
                $anagrafica = Anagrafica::create($attrs);
            }

            $anagrafica->condomini()->syncWithoutDetaching([$condominio->id]);

            $existeTitolarita = DB::table('anagrafica_immobile')
                ->where('anagrafica_id', $anagrafica->id)
                ->where('immobile_id', $unidades[$interno]->id)
                ->where('tipologia', $rol)
                ->exists();

            if (! $existeTitolarita) {
                DB::table('anagrafica_immobile')->insert([
                    'anagrafica_id' => $anagrafica->id,
                    'immobile_id' => $unidades[$interno]->id,
                    'tipologia' => $rol,
                    'quota' => 100,
                    'attivo' => true,
                    'data_inizio' => '2024-01-01',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $anagraficas[$interno] = $anagrafica;
        }

        // Dos inquilinos ficticios adicionales para demostrar reparto propietario/inquilino
        $inquilinos = [
            '202A' => ['Diego Lozano Medina', 'inquilino.202a@mambotopdoss.pe.test', '45202202', '998000202', '1993-02-14'],
            '902B' => ['Sofía Benítez Cruz', 'inquilino.902b@mambotopdoss.pe.test', '45902902', '998000902', '1994-09-09'],
        ];

        foreach ($inquilinos as $interno => [$nombre, $email, $dni, $celular, $nacimiento]) {
            $inq = Anagrafica::query()
                ->where('email', $email)
                ->orWhere('codice_fiscale', $dni)
                ->first();

            $attrsInq = [
                'email' => $email,
                'user_id' => null,
                'nome' => $nombre,
                'indirizzo' => "Av. Guardia Civil Sur 325, {$unidades[$interno]->nome}, Santiago de Surco, Lima",
                'codice_fiscale' => $dni,
                'tipologia_documento' => 'id_card',
                'numero_documento' => $dni,
                'luogo_nascita' => 'Lima',
                'data_nascita' => $nacimiento,
                'telefono' => '01 4450100',
                'cellulare' => $celular,
                'note' => "Inquilino ficticio de demostración para la unidad {$interno}.",
            ];

            if ($inq) {
                $inq->fill($attrsInq)->save();
            } else {
                $inq = Anagrafica::create($attrsInq);
            }

            $inq->condomini()->syncWithoutDetaching([$condominio->id]);

            $existeInq = DB::table('anagrafica_immobile')
                ->where('anagrafica_id', $inq->id)
                ->where('immobile_id', $unidades[$interno]->id)
                ->where('tipologia', 'inquilino')
                ->exists();

            if (! $existeInq) {
                DB::table('anagrafica_immobile')->insert([
                    'anagrafica_id' => $inq->id,
                    'immobile_id' => $unidades[$interno]->id,
                    'tipologia' => 'inquilino',
                    'quota' => 100,
                    'attivo' => true,
                    'data_inizio' => '2025-03-01',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        return [$unidades, $tabella, $anagraficas];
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

    /**
     * Crea o actualiza 4 proveedores peruanos ficticios con RUC sintético
     * asociados al entorno demostrativo de Condominio Mambo Top Doss.
     *
     * @return array<string, Fornitore>
     */
    private function seedProveedoresDemo(Condominio $condominio): array
    {
        $catSeguridad = CategoriaFornitore::firstOrCreate(['name' => 'Vigilancia y Seguridad']);
        $catLimpieza = CategoriaFornitore::firstOrCreate(['name' => 'Limpieza y Jardinería']);
        $catAscensores = CategoriaFornitore::firstOrCreate(['name' => 'Ascensores y Electromecánica']);
        $catServicios = CategoriaFornitore::firstOrCreate(['name' => 'Electricidad y Gasfitería']);

        $definiciones = [
            'vigilancia' => [
                'ragione_sociale' => 'Seguridad Integral del Sur S.A.C.',
                'partita_iva' => '20601112221',
                'codice_fiscale' => '20601112221',
                'indirizzo' => 'Av. Benavides 1540, Miraflores',
                'comune' => 'Lima',
                'provincia' => 'LI',
                'cap' => '15048',
                'nazione' => 'PE',
                'categoria_id' => $catSeguridad->id,
                'telefono' => '01 4421100',
                'email' => 'vigilancia@mambotopdoss.pe.test',
                'giorni_scadenza' => 30,
                'modalita_pagamento_default' => 'bonifico',
                'soggetto_ritenuta' => false,
                'note' => "[DEMO:{$condominio->id}] Servicio de vigilancia presencial 24/7 y control de accesos.",
            ],
            'limpieza' => [
                'ragione_sociale' => 'Limpieza y Mantenimiento Pacífico S.A.C.',
                'partita_iva' => '20602223332',
                'codice_fiscale' => '20602223332',
                'indirizzo' => 'Jr. Monterrico Sur 412, Santiago de Surco',
                'comune' => 'Lima',
                'provincia' => 'LI',
                'cap' => '15039',
                'nazione' => 'PE',
                'categoria_id' => $catLimpieza->id,
                'telefono' => '01 4482200',
                'email' => 'limpieza@mambotopdoss.pe.test',
                'giorni_scadenza' => 30,
                'modalita_pagamento_default' => 'bonifico',
                'soggetto_ritenuta' => false,
                'note' => "[DEMO:{$condominio->id}] Limpieza diaria de torres, pasillos, áreas comunes y jardines.",
            ],
            'ascensores' => [
                'ragione_sociale' => 'Ascensores Andinos del Perú S.A.C.',
                'partita_iva' => '20603334443',
                'codice_fiscale' => '20603334443',
                'indirizzo' => 'Av. Javier Prado Este 2890, San Borja',
                'comune' => 'Lima',
                'provincia' => 'LI',
                'cap' => '15036',
                'nazione' => 'PE',
                'categoria_id' => $catAscensores->id,
                'telefono' => '01 4363300',
                'email' => 'ascensores@mambotopdoss.pe.test',
                'giorni_scadenza' => 30,
                'modalita_pagamento_default' => 'bonifico',
                'soggetto_ritenuta' => false,
                'note' => "[DEMO:{$condominio->id}] Mantenimiento preventivo mensual y atención de emergencias 24h.",
            ],
            'hidraulica' => [
                'ragione_sociale' => 'Servicios Eléctricos e Hidráulicos Surco E.I.R.L.',
                'partita_iva' => '20604445554',
                'codice_fiscale' => '20604445554',
                'indirizzo' => 'Av. Caminos del Inca 980, Santiago de Surco',
                'comune' => 'Lima',
                'provincia' => 'LI',
                'cap' => '15038',
                'nazione' => 'PE',
                'categoria_id' => $catServicios->id,
                'telefono' => '01 4494400',
                'email' => 'electromecanica@mambotopdoss.pe.test',
                'giorni_scadenza' => 15,
                'modalita_pagamento_default' => 'bonifico',
                'soggetto_ritenuta' => false,
                'note' => "[DEMO:{$condominio->id}] Mantenimiento de electrobombas, cisternas y tableros generales.",
            ],
        ];

        $fornitori = [];
        foreach ($definiciones as $clave => $attrs) {
            $forn = Fornitore::query()
                ->where('email', $attrs['email'])
                ->orWhere('partita_iva', $attrs['partita_iva'])
                ->first();

            if ($forn) {
                $forn->fill($attrs)->save();
                $fornitori[$clave] = $forn;
            } else {
                $fornitori[$clave] = Fornitore::create($attrs);
            }
        }

        return $fornitori;
    }

    /**
     * Pobla la contabilidad del Gestionale usando los servicios y acciones reales del sistema
     * (cajas, plan de cuentas / presupuesto, plan de cuotas emitido, cobros parciales y totales,
     * y facturas de proveedores) de manera idempotente.
     *
     * @param  array<string, Anagrafica>  $anagraficas
     * @param  array<string, Fornitore>  $fornitori
     */
    private function seedContabilidadDemo(
        Condominio $condominio,
        Tabella $tabella,
        array $anagraficas,
        array $fornitori,
        User $adminUser
    ): void {
        try {
            $esercizio = $condominio->esercizi()->latest('id')->first();
            $gestione = $esercizio?->gestioni()->first();

            if (! $esercizio || ! $gestione) {
                return;
            }

            // 1. Cajas (Cuenta corriente BCP + Fondo de reserva)
            $cassaBanca = Cassa::where('condominio_id', $condominio->id)
                ->where('tipo', TipoCassa::BANCA->value)
                ->first();

            if (! $cassaBanca) {
                $creaCassa = app(CreateCassaAction::class);
                $cassaBanca = $creaCassa->execute($condominio, [
                    'nome' => 'Cuenta Corriente BCP Soles',
                    'tipo' => TipoCassa::BANCA->value,
                    'saldo_iniziale' => '0,00',
                    'istituto' => 'Banco de Crédito del Perú (BCP)',
                    'iban' => 'PE001932456789001234',
                    'intestatario' => 'Junta de Propietarios Condominio Mambo Top Doss',
                    'predefinito' => true,
                ]);

                $creaCassa->execute($condominio, [
                    'nome' => 'Fondo de Reserva y Mantenimiento Mayor',
                    'tipo' => TipoCassa::FONDO->value,
                    'saldo_iniziale' => '0,00',
                    'sottotipo_fondo' => 'vincolato_lavori',
                    'vincolo_descrizione' => 'Mantenimiento mayor de fachadas, ascensores y cisternas',
                ]);
            }

            // Si ya existe un Plan de Cuentas / Presupuesto con cuentas, no duplicar cuotas ni cobros,
            // pero sí asegurar las 3 facturas demo de proveedores si aún no se registraron.
            $pianoContoExistente = PianoConto::where('condominio_id', $condominio->id)
                ->where('gestione_id', $gestione->id)
                ->first();

            if ($pianoContoExistente && $pianoContoExistente->conti()->exists()) {
                $this->seedServiciosComunesIdempotente($condominio, $pianoContoExistente, $tabella);
                $this->seedFacturasDemoIdempotente($condominio, $esercizio, $gestione, $pianoContoExistente, $fornitori, $adminUser);

                return;
            }

            // 2. Presupuesto Anual (Plan de Cuentas)
            $pianoConto = $pianoContoExistente ?? PianoConto::create([
                'condominio_id' => $condominio->id,
                'gestione_id' => $gestione->id,
                'nome' => 'Presupuesto Anual ' . now()->year,
            ]);

            $capOperacion = Conto::create([
                'piano_conto_id' => $pianoConto->id,
                'parent_id' => null,
                'is_capitolo' => true,
                'nome' => 'Operación y Servicios Generales',
                'tipo' => 'spesa',
                'importo' => 0,
            ]);

            $capMantenimiento = Conto::create([
                'piano_conto_id' => $pianoConto->id,
                'parent_id' => null,
                'is_capitolo' => true,
                'nome' => 'Mantenimiento y Administración',
                'tipo' => 'spesa',
                'importo' => 0,
            ]);

            $crearVoce = function (Conto $capitolo, string $nombre, int $centavos, array $ripartizioni, string $ruolo) use ($condominio, $pianoConto, $tabella): Conto {
                $conto = Conto::create([
                    'piano_conto_id' => $pianoConto->id,
                    'parent_id' => $capitolo->id,
                    'is_capitolo' => false,
                    'nome' => $nombre,
                    'tipo' => 'spesa',
                    'importo' => $centavos,
                    'conto_contabile_id' => ContoContabile::where('condominio_id', $condominio->id)
                        ->where('ruolo', $ruolo)
                        ->value('id'),
                ]);

                $assocId = DB::table('conto_tabella_millesimale')->insertGetId([
                    'conto_id' => $conto->id,
                    'tabella_id' => $tabella->id,
                    'coefficiente' => 100,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($ripartizioni as $soggetto => $porcentaje) {
                    DB::table('conto_tabella_ripartizioni')->insert([
                        'conto_tabella_millesimale_id' => $assocId,
                        'soggetto' => $soggetto,
                        'percentuale' => $porcentaje,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                return $conto;
            };

            $voci = [
                'vigilancia' => $crearVoce($capOperacion, 'Servicio de Vigilancia 24/7', 5400000, ['proprietario' => 100], 'costi_servizi'),
                'limpieza' => $crearVoce($capOperacion, 'Limpieza de Áreas Comunes y Jardines', 2160000, ['proprietario' => 50, 'inquilino' => 50], 'costi_servizi'),
                'ascensores' => $crearVoce($capMantenimiento, 'Mantenimiento Preventivo de Ascensores', 1440000, ['proprietario' => 100], 'costi_servizi'),
                'energia' => $crearVoce($capMantenimiento, 'Energía Áreas Comunes y Electrobombas', 960000, ['proprietario' => 100], 'costi_servizi'),
                'admin' => $crearVoce($capMantenimiento, 'Honorarios de Administración', 1800000, ['proprietario' => 100], 'compensi_professionisti'),
            ];

            $this->seedServiciosComunesIdempotente($condominio, $pianoConto, $tabella);

            // 3. Plan de Cuotas Ordinarias (4 cuotas), aprobado y emitido
            $pianoRate = PianoRate::create([
                'gestione_id' => $gestione->id,
                'condominio_id' => $condominio->id,
                'esercizio_id' => $esercizio->id,
                'nome' => 'Plan de Cuotas Ordinarias ' . now()->year,
                'stato' => 'bozza',
                'tipo' => 'ordinario',
                'numero_rate' => 4,
            ]);

            $pianoRate->capitoli()->sync(
                collect($voci)
                    ->mapWithKeys(fn (Conto $voce) => [$voce->id => ['importo' => $voce->importo]])
                    ->all()
            );

            app(GeneratePianoRateAction::class)->execute($pianoRate, accettaScoperti: false);
            $pianoRate->update(['stato' => StatoPianoRate::APPROVATO->value]);
            $pianoRate->refresh();

            $prevUser = Auth::user();
            Auth::setUser($adminUser);

            try {
                $emitRequest = Request::create('', 'POST', [
                    'rate_ids' => $pianoRate->rate()->pluck('id')->all(),
                    'data_emissione' => now()->subDays(30)->format('Y-m-d'),
                    'invia_notifiche' => false,
                ]);
                $emitRequest->setUserResolver(fn () => $adminUser);

                app(EmissioneRateController::class)->store($emitRequest, $condominio, $pianoRate);

                // 4. Cobros (algunos completos, otros parciales para mostrar morosidad realista)
                $primaRata = $pianoRate->rate()->orderBy('id')->first();
                if ($primaRata) {
                    $quotePerPersona = RataQuote::where('rata_id', $primaRata->id)
                        ->get()
                        ->groupBy('anagrafica_id');

                    $incassa = app(StoreIncassoRateAction::class);
                    $pagosDemo = [
                        '101A' => [1.0, 'Cuota ordinaria 1 — Cancelado BCP'],
                        '309C' => [1.0, 'Cuota ordinaria 1 — Cancelado BCP'],
                        '504A' => [1.0, 'Cuota ordinaria 1 — Cancelado BBVA'],
                        '1201C' => [1.0, 'Cuota ordinaria 1 — Cancelado Interbank'],
                        '608B' => [0.5, 'Cuota ordinaria 1 — Abono parcial (saldo pendiente)'],
                        '805C' => [0.5, 'Cuota ordinaria 1 — Abono parcial (saldo pendiente)'],
                    ];

                    foreach ($pagosDemo as $interno => [$fraccion, $desc]) {
                        $persona = $anagraficas[$interno] ?? null;
                        $quote = $persona ? $quotePerPersona->get($persona->id) : null;
                        if (! $persona || ! $quote || $quote->isEmpty()) {
                            continue;
                        }

                        $dettaglio = [];
                        $totale = 0.0;
                        foreach ($quote as $q) {
                            $imp = round(((int) $q->importo * $fraccion) / 100, 2);
                            if ($imp <= 0) {
                                continue;
                            }
                            $dettaglio[] = ['rata_id' => $q->id, 'importo' => $imp];
                            $totale += $imp;
                        }

                        if ($dettaglio !== []) {
                            $incassa->execute([
                                'pagante_id' => $persona->id,
                                'cassa_id' => $cassaBanca->id,
                                'gestione_id' => $gestione->id,
                                'data_pagamento' => now()->subDays(18)->format('Y-m-d'),
                                'importo_totale' => round($totale, 2),
                                'descrizione' => $desc,
                                'eccedenza' => 0,
                                'dettaglio_pagamenti' => $dettaglio,
                            ], $condominio, $esercizio);
                        }
                    }
                }

                // 5. Facturas de proveedores (para poblar egresos, libro diario y rendición)
                $this->seedFacturasDemoIdempotente($condominio, $esercizio, $gestione, $pianoConto, $fornitori, $adminUser);
            } finally {
                if ($prevUser) {
                    Auth::setUser($prevUser);
                } else {
                    Auth::logout();
                }
            }
        } catch (\Throwable $e) {
            $this->command?->warn('Contabilidad demo parcialmente omitida: ' . $e->getMessage());
        }
    }

    /**
     * Agrega de forma idempotente el capítulo «Servicios Comunes (Internet y Gas)» con las
     * partidas de Internet común (prorrateado en Partes Iguales) y Gas común (prorrateado por Alícuotas).
     */
    private function seedServiciosComunesIdempotente(
        Condominio $condominio,
        PianoConto $pianoConto,
        Tabella $tabellaAlicuotas
    ): void {
        $tabellaPartesIguales = Tabella::where('condominio_id', $condominio->id)
            ->where('nome', 'Partes Iguales')
            ->first() ?? $tabellaAlicuotas;

        $capServicios = Conto::firstOrCreate(
            [
                'piano_conto_id' => $pianoConto->id,
                'is_capitolo' => true,
                'nome' => 'Servicios Comunes (Internet y Gas)',
            ],
            [
                'parent_id' => null,
                'tipo' => 'spesa',
                'importo' => 0,
            ]
        );

        $contoContabileServicios = ContoContabile::where('condominio_id', $condominio->id)
            ->where('ruolo', 'costi_servizi')
            ->value('id');

        $partidas = [
            [
                'nome' => 'Internet Común (Fibra Óptica / Áreas Comunes)',
                'importo' => 480000, // S/ 4,800.00 al año (S/ 400.00/mes)
                'tabella' => $tabellaPartesIguales,
                'ripartizioni' => ['proprietario' => 50, 'inquilino' => 50],
            ],
            [
                'nome' => 'Gas Común (Áreas Comunes y Parrillas)',
                'importo' => 360000, // S/ 3,600.00 al año (S/ 300.00/mes)
                'tabella' => $tabellaAlicuotas,
                'ripartizioni' => ['proprietario' => 50, 'inquilino' => 50],
            ],
        ];

        foreach ($partidas as $p) {
            $conto = Conto::firstOrCreate(
                [
                    'piano_conto_id' => $pianoConto->id,
                    'is_capitolo' => false,
                    'nome' => $p['nome'],
                ],
                [
                    'parent_id' => $capServicios->id,
                    'tipo' => 'spesa',
                    'importo' => $p['importo'],
                    'conto_contabile_id' => $contoContabileServicios,
                ]
            );

            $assoc = DB::table('conto_tabella_millesimale')
                ->where('conto_id', $conto->id)
                ->where('tabella_id', $p['tabella']->id)
                ->first();

            $assocId = $assoc
                ? (int) $assoc->id
                : DB::table('conto_tabella_millesimale')->insertGetId([
                    'conto_id' => $conto->id,
                    'tabella_id' => $p['tabella']->id,
                    'coefficiente' => 100,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            foreach ($p['ripartizioni'] as $soggetto => $porcentaje) {
                DB::table('conto_tabella_ripartizioni')->updateOrInsert(
                    [
                        'conto_tabella_millesimale_id' => $assocId,
                        'soggetto' => $soggetto,
                    ],
                    [
                        'percentuale' => $porcentaje,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }

    /**
     * Registra de forma idempotente las 3 facturas demo de proveedores contra el plan de cuentas.
     *
     * @param  array<string, Fornitore>  $fornitori
     */
    private function seedFacturasDemoIdempotente(
        Condominio $condominio,
        \App\Models\Esercizio $esercizio,
        \App\Models\Gestione $gestione,
        PianoConto $pianoConto,
        array $fornitori,
        User $adminUser
    ): void {
        $prevUser = Auth::user();
        Auth::setUser($adminUser);

        try {
            $fatturaService = app(FatturaPassivaService::class);
            $facturasDemo = [
                [
                    'fornitore' => 'vigilancia',
                    'voce_nome' => 'Servicio de Vigilancia 24/7',
                    'numero' => 'F001-0001420',
                    'descrizione' => 'Servicio de vigilancia 24/7 — Mes en curso',
                    'imponibile' => 4500.00,
                ],
                [
                    'fornitore' => 'limpieza',
                    'voce_nome' => 'Limpieza de Áreas Comunes y Jardines',
                    'numero' => 'F002-0000815',
                    'descrizione' => 'Limpieza integral de torres y áreas verdes',
                    'imponibile' => 1800.00,
                ],
                [
                    'fornitore' => 'ascensores',
                    'voce_nome' => 'Mantenimiento Preventivo de Ascensores',
                    'numero' => 'F001-0003109',
                    'descrizione' => 'Mantenimiento preventivo mensual de 6 ascensores',
                    'imponibile' => 1200.00,
                ],
            ];

            foreach ($facturasDemo as $f) {
                $yaExiste = DB::table('fatture_passive')
                    ->where('condominio_id', $condominio->id)
                    ->where('numero_documento', $f['numero'])
                    ->exists();

                if ($yaExiste) {
                    continue;
                }

                $voce = $pianoConto->conti()->where('nome', $f['voce_nome'])->first();
                if (! $voce) {
                    continue;
                }

                $fatturaService->registraFattura([
                    'fornitore_id' => $fornitori[$f['fornitore']]->id,
                    'esercizio_id' => $esercizio->id,
                    'gestione_id' => $gestione->id,
                    'tipo_documento' => 'fattura',
                    'numero_documento' => $f['numero'],
                    'data_documento' => now()->subDays(22)->format('Y-m-d'),
                    'data_scadenza' => now()->addDays(8)->format('Y-m-d'),
                    'modalita_pagamento' => 'bonifico',
                    'descrizione' => $f['descrizione'],
                    'righe' => [
                        [
                            'conto_id' => $voce->id,
                            'descrizione' => $f['descrizione'],
                            'importo_imponibile' => $f['imponibile'],
                            'aliquota_iva' => 18,
                            'is_sopravvenienza' => false,
                        ],
                    ],
                ], (int) $condominio->id);
            }
        } finally {
            if ($prevUser) {
                Auth::setUser($prevUser);
            } else {
                Auth::logout();
            }
        }
    }

    /**
     * Crea comunicados de muestra en el tablón de anuncios del condominio.
     */
    private function seedComunicadosDemo(Condominio $condominio, User $adminUser): void
    {
        $comunicados = [
            [
                'reference' => 'COM-MTD-2026-01',
                'subject' => 'Mantenimiento preventivo de cisternas y corte programado de agua',
                'description' => '<p>Estimados propietarios y residentes,</p><p>Les informamos que el próximo <strong>sábado de 09:00 a 13:00 horas</strong> se realizará la limpieza y desinfección semestral de las cisternas principales de las Torres A, B y C. Les recomendamos tomar sus previsiones.</p>',
                'priority' => 'alta',
                'is_featured' => true,
            ],
            [
                'reference' => 'COM-MTD-2026-02',
                'subject' => 'Recordatorio de horarios para mudanzas y trabajos internos',
                'description' => '<p>Recordamos que las mudanzas y trabajos con ruido están permitidos únicamente de <strong>lunes a viernes de 08:30 a 17:30</strong> y sábados de 09:00 a 13:00, previa coordinación en portería con 48 horas de anticipación.</p>',
                'priority' => 'media',
                'is_featured' => false,
            ],
            [
                'reference' => 'COM-MTD-2026-03',
                'subject' => 'Nuevo módulo digital de reserva de parrillas, SUM y cocheras de visita',
                'description' => '<p>Ya se encuentra habilitado en el portal de residentes el módulo de reservas en línea para las 9 estaciones de parrilla, las Salas SUM de Torre A y Torre C, y las 8 cocheras de visita.</p>',
                'priority' => 'media',
                'is_featured' => true,
            ],
            [
                'reference' => 'COM-MTD-2026-04',
                'subject' => 'Cierre de lecturas de medidores de agua y emisión de recibos',
                'description' => '<p>Las lecturas domiciliarias de agua se toman cada día 28 del mes con tarifa vigente de S/ 4.0750 por m³. Puede revisar su historial de consumo y subir su voucher de pago directamente desde su portal.</p>',
                'priority' => 'bassa',
                'is_featured' => false,
            ],
        ];

        foreach ($comunicados as $item) {
            $com = Comunicazione::updateOrCreate(
                ['reference' => $item['reference']],
                [
                    'subject' => $item['subject'],
                    'description' => $item['description'],
                    'created_by' => $adminUser->id,
                    'priority' => $item['priority'],
                    'is_featured' => $item['is_featured'],
                    'is_private' => false,
                    'is_published' => true,
                    'is_approved' => true,
                    'can_comment' => true,
                    'commenti_moderati' => false,
                ]
            );

            $com->condomini()->syncWithoutDetaching([$condominio->id]);
        }
    }

    /**
     * Crea incidencias/reportes de mantenimiento en distintos estados y comentarios de seguimiento.
     */
    private function seedIncidenciasDemo(Condominio $condominio, User $adminUser, User $residentUser): void
    {
        $incidencias = [
            [
                'subject' => 'Luminaria LED parpadeando en pasadizo piso 3 — Torre C',
                'description' => 'Se reporta que la luminaria ubicada frente al ascensor del piso 3 en Torre C presenta parpadeo intermitente desde anoche.',
                'priority' => 'media',
                'stato' => 'in lavorazione',
                'is_resolved' => false,
                'comentario' => 'El técnico electricista revisó el driver LED y procederá con el reemplazo mañana a las 10:00 a. m.',
            ],
            [
                'subject' => 'Ruido inusual al cerrar puerta del ascensor 2 — Torre A',
                'description' => 'Al cerrarse las puertas en el primer piso se escucha un roce metálico leve. Se solicita inspección preventiva.',
                'priority' => 'alta',
                'stato' => 'aperta',
                'is_resolved' => false,
                'comentario' => 'Ticket escalado a Ascensores Andinos del Perú S.A.C. con orden de visita técnica #OT-2026-412.',
            ],
            [
                'subject' => 'Fuga leve en llave de riego del jardín interior — Torre B',
                'description' => 'La llave de paso del jardín central gotea de forma continua luego del riego matutino.',
                'priority' => 'bassa',
                'stato' => 'chiusa',
                'is_resolved' => true,
                'comentario' => 'Se cambió la empaquetadura y válvula esférica. Verificado sin fugas.',
            ],
            [
                'subject' => 'Sensor de barrera vehicular en sótano 1 demora en levantar',
                'description' => 'Al ingresar por la rampa principal, la barrera tarda unos 5 segundos adicionales en detectar la tarjeta.',
                'priority' => 'media',
                'stato' => 'in lavorazione',
                'is_resolved' => false,
                'comentario' => 'Se programó recalibración del lector RFID con el proveedor de seguridad.',
            ],
        ];

        foreach ($incidencias as $item) {
            $seg = Segnalazione::updateOrCreate(
                [
                    'condominio_id' => $condominio->id,
                    'subject' => $item['subject'],
                ],
                [
                    'description' => $item['description'],
                    'created_by' => $residentUser->id,
                    'priority' => $item['priority'],
                    'stato' => $item['stato'],
                    'is_resolved' => $item['is_resolved'],
                    'is_private' => false,
                    'is_published' => true,
                    'is_approved' => true,
                    'can_comment' => true,
                    'commenti_moderati' => false,
                ]
            );

            Commento::firstOrCreate(
                [
                    'commentable_type' => Segnalazione::class,
                    'commentable_id' => $seg->id,
                    'corpo' => $item['comentario'],
                ],
                [
                    'user_id' => $adminUser->id,
                    'condominio_id' => $condominio->id,
                    'stato' => 'pubblicato',
                ]
            );
        }
    }

    /**
     * Crea documentos PDF sintéticos válidos en el archivo documental de Condominio Mambo Top Doss.
     */
    private function seedDocumentosDemo(Condominio $condominio, User $adminUser): void
    {
        $pdfMinimo = "%PDF-1.4\n1 0 obj<< /Type /Catalog /Pages 2 0 R >>endobj\n2 0 obj<< /Type /Pages /Kids [3 0 R] /Count 1 >>endobj\n3 0 obj<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] >>endobj\nxref\n0 4\n0000000000 65535 f \n0000000010 00000 n \n0000000060 00000 n \n0000000117 00000 n \ntrailer<< /Size 4 /Root 1 0 R >>\nstartxref\n186\n%%EOF\n";

        $docs = [
            [
                'name' => 'Reglamento Interno - Condominio Mambo Top Doss (Demo).pdf',
                'path' => 'demo/mambo-top-doss/reglamento-interno-demo.pdf',
                'description' => 'Versión demostrativa del Reglamento Interno y tabla de porcentajes de participación.',
                'categoria' => '3. Reglamento Interno',
            ],
            [
                'name' => 'Presupuesto Anual Operativo 2026 (Demo).pdf',
                'path' => 'demo/mambo-top-doss/presupuesto-anual-2026-demo.pdf',
                'description' => 'Proyección anual de ingresos y gastos aprobada para el ejercicio vigente.',
                'categoria' => '8. Presupuesto Anual',
            ],
            [
                'name' => 'Cronograma Anual de Mantenimiento de Equipos 2026.pdf',
                'path' => 'demo/mambo-top-doss/cronograma-mantenimiento-2026.pdf',
                'description' => 'Calendario preventivo de ascensores, bombas hidroneumáticas, cisternas y grupo electrógeno.',
                'categoria' => '2. Cronograma de Mantenimiento de Equipos',
            ],
            [
                'name' => 'Normas de Convivencia y Uso de Areas Comunes.pdf',
                'path' => 'demo/mambo-top-doss/normas-convivencia-demo.pdf',
                'description' => 'Lineamientos sobre parrillas, Salas SUM, cocheras de visita, mudanzas y tenencia responsable de mascotas.',
                'categoria' => '4. Normas de Convivencia y Protocolos',
            ],
        ];

        foreach ($docs as $d) {
            try {
                if (! Storage::disk('local')->exists($d['path'])) {
                    Storage::disk('local')->put($d['path'], $pdfMinimo);
                }
                @chmod(Storage::disk('local')->path('demo'), 0755);
                @chmod(Storage::disk('local')->path('demo/mambo-top-doss'), 0755);
                @chmod(Storage::disk('local')->path($d['path']), 0644);
            } catch (\Throwable) {
                // Continuar aunque el disco no permita escritura en entornos de prueba
            }

            $doc = Documento::updateOrCreate(
                ['path' => $d['path']],
                [
                    'name' => $d['name'],
                    'description' => $d['description'],
                    'created_by' => $adminUser->id,
                    'is_published' => true,
                    'is_approved' => true,
                    'mime_type' => 'application/pdf',
                    'file_size' => strlen($pdfMinimo),
                ]
            );

            $doc->condomini()->syncWithoutDetaching([$condominio->id]);

            $catId = CategoriaDocumento::where('name', $d['categoria'])->value('id');
            if ($catId) {
                $doc->categorie()->syncWithoutDetaching([$catId]);
            }
        }
    }

    /**
     * Crea eventos y vencimientos en la agenda del condominio.
     */
    private function seedAgendaEventosDemo(Condominio $condominio, User $adminUser): void
    {
        $categoryId = CategoriaEvento::query()->value('id');
        if (! $categoryId) {
            return;
        }

        $eventos = [
            [
                'title' => 'Mantenimiento preventivo mensual de ascensores (Torres A, B y C)',
                'description' => 'Inspección programada con Ascensores Andinos del Perú S.A.C.',
                'start' => now()->addDays(4)->setTime(9, 0),
                'end' => now()->addDays(4)->setTime(13, 0),
                'priorita' => 'alta',
            ],
            [
                'title' => 'Limpieza y desinfección de cisternas principales',
                'description' => 'Corte programado de agua de 09:00 a 13:00 h. Entrega de certificado de saneamiento.',
                'start' => now()->addDays(9)->setTime(9, 0),
                'end' => now()->addDays(9)->setTime(13, 0),
                'priorita' => 'alta',
            ],
            [
                'title' => 'Cierre mensual de lecturas de medidores de agua',
                'description' => 'Registro masivo de consumos domiciliarios en plataforma.',
                'start' => now()->addDays(15)->setTime(8, 30),
                'end' => now()->addDays(15)->setTime(12, 0),
                'priorita' => 'normale',
            ],
            [
                'title' => 'Reunión ordinaria de Junta Directiva — Revisión de presupuesto',
                'description' => 'Sesión de seguimiento de morosidad, vouchers y ejecución presupuestal en Sala SUM Torre A.',
                'start' => now()->addDays(21)->setTime(19, 0),
                'end' => now()->addDays(21)->setTime(21, 0),
                'priorita' => 'normale',
            ],
        ];

        foreach ($eventos as $ev) {
            $evento = Evento::updateOrCreate(
                ['title' => $ev['title']],
                [
                    'description' => $ev['description'],
                    'start_time' => $ev['start'],
                    'end_time' => $ev['end'],
                    'created_by' => $adminUser->id,
                    'category_id' => $categoryId,
                    'visibility' => 'public',
                    'is_approved' => true,
                    'timezone' => 'America/Lima',
                    'is_completed' => false,
                    'priorita' => $ev['priorita'],
                ]
            );

            $evento->condomini()->syncWithoutDetaching([$condominio->id]);
        }
    }

    /**
     * Crea una sesión de asamblea con registros de asistencia/quórum y una votación electrónica
     * verificable con padrón y resultados de ejemplo.
     *
     * @param  array<string, Immobile>  $unidades
     * @param  array<string, Anagrafica>  $anagraficas
     */
    private function seedAsambleaYVotacionDemo(
        Condominio $condominio,
        array $unidades,
        array $anagraficas,
        User $adminUser
    ): void {
        // 1. Sesión de asistencia a asamblea con quórum de ejemplo
        if (Schema::hasTable('asamblea_sesiones')) {
            $sesion = AsambleaSesion::updateOrCreate(
                ['codigo_publico' => 'mambo-demo-asamblea-2026'],
                [
                    'condominio_id' => $condominio->id,
                    'titulo' => 'Asamblea General Ordinaria (Demostración) — Balance y Plan Anual',
                    'descripcion' => 'Sesión demostrativa para mostrar control de quórum en vivo, modalidad presencial/virtual y validación de cartas poder.',
                    'fecha_hora' => now()->addDays(12)->setTime(10, 0),
                    'enlace_videollamada' => 'https://meet.mambotopdoss.pe.test/asamblea-demo',
                    'estado' => 'abierta',
                    'creado_por' => $adminUser->id,
                ]
            );

            if (Schema::hasTable('asamblea_asistencias_registro')) {
                $asistentes = [
                    ['101A', 'presencial', 'propietario', 'confirmado', 0.3120],
                    ['309C', 'presencial', 'propietario', 'confirmado', 0.2901],
                    ['504A', 'virtual', 'propietario', 'confirmado', 0.3180],
                    ['608B', 'presencial', 'carta_poder', 'pendiente', 0.3250],
                    ['1201C', 'virtual', 'propietario', 'confirmado', 0.3470],
                ];

                foreach ($asistentes as [$interno, $modalidad, $tipo, $estadoVal, $alicuota]) {
                    $persona = $anagraficas[$interno] ?? null;
                    $unidad = $unidades[$interno] ?? null;
                    if (! $persona || ! $unidad) {
                        continue;
                    }

                    AsambleaAsistenciaRegistro::updateOrCreate(
                        [
                            'sesion_id' => $sesion->id,
                            'immobile_id' => $unidad->id,
                        ],
                        [
                            'unidad_texto' => $interno,
                            'nombre_asistente' => $persona->nome,
                            'dni' => $persona->numero_documento,
                            'email' => $persona->email,
                            'telefono' => $persona->cellulare,
                            'tipo_participacion' => $tipo,
                            'modalidad_asistencia' => $modalidad,
                            'propietario_representado' => $tipo === 'carta_poder' ? $persona->nome : null,
                            'alicuota_porcentaje' => $alicuota,
                            'estado_validacion' => $estadoVal,
                            'check_in_en' => now()->subMinutes(15),
                            'observaciones' => 'Registro sintético de demostración.',
                        ]
                    );
                }
            }
        }

        // 2. Votación electrónica verificable con padrón y escrutinio de muestra
        if (Schema::hasTable('asamblea_votaciones')) {
            $votacion = AsambleaVotacion::updateOrCreate(
                ['codigo_publico' => 'vot-mambo-demo-2026'],
                [
                    'condominio_id' => $condominio->id,
                    'titulo' => 'Aprobación del Presupuesto Anual y Mejora de Áreas Comunes (Demo)',
                    'descripcion' => 'Votación electrónica demostrativa ponderada por alícuota para ilustrar padrón, enlaces individuales y escrutinio verificable.',
                    'modo_computo' => 'alicuota',
                    'inicia_en' => now()->subDays(2),
                    'termina_en' => now()->addDays(15),
                    'ocultar_resultados_hasta_cierre' => false,
                    'requerir_selfie_dni' => false,
                    'estado' => 'abierta',
                    'creado_por' => $adminUser->id,
                ]
            );

            $opcionesDef = [
                1 => ['Aprobar presupuesto y renovación de iluminación LED', 'Incluye mantenimiento integral y ahorro energético en áreas comunes.'],
                2 => ['Aprobar únicamente presupuesto operativo base', 'Mantiene cuota ordinaria sin obras adicionales este semestre.'],
                3 => ['Abstención', 'No emite preferencia sobre la propuesta.'],
            ];

            $opciones = [];
            foreach ($opcionesDef as $orden => [$titulo, $descripcion]) {
                $opciones[$orden] = AsambleaVotacionOpcion::updateOrCreate(
                    [
                        'votacion_id' => $votacion->id,
                        'orden' => $orden,
                    ],
                    [
                        'titulo' => $titulo,
                        'descripcion' => $descripcion,
                    ]
                );
            }

            $electoresDemo = [
                '101A' => [0.3120, 1],
                '202A' => [0.2655, 1],
                '504A' => [0.3180, 2],
                '309C' => [0.2901, 1],
                '608B' => [0.3250, null],
                '1201C' => [0.3470, null],
            ];

            foreach ($electoresDemo as $interno => [$alicuota, $opcionVotada]) {
                $persona = $anagraficas[$interno] ?? null;
                $unidad = $unidades[$interno] ?? null;
                if (! $persona || ! $unidad) {
                    continue;
                }

                $elector = AsambleaVotacionElector::firstOrCreate(
                    [
                        'votacion_id' => $votacion->id,
                        'immobile_id' => $unidad->id,
                    ],
                    [
                        'unidad_texto' => $interno,
                        'nombre_elector' => $persona->nome,
                        'email' => $persona->email,
                        'alicuota_porcentaje' => $alicuota,
                        'habilitado' => true,
                        'token_acceso' => AsambleaVotacionElector::generarToken(),
                        'invitacion_enviada_en' => now()->subDay(),
                        'voto_emitido_en' => $opcionVotada ? now()->subHours(6) : null,
                    ]
                );

                if ($opcionVotada !== null && $elector->wasRecentlyCreated) {
                    AsambleaVotacionUrna::create([
                        'votacion_id' => $votacion->id,
                        'opcion_id' => $opciones[$opcionVotada]->id,
                        'peso_alicuota' => $alicuota,
                        'peso_unidad' => 1,
                        'codigo_recibo' => AsambleaVotacionUrna::generarCodigoRecibo(),
                        'emitido_en' => now()->subHours(6),
                    ]);
                }
            }
        }
    }
}
