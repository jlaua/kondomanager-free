// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

/**
 * Le frasi e le scelte della tesoreria a 30 giorni della dashboard del condominio, fuori dal componente: la regola delle 8, lo stato con la
 * sua scritta, le fatture, la barra delle fasce, le azioni di ogni persona e le righe di «Da dove viene». Le cifre e la
 * prossima azione arrivano dal server (`TreasuryGuardianService`): qui solo come si dicono.
 */
import { euroSegno, giornoIntero } from './saldoPrevisto';

export type Livello = 'verde' | 'giallo' | 'rosso';

export interface PassoDellaRiga {
    caso: string;
    /** L'azione che la regola suggerisce; null quando non ne suggerisce, o con «Scelgo io la prossima azione». */
    passo: string | null;
    frase: string;
    frase_dei_fatti: string;
    note: string[];
    rata_compensa: number | null;
}

export interface RigaDelDenaro {
    voce: string;
    tipo: 'banca' | 'contanti' | 'virtuale' | 'senza_cassa' | 'non_registrati' | 'fondo' | 'altro' | string;
    saldo?: number;
    cassa_id?: number | null;
    conto_contabile_id?: number | null;
    attiva: boolean;
    etichetta?: { testo: string; tono: string } | null;
    si_puo_usare?: boolean;
}

export interface MovimentiDopoOggi {
    quanti: number;
    cifra: number;
    primo: string | null;
    nel_flusso_quanti: number;
    nel_flusso_cifra: number;
}

export interface Disponibile {
    cifra: number;
    totale: number;
    solo_conti_correnti: boolean;
    righe: RigaDelDenaro[];
    tolte: Array<{ voce: string; saldo: number; cassa_id: number | null; etichetta: { testo: string; tono: string } | null }>;
    futuri: MovimentiDopoOggi & { nel_flusso?: Record<string, unknown> };
    banca: Array<{ cassa_id: number; cassa: string; data: string; saldo: number; esercizio: string }>;
    esercizio_id: number | null;
}

/** Fino a 8 righe si mostrano tutte; oltre, le prime 5 e la riga di fondo (lo decide il server). */
export const TUTTE_FINO_A = 8;

export const FRASE_ESTRATTO = 'Según los registros hasta hoy: no es el saldo del estado de cuenta bancario.';
export const FRASE_FONDI = 'Los fondos son parte de la cuenta corriente: el estado de cuenta del banco los incluye.';
export const FRASE_PERSONE = 'El saldo vencido de cada uno, sin descontar su saldo a favor: el crédito se indica debajo del nombre.';

const plurale = (n: number, uno: string, tanti: string) => (n === 1 ? `1 ${uno}` : `${n} ${tanti}`);

/** «Aquí las 5 con el vencimiento más cercano; faltan 4 facturas, S/ 2,300.00»; null quando ci sono tutte. */
export function testoMancanoFatture(mancano: { quante: number; cifra: number } | null, mostrate: number): string | null {
    if (!mancano || mancano.quante <= 0) return null;

    return `Aquí las ${mostrate} con el vencimiento más cercano; ${mancano.quante === 1 ? 'falta' : 'faltan'} ${plurale(mancano.quante, 'factura', 'facturas')}, ${euroSegno(mancano.cifra)}`;
}

/** «Aquí las 5 con el saldo vencido más alto; faltan 4 personas, S/ 415.20»; null quando ci sono tutte. */
export function testoMancanoPersone(altri: number, cifra: number, mostrate: number): string | null {
    if (altri <= 0) return null;

    return `Aquí las ${mostrate} con el saldo vencido más alto; ${altri === 1 ? 'falta' : 'faltan'} ${plurale(altri, 'persona', 'personas')}, ${euroSegno(cifra)}`;
}

/** La testata di un cassetto: «Facturas por vencer · 3 · S/ 2,300.00», «Cuotas vencidas de propietarios · 6 personas · S/ 1,240.00». */
export function testoCassetto(quale: 'fatture' | 'persone', quante: number, cifra: number): string {
    return quale === 'fatture'
        ? `Facturas por vencer · ${quante} · ${euroSegno(cifra)}`
        : `Cuotas vencidas de propietarios · ${plurale(quante, 'persona', 'personas')} · ${euroSegno(cifra)}`;
}

/** Lo stato della tesoreria: la scritta del badge, la frase che lo spiega, il tono dei colori. */
export function statoDellaTesoreria(livello: Livello): { etichetta: string; frase: string; tono: Livello } {
    switch (livello) {
        case 'rosso':
            return { etichetta: 'Los egresos no están cubiertos', frase: 'En los próximos 30 días el saldo cae bajo cero incluso si llegan los ingresos esperados.', tono: 'rosso' };
        case 'giallo':
            return { etichetta: 'Cubiertos solo con ingresos esperados', frase: 'Sin los ingresos esperados el saldo cae bajo cero en los próximos 30 días.', tono: 'giallo' };
        default:
            return { etichetta: 'Los egresos están cubiertos', frase: 'El disponible de hoy cubre los egresos previstos de los próximos 30 días, día por día.', tono: 'verde' };
    }
}

/** «vence el 20/11/2026», «vencida el 02/11/2026». */
export function testoScadenzaFattura(f: { dataScadenza: string | null; scaduta?: boolean }): string {
    if (!f.dataScadenza) return '';

    return `${f.scaduta ? 'vencida' : 'vence'} el ${giornoIntero(f.dataScadenza)}`;
}

export const FASCE: Array<{ chiave: '1_30' | '31_90' | 'oltre_90'; etichetta: string }> = [
    { chiave: '1_30', etichetta: '1–30 días' },
    { chiave: '31_90', etichetta: '31–90 días' },
    { chiave: 'oltre_90', etichetta: 'más de 90 días' },
];

/** Le tre fasce dello scaduto in proporzione: la larghezza in percentuale, spente a zero, la più vecchia in rosso. */
export function fasceDellaBarra(fasce: Record<'1_30' | '31_90' | 'oltre_90', number>) {
    const totale = FASCE.reduce((s, f) => s + Math.max(0, fasce[f.chiave] ?? 0), 0);

    return FASCE.map((f) => {
        const cifra = fasce[f.chiave] ?? 0;
        const percentuale = totale > 0 ? Number(((Math.max(0, cifra) / totale) * 100).toFixed(2)) : 0;

        return { ...f, cifra, percentuale, spenta: cifra === 0, rossa: f.chiave === 'oltre_90' && cifra > 0 };
    });
}

/** Le azioni che la regola manda nei sei mesi: la diffida, la spedizione, il fascicolo, l'accordo, «hai agito». */
const NEI_SEI_MESI = ['diffida', 'spedizione', 'fascicolo', 'accordo', 'agito'];

/**
 * Le azioni di una persona: «Registra l'incasso» o, con il credito che copre tutto (R2), «Compensa»; la lettera («Manda un sollecito» solo quando la regola
 * lo suggerisce; con «Scelgo io la prossima azione» «Scrivi una lettera» per tutti); il rimando ai sei mesi quando la regola suggerisce un'azione di lì.
 */
export function azioniDellaPersona(m: { passo?: PassoDellaRiga | null }, suggerisce: boolean): { incasso: 'incasso' | 'compensa'; lettera: 'sollecito' | 'scrivi' | null; neiSeiMesi: boolean } {
    const passo = m.passo?.passo ?? null;
    if (!suggerisce) {
        return { incasso: 'incasso', lettera: 'scrivi', neiSeiMesi: false };
    }

    return {
        incasso: passo === 'compensa' ? 'compensa' : 'incasso',
        lettera: passo === 'sollecito' ? 'sollecito' : null,
        neiSeiMesi: passo !== null && NEI_SEI_MESI.includes(passo),
    };
}

/** Il nome di una riga di «Da dove viene», con il suo tipo. */
export function nomeDellaRiga(r: Pick<RigaDelDenaro, 'voce' | 'tipo' | 'attiva'>): string {
    const disattivata = r.attiva ? '' : ', desactivada';
    switch (r.tipo) {
        case 'banca':
            return /cuenta corriente|conto corrente/i.test(r.voce) ? (r.attiva ? r.voce : `${r.voce} (desactivada)`) : `${r.voce} (cuenta corriente${disattivata})`;
        case 'contanti':
            return /efectivo|contant/i.test(r.voce) && r.attiva ? r.voce : `${r.voce} (efectivo${disattivata})`;
        case 'virtuale':
            return /virtual/i.test(r.voce) ? (r.attiva ? r.voce : `${r.voce} (desactivada)`) : `${r.voce} (caja virtual${disattivata})`;
        case 'senza_cassa':
            return `${r.voce} (cuenta sin caja)`;
        default:
            return r.attiva ? r.voce : `${r.voce} (desactivada)`;
    }
}

/** I movimenti con una data dopo oggi: non sono nella cifra; quelli nei 30 giorni entrano nel saldo previsto. Null senza. */
export function testoFuturi(f: MovimentiDopoOggi | null | undefined): string | null {
    if (!f || f.quanti <= 0 || !f.primo) return null;
    const uno = f.quanti === 1;
    const testa = `${plurale(f.quanti, 'movimiento', 'movimientos')} con fecha posterior a hoy, ${euroSegno(f.cifra)} (${uno ? 'el' : 'el primero el'} ${giornoIntero(f.primo)}): `
        + `${uno ? 'no está' : 'no están'} en el saldo de hoy`;
    if (f.nel_flusso_quanti === f.quanti) return `${testa}; ${uno ? 'entra en el saldo proyectado en su fecha' : 'entran en el saldo proyectado en sus fechas'}.`;
    if (f.nel_flusso_quanti === 0) return `${testa}, y ${uno ? 'cae' : 'caen'} después de los 30 días del saldo proyectado.`;

    return `${testa}; ${f.nel_flusso_quanti}, ${euroSegno(f.nel_flusso_cifra)}, ${f.nel_flusso_quanti === 1 ? 'entra' : 'entran'} en el saldo proyectado en su fecha.`;
}

/** Il saldo dell'estratto conto della banca scritto nella nota del rendiconto, con la sua data. */
export function testoNotaBanca(b: { cassa: string; data: string; saldo: number; esercizio: string }): string {
    return `En la nota de la rendición «${b.esercizio}» anotaste el saldo del estado de cuenta de «${b.cassa}» al ${giornoIntero(b.data)}: ${euroSegno(b.saldo)}.`;
}
