<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Services\Gestionale\Inbox;

use App\Helpers\DateHelper;
use App\Helpers\MoneyHelper;
use App\Models\Comunicazione;
use App\Models\Evento;
use App\Models\Segnalazione;
use App\Services\Gestionale\F24\PromemoriaDelleRitenute;
use App\Services\Treasury\DisponibilitaDiOggi;
use Illuminate\Support\Str;

/**
 * I tipi dei compiti dell'Action inbox, in una mappa sola: per ogni tipo (i casi di `EventoTipo` e i tipi che i listener scrivono solo in `meta.type`) il
 * nome nel grafico «Per tipo», il testo della prossima azione e se il tipo ha una pagina sua. Con la pagina, il pulsante porta al collegamento salvato nel
 * compito (`meta.action_url`, letto con {@see IndirizzoDelCompito}), alla pagina del condominio che il tipo dice (le ritenute: «Ritenute e F24»; il deficit
 * ereditato: un piano rate straordinario nell'esercizio aperto di oggi; l'eccedenza del già versato: il «Già versato» della sua voce, o l'elenco con più voci), o per un commento alla scheda
 * dell'elemento commentato; senza la pagina (una scadenza generica, ciò che si fa fuori dal programma) il pulsante è «Segna come fatto», che apre «Fatto»
 * del menu del compito.
 *
 * Qui anche il titolo a video (il titolo salvato senza il nome del condominio ripetuto: il titolo salvato non cambia) e la riga sotto il titolo, con la rata,
 * la cifra o la fattura quando il tipo le ha in `meta`.
 */
final class TipiDeiCompiti
{
    /** Il pulsante dei compiti senza una pagina loro: apre «Fatto» del menu del compito. */
    public const FATTO = 'Marcar como hecho';

    /** @var array<string, array{nome: string, azione: string, pagina: bool, rotta?: string, della_voce?: string, nell_esercizio?: bool, parametri?: array<string, string>}> */
    public const TIPI = [
        'verifica_pagamento' => ['nome' => 'Pagos reportados', 'azione' => 'Registrar cobro', 'pagina' => true],
        'controllo_incassi' => ['nome' => 'Verificar cobros', 'azione' => 'Registrar cobros', 'pagina' => true],
        'emissione_rata' => ['nome' => 'Emisión de cuotas', 'azione' => 'Emitir cuota', 'pagina' => true],
        'emissione_rata_sopravvenienza' => ['nome' => 'Cuotas extraordinarias', 'azione' => 'Crear plan de cuotas', 'pagina' => true],
        'pagamento_fornitore' => ['nome' => 'Proveedores por pagar', 'azione' => 'Pagar factura', 'pagina' => true],
        'scoperto_documentato' => ['nome' => 'Cuotas sin asignar', 'azione' => 'Asignar cuotas', 'pagina' => true],
        'gia_versato_acconto_dichiarato' => ['nome' => 'Anticipos por registrar', 'azione' => 'Registrar factura', 'pagina' => true],
        'pianifica_ripianamento_deficit' => ['nome' => 'Déficit por recuperar', 'azione' => 'Preparar plan de recuperación', 'pagina' => true,
            'rotta' => 'admin.gestionale.esercizi.piani-rate.create', 'nell_esercizio' => true, 'parametri' => ['tipo' => 'straordinario']],
        'segnalazione_guasto' => ['nome' => 'Incidencias', 'azione' => 'Abrir incidencia', 'pagina' => true],
        'commento' => ['nome' => 'Comentarios', 'azione' => 'Responder comentario', 'pagina' => true],
        'allegato' => ['nome' => 'Adjuntos por aprobar', 'azione' => 'Aprobar adjuntos', 'pagina' => true],
        'da_moderare' => ['nome' => 'Por moderar', 'azione' => 'Moderar comentarios', 'pagina' => true],
        'versamento_ritenuta' => ['nome' => 'Retenciones por pagar', 'azione' => 'Preparar retención', 'pagina' => true, 'rotta' => 'admin.gestionale.f24.index'],
        'f24' => ['nome' => 'Retenciones por pagar', 'azione' => 'Preparar retención', 'pagina' => true, 'rotta' => 'admin.gestionale.f24.index'],
        'scadenza' => ['nome' => 'Vencimientos', 'azione' => self::FATTO, 'pagina' => false],
        'eccedenza_gia_versato_rilevata' => ['nome' => 'Excedentes de pagos previos', 'azione' => 'Revisar excedente', 'pagina' => true,
            'rotta' => 'admin.gestionale.contributi.index', 'della_voce' => 'admin.gestionale.contributi.edit'],
        'convocazione_urgenza' => ['nome' => 'Asambleas por convocar', 'azione' => self::FATTO, 'pagina' => false],
        'ratifica_sforo' => ['nome' => 'Ratificaciones en asamblea', 'azione' => self::FATTO, 'pagina' => false],
        'agenda' => ['nome' => 'Agenda', 'azione' => self::FATTO, 'pagina' => false],
        'promemoria' => ['nome' => 'Recordatorios', 'azione' => self::FATTO, 'pagina' => false],
        'scadenza_rata_condomino' => ['nome' => 'Cuotas de propietarios', 'azione' => self::FATTO, 'pagina' => false],
        'memo_assemblea' => ['nome' => 'Para llevar a asamblea', 'azione' => 'Preparar asamblea', 'pagina' => true],
        'spedire_convocazione' => ['nome' => 'Convocatorias por enviar', 'azione' => 'Enviar convocatoria', 'pagina' => true],
        'ricevute_mancanti' => ['nome' => 'Cargos pendientes', 'azione' => 'Registrar entrega', 'pagina' => true],
        'nuovo_titolare_non_convocato' => ['nome' => 'Nuevos titulares por convocar', 'azione' => 'Enviar convocatoria', 'pagina' => true],
        'registrare_verbale' => ['nome' => 'Actas por registrar', 'azione' => 'Abrir acta', 'pagina' => true],
        'trasmettere_verbale' => ['nome' => 'Actas por enviar', 'azione' => 'Enviar acta', 'pagina' => true],
        'riaprire_sala' => ['nome' => 'Salas por reabrir', 'azione' => 'Abrir sala', 'pagina' => true],
        'sala_in_corso' => ['nome' => 'Asambleas en curso', 'azione' => 'Abrir sala', 'pagina' => true],
        'due_versioni' => ['nome' => 'Versiones por elegir', 'azione' => 'Elegir versión', 'pagina' => true],
        'da_decidere_in_sala' => ['nome' => 'Por decidir en sala', 'azione' => 'Abrir sala', 'pagina' => true],
        // Il seguito delle delibere: la cosa da fare dopo una delibera, con l'azione mirata («Crea il piano straordinario», «Registra la dispensa», «Scrivi
        // la regola», «Avvisa i condòmini»; la calcola la cosa), e la delibera respinta che chiede «Riproponi in assemblea» o «Chiudi con il motivo».
        'delibera_da_eseguire' => ['nome' => 'Delibere da eseguire', 'azione' => 'Apri la delibera', 'pagina' => true],
        'delibera_respinta' => ['nome' => 'Delibere respinte', 'azione' => 'Apri la delibera', 'pagina' => true],
        // L'avviso di un errore dalla pagina d'errore (la 698 (4) del registro delle decisioni): la scheda «Errori» delle impostazioni con il codice cercato, salvata nel compito,
        // che apre l'errore da sola. Lo leggono solo quelli che hanno «Gestisci impostazioni generali» ({@see CompitoDellErrore}).
        'errore_avvisato' => ['nome' => 'Errori avvisati', 'azione' => 'Apri l\'errore', 'pagina' => true],
        // Le email in attesa da più di 72 ore, trattenute: l'elenco del condominio, salvato nel compito, dove si sceglie quali mandare.
        'email_ferme' => ['nome' => 'Email ferme', 'azione' => 'Scegli quali mandare', 'pagina' => true],
    ];

    /** La prossima azione della segnalazione che aspetta l'approvazione (`meta.is_approved` falso). */
    public const AZIONE_DA_APPROVARE = 'Approva o rifiuta';

    /** I tipi che sono la stessa cosa scritta da due punti del programma: contano insieme, sotto il primo. */
    public const STESSO_TIPO = ['f24' => 'versamento_ritenuta'];

    /** Il tipo con cui un compito si conta e si filtra: lo stesso, o quello di cui è un sinonimo. */
    public static function canonico(?string $tipo): ?string
    {
        return $tipo === null ? null : (self::STESSO_TIPO[$tipo] ?? $tipo);
    }

    /**
     * I tipi scritti nei compiti che il filtro per un tipo deve trovare: il tipo e i suoi sinonimi.
     *
     * @return list<string>
     */
    public static function famiglia(string $tipo): array
    {
        $canonico = (string) self::canonico($tipo);

        return [$canonico, ...array_keys(array_filter(self::STESSO_TIPO, fn ($t) => $t === $canonico))];
    }

    /** Un tipo che la mappa non conosce: un compito scritto da una versione futura o a mano. */
    public const ALTRO = ['nome' => 'Altri compiti', 'azione' => self::FATTO, 'pagina' => false];

    /** @return array{nome: string, azione: string, pagina: bool} */
    public static function voce(?string $tipo): array
    {
        return self::TIPI[(string) $tipo] ?? self::ALTRO;
    }

    /** Il nome del tipo nel grafico «Per tipo» e nei filtri. */
    public static function nome(?string $tipo): string
    {
        return self::voce($tipo)['nome'];
    }

    /**
     * La prossima azione della riga: il testo e dove porta. Senza una pagina, o con la pagina ma senza un collegamento, «Segna come fatto» e nessun
     * indirizzo.
     *
     * @return array{testo: string, url: ?string}
     */
    public static function azione(?string $tipo, Evento $compito): array
    {
        // Il memo dice l'assemblea in preparazione, se c'è (R10): la sua pagina la calcola il memo, non il collegamento salvato.
        if ($tipo === 'memo_assemblea') {
            return \App\Services\Assemblee\MemoriaDelCondominio::azioneDelCompito($compito) ?? ['testo' => self::FATTO, 'url' => null];
        }
        // La cosa da fare dopo una delibera dice la sua azione e la sua pagina; senza la cosa, «Segna come fatto».
        if ($tipo === 'delibera_da_eseguire' || $tipo === 'delibera_respinta') {
            $cosa = \App\Services\Assemblee\Seguito\CoseDaFare::delCompito($compito);
            $azione = $cosa === null ? null : \App\Services\Assemblee\Seguito\CoseDaFare::azione($cosa);

            return $azione === null || $azione['url'] === null ? ['testo' => self::FATTO, 'url' => null]
                : ['testo' => $azione['testo'], 'url' => IndirizzoDelCompito::perIlLink($azione['url'])];
        }
        // Il promemoria di una delega F24 da versare (Coda 718): la scheda della delega, «Apri la delega».
        if ($tipo === PromemoriaDelleRitenute::TIPO && isset($compito->meta['context']['delega_f24_id'])) {
            $delega = self::schedaDellaDelega($compito, (int) $compito->meta['context']['delega_f24_id']);
            if ($delega !== null) {
                return ['testo' => PromemoriaDelleRitenute::AZIONE_DELEGA, 'url' => $delega];
            }
        }
        $voce = self::voce($tipo);
        // Coda 743: il deficit da ripianare apre lo straordinario con il debito già pronto, nell'esercizio, sulla gestione della pregressa ({@see parametriDelCompito}).
        $parametri = ($voce['parametri'] ?? []) + ($tipo === \App\Services\Gestionale\RipianamentoDelDeficit::TIPO_DEL_COMPITO
            ? \App\Services\Gestionale\RipianamentoDelDeficit::parametriDelCompito($compito) : []);
        $url = ! $voce['pagina'] ? null : (isset($voce['rotta'])
            ? self::paginaDelCondominio($voce['rotta'], $compito, isset($voce['della_voce']) ? [$voce['della_voce'], self::vocePerSola($compito)] : null,
                (bool) ($voce['nell_esercizio'] ?? false), $parametri)
            : (IndirizzoDelCompito::perIlLink($compito->meta['action_url'] ?? null) ?? self::schedaDellElemento($compito)));

        if ($url === null) {
            return ['testo' => self::FATTO, 'url' => null];
        }
        // La segnalazione dal portale aspetta l'approvazione: la prossima azione è approvarla o rifiutarla, nella sua pagina.
        $testo = $tipo === CompitoDellaSegnalazione::TIPO && ($compito->meta['is_approved'] ?? true) === false ? self::AZIONE_DA_APPROVARE : $voce['azione'];
        // Ciò che è da moderare dice dove va: i commenti, gli allegati, o l'elemento stesso da approvare.
        if ($tipo === CompitoDaModerare::TIPO) {
            $testo = CompitoDaModerare::testoDellAzione(is_array($compito->meta) ? $compito->meta : []) ?? $voce['azione'];
        }

        return ['testo' => $testo, 'url' => $url];
    }

    /**
     * La pagina del condominio del compito con quella rotta (le ritenute e l'F24, il già versato, il piano rate del deficit); senza condominio, nessuna. Con
     * `$dellaVoce` ([rotta, voce]) e una voce sola, la pagina di quella voce. Con `$nellEsercizio` la pagina è dell'esercizio aperto di oggi
     * ({@see DisponibilitaDiOggi::esercizioDiOggi()}), o quella di `esercizio` fra i parametri (Coda 743), e senza un esercizio nessuna. `$parametri` nell'indirizzo.
     *
     * @param  array{0: string, 1: ?int}|null  $dellaVoce
     * @param  array<string, string|int>  $parametri
     */
    private static function paginaDelCondominio(string $rotta, Evento $compito, ?array $dellaVoce = null, bool $nellEsercizio = false, array $parametri = []): ?string
    {
        $condominio = $compito->relationLoaded('condomini')
            ? $compito->condomini->sortBy('id')->first()?->id
            : $compito->condomini()->orderBy('condomini.id')->value('condomini.id');
        if ($condominio === null) {
            return null;
        }
        if ($dellaVoce !== null && $dellaVoce[1] !== null) {
            return IndirizzoDelCompito::perIlLink(route($dellaVoce[0], ['condominio' => $condominio, 'conto' => $dellaVoce[1]], false));
        }

        if ($nellEsercizio) {
            $esercizio = $parametri['esercizio'] ?? DisponibilitaDiOggi::esercizioDiOggi((int) $condominio, DateHelper::oggiUtente());
            if ($esercizio === null) {
                return null;
            }

            return IndirizzoDelCompito::perIlLink(route($rotta, ['condominio' => $condominio, 'esercizio' => $esercizio] + array_diff_key($parametri, ['esercizio' => 0]), false));
        }

        return IndirizzoDelCompito::perIlLink(route($rotta, ['condominio' => $condominio] + $parametri, false));
    }

    /** La scheda della delega F24 del compito, nel condominio del compito; senza condominio, nessuna. */
    private static function schedaDellaDelega(Evento $compito, int $delega): ?string
    {
        $condominio = $compito->relationLoaded('condomini')
            ? $compito->condomini->sortBy('id')->first()?->id
            : $compito->condomini()->orderBy('condomini.id')->value('condomini.id');

        return $condominio === null ? null
            : IndirizzoDelCompito::perIlLink(route('admin.gestionale.f24.show', ['condominio' => $condominio, 'delega' => $delega], false));
    }

    /** La voce delle eccedenze del compito (`meta.context.eccedenze[].conto_id`), se è una sola; con più voci, o senza il dettaglio, nessuna. */
    private static function vocePerSola(Evento $compito): ?int
    {
        $eccedenze = $compito->meta['context']['eccedenze'] ?? null;
        $voci = is_array($eccedenze)
            ? array_values(array_unique(array_filter(array_map(fn ($e) => is_array($e) ? (int) ($e['conto_id'] ?? 0) : 0, $eccedenze))))
            : [];

        return count($voci) === 1 ? $voci[0] : null;
    }

    /** La scheda della segnalazione o della comunicazione a cui il compito appartiene (un commento è salvato senza collegamento). */
    private static function schedaDellElemento(Evento $compito): ?string
    {
        if ($compito->eventable_id === null || $compito->eventable_type === null) {
            return null;
        }
        $rotta = match ($compito->eventable_type) {
            (new Segnalazione())->getMorphClass(), Segnalazione::class => 'admin.segnalazioni.show',
            (new Comunicazione())->getMorphClass(), Comunicazione::class => 'admin.comunicazioni.show',
            default => null,
        };

        return $rotta === null ? null : IndirizzoDelCompito::perIlLink(route($rotta, $compito->eventable_id, false));
    }

    /**
     * Il titolo a video: il titolo salvato senza il nome del condominio ripetuto («Emettere rata 1 - Via Verdi 12», «Pagare Idraulica Rossi (Via Verdi 12)»).
     * Si tolgono il nome di oggi e quello che il compito ha salvato, se il condominio ha cambiato nome dopo; un titolo che resterebbe vuoto resta com'è.
     *
     * @param  list<string|null>  $nomi
     */
    public static function titolo(string $titolo, array $nomi): string
    {
        $aVideo = $titolo;
        foreach (array_unique(array_filter(array_map(fn ($n) => trim((string) $n), $nomi))) as $nome) {
            $n = preg_quote($nome, '/');
            $aVideo = (string) preg_replace('/\s*\(\s*' . $n . '\s*\)/u', '', $aVideo);
            $aVideo = (string) preg_replace('/\s*[-–—:·|]\s*' . $n . '\s*$/u', '', $aVideo);
            $aVideo = (string) preg_replace('/^' . $n . '\s*[-–—:·|]\s*/u', '', $aVideo);
        }
        $aVideo = trim($aVideo);

        return $aVideo === '' ? $titolo : $aVideo;
    }

    /** La prima riga non vuota della descrizione, fino a 140 caratteri con i puntini: la riga sotto il titolo di un compito senza dati. */
    public static function primaRigaDellaDescrizione(?string $descrizione): string
    {
        foreach (preg_split('/\R/u', (string) $descrizione) ?: [] as $linea) {
            if (trim($linea) !== '') {
                return Str::limit(trim($linea), 140, '…');
            }
        }

        return '';
    }

    /**
     * La riga sotto il titolo dai dati del compito (la rata e la cifra, la fattura, il bonifico, il piano); vuota se il tipo non ne ha, e allora la riga sotto
     * è la prima riga della descrizione ({@see primaRigaDellaDescrizione()}).
     */
    public static function sottoDaiDati(?string $tipo, Evento $compito, ?string $persona): string
    {
        $m = is_array($compito->meta) ? $compito->meta : [];
        $c = is_array($m['context'] ?? null) ? $m['context'] : [];
        $euro = fn ($v) => is_numeric($v) ? MoneyHelper::format((int) $v) : null;
        $insieme = fn (...$parti) => implode(' · ', array_values(array_filter($parti, fn ($p) => $p !== null && $p !== '')));

        $riga = match ($tipo) {
            'emissione_rata', 'controllo_incassi' => isset($m['numero_rata']) ? $insieme('Cuota ' . $m['numero_rata'], $euro($m['totale_rata'] ?? null)) : '',
            'verifica_pagamento' => $insieme($persona, $euro($m['importo_dichiarato'] ?? null)),
            'pagamento_fornitore' => $insieme(! empty($m['numero_documento']) ? 'Factura n.º ' . $m['numero_documento'] : 'Factura por vencer', $euro($m['importo'] ?? null)),
            'versamento_ritenuta', 'f24' => PromemoriaDelleRitenute::sotto($m)
                ?? $insieme(! empty($m['fornitore']) ? 'Retención de ' . $m['fornitore'] : 'Retención', $euro($m['importo'] ?? null)),
            'scoperto_documentato' => $insieme($c['piano_rate_nome'] ?? null, $euro($c['importo_cents'] ?? null)),
            'eccedenza_gia_versato_rilevata' => $insieme($c['piano_rate_nome'] ?? null, $euro($c['totale_cents'] ?? null)),
            'gia_versato_acconto_dichiarato' => $insieme($c['conto_nome'] ?? null, $euro($c['importo_cents'] ?? null)),
            'pianifica_ripianamento_deficit' => \App\Services\Gestionale\RipianamentoDelDeficit::sottoDelCompito($compito),
            'memo_assemblea' => (string) ($m['riga'] ?? ''),
            'emissione_rata_sopravvenienza' => $insieme('Gasto imprevisto', $m['fornitore'] ?? null),
            'da_moderare' => CompitoDaModerare::sotto($m),
            'commento' => isset($m['contatore']) ? $insieme(((int) $m['contatore'] === 1 ? '1 comentario nuevo' : (int) $m['contatore'] . ' comentarios nuevos'), $m['ultimo_autore'] ?? null) : '',
            'allegato' => isset($m['contatore']) ? $insieme(((int) $m['contatore'] === 1 ? '1 adjunto por aprobar' : (int) $m['contatore'] . ' adjuntos por aprobar'), $m['ultimo_autore'] ?? null) : '',
            default => '',
        };

        return $riga;
    }
}
