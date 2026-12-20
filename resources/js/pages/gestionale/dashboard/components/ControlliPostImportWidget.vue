<!--
SPDX-License-Identifier: AGPL-3.0-or-later
Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
-->
<script setup lang="ts">
/**
 * Il richiamo alla lista «Da controllare dopo l'importazione» — e, quando non c'è più niente da
 * controllare, alla **ricevuta** di quell'importazione.
 *
 * ## Le due facce, e perché non è più una sola
 *
 * ⚠️ Fino alla 1.11.0-beta.5 questo riquadro compariva solo se c'era qualcosa di aperto e spariva
 * da solo all'ultima voce chiusa. Sembrava giusto — un condominio migrato mesi fa non deve
 * portarsi in giro un richiamo che non serve — e portava via con sé l'unica strada verso il
 * **rapporto**: il documento che si allega al passaggio di consegne e si archivia. Chi chiudeva i
 * controlli non aveva più modo di tornarci, ed è successo davvero.
 *
 * Restano quindi due stati distinti, e la differenza si vede a colpo d'occhio:
 *
 * - **c'è del lavoro** → giallo, con le prime voci e il conteggio. È urgente e si legge come tale;
 * - **è tutto a posto** → neutro, una riga sola: questo condominio è arrivato da un'importazione,
 *   e la sua ricevuta è qui. Non scade, perché la domanda «dov'è il rapporto?» arriva mesi dopo.
 */
import { ClipboardCheck, ChevronRight, FileDown, CheckCircle2, Undo2 } from 'lucide-vue-next';

const props = defineProps<{
  controlli: {
    totale: number;
    /** Quante si chiudono da sole quando il dato è a posto. */
    da_sole: number;
    /** Quante aspettano che l'amministratore dichiari di averle guardate. */
    da_confermare: number;
    url: string;
    prime: { titolo: string; url: string | null }[];
    lotto: { uuid: string; quando: string | null; url_rapporto: string; url_esito: string } | null;
  };
}>();
</script>

<template>
  <!-- ── C'è del lavoro: il richiamo giallo, come prima ── -->
  <div
    v-if="props.controlli.totale > 0"
    class="rounded-xl border border-amber-300 bg-amber-50/60 p-4 dark:border-amber-900/60 dark:bg-amber-950/20"
  >
    <div class="flex items-start justify-between gap-3">
      <div class="flex items-center gap-2">
        <ClipboardCheck class="h-4 w-4 text-amber-600 dark:text-amber-400" />
        <h3 class="text-sm font-semibold">Por revisar después de la importación</h3>
      </div>
      <span class="shrink-0 text-sm font-semibold tabular-nums">{{ props.controlli.totale }}</span>
    </div>

    <ul class="mt-3 space-y-1.5">
      <li v-for="(v, i) in props.controlli.prime" :key="i" class="text-sm text-muted-foreground">
        · {{ v.titolo }}
      </li>
    </ul>

    <p class="mt-3 text-xs text-muted-foreground">
      <template v-if="props.controlli.da_sole && props.controlli.da_confermare">
        {{ props.controlli.da_sole }} desaparecerá{{ props.controlli.da_sole > 1 ? 'n' : '' }}
        automáticamente en cuanto corrijas el dato;
        {{ props.controlli.da_confermare === 1 ? 'la otra corresponde a' : 'las otras ' + props.controlli.da_confermare + ' corresponden a' }}
        elementos que no puedo verificar por mi cuenta, y {{ props.controlli.da_confermare === 1 ? 'se cierra' : 'se cierran' }}
        cuando lo indiques desde «Ver todas».
      </template>
      <template v-else-if="props.controlli.da_sole">
        Desaparecen de aquí automáticamente en cuanto corrijas el dato: no hay nada que marcar.
      </template>
      <template v-else>
        Corresponden a elementos que no puedo verificar por mi cuenta — la comparación es con documentos externos a
        KondoManager — por lo que permanecen hasta que indiques que los revisaste desde «Ver todas».
      </template>
    </p>

    <div class="mt-3 flex flex-wrap items-center gap-4">
      <a :href="props.controlli.url" class="inline-flex items-center gap-1 text-sm font-medium underline">
        Ver todas <ChevronRight class="h-3.5 w-3.5" />
      </a>
      <a
        v-if="props.controlli.lotto"
        :href="props.controlli.lotto.url_rapporto"
        target="_blank"
        class="inline-flex items-center gap-1 text-sm text-muted-foreground underline"
      >
        <FileDown class="h-3.5 w-3.5" /> Informe de importación
      </a>
      <a
        v-if="props.controlli.lotto"
        :href="props.controlli.lotto.url_esito"
        class="inline-flex items-center gap-1 text-sm text-muted-foreground underline"
      >
        <Undo2 class="h-3.5 w-3.5" /> Resultado y si se puede anular
      </a>
    </div>
  </div>

  <!-- ── Niente da controllare: resta la ricevuta, e basta ── -->
  <div v-else-if="props.controlli.lotto" class="rounded-xl border bg-muted/30 p-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-center gap-2 text-sm">
        <CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
        <span>
          Este condominio proviene de una importación<template v-if="props.controlli.lotto.quando">
            del {{ props.controlli.lotto.quando }}</template>, y no queda nada por revisar.
        </span>
      </div>
      <div class="flex flex-wrap items-center gap-4">
        <a
          :href="props.controlli.lotto.url_rapporto"
          target="_blank"
          class="inline-flex items-center gap-1 text-sm font-medium underline"
        >
          <FileDown class="h-3.5 w-3.5" /> Informe (PDF)
        </a>
        <a :href="props.controlli.url" class="text-sm text-muted-foreground underline">
          Revisar controles
        </a>
        <a :href="props.controlli.lotto.url_esito" class="inline-flex items-center gap-1 text-sm text-muted-foreground underline">
          <Undo2 class="h-3.5 w-3.5" /> Resultado y si se puede anular
        </a>
      </div>
    </div>
  </div>
</template>
