// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
/**
 * Le parole del riquadro «Sei mesi per agire» e del suo compito nell'Inbox. Le date, le cifre, i passi e le frasi della regola arrivano dal server già
 * decise (`SeiMesiPerAgire`, `PassoProposto`): qui si formattano e basta. Mai «in ritardo» per l'amministratore, né che qualcuno «deve»: il programma dice a
 * che punto è e propone.
 */
import { euroTesto, giorno } from '@/lib/gestionale/debiti/rateScadute';

export type Passo = 'sollecito' | 'diffida' | 'spedizione' | 'fascicolo' | 'accordo' | 'compensa' | 'agito';
export type Colore = 'passata' | 'vicina' | 'lontana' | 'fermato' | 'approvato';
export type Situazione = 'senza_lettera' | 'promemoria' | 'sollecito' | 'diffida' | 'accordo';

export interface PassoDellaPersona {
    caso: string;
    passo: Passo | null;
    frase: string;
    note: string[];
    possibili: Passo[];
    rata_compensa: number | null;
    termine: string | null;
}
export interface PersonaLeggera { anagrafica_id: number; nome: string; cifra: number; situazione: Situazione | string }
export interface PersonaDellaRiga extends PersonaLeggera {
    unita: string[];
    credito: number;
    passo: PassoDellaPersona;
    torna: string | null;
    lettere_da_spedire: number[];
}
export interface Cartellini { senza_lettera: number; promemoria?: number; sollecito: number; diffida_spedita: number; diffida_da_spedire: number; accordo: number; dispensata: number }
export interface Risposta { stato: string | null; frase: string | null; nota?: string | null; ricordami_il?: string | null; registro: Array<Record<string, unknown>> }
export interface RigaSeiMesi {
    chiave: string;
    esercizio: { id: number; nome: string };
    data: string;
    giorni: number;
    colore: Colore;
    aperta: boolean;
    piu_avanti: boolean;
    quante: number;
    cifra: number;
    cartellini: Cartellini;
    persone: PersonaDellaRiga[];
    oltre: { mancano: number; cifra: number } | null;
    tutte: PersonaLeggera[];
    chiuse: Array<{ anagrafica_id: number; nome: string; cifra: number; motivo: 'agito' | 'dispensa' | string; frase: string }>;
    in_blocco: Array<{ passo: Passo; persone: number[]; lettere: number[] }>;
    risposta: Risposta | null;
    compito: boolean;
    compito_tornato: string | null;
}
export interface RendicontoInAssemblea {
    esercizio: { id: number; nome: string };
    data: string;
    giorni: number;
    colore: Colore;
    stato: 'bozza' | 'presentata' | 'approvata' | string;
    frase: string;
    passo: 'apri' | 'approvazione' | null;
    url: string;
    agenda: { giorno: string } | null;
    risposta: Risposta | null;
    compito: boolean;
    ultimo: boolean;
}
export interface Compito {
    chiave: string;
    argomento: 'sei_mesi' | 'rendiconto';
    esercizio: { id: number; nome: string };
    data: string;
    giorni: number;
    colore: Colore;
    quante?: number;
    cifra?: number;
    cartellini?: Cartellini;
    frase?: string;
    url?: string;
    agenda?: { giorno: string } | null;
    tornato: string | null;
    ancora: string;
    tutte?: PersonaLeggera[];
}
/** Una persona con rate senza la data dei sei mesi: perché la data manca e la prossima azione che quel perché chiede. */
export interface MotivoSenzaData {
    caso: string;
    perche: string;
    spiegazione: string;
    azione: { tipo: 'origine' | 'esercizio' | 'piano' | 'estratto'; etichetta: string; piano?: { id: number; esercizio_id: number | null } };
}
export interface PersonaSenzaData { anagrafica_id: number; nome: string; unita: string[]; cifra: number; motivi: MotivoSenzaData[] }

export interface SeiMesi {
    oggi: string;
    passo_proposto: boolean;
    troppe: { quote: number; frase: string } | null;
    righe: RigaSeiMesi[];
    senza_data: { rate: number; persone: number; cifra: number; perche: string[]; per_persona?: Record<number, number>; righe?: PersonaSenzaData[] } | null;
    rendiconti: RendicontoInAssemblea[];
    compiti: Compito[];
}

/** Una risposta da dare: il riquadro e il compito la chiedono, la finestra delle risposte la manda. */
export interface RichiestaDiRisposta {
    tipo: 'agito' | 'fatto' | 'non_serve' | 'ricordamelo' | 'riapri' | 'in_agenda';
    argomento: 'sei_mesi' | 'rendiconto';
    esercizio: { id: number; nome: string };
    /** La data dei sei mesi, o quella dei 180 giorni. */
    data: string;
    persona?: PersonaLeggera | null;
    persone?: PersonaLeggera[];
}

/** Il nome di ogni passo, come sul pulsante (lo stesso di `PassoProposto::NOMI`). */
export const NOMI_DEI_PASSI: Record<Passo, string> = {
    sollecito: 'Enviar recordatorio',
    diffida: 'Enviar requerimiento',
    spedizione: 'Registrar envío',
    fascicolo: 'Preparar expediente legal',
    accordo: 'Ver acuerdo',
    compensa: 'Compensar',
    agito: 'Registrar acción realizada',
};

/** I passi che aprono qualcosa: una finestra (le lettere, il fascicolo per il legale, l'accordo, le risposte) o una pagina. */
export const PASSI_CON_UNA_PORTA: Passo[] = ['sollecito', 'diffida', 'spedizione', 'fascicolo', 'accordo', 'compensa', 'agito'];

export const TITOLO = 'Seis meses para actuar';
export const FRASE_PIEDE = 'Las fechas se calculan en cada apertura. El programa sugiere la próxima acción para cada persona: la decisión es tuya.';
export const FRASE_PIEDE_SCELGO_IO = 'Las fechas se calculan en cada apertura. Las acciones posibles están en el menú de cada persona: la decisión es tuya.';
export const FRASE_SUGGERIMENTO = 'El programa calcula la fecha en cada apertura y sugiere la próxima acción para cada persona: la decisión es tuya.';
/** La «i» della colonna «No pagado» della tabella delle persone. */
export const FRASE_NON_VERSATO = 'Las cuotas de este ejercicio aún no pagadas.';
/** La riga delle rate senza la data dei sei mesi, chiusa: sotto ci sono le persone. */
export const FRASE_SENZA_DATA = 'El programa no sabe desde qué ejercicio contar los seis meses: aquí abajo quiénes son y qué hacer.';
/** Le colonne della tabella delle persone della riga di un esercizio, e di quella delle rate senza la data. */
export const COLONNE_PERSONE = ['Persona', 'No pagado', 'Situación actual', 'Próxima acción', 'Registrar acción'] as const;
export const COLONNE_SENZA_DATA = ['Persona', 'No pagado', 'Por qué falta la fecha', 'Próxima acción'] as const;
export const FRASE_LETTERE = 'Las cartas reclaman todo el saldo vencido de la persona, no solo la parte de este ejercicio.';
export const FRASE_VUOTO = 'Ninguna cuota vencida por gestionar para los seis meses.';
export const FRASE_RENDICONTO = 'La normativa exige convocar la asamblea que aprueba la rendición dentro de los 180 días posteriores al cierre del ejercicio. '
    + 'El programa cuenta desde el día siguiente al cierre: es la fecha límite más temprana. El programa sabe cuándo la rendición está cerrada y aprobada, '
    + 'no cuándo se convocó la asamblea.';

/** «2025» da «Esercizio 2025». */
export const annoDi = (nome: string): string => nome.replace(/^(esercizio\s+|ejercicio\s+)?(anno\s+|año\s+)?/i, '');

const persone = (n: number) => (n === 1 ? '1 persona' : `${n} personas`);

/** «en 41 días», «mañana», «hoy», «venció ayer», «venció hace 12 días». */
export function testoGiorni(g: number): string {
    if (g > 1) return `en ${g} días`;
    if (g === 1) return 'mañana';
    if (g === 0) return 'hoy';
    if (g === -1) return 'venció ayer';

    return `venció hace ${-g} días`;
}

/** Il cartellino maiuscolo del compito, come quelli dei compiti di oggi. */
export function cartellinoDelCompito(g: number): string {
    if (g > 1) return `EN ${g} DÍAS`;
    if (g === 1) return 'MAÑANA';
    if (g === 0) return 'HOY';
    if (g === -1) return 'FECHA VENCIDA AYER';

    return `FECHA VENCIDA HACE ${-g} DÍAS`;
}

/** «4 personas · S/ 3,240.00 de este ejercicio». */
export const testoPersoneCifra = (quante: number, cifra: number): string => `${persone(quante)} · ${euroTesto(cifra)} de este ejercicio`;

/** I cartellini della riga, solo quelli che contano qualcosa. */
export function testiCartellini(c: Cartellini): string[] {
    return [
        c.senza_lettera ? `${c.senza_lettera} sin carta` : null,
        c.promemoria ? `${c.promemoria} con recordatorio` : null,
        c.sollecito ? `${c.sollecito} con aviso de cobro` : null,
        c.diffida_spedita ? `${c.diffida_spedita} con requerimiento enviado` : null,
        c.diffida_da_spedire ? `${c.diffida_da_spedire} con requerimiento por enviar` : null,
        c.accordo ? `${c.accordo} con acuerdo` : null,
        c.dispensata ? `${c.dispensata} ${c.dispensata === 1 ? 'dispensada' : 'dispensadas'}` : null,
    ].filter((x): x is string => x !== null);
}

/** Il pulsante in blocco del fondo della riga. */
export function testoInBlocco(passo: Passo, n: number): string {
    if (passo === 'spedizione') return `Registrar envío de ${n === 1 ? '1 carta' : `${n} cartas`}`;
    if (passo === 'sollecito') return `Enviar recordatorio a ${persone(n)}`;

    return `Enviar requerimiento a ${persone(n)}`;
}

/** La riga di fondo oltre 8 persone. */
export const testoOltre = (o: { mancano: number; cifra: number }): string => `Aquí las 5 con el importe más alto; faltan ${persone(o.mancano)}, ${euroTesto(o.cifra)}`;

/** Le rate senza la data dei sei mesi. */
export function testoSenzaData(s: { rate: number; persone: number; cifra: number }): string {
    return `${s.rate === 1 ? '1 cuota' : `${s.rate} cuotas`} de ${persone(s.persone)}, ${euroTesto(s.cifra)}, ${s.rate === 1 ? 'no tiene' : 'no tienen'} la fecha de los seis meses.`;
}

/** «Registraste que actuaste para 2 personas; 1 está dispensada». */
export function testoChiuse(chiuse: Array<{ motivo: string }>): string {
    const agito = chiuse.filter((c) => c.motivo === 'agito').length;
    const dispensate = chiuse.filter((c) => c.motivo === 'dispensa').length;
    const parti = [
        agito ? `Registraste acción realizada para ${persone(agito)}` : null,
        dispensate ? (dispensate === 1 ? '1 está dispensada' : `${dispensate} están dispensadas`) : null,
    ].filter(Boolean) as string[];

    return agito ? parti.join('; ') : `${dispensate === 1 ? '1 persona está dispensada' : `${dispensate} personas están dispensadas`}`;
}

/** La riga con tutte le persone chiuse: non «0 persone», ma chi è chiuso. */
export function testoRigaSenzaAperte(chiuse: Array<{ motivo: string }>): string {
    const chi = testoChiuse(chiuse);

    return `Ninguna persona por gestionar: ${chi.charAt(0).toLowerCase()}${chi.slice(1)}`;
}

/**
 * Le classi del colore di una data: il testo della data e dei giorni, lo sfondo appena tinto. Niente bordo sinistro colorato: la riga ha il bordo sottile
 * di tutte le card, e il colore lo dicono la data, la scritta e lo sfondo.
 */
export function classiDelColore(c: Colore): { testo: string; sfondo: string } {
    switch (c) {
        case 'passata':
            return { testo: 'text-red-600 dark:text-red-400', sfondo: 'bg-red-50/40 dark:bg-red-900/10' };
        case 'vicina':
            return { testo: 'text-amber-700 dark:text-amber-400', sfondo: 'bg-amber-50/40 dark:bg-amber-900/10' };
        case 'approvato':
            return { testo: 'text-emerald-700 dark:text-emerald-400', sfondo: 'bg-emerald-50/40 dark:bg-emerald-900/10' };
        default:
            return { testo: 'text-slate-500 dark:text-slate-400', sfondo: 'bg-slate-50/50 dark:bg-slate-800/30' };
    }
}

/** Il titolo del compito. */
export function titoloDelCompito(c: Pick<Compito, 'argomento' | 'esercizio' | 'data'>): string {
    return c.argomento === 'rendiconto'
        ? `Rendición ${annoDi(c.esercizio.nome)}: convocar asamblea antes del ${giorno(c.data)}`
        : `${TITOLO}: ejercicio ${annoDi(c.esercizio.nome)}`;
}

/** La descrizione del compito: la data, le persone, la cifra, i primi cartellini. */
export function descrizioneDelCompito(c: Compito): string {
    if (c.argomento === 'rendiconto') {
        return 'La rendición aún es un borrador: las cifras cambian con cada registro.';
    }
    const cartellini = c.cartellini ? testiCartellini({ ...c.cartellini, dispensata: 0 }).slice(0, 2) : [];

    return `Antes del ${giorno(c.data)}: ${persone(c.quante ?? 0)}, ${euroTesto(c.cifra ?? 0)} en cuotas de este ejercicio sin pagar.`
        + (cartellini.length ? ` ${cartellini.join(', ')}.` : '');
}

/** Le situazioni del filtro della finestra «Fatto». */
export const SITUAZIONI: Array<{ valore: Situazione | null; etichetta: string }> = [
    { valore: null, etichetta: 'Todas las situaciones' },
    { valore: 'senza_lettera', etichetta: 'Sin carta' },
    { valore: 'promemoria', etichetta: 'Con recordatorio' },
    { valore: 'sollecito', etichetta: 'Con aviso de cobro' },
    { valore: 'diffida', etichetta: 'Con requerimiento' },
    { valore: 'accordo', etichetta: 'Con acuerdo' },
];

/** La situazione di una persona, per la riga della finestra «Fatto». */
export const testoSituazione = (s: string): string => ({
    senza_lettera: 'sin carta', promemoria: 'con recordatorio', sollecito: 'con aviso de cobro', diffida: 'con requerimiento', accordo: 'con acuerdo',
} as Record<string, string>)[s] ?? s;

/** Le persone che la ricerca e il filtro mostrano. */
export function personeDellaFinestra<T extends PersonaLeggera>(tutte: readonly T[], cerca: string, situazione: string | null): T[] {
    const testo = cerca.trim().toLowerCase();

    return tutte.filter((p) => (!testo || p.nome.toLowerCase().includes(testo)) && (!situazione || p.situazione === situazione));
}

/** «3 seleccionadas de 4». */
export const testoSpuntate = (spuntate: number, tutte: number): string => `${spuntate} ${spuntate === 1 ? 'seleccionada' : 'seleccionadas'} de ${tutte}`;

/** «1 seleccionada oculta por el filtro». */
export const testoNascoste = (n: number): string => (n === 1 ? '1 seleccionada no se ve por el filtro' : `${n} seleccionadas no se ven por el filtro`);

/** «Registrar para 3 personas». */
export const testoRegistraPer = (n: number): string => `Registrar para ${persone(n)}`;

/** «El 15/07/2026 es posterior a la fecha de los seis meses, el 30/06/2026.». */
export const testoDopoLaData = (scelto: string, data: string): string => `El ${giorno(scelto)} es posterior a la fecha de los seis meses, el ${giorno(data)}.`;

/** Il gesto di una riga del registro, a parole. */
export const testoDelGesto = (tipo: string): string => ({
    agito: 'Acción registrada', fatto: 'Hecho', non_serve: 'No aplica', ricordamelo: 'Recuérdamelo', riapri: 'Reabierto', in_agenda: 'En agenda',
} as Record<string, string>)[tipo] ?? tipo;
