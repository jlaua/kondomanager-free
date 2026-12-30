<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Services\PDF;

/**
 * Il gruppo di documenti di una stampa: ogni gruppo ha la sua carta dello studio. Ogni chiamata a `PdfService::generate()` lo dice
 * (`gruppo_carta`), e una stampa che non lo dice è un'eccezione.
 *
 * - Lettere ai condòmini: promemoria, sollecito, diffida, messa in mora.
 * - Ricevute e avvisi di compensazione.
 * - Rendiconto e assemblea: il fascicolo e le sue parti, i riparti, il preventivo, lo scadenziario del piano, il registro per l'assemblea.
 * - Estratti conto e prospetti per la persona.
 * - Registri ed elenchi dello studio: il libro giornale, la copia di controllo del registro, il mastrino, il libro mastro, le rate scadute, la
 *   distinta del pagamento, il rapporto dell'importazione.
 * - Nessuno: il modello F24, che è dell'Agenzia delle Entrate.
 */
enum GruppoCarta: string
{
    case LETTERE = 'lettere';
    case RICEVUTE_E_AVVISI = 'ricevute_e_avvisi';
    case RENDICONTO_E_ASSEMBLEA = 'rendiconto_e_assemblea';
    case PER_LA_PERSONA = 'per_la_persona';
    case REGISTRI_E_ELENCHI = 'registri_e_elenchi';
    case NESSUNO = 'nessuno';

    /** Il nome del gruppo per la pagina delle impostazioni. */
    public function nome(): string
    {
        return match ($this) {
            self::LETTERE => 'Cartas a residentes',
            self::RICEVUTE_E_AVVISI => 'Recibos y avisos de compensación',
            self::RENDICONTO_E_ASSEMBLEA => 'Rendición y asamblea',
            self::PER_LA_PERSONA => 'Estados de cuenta por residente',
            self::REGISTRI_E_ELENCHI => 'Registros y listados administrativos',
            self::NESSUNO => 'Sin membrete',
        };
    }

    /** Le stampe del gruppo, per la pagina delle impostazioni: quali documenti escono con la sua carta. */
    public function esempi(): string
    {
        return match ($this) {
            self::LETTERE => 'recordatorios, avisos de cobranza, notificaciones formales y requerimientos de pago',
            self::RICEVUTE_E_AVVISI => 'recibo de cobro y aviso de compensación de saldo a favor',
            self::RENDICONTO_E_ASSEMBLEA => 'rendición anual y sus anexos, repartos, presupuesto, cronograma de cuotas y registro de asamblea',
            self::PER_LA_PERSONA => 'estado de cuenta individual, hoja de liquidación y detalle de cargos adicionales',
            self::REGISTRI_E_ELENCHI => 'libro diario, copia de control del registro, mayor auxiliar, libro mayor, cuotas vencidas, orden de pago e informe de importación',
            self::NESSUNO => 'documentos oficiales sin membrete propio',
        };
    }
}
