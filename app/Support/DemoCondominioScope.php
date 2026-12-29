<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Support;

use App\Models\Anagrafica;
use App\Models\AreaComun;
use App\Models\AsambleaSesion;
use App\Models\AsambleaVotacion;
use App\Models\Commento;
use App\Models\Comunicazione;
use App\Models\Condominio;
use App\Models\Documento;
use App\Models\Esercizio;
use App\Models\Evento;
use App\Models\Fornitore;
use App\Models\Immobile;
use App\Models\InvitacionVisita;
use App\Models\LecturaMedidor;
use App\Models\Medidor;
use App\Models\Palazzina;
use App\Models\PaqueteConserjeria;
use App\Models\ReservaAreaComun;
use App\Models\Scala;
use App\Models\Segnalazione;
use App\Models\Tabella;
use App\Models\User;
use App\Models\VehiculoResidente;
use App\Models\VoucherPago;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Aplica segregación automática por condominio a nivel Eloquent cuando el usuario
 * autenticado tiene `restricted_condominio_id` definido (por ejemplo, cuentas demo
 * en modo vista limitadas exclusivamente a "Condominio Mambo Top Doss").
 *
 * Usa `Auth::hasUser()` para evitar cualquier consulta recursiva al modelo User
 * y nunca interfiere con procesos de consola (seeders, migraciones, jobs).
 */
class DemoCondominioScope
{
    public static function register(): void
    {
        $resolverCondominioRestringido = static function (): ?int {
            if (app()->runningInConsole() || ! Auth::hasUser()) {
                return null;
            }

            $user = Auth::user();

            if (! $user instanceof User) {
                return null;
            }

            return $user->restrictedCondominioId();
        };

        // 1. El propio modelo Condominio
        Condominio::addGlobalScope('restricted_condominio', function (Builder $builder) use ($resolverCondominioRestringido) {
            if ($cid = $resolverCondominioRestringido()) {
                $builder->where($builder->getModel()->qualifyColumn('id'), $cid);
            }
        });

        // 2. Modelos con columna directa `condominio_id`
        $directModels = [
            Segnalazione::class,
            Medidor::class,
            AreaComun::class,
            ReservaAreaComun::class,
            VoucherPago::class,
            InvitacionVisita::class,
            PaqueteConserjeria::class,
            VehiculoResidente::class,
            AsambleaSesion::class,
            AsambleaVotacion::class,
            Immobile::class,
            Palazzina::class,
            Scala::class,
            Tabella::class,
            Esercizio::class,
            Commento::class,
        ];

        foreach ($directModels as $modelClass) {
            if (! class_exists($modelClass)) {
                continue;
            }

            $modelClass::addGlobalScope('restricted_condominio', function (Builder $builder) use ($resolverCondominioRestringido) {
                if ($cid = $resolverCondominioRestringido()) {
                    $builder->where($builder->getModel()->qualifyColumn('condominio_id'), $cid);
                }
            });
        }

        // 3. Lecturas de medidores (a través de `medidor.condominio_id`)
        if (class_exists(LecturaMedidor::class)) {
            LecturaMedidor::addGlobalScope('restricted_condominio', function (Builder $builder) use ($resolverCondominioRestringido) {
                if ($cid = $resolverCondominioRestringido()) {
                    $builder->whereHas('medidor', fn (Builder $q) => $q->where('medidores.condominio_id', $cid));
                }
            });
        }

        // 4. Modelos vinculados por relación muchos-a-muchos `condomini`
        foreach ([Anagrafica::class, Comunicazione::class, Evento::class] as $pivotModel) {
            $pivotModel::addGlobalScope('restricted_condominio', function (Builder $builder) use ($resolverCondominioRestringido) {
                if ($cid = $resolverCondominioRestringido()) {
                    $builder->whereHas('condomini', fn (Builder $q) => $q->where('condomini.id', $cid));
                }
            });
        }

        // 5. Documentos: del condominio asignado o adjuntos polimórficos (que ya dependen del padre filtrado)
        Documento::addGlobalScope('restricted_condominio', function (Builder $builder) use ($resolverCondominioRestringido) {
            if ($cid = $resolverCondominioRestringido()) {
                $col = $builder->getModel()->qualifyColumn('documentable_type');
                $builder->where(function (Builder $q) use ($cid, $col) {
                    $q->whereHas('condomini', fn (Builder $c) => $c->where('condomini.id', $cid))
                        ->orWhereNotNull($col);
                });
            }
        });

        // 6. Proveedores: solo los que tienen facturas en el condominio restringido o etiqueta/correo demo de ese condominio
        Fornitore::addGlobalScope('restricted_condominio', function (Builder $builder) use ($resolverCondominioRestringido) {
            if ($cid = $resolverCondominioRestringido()) {
                $noteCol = $builder->getModel()->qualifyColumn('note');
                $emailCol = $builder->getModel()->qualifyColumn('email');
                $builder->where(function (Builder $q) use ($cid, $noteCol, $emailCol) {
                    $q->whereHas('fatture', fn (Builder $f) => $f->where('fatture_passive.condominio_id', $cid))
                        ->orWhere($noteCol, 'like', "%[DEMO:{$cid}]%")
                        ->orWhere($emailCol, 'like', '%@mambotopdoss.pe.test');
                });
            }
        });
    }
}
