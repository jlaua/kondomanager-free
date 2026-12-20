// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

import { getCurrencySymbol } from '@/composables/useFormat';
/**
 * Le azioni consigliate della tesoreria, fuori dal componente e senza Chart.js: regole fisse e verificabili, calcolate dal saldo previsto
 * giorno per giorno (`saldoPrevisto.ts`) e dalle persone del recupero che manda il server (`TreasuryGuardianService::recupero()`).
 *
 * - **Quanto basta**: la cifra che, entrata il giorno prima del primo giorno sotto zero dello scenario «Con le rate in scadenza» (oggi, se è già sotto zero),
 *   tiene quello scenario a zero o sopra per tutti i 30 giorni: il suo giorno più basso, cambiato di segno.
 * - **La simulazione**: lo scenario «Con le rate in scadenza» con la parte recuperata delle rate già scadute, entrata quel giorno; il punto più basso, i giorni
 *   sotto zero, la cifra fra 30 giorni.
 * - **(A) Il recupero**: «Recupera almeno € … delle rate scadute entro il …» quando lo scenario va sotto zero e ci sono rate scadute; le persone che bastano
 *   sono le rate scadute più alte prima, finché la somma copre la cifra (il server le ha già scelte). Quando quanto basta è più delle rate scadute, «Recupera
 *   tutte le rate scadute» e la frase dice che da solo non basta. Le persone stanno in una tabella sotto la frase, una riga per persona: il nome, le unità,
 *   le rate scadute, l'ultima lettera. Il pulsante è il sollecito (fino a 8 persone) o «Apri le rate scadute»; sotto, sempre, «Registra gli incassi», perché
 *   prima di sollecitare si registrano i versamenti già arrivati.
 * - **(B) Le fatture**: «Chiedi di pagare le fatture del … dopo il …» quando il saldo torna sopra zero con un'entrata di rate, dopo, e resta sopra fino alla
 *   fine; le fatture sono quelle che scadono nei giorni sotto zero, e spostate dopo quell'entrata tengono il saldo sopra zero ogni giorno.
 * - Le scadenze delle rate non sono un'azione: le approva l'assemblea con il piano rate.
 *
 * Le altre sei, dai dati che il server manda con la tesoreria (`DatiDelleAzioni`), ognuna solo quando la sua regola è vera:
 * - **(H) Le ritenute**: le ritenute d'acconto da versare con l'F24 nei 30 giorni o già scadute (le deleghe da versare e le ritenute non ancora in una delega,
 *   come la pagina «Ritenute e F24»): «Paga per prime le ritenute, € … entro il 16/…». Non sono nel saldo previsto. «Prepara l'F24» apre la delega della
 *   scadenza del titolo quando il server ne conosce una sola per quel giorno; altrimenti l'elenco, dove le deleghe si generano.
 * - **(D) I bonifici segnalati** dal portale, da verificare: quanti e quanto, anche quelli rimandati con «Ricordamelo» (quanti e a quando), «Verifica i
 *   bonifici» verso l'Action inbox del condominio su quel tipo.
 * - **(C) Le rate non ancora emesse** che scadono nei 30 giorni o sono già scadute, una azione per piano: la rata, la cifra (per persona la sua parte da
 *   pagare, mai sotto zero), la scadenza. Il saldo previsto conta solo le rate emesse: la cifra è in più, e la frase lo dice. Con più di 8 rate il titolo dice
 *   «dal primo giorno in poi», e il verbo guarda l'ultima rata del piano nella finestra.
 * - **(G) Un conto sotto zero oggi** (banca o contanti) mentre un altro ha denaro: «Sposta € … da … a …», la cifra che lo riporta a zero o tutto ciò che
 *   l'altro può dare; «Fai un giroconto» apre il giroconto con i due conti e la cifra già scelti (si registra solo con la conferma dell'amministratore). Una
 *   banca è sotto zero quando lo dice la banca, con i fondi del suo conto corrente dentro (`saldo`), come la scheda «Cassa»: un fondo vincolato più grande della
 *   parte libera non è un caso da giroconto. Un conto dà a un altro solo la sua parte libera (`libero`), mai il denaro dei fondi.
 * - **(F) Un fondo vincolato** (ai lavori, o senza tipo; mai il TFR, e non il fondo morosità) che coprirebbe il punto più basso di «Senza le rate»:
 *   l'assemblea può deliberarne lo sblocco, che si registra nella pagina del fondo. La scelta resta dell'assemblea.
 * - **(E) Anche se pagano tutti** il conto va sotto zero: «Manca € … anche con tutte le rate», verso un piano rate straordinario; un deficit ereditato aperto
 *   si ricorda nella frase. «Tutte le rate» sono anche quelle approvate e non ancora emesse (C), al loro giorno: se coprono il buco il piano straordinario non
 *   c'è; se ne coprono una parte, la cifra che manca le conta e il titolo lo dice.
 *
 * L'ordine: prima ciò che la legge impone (H), il denaro già arrivato o annunciato (D), quello non ancora chiesto (C), il recupero (A, con «Registra gli
 * incassi»), i tempi (B), gli spostamenti interni (G), le decisioni dell'assemblea (F, E).
 */
import { SCENARI, euroSegno, giornoBreve, giornoIntero, saldiDelloScenario, type FatturaDelGiorno, type SaldoPrevisto } from './saldoPrevisto';

export interface PersonaDelRecupero {
    anagraficaId: number;
    nome: string;
    /** «Int. 4», o più unità separate dalla virgola. */
    interno: string;
    /** Le sue rate scadute da versare, al netto del credito, in centesimi. */
    cifra: number;
    /** L'ultima lettera (partita, stampata o spedita), o nessuna. */
    lettera: { tipo: string; data: string } | null;
}

/** Le persone del recupero, dal server: le prime quante bastano (regola delle 8), quante servono e la loro cifra, quante hanno rate scadute e la cifra di tutte. */
export interface Recupero {
    persone: PersonaDelRecupero[];
    servono: number;
    servonoCents: number;
    quante: number;
    cifra: number;
}

/** Una persona nella tabella del recupero: il nome, le unità scritte una volta sola, le rate scadute in centesimi, l'ultima lettera in parole (null: nessuna). */
export interface RigaDellaPersona {
    anagraficaId: number;
    nome: string;
    unita: string;
    cifra: number;
    lettera: string | null;
}

/** Le persone sotto la frase del recupero, una riga per persona nell'ordine del server; oltre le 8, quante restano e la loro cifra in centesimi. */
export interface TabellaDellePersone {
    righe: RigaDellaPersona[];
    altre: { quante: number; cifra: number } | null;
}

/** Un pezzo di frase: il rosso dice sotto zero, il grassetto una cifra o un nome. */
export interface Pezzo {
    testo: string;
    tono?: 'rosso' | 'forte';
}

/** Una rata non ancora emessa, con la cifra che porterebbe: per persona la sua parte da pagare, mai sotto zero. */
export interface RataDaEmettere {
    rataId: number;
    numero: number;
    scadenza: string;
    cifra: number;
}

/** Le rate non ancora emesse di un piano approvato, fino a 8 (le prime per scadenza), con quante sono e la loro cifra. */
export interface PianoDaEmettere {
    pianoId: number;
    piano: string;
    esercizioId: number | null;
    rate: RataDaEmettere[];
    quante: number;
    cifra: number;
    /** Le scadenze di tutte le rate da emettere del piano nella finestra, anche oltre le 8 nominate, per giorno e in ordine. */
    scadenze?: Array<{ giorno: string; cifra: number }>;
}

/** I dati delle sei azioni in più, dal server con la tesoreria (`DatiDelleAzioni`). Le cifre in centesimi. */
export interface DatiDelleAzioni {
    rateDaEmettere: PianoDaEmettere[];
    /**
     * I bonifici segnalati dal portale, da verificare: quanti, e la somma delle cifre segnalate. Contano anche quelli rimandati con «Ricordamelo»: quanti
     * sono, il primo giorno a cui sono rimandati e in quanti giorni diversi.
     */
    bonifici: { quanti: number; cifra: number; rimandati?: number; rimandatiAl?: string | null; rimandatiGiorni?: number };
    /**
     * Le ritenute da versare con l'F24 nei 30 giorni o già scadute, per giorno di scadenza, in ordine; con la delega da aprire quando per quel giorno ce n'è
     * una sola aperta e nessuna ritenuta ne è fuori (senza, o da un server di prima, l'elenco).
     */
    ritenute: { scadenze: Array<{ giorno: string; cifra: number; delega?: number | null }> };
    /** I deficit ereditati da ripianare (i compiti aperti): quanti, e la somma dei loro scoperti. */
    deficit: { quanti: number; cifra: number };
    /** L'esercizio aperto di oggi, dove si crea un piano rate. */
    esercizioId: number | null;
    /**
     * Le banche e i contanti, con il saldo di oggi: per una banca quello che dice la banca, con i fondi del suo conto corrente dentro; `libero` è la parte
     * libera, ciò che il conto può dare a un altro (senza, il saldo).
     */
    conti: Array<{ cassaId: number; nome: string; tipo: string; saldo: number; libero?: number; attiva: boolean }>;
    /** I fondi che non si possono usare, con il saldo sopra zero, il tipo e il vincolo. */
    fondi: Array<{ cassaId: number; nome: string; saldo: number; sottotipo: string | null; vincolo: string | null }>;
}

export interface AzioneConsigliata {
    chiave: 'ritenute' | 'bonifici' | 'emissione' | 'recupero' | 'fatture' | 'giroconto' | 'fondo' | 'straordinario';
    titolo: string;
    frase: Pezzo[];
    /** Le persone del recupero, sotto la frase che finisce ai due punti. */
    tabella?: TabellaDellePersone;
    /** Le righe che si leggono solo aprendo «Mostra le rate» (oggi le rate non emesse di un piano): il titolo resta corto. */
    dettagli?: string[];
    pulsante: {
        testo: string;
        tipo: 'lettera' | 'rate_scadute' | 'fattura' | 'fatture' | 'f24' | 'inbox' | 'emissione' | 'giroconto' | 'fondo' | 'piano_straordinario';
        persone?: Array<{ id: number; nome: string }>;
        fatture?: number[];
        pianoId?: number;
        esercizioId?: number | null;
        cassaId?: number;
        origine?: number;
        destinazione?: number;
        importo?: number;
        /** La delega F24 della scadenza, quando ce n'è una sola: il pulsante la apre. */
        delega?: number;
    };
    /** Il recupero ha anche «Registra gli incassi», a contorno sotto il primo, con la riga che dice perché. */
    secondo?: { testo: string; tipo: 'incassi' };
    nota?: string;
}

/** Il secondo pulsante del recupero e la sua riga: i versamenti già arrivati si registrano prima di sollecitare. */
export const REGISTRA_GLI_INCASSI = { testo: 'Registrar cobros', tipo: 'incassi' } as const;
export const PRIMA_DI_SOLLECITARE = 'Antes de enviar recordatorios, verifica haber registrado los pagos ya recibidos.';

/** Fino a 8 persone o fatture si dicono tutte; oltre, le prime 5 e quante mancano. */
const TUTTE_FINO_A = 8;
const MOSTRATE_OLTRE = 5;

export const RIGA_DELLE_SCADENZE = 'Los vencimientos de las cuotas no están entre las acciones: los aprueba la asamblea con el plan de cuotas.';

export const testoDiPezzi = (pezzi: Pezzo[]): string => pezzi.map((p) => p.testo).join('');

const PAROLE = ['', 'una', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho'];
const piu = (centesimi: number) => (centesimi > 0 ? `+${euroSegno(centesimi)}` : euroSegno(centesimi));
const inEuro = (centesimi: number) => Math.round(centesimi) / 100;
const conRate = (sp: SaldoPrevisto) => saldiDelloScenario(sp, 'con_rate');
const primoSottoZero = (valori: number[]): number | null => {
    const i = valori.findIndex((v) => v < 0);

    return i < 0 ? null : i;
};
const giorno = (sp: SaldoPrevisto, i: number) => giornoBreve(sp.giorni[i].giorno);
const rateDelGiorno = (sp: SaldoPrevisto, i: number) => sp.giorni[i]?.rate_in_scadenza ?? 0;

/** Quanto basta perché lo scenario «Con le rate in scadenza» non vada mai sotto zero nei 30 giorni. */
export function quantoBasta(sp: SaldoPrevisto): number {
    return Math.max(0, -Math.min(0, ...conRate(sp)));
}

/** Il giorno in cui entra il recupero: il giorno prima del primo giorno sotto zero, oggi se è già sotto zero o se non ci va mai. */
export function indiceDelRecupero(sp: SaldoPrevisto): number {
    const p = primoSottoZero(conRate(sp));

    return p === null || p === 0 ? 0 : p - 1;
}

/** La domanda sopra il cursore. */
export function domandaDelRecupero(sp: SaldoPrevisto): string {
    const p = primoSottoZero(conRate(sp));
    if (p === null) return '¿Cuánto recuperas de las cuotas ya vencidas?';
    if (p === 0) return '¿Cuánto recuperas hoy de las cuotas ya vencidas?';

    return `¿Cuánto recuperas de las cuotas ya vencidas antes del ${giorno(sp, p)}?`;
}

/** Lo scenario «Con le rate in scadenza» con il recupero, giorno per giorno, in centesimi. */
export function simulazione(sp: SaldoPrevisto, recuperato: number): number[] {
    const dal = indiceDelRecupero(sp);

    return conRate(sp).map((v, i) => (i >= dal ? v + recuperato : v));
}

/** Le tre cifre sotto il cursore. */
export function cifreDellaSimulazione(valori: number[]): { minimo: number; giorniSottoZero: number; fine: number } {
    return { minimo: Math.min(...valori), giorniSottoZero: valori.filter((v) => v < 0).length, fine: valori.at(-1) ?? 0 };
}

export const testoGiorniSottoZero = (n: number): string => (n === 0 ? 'ninguno' : n === 1 ? '1 día' : `${n} días`);

/** «36 %». */
export function percentuale(parte: number, tutto: number): string {
    return `${tutto > 0 ? Math.round((parte / tutto) * 100) : 0} %`;
}

/** La tacca di quanto basta sul cursore: la posizione in percentuale e la scritta; in fondo quando è più delle rate scadute; nessuna senza bisogno. */
export function tacca(basta: number, totale: number): { posizione: number; oltre: boolean; testo: string } | null {
    if (basta <= 0) return null;
    if (basta > totale) return { posizione: 100, oltre: true, testo: `lo necesario: ${euroSegno(basta)}, más que las cuotas vencidas` };

    return { posizione: (basta / totale) * 100, oltre: false, testo: `lo necesario: ${euroSegno(basta)} (${percentuale(basta, totale)})` };
}

/** Il pulsante della card: «2 acciones recomendadas», «1 acción recomendada»; nessuno senza azioni; con «Scelgo io» «Simular saldo». */
export function testoDelPulsante(azioni: number, suggerisce: boolean): string | null {
    if (!suggerisce) return 'Simular saldo';
    if (azioni === 0) return null;

    return azioni === 1 ? '1 acción recomendada' : `${azioni} acciones recomendadas`;
}

/** Perché il saldo scende quel giorno, se lo si sa. */
function motivo(sp: SaldoPrevisto, i: number): string {
    const g = sp.giorni[i];
    if (g.uscite > 0) return i === 0 ? ', por las facturas por pagar hoy' : ', por las facturas que vencen ese día';
    if (g.registrati < 0) return ', por los pagos ya registrados ese día';

    return '';
}

/** La situazione in una frase, in testa al cassetto. */
export function situazione(sp: SaldoPrevisto, recupero: Recupero): Pezzo[] {
    const con = conRate(sp);
    const senza = saldiDelloScenario(sp, 'senza');
    const pezzi: Pezzo[] = [];
    const p = primoSottoZero(con);

    if (p !== null) {
        if (p === 0) {
            pezzi.push({ testo: 'La cuenta está ' }, { testo: `bajo cero ya hoy, por ${euroSegno(-con[0])}`, tono: 'rosso' }, { testo: `${motivo(sp, 0)}.` });
        } else {
            pezzi.push({ testo: 'La cuenta cae ' }, { testo: `bajo cero el ${giorno(sp, p)} por ${euroSegno(-con[p])}`, tono: 'rosso' }, { testo: `${motivo(sp, p)}.` });
        }
        const minimo = Math.min(...con);
        if (minimo < con[p]) pezzi.push({ testo: ` El punto más bajo es el ${giorno(sp, con.indexOf(minimo))}, ${euroSegno(minimo)}.` });
        const r = sp.giorni.findIndex((_, i) => i > p && rateDelGiorno(sp, i) > 0);
        if (r >= 0) {
            pezzi.push({ testo: ` El ${giorno(sp, r)} ingresan ${euroSegno(rateDelGiorno(sp, r))} en cuotas.` });
        } else {
            pezzi.push({ testo: p > 0 && sp.giorni.some((_, i) => rateDelGiorno(sp, i) > 0) ? ` Después del ${giorno(sp, p)} no vencen más cuotas en los 30 días.`
                : ' En los 30 días no vencen cuotas.' });
        }
    } else {
        const ps = primoSottoZero(senza);
        if (ps !== null) {
            pezzi.push({ testo: ps === 0 ? 'Sin cuotas la cuenta está ' : 'Sin cuotas la cuenta cae ' },
                { testo: ps === 0 ? `bajo cero ya hoy, por ${euroSegno(-senza[0])}` : `bajo cero el ${giorno(sp, ps)} por ${euroSegno(-senza[ps])}`, tono: 'rosso' },
                { testo: `${motivo(sp, ps)}.` });
            const giorniRate = sp.giorni.map((_, i) => i).filter((i) => i <= ps && rateDelGiorno(sp, i) > 0);
            const cifra = giorniRate.reduce((t, i) => t + rateDelGiorno(sp, i), 0);
            const quando = giorniRate.length === 1 ? `el ${giorno(sp, giorniRate[0])}` : `entre el ${giorno(sp, giorniRate[0])} y el ${giorno(sp, giorniRate.at(-1)!)}`;
            pezzi.push({ testo: ` Con las cuotas que vencen en los 30 días se mantiene sobre cero si llegan a tiempo: ${quando} ingresan ${euroSegno(cifra)}.` });
        } else {
            const minimo = Math.min(...senza);
            const i = senza.indexOf(minimo);
            pezzi.push({ testo: `La cuenta se mantiene sobre cero durante los 30 días, incluso sin cuotas: el punto más bajo es ${euroSegno(minimo)}, ${i === 0 ? 'hoy' : `el ${giorno(sp, i)}`}.` });
        }
    }

    if (recupero.cifra > 0) {
        pezzi.push({ testo: ' Mientras tanto hay ' }, { testo: `${euroSegno(recupero.cifra)} en cuotas ya vencidas`, tono: 'forte' }, { testo: '.' });
    } else {
        pezzi.push({ testo: ' No hay cuotas ya vencidas.' });
    }
    const pt = primoSottoZero(saldiDelloScenario(sp, 'tutti'));
    if (pt !== null) {
        pezzi.push({ testo: pt === 0 ? ' Incluso si pagan todos, hoy la cuenta está bajo cero.' : ` Incluso si pagan todos, la cuenta cae bajo cero el ${giorno(sp, pt)}.` });
    }

    return pezzi;
}

const INTERNO = /^Int\. /;

/**
 * Le unità scritte una volta sola: «Int. 1C, Int. 1B» diventa «Int. 1C, 1B». «Int.» si toglie solo dopo un altro interno; un'unità senza interno (un nome,
 * un codice) resta com'è, e l'interno che la segue si scrive per intero.
 */
export function unitaUnaVoltaSola(interno: string): string {
    const voci = interno.split(',').map((v) => v.trim()).filter((v) => v !== '');

    return voci.map((v, i) => (i > 0 && INTERNO.test(v) && INTERNO.test(voci[i - 1]) ? v.replace(INTERNO, '') : v)).join(', ');
}

const LETTERE: Record<string, string> = { promemoria: 'recordatorio', sollecito: 'aviso de cobro', diffida: 'requerimiento', messa_in_mora: 'intimación de mora' };

/** L'ultima lettera in una cella: «aviso de cobro del 07/11/2026»; null se non ce n'è. */
const testoDellaLettera = (l: PersonaDelRecupero['lettera']): string | null =>
    (l === null ? null : `${LETTERE[l.tipo] ?? l.tipo.replace(/_/g, ' ')} del ${giornoIntero(l.data)}`);

/** La riga in fondo alla tabella, oltre le 8 persone: «y otras 7 personas, S/ 7,000.00». */
export const testoDelleAltre = (altre: { quante: number; cifra: number }): string =>
    `y ${altre.quante === 1 ? 'otra 1 persona' : `otras ${altre.quante} personas`}, ${euroSegno(altre.cifra)}`;

/** Le persone che bastano a coprire la cifra, dalla lista ordinata del server: le rate scadute più alte prima, finché la somma la copre. */
export function personeCheBastano(persone: PersonaDelRecupero[], cifra: number): PersonaDelRecupero[] {
    const esito: PersonaDelRecupero[] = [];
    let coperto = 0;
    for (const p of persone) {
        if (coperto >= cifra) break;
        esito.push(p);
        coperto += p.cifra;
    }

    return esito;
}

/** Le persone in una tabella, con la regola delle 8: fino a 8 tutte; oltre, le prime con più rate scadute e una riga con quante restano e la loro cifra. */
function tabellaDellePersone(recupero: Recupero, mostrate: PersonaDelRecupero[]): TabellaDellePersone {
    const oltre = recupero.servono > TUTTE_FINO_A;

    return {
        righe: mostrate.map((p) => ({ anagraficaId: p.anagraficaId, nome: p.nome, unita: unitaUnaVoltaSola(p.interno), cifra: p.cifra, lettera: testoDellaLettera(p.lettera) })),
        altre: oltre ? { quante: recupero.servono - mostrate.length, cifra: recupero.servonoCents - mostrate.reduce((t, p) => t + p.cifra, 0) } : null,
    };
}

function azioneDelRecupero(sp: SaldoPrevisto, recupero: Recupero, basta: number): AzioneConsigliata {
    const con = conRate(sp);
    const p = primoSottoZero(con) ?? 0;
    const dal = indiceDelRecupero(sp);
    const entro = dal === 0 ? 'hasta hoy' : `antes del ${giorno(sp, dal)}`;
    const oltre = recupero.servono > TUTTE_FINO_A;
    const mostrate = oltre ? recupero.persone.slice(0, MOSTRATE_OLTRE) : personeCheBastano(recupero.persone, Math.min(basta, recupero.cifra));
    const bastaIlRecupero = basta <= recupero.cifra;
    // Quante persone dice la frase, che finisce ai due punti: sotto c'è la tabella.
    const quante = oltre ? recupero.servono : mostrate.length;
    const parola = PAROLE[quante] ?? String(quante);

    let titolo: string;
    const frase: Pezzo[] = [];
    if (bastaIlRecupero) {
        titolo = `Recupera al menos ${euroSegno(basta)} en cuotas vencidas ${entro}`;
        const minimo = Math.min(...con);
        const iMinimo = con.indexOf(minimo);
        frase.push({ testo: iMinimo === p ? (p === 0 ? 'Es lo que falta hoy para no quedar bajo cero.' : `Es lo que falta el ${giorno(sp, p)} para no caer bajo cero.`)
            : `Es lo que se necesita para no caer bajo cero en los 30 días: el punto más bajo es el ${giorno(sp, iMinimo)}, ${euroSegno(minimo)}.` });
        if (quante > 0) frase.push({ testo: oltre ? ` Se necesitan ${quante} personas:` : quante === 1 ? ' Basta una persona:' : ` Bastan ${parola} personas:` });
    } else {
        titolo = `Recupera todas las cuotas vencidas, ${euroSegno(recupero.cifra)}, ${entro}`;
        const conTutte = simulazione(sp, recupero.cifra);
        const pt = primoSottoZero(conTutte) ?? 0;
        frase.push({ testo: `Por sí solo no basta: incluso con todas las cuotas vencidas la cuenta ${pt === 0 ? 'sigue bajo cero ya hoy' : `cae bajo cero el ${giorno(sp, pt)}`}, `
            + `hasta ${euroSegno(Math.min(...conTutte))}.` });
        if (quante > 0) frase.push({ testo: quante === 1 ? ' Las cuotas vencidas son de una persona:' : ` Las cuotas vencidas son de ${oltre ? quante : parola} personas:` });
    }

    const pulsante: AzioneConsigliata['pulsante'] = oltre || mostrate.length === 0
        ? { testo: 'Abrir cuotas vencidas', tipo: 'rate_scadute' }
        : { testo: mostrate.length === 1 ? 'Enviar recordatorio' : 'Enviar recordatorios', tipo: 'lettera', persone: mostrate.map((m) => ({ id: m.anagraficaId, nome: m.nome })) };

    return { chiave: 'recupero', titolo, frase, ...(quante > 0 ? { tabella: tabellaDellePersone(recupero, mostrate) } : {}), pulsante, secondo: { ...REGISTRA_GLI_INCASSI },
        nota: PRIMA_DI_SOLLECITARE };
}

/** Le fatture dei giorni dati, come le manda il server; da un server di prima, le voci del giorno. */
function fattureDeiGiorni(sp: SaldoPrevisto, giorni: number[]): { elenco: FatturaDelGiorno[]; quante: number; cifra: number } {
    const elenco = giorni.flatMap((i) => {
        const g = sp.giorni[i];

        return g.fatture?.length ? g.fatture : g.voci_uscite.map((v, k) => ({ id: 0, fornitore: v.voce, numero: String(k), importo: v.importo }));
    });

    return { elenco, quante: giorni.reduce((t, i) => t + sp.giorni[i].quante_uscite, 0), cifra: giorni.reduce((t, i) => t + sp.giorni[i].uscite, 0) };
}

function azioneDelleFatture(sp: SaldoPrevisto): AzioneConsigliata | null {
    const con = conRate(sp);
    const p = primoSottoZero(con);
    if (p === null) return null;
    // Il giorno in cui il saldo torna sopra zero: deve essere un'entrata di rate, e il saldo deve restare sopra fino alla fine.
    const r = con.findIndex((v, i) => i > p && v >= 0);
    if (r < 0 || rateDelGiorno(sp, r) <= 0 || con.slice(r).some((v) => v < 0)) return null;
    // Le fatture che scadono nei giorni sotto zero; spostate dopo l'entrata, il saldo resta sopra zero ogni giorno.
    const giorni = sp.giorni.map((_, i) => i).filter((i) => i >= p && i < r && sp.giorni[i].uscite > 0);
    if (giorni.length === 0) return null;
    let spostate = 0;
    for (let i = p; i < r; i++) {
        if (giorni.includes(i)) spostate += sp.giorni[i].uscite;
        if (con[i] + spostate < 0) return null;
    }

    const fatture = fattureDeiGiorni(sp, giorni);
    const tutte = fatture.quante <= TUTTE_FINO_A && fatture.elenco.length === fatture.quante;
    const dette = tutte ? fatture.elenco : fatture.elenco.slice(0, MOSTRATE_OLTRE);
    const restano = fatture.quante - dette.length;
    const cifraRestano = fatture.cifra - dette.reduce((t, f) => t + f.importo, 0);
    const elenco = dette.map((f) => `${f.fornitore} ${euroSegno(f.importo)}`).join(', ') + (restano > 0 ? `, y otras ${restano} facturas, ${euroSegno(cifraRestano)}` : '');
    const del = giorni.length === 1 ? `del ${giorno(sp, giorni[0])}` : `del ${giorno(sp, giorni[0])} al ${giorno(sp, giorni.at(-1)!)}`;
    const ids = fatture.elenco.map((f) => f.id).filter((id) => id > 0);

    return {
        chiave: 'fatture',
        titolo: `Solicita pagar las facturas ${del} después del ${giorno(sp, r)}`,
        frase: [{ testo: `El ${giorno(sp, r)} ingresan ${euroSegno(rateDelGiorno(sp, r))} en cuotas: si los proveedores aceptan, la cuenta se mantiene sobre cero. Facturas: ${elenco}.` }],
        pulsante: fatture.quante === 1 && ids.length === 1 ? { testo: 'Abrir factura', tipo: 'fattura', fatture: ids } : { testo: 'Abrir facturas', tipo: 'fatture', fatture: ids },
    };
}

const somma = (voci: Array<{ cifra: number }>) => voci.reduce((t, v) => t + v.cifra, 0);
const oggiDi = (sp: SaldoPrevisto) => sp.giorni[0]?.giorno ?? '';
/** «4», «4 y 5», «4, 5 y 6». */
const elencoItaliano = (voci: string[]) => (voci.length <= 1 ? voci.join('') : `${voci.slice(0, -1).join(', ')} y ${voci.at(-1)}`);
/** Il giorno di una data «AAAA-MM-GG» nella frase: «hoy» o «el 20/11». */
const ilGiorno = (sp: SaldoPrevisto, i: number) => (i === 0 ? 'hoy' : `el ${giorno(sp, i)}`);

/** (H) Le ritenute da versare con l'F24, nei 30 giorni o già scadute. */
function azioneDelleRitenute(sp: SaldoPrevisto, dati: DatiDelleAzioni): AzioneConsigliata | null {
    const scadenze = (dati.ritenute?.scadenze ?? []).filter((s) => s.cifra > 0);
    if (scadenze.length === 0) return null;
    const oggi = oggiDi(sp);
    const scadute = scadenze.filter((s) => s.giorno < oggi);
    const avanti = scadenze.filter((s) => s.giorno >= oggi);
    let titolo: string;
    let poi: typeof scadenze;
    if (scadute.length > 0) {
        titolo = `Paga primero las retenciones, ${euroSegno(somma(scadute))}: ${scadute.length === 1 ? `el vencimiento fue el ${giornoBreve(scadute[0].giorno)}`
            : `los vencimientos eran desde el ${giornoBreve(scadute[0].giorno)}`}`;
        poi = avanti;
    } else {
        titolo = `Paga primero las retenciones, ${euroSegno(avanti[0].cifra)} antes del ${giornoBreve(avanti[0].giorno)}`;
        poi = avanti.slice(1);
    }
    const dopo = poi.length ? ` Luego ${elencoItaliano(poi.map((p) => `${euroSegno(p.cifra)} antes del ${giornoBreve(p.giorno)}`))}.` : '';
    const scadenzaDelTitolo = scadute.length === 1 ? scadute[0] : scadute.length === 0 ? avanti[0] : null;
    const delega = scadenzaDelTitolo?.delega ?? null;

    return {
        chiave: 'ritenute',
        titolo,
        frase: [{ testo: `Las retenciones de proveedores se pagan según los vencimientos legales y no están incluidas en el saldo proyectado.${dopo}` }],
        pulsante: { testo: 'Preparar F24', tipo: 'f24', ...(delega ? { delega } : {}) },
    };
}

/** (D) I bonifici segnalati dai condòmini, da verificare. */
function azioneDeiBonifici(dati: DatiDelleAzioni): AzioneConsigliata | null {
    const { quanti, cifra, rimandati = 0, rimandatiAl = null, rimandatiGiorni = 0 } = dati.bonifici ?? { quanti: 0, cifra: 0 };
    if (quanti <= 0) return null;
    const uno = quanti === 1;
    const rimandatiDaDire = rimandati > 0 && rimandatiAl ? rimandati : 0;
    const quando = rimandatiAl ? giornoBreve(rimandatiAl) : '';
    const unGiorno = rimandatiGiorni <= 1;
    const diCui = rimandatiDaDire === 0 ? ''
        : uno ? `, pospuesta al ${quando}`
            : `, de las cuales ${rimandatiDaDire} ${rimandatiDaDire === 1 ? 'pospuesta' : 'pospuestas'}${unGiorno ? ` al ${quando}` : `, la primera al ${quando}`}`;
    const tornano = rimandatiDaDire === 0 ? ''
        : rimandatiDaDire === 1 ? ` Pospuesta con «Recuérdamelo»: vuelve a la bandeja el ${quando}.`
            : ` Pospuestas con «Recuérdamelo»: vuelven a la bandeja ${unGiorno ? 'el' : 'desde el'} ${quando}.`;

    return {
        chiave: 'bonifici',
        titolo: uno ? `1 transferencia reportada, ${euroSegno(cifra)}${diCui}: verifícala antes de enviar avisos`
            : `${quanti} transferencias reportadas, ${euroSegno(cifra)}${diCui}: verifícalas antes de enviar avisos`,
        frase: [{ testo: (uno
            ? 'Un propietario la reportó desde el portal. Si ya llegó a la cuenta, registra el cobro: la cuota quedará pagada y no deberá cobrarse.'
            : 'Los propietarios las reportaron desde el portal. Si ya llegaron a la cuenta, registra el cobro: las cuotas quedarán pagadas y no deberán cobrarse.') + tornano }],
        pulsante: { testo: uno ? 'Verificar transferencia' : 'Verificar transferencias', tipo: 'inbox' },
    };
}

/** (C) Le rate non ancora emesse di un piano, che scadono nei 30 giorni o sono già scadute. */
function azioneDellEmissione(sp: SaldoPrevisto, piano: PianoDaEmettere): AzioneConsigliata | null {
    if (piano.rate.length === 0 || piano.cifra <= 0) return null;
    const oggi = oggiDi(sp);
    const quando = (r: RataDaEmettere) => (r.scadenza.slice(0, 10) < oggi ? `vencía el ${giornoBreve(r.scadenza)}` : `vence el ${giornoBreve(r.scadenza)}`);
    const ultima = piano.rate.at(-1)!;
    const passata = (piano.scadenze?.at(-1)?.giorno ?? ultima.scadenza).slice(0, 10) < oggi;
    const una = piano.quante === 1;
    const prima = piano.rate[0];
    const restano = piano.quante - piano.rate.length;
    const titolo = una
        ? `Emite la cuota ${ultima.numero} del plan «${piano.piano}»: aportaría ${euroSegno(piano.cifra)}${passata ? `, y vencía el ${giornoBreve(ultima.scadenza)}`
            : ` antes del ${giornoBreve(ultima.scadenza)}`}`
        : `Emite ${piano.quante} cuotas del plan «${piano.piano}»: aportarían ${euroSegno(piano.cifra)}, `
            + `${passata ? 'vencían' : 'vencen'} ${restano > 0 ? `desde el ${giornoBreve(prima.scadenza)} en adelante` : `del ${giornoBreve(prima.scadenza)} al ${giornoBreve(ultima.scadenza)}`}`;
    const dettagli = una ? undefined : [
        ...piano.rate.map((r) => `Cuota ${r.numero}, ${euroSegno(r.cifra)}, ${quando(r)}`),
        ...(restano > 0 ? [`Y otras ${restano} cuotas, ${euroSegno(piano.cifra - somma(piano.rate))}`] : []),
    ];

    return {
        chiave: 'emissione',
        titolo,
        frase: [{ testo: `${una ? 'No está en el saldo proyectado' : 'No están en el saldo proyectado'}, que solo cuenta las cuotas emitidas.` }],
        dettagli,
        pulsante: { testo: una ? 'Emitir cuota' : 'Emitir cuotas', tipo: 'emissione', pianoId: piano.pianoId, esercizioId: piano.esercizioId },
    };
}

/** Ciò che un conto può dare a un altro: la sua parte libera, e mai più di quanto dice la banca. */
const puoDare = (c: DatiDelleAzioni['conti'][number]) => Math.min(c.saldo, c.libero ?? c.saldo);

/**
 * (G) Un conto sotto zero oggi mentre un altro ha denaro: il giroconto che lo riporta a zero, o tutto ciò che l'altro può dare.
 */
function azioneDelGiroconto(dati: DatiDelleAzioni): AzioneConsigliata | null {
    const conti = dati.conti ?? [];
    const sotto = [...conti].filter((c) => c.saldo < 0).sort((a, b) => a.saldo - b.saldo || a.cassaId - b.cassaId)[0];
    if (!sotto) return null;
    const da = [...conti].filter((c) => puoDare(c) > 0 && c.attiva !== false && c.cassaId !== sotto.cassaId)
        .sort((a, b) => puoDare(b) - puoDare(a) || a.cassaId - b.cassaId)[0];
    if (!da) return null;
    const ha = puoDare(da);
    const manca = -sotto.saldo;
    const cifra = Math.min(manca, ha);
    const inizio = `Hoy ${sotto.nome} está bajo cero por ${euroSegno(manca)} y ${da.nome} tiene ${euroSegno(ha)}${ha < da.saldo ? ' fuera de fondos' : ''}: `;

    return {
        chiave: 'giroconto',
        titolo: `Transfiere ${euroSegno(cifra)} de ${da.nome} a ${sotto.nome}`,
        frase: [{ testo: cifra === manca ? `${inizio}con la transferencia interna ${sotto.nome} vuelve a cero.`
            : `${inizio}es todo lo que puede aportar, y ${sotto.nome} queda bajo cero por ${euroSegno(manca - cifra)}.` }],
        pulsante: { testo: 'Hacer transferencia interna', tipo: 'giroconto', origine: da.cassaId, destinazione: sotto.cassaId, importo: cifra },
    };
}

/** I tipi di fondo il cui sblocco si propone: vincolato ai lavori, o senza tipo. Mai il TFR; il fondo morosità no, finché non ha le sue regole. */
export const FONDI_DA_SBLOCCARE: ReadonlyArray<string | null> = ['vincolato_lavori', null];

/** «El fondo «Reserva»», o «Fondo fachada» quando il nome lo dice già. */
const nomeDelFondo = (nome: string, inizio: boolean) => (/^fondo\b/i.test(nome.trim()) ? `«${nome}»` : `${inizio ? 'El' : 'el'} fondo «${nome}»`);

/** (F) Un fondo vincolato che coprirebbe il punto più basso di «Senza le rate»: l'assemblea può deliberarne lo sblocco. */
function azioneDelFondo(sp: SaldoPrevisto, dati: DatiDelleAzioni): AzioneConsigliata | null {
    const senza = saldiDelloScenario(sp, 'senza');
    const minimo = Math.min(0, ...senza);
    if (minimo >= 0) return null;
    const buco = -minimo;
    const candidati = (dati.fondi ?? []).filter((f) => FONDI_DA_SBLOCCARE.includes(f.sottotipo ?? null) && f.saldo >= buco)
        .sort((a, b) => a.saldo - b.saldo || a.cassaId - b.cassaId);
    if (candidati.length === 0) return null;
    const [f, ...altri] = candidati;
    const tipo = f.sottotipo === 'vincolato_lavori' ? `restringido para obras${f.vincolo ? ` (${f.vincolo})` : ''}` : 'sin tipo definido, y cuenta como restringido';
    const anche = altri.length ? ` También bastar${altri.length > 1 ? 'ían' : 'ía'} ${elencoItaliano(altri.slice(0, TUTTE_FINO_A).map((a) => `${nomeDelFondo(a.nome, false)}, ${euroSegno(a.saldo)}`))}.` : '';

    return {
        chiave: 'fondo',
        titolo: `${nomeDelFondo(f.nome, true)} tiene ${euroSegno(f.saldo)}: la asamblea puede aprobar su liberación`,
        frase: [{ testo: `Sin cuotas la cuenta cae bajo cero por ${euroSegno(buco)} en su punto más bajo, ${ilGiorno(sp, senza.indexOf(minimo))}: el fondo bastaría para cubrirlo. `
            + `Es ${tipo}: su dinero solo puede usarse si la asamblea aprueba su liberación, y el acuerdo se registra en la página del fondo.${anche}` }],
        pulsante: { testo: 'Registrar liberación', tipo: 'fondo', cassaId: f.cassaId },
        ...(f.sottotipo === null ? { nota: 'El fondo no tiene tipo: en su página elige el tipo antes de registrar la liberación.' } : {}),
    };
}

/** L'indice del giorno in cui entra una rata da emettere: oggi le già scadute; null oltre la finestra. */
function indiceDelGiorno(sp: SaldoPrevisto, scadenza: string): number | null {
    const g = scadenza.slice(0, 10);
    if (g < oggiDi(sp)) return 0;
    const i = sp.giorni.findIndex((x) => x.giorno >= g);

    return i >= 0 ? i : null;
}

/**
 * Le rate non ancora emesse (C), giorno per giorno, come entrerebbero emesse e pagate: ognuna al suo giorno (le scadenze di tutte, che manda il server; senza,
 * le 8 nominate al loro giorno e le altre al giorno dell'ottava).
 */
function rateDaEmettereNeiGiorni(sp: SaldoPrevisto, dati: DatiDelleAzioni): number[] {
    const inPiu = sp.giorni.map(() => 0);
    for (const p of dati.rateDaEmettere ?? []) {
        const scadenze = p.scadenze ?? [...p.rate.map((r) => ({ giorno: r.scadenza, cifra: r.cifra })),
            ...(p.rate.length && p.cifra > somma(p.rate) ? [{ giorno: p.rate.at(-1)!.scadenza, cifra: p.cifra - somma(p.rate) }] : [])];
        for (const s of scadenze) {
            const i = indiceDelGiorno(sp, s.giorno);
            if (i !== null && s.cifra > 0) inPiu[i] += s.cifra;
        }
    }

    return inPiu;
}

/**
 * (E) Anche se pagano tutti il conto va sotto zero: serve un versamento straordinario. «Tutti» paga anche le rate approvate e non ancora emesse, al loro
 * giorno: se coprono il buco, basta emetterle (C).
 */
function azioneDelloStraordinario(sp: SaldoPrevisto, dati: DatiDelleAzioni): AzioneConsigliata | null {
    const daEmettere = rateDaEmettereNeiGiorni(sp, dati);
    const conLeDaEmettere = daEmettere.some((c) => c > 0);
    let entrate = 0;
    const tutti = saldiDelloScenario(sp, 'tutti').map((v, i) => v + (entrate += daEmettere[i]));
    const minimo = Math.min(...tutti);
    if (!(minimo < 0)) return null;
    const p = primoSottoZero(tutti) ?? 0;
    const { quanti, cifra } = dati.deficit ?? { quanti: 0, cifra: 0 };
    const deficit = quanti > 0 ? ` ${quanti === 1 ? 'También hay una deuda heredada' : `También hay ${quanti} deudas heredadas`} por cubrir, ${euroSegno(cifra)}: `
        + `${quanti === 1 ? 'ninguna cuota la cubre' : 'ninguna cuota las cubre'}.` : '';

    return {
        chiave: 'straordinario',
        titolo: `Faltan ${euroSegno(-minimo)} incluso con todas las cuotas${conLeDaEmettere ? ', incluidas las pendientes de emitir' : ''}: se necesita un aporte extraordinario`,
        frase: [{ testo: `Incluso si pagan todos, cuotas ya vencidas${conLeDaEmettere ? ' y cuotas por emitir' : ''} incluidas, la cuenta cae bajo cero ${ilGiorno(sp, p)}; `
            + `el punto más bajo es ${ilGiorno(sp, tutti.indexOf(minimo))}, `
            + `${euroSegno(minimo)}. Un plan de cuotas extraordinario solicita a los propietarios el importe faltante y lo aprueba la asamblea.${deficit}` }],
        pulsante: { testo: 'Preparar plan extraordinario', tipo: 'piano_straordinario', esercizioId: dati.esercizioId },
        ...(dati.esercizioId ? {} : { nota: 'El condominio no tiene un ejercicio abierto: ábrelo desde Ejercicios y luego prepara el plan extraordinario.' }),
    };
}

/**
 * Le azioni consigliate, nell'ordine: le ritenute (H), i bonifici segnalati (D), le rate da emettere (C, una per piano), il recupero (A), le fatture (B), il
 * giroconto (G), il fondo (F), il piano straordinario (E). Ognuna c'è solo quando la sua regola è vera. Senza i dati del server (una tesoreria di prima), solo
 * il recupero e le fatture.
 */
export function azioniConsigliate(sp: SaldoPrevisto, recupero: Recupero, dati: DatiDelleAzioni | null = null): AzioneConsigliata[] {
    const basta = quantoBasta(sp);
    const azioni: Array<AzioneConsigliata | null> = [];
    if (dati) {
        azioni.push(azioneDelleRitenute(sp, dati), azioneDeiBonifici(dati), ...(dati.rateDaEmettere ?? []).map((p) => azioneDellEmissione(sp, p)));
    }
    if (basta > 0 && recupero.cifra > 0) azioni.push(azioneDelRecupero(sp, recupero, basta));
    azioni.push(azioneDelleFatture(sp));
    if (dati) {
        azioni.push(azioneDelGiroconto(dati), azioneDelFondo(sp, dati), azioneDelloStraordinario(sp, dati));
    }

    return azioni.filter((a): a is AzioneConsigliata => a !== null);
}

/** I fatti scritti sul grafico: il recupero (sopra), le fatture del primo giorno sotto zero con il resto di quel giorno (sotto), le rate che entrano dopo (sopra). */
export function fattiDelGrafico(sp: SaldoPrevisto, recuperato: number): Array<{ indice: number; testo: string; sopra: boolean }> {
    const p = primoSottoZero(conRate(sp));
    const fatti: Array<{ indice: number; testo: string; sopra: boolean }> = [];
    if (recuperato > 0) {
        const dal = indiceDelRecupero(sp);
        fatti.push({ indice: dal, testo: `${giorno(sp, dal)} · recuperación ${piu(recuperato)}`, sopra: true });
    }
    const maggiore = (valore: (i: number) => number, da = 0) => sp.giorni.reduce((m, _, i) => (i >= da && valore(i) > 0 && (m < 0 || valore(i) > valore(m)) ? i : m), -1);
    const f = p !== null && sp.giorni[p].uscite > 0 ? p : maggiore((i) => sp.giorni[i].uscite);
    let insieme = false;
    if (f >= 0) {
        const g = sp.giorni[f];
        const rate = rateDelGiorno(sp, f);
        const registrati = g.registrati ?? 0;
        insieme = rate > 0 || registrati !== 0;
        const pezzi = [`facturas ${euroSegno(-g.uscite)}`];
        if (rate > 0) pezzi.push(`${g.quante_rate_in_scadenza === 1 ? 'cuota' : 'cuotas'} ${piu(rate)}`);
        if (registrati !== 0) pezzi.push(`movimientos registrados ${piu(registrati)}`);
        fatti.push({ indice: f, testo: `${giorno(sp, f)} · ${pezzi.join(', ')}${insieme ? `: ${piu(rate + registrati - g.uscite)}` : ''}`, sopra: false });
    }
    const r = p !== null ? sp.giorni.findIndex((_, i) => i > p && rateDelGiorno(sp, i) > 0) : maggiore((i) => rateDelGiorno(sp, i));
    if (r >= 0 && !(insieme && r === f)) fatti.push({ indice: r, testo: `${giorno(sp, r)} · cuotas ${piu(rateDelGiorno(sp, r))}`, sopra: true });

    return fatti;
}

/** I colori del grafico con tre linee, letti dal tema quando si disegna. */
export interface ColoriDelGraficoGrande {
    linea: string;
    zona: string;
    zonaSopra: string;
    verde: string;
    grigio: string;
    testo: string;
    griglia: string;
    zero: string;
    sfondo: string;
    bordo: string;
    scritta: string;
}

/**
 * I dati per Chart.js del grafico del cassetto, con tre linee a gradini (l'eccezione alla serie sola): la simulazione piena in indaco, con il
 * rosso solo sotto zero; «Se pagano tutti» tratteggiata verde e «Senza le rate» tratteggiata grigia, i due limiti.
 */
export function datiDelGraficoGrande(sp: SaldoPrevisto, recuperato: number, colori: ColoriDelGraficoGrande) {
    const linea = (label: string, valori: number[], altro: Record<string, unknown>) => ({ label, data: valori.map(inEuro), stepped: true as const, pointRadius: 0, tension: 0, ...altro });

    return {
        labels: sp.giorni.map((g) => giornoBreve(g.giorno)),
        datasets: [
            linea('Simulación', simulazione(sp, recuperato), { borderColor: colori.linea, borderWidth: 2.5, pointHoverRadius: 4,
                fill: { target: { value: 0 }, below: colori.zona, above: colori.zonaSopra } }),
            linea(SCENARI[2].etichetta, saldiDelloScenario(sp, 'tutti'), { borderColor: colori.verde, borderWidth: 1.5, borderDash: [5, 4], pointHoverRadius: 3, fill: false }),
            linea(SCENARI[0].etichetta, saldiDelloScenario(sp, 'senza'), { borderColor: colori.grigio, borderWidth: 1.5, borderDash: [5, 4], pointHoverRadius: 3, fill: false }),
        ],
    };
}

/** Le opzioni del grafico del cassetto: la legenda è nella pagina, le date in basso, lo zero marcato, il riquadro con le tre linee. */
export function opzioniDelGraficoGrande(sp: SaldoPrevisto, colori: ColoriDelGraficoGrande) {
    const font = { size: 12 };
    const eZero = (ctx: { tick: { value: number } }) => ctx.tick.value === 0;
    const asse = (euro: number) => `${euro < 0 ? '−' : ''}${getCurrencySymbol()} ${new Intl.NumberFormat('es-PE', { maximumFractionDigits: 0, useGrouping: 'always' } as Intl.NumberFormatOptions).format(Math.abs(Math.round(euro)))}`;

    return {
        responsive: true,
        maintainAspectRatio: false,
        animation: false as const,
        layout: { padding: { top: 12, bottom: 4 } },
        interaction: { mode: 'index' as const, intersect: false },
        plugins: {
            legend: { display: false },
            tooltip: {
                titleFont: font,
                bodyFont: font,
                callbacks: {
                    title: (voci: Array<{ dataIndex: number }>) => (voci.length ? giornoIntero(sp.giorni[voci[0].dataIndex].giorno) : ''),
                    label: (voce: { dataset: { label?: string }; parsed: { y: number } }) => `${voce.dataset.label}: ${euroSegno(Math.round(voce.parsed.y * 100))}`,
                },
            },
        },
        scales: {
            x: { position: 'bottom' as const, grid: { display: false }, border: { color: colori.griglia },
                ticks: { color: colori.testo, font, maxRotation: 0, autoSkip: true, maxTicksLimit: 7 } },
            y: {
                beginAtZero: true,
                grace: '5%',
                border: { display: false },
                grid: {
                    color: (ctx: { tick: { value: number } }) => (eZero(ctx) ? colori.zero : colori.griglia),
                    lineWidth: (ctx: { tick: { value: number } }) => (eZero(ctx) ? 2 : 1),
                },
                ticks: { color: colori.testo, font, maxTicksLimit: 6, callback: (valore: number | string) => asse(Number(valore)) },
            },
        },
    };
}

/** I fatti scritti sul grafico, come un pezzo di Chart.js: un cartellino arrotondato sopra o sotto il punto della simulazione, dentro il grafico. */
export function pluginDeiFatti(fatti: () => Array<{ indice: number; testo: string; sopra: boolean }>, colori: () => ColoriDelGraficoGrande) {
    return {
        id: 'fattiDelGrafico',
        afterDatasetsDraw(chart: { ctx: CanvasRenderingContext2D; chartArea: { left: number; right: number; top: number; bottom: number };
            getDatasetMeta: (i: number) => { data: Array<{ x: number; y: number }> } }) {
            const ctx = chart.ctx;
            const punti = chart.getDatasetMeta(0).data;
            const c = colori();
            ctx.save();
            ctx.font = '600 12px system-ui, sans-serif';
            for (const f of fatti()) {
                const punto = punti[f.indice];
                if (!punto) continue;
                // Sul telefono l'etichetta di un giorno con più movimenti può essere più larga del grafico: il totale va sulla riga sotto (Coda 654).
                const intera = ctx.measureText(f.testo).width + 14;
                const taglio = f.testo.lastIndexOf(': ');
                const righe = intera > chart.chartArea.right - chart.chartArea.left && taglio > 0
                    ? [f.testo.slice(0, taglio), `total ${f.testo.slice(taglio + 2)}`] : [f.testo];
                const larghezza = Math.max(...righe.map((r) => ctx.measureText(r).width)) + 14;
                const altezza = 22 + (righe.length - 1) * 15;
                const x = Math.min(Math.max(punto.x - larghezza / 2, chart.chartArea.left), chart.chartArea.right - larghezza);
                const y = Math.min(Math.max(f.sopra ? punto.y - altezza - 10 : punto.y + 10, chart.chartArea.top), chart.chartArea.bottom - altezza);
                ctx.fillStyle = c.sfondo;
                ctx.strokeStyle = c.bordo;
                ctx.lineWidth = 1;
                ctx.beginPath();
                if (typeof ctx.roundRect === 'function') ctx.roundRect(x, y, larghezza, altezza, 6);
                else ctx.rect(x, y, larghezza, altezza);
                ctx.fill();
                ctx.stroke();
                ctx.fillStyle = c.scritta;
                ctx.textBaseline = 'middle';
                righe.forEach((r, n) => ctx.fillText(r, x + 7, y + 11 + n * 15));
            }
            ctx.restore();
        },
    };
}

/** La descrizione del grafico del cassetto per chi non lo vede (`aria-label`). */
export function descrizioneDelGraficoGrande(sp: SaldoPrevisto, recuperato: number): string {
    const sim = cifreDellaSimulazione(simulazione(sp, recuperato));

    return `El saldo en los próximos 30 días en tres líneas. Simulación, con ${euroSegno(recuperato)} recuperados de cuotas vencidas: punto más bajo ${euroSegno(sim.minimo)}, `
        + `en 30 días ${euroSegno(sim.fine)}. Si pagan todos: en 30 días ${euroSegno(saldiDelloScenario(sp, 'tutti').at(-1) ?? 0)}. `
        + `Sin cuotas: en 30 días ${euroSegno(saldiDelloScenario(sp, 'senza').at(-1) ?? 0)}.`;
}
