<!--
SPDX-License-Identifier: AGPL-3.0-or-later
Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
-->
<script setup lang="ts">
/**
 * La scheda «Impostazioni» del condominio: le scelte che valgono solo per questo condominio, una sezione per argomento. Oggi «Il recupero dei crediti», con
 * due righe con l'interruttore, nella forma delle impostazioni generali (a sinistra il titolo, una frase che si accende, con la «i» e la spiegazione di acceso e
 * spento; a destra l'interruttore): «Una rata nuova non fa tornare indietro» e «Il programma suggerisce la prossima azione». Sotto ogni riga «Adesso: …» dice
 * con un esempio che cosa succede con l'interruttore com'è, e cambia appena lo si muove, prima di salvare; «di serie» compare solo lì. «Salva» manda le due
 * scelte insieme, e si accende quando qualcosa cambia. Chi non modifica il condominio vede gli interruttori, fermi. Il pulsante «Guida» dell'intestazione apre
 * la guida della pagina nel cassetto laterale.
 *
 * La sezione «Le assemblee»: «Una testa sola per chi ha anche una comproprietà», spento di serie (due teste: le comunioni nate da titoli diversi restano
 * distinte anche nell'assemblea; acceso è la scelta del condominio con una regola sua), con la riga
 * «Adesso: …» che il server scrive con un esempio vero del condominio per le due posizioni; ferma mentre un'assemblea è in corso. Ha il suo «Salva», con la
 * sua rotta.
 */
import { computed, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import GestionaleLayout from '@/layouts/GestionaleLayout.vue';
import StrutturaLayout from '@/layouts/gestionale/StrutturaLayout.vue';
import PageHeaderGuide from '@/components/PageHeaderGuide.vue';
import Alert from '@/components/Alert.vue';
import ImpostazioniCondominioGuide from '@/components/guides/ImpostazioniCondominioGuide.vue';
import { Button } from '@/components/ui/button';
import { Switch } from '@/components/ui/switch';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import { usePermission } from '@/composables/permissions';
import { useGiroFlash } from '@/composables/useGiroFlash';
import { Building2, Info, Lightbulb, Loader2, Settings2 } from 'lucide-vue-next';
import type { Building } from '@/types/buildings';
import type { Flash } from '@/types/flash';

interface Impostazioni { recupero_salita: 'avanti' | 'ricomincia'; recupero_suggerisce_azione: boolean }
/** Le teste nel caso misto: la scelta, il perché è ferma, la riga «Adesso» per le due posizioni. */
interface Assemblee { teste: 'una_testa' | 'due_teste'; ferma: string | null; adesso: { una_testa: string; due_teste: string } }

const props = defineProps<{
    condominio: Building; condomini: Building[]; esercizio: any;
    impostazioni: Impostazioni;
    /** La riga delle impostazioni, per la «Storia» (1.12.0-beta.13): vuota finché non sono state salvate la prima volta. */
    impostazioni_id?: number | null;
    /** Chi modifica il condominio salva; gli altri vedono. */
    puo_modificare: boolean;
    /** La sezione «Le assemblee». */
    assemblee?: Assemblee;
}>();

const { generateRoute, generatePath } = usePermission();
const page = usePage<{ flash?: { message?: Flash }; errors?: Record<string, string> }>();
const flashMessage = computed(() => page.props.flash?.message);
const giroFlash = useGiroFlash();
const errori = computed(() => Object.values(page.props.errors ?? {}).filter((m) => typeof m === 'string'));

const scelte = ref<Impostazioni>({ ...props.impostazioni });
const cambiate = computed(() => scelte.value.recupero_salita !== props.impostazioni.recupero_salita
    || scelte.value.recupero_suggerisce_azione !== props.impostazioni.recupero_suggerisce_azione);
const inCorso = ref(false);

/** Gli interruttori della sezione, accesi di serie: la salita va avanti, e il programma suggerisce la prossima azione. */
const salitaAvanti = computed({
    get: () => scelte.value.recupero_salita === 'avanti',
    set: (acceso: boolean) => { if (props.puo_modificare) scelte.value.recupero_salita = acceso ? 'avanti' : 'ricomincia'; },
});
const suggerisce = computed({
    get: () => scelte.value.recupero_suggerisce_azione,
    set: (acceso: boolean) => { if (props.puo_modificare) scelte.value.recupero_suggerisce_azione = acceso; },
});

/** Le due righe: il titolo che si accende, l'esempio della «i», la spiegazione di acceso e spento, e la riga «Adesso» per ognuna delle due posizioni. */
const RIGHE = [
    {
        chiave: 'salita' as const,
        titolo: 'Una cuota nueva no hace retroceder el seguimiento',
        esempio: 'Por ejemplo: en octubre enviaste un recordatorio por las cuotas hasta septiembre, venció el plazo y en noviembre vence una cuota nueva.',
        spiegazione: 'Activado: tras enviar una carta, las nuevas cuotas vencidas no hacen retroceder la siguiente acción (tras el recordatorio viene la notificación formal y luego el expediente legal). Desactivado: para las cuotas vencidas después, el sistema sugiere volver a enviar el mismo recordatorio.',
        acceso: 'Ahora: con un recordatorio de octubre vencido y una cuota nueva en noviembre, el sistema sugiere «Enviar notificación formal», incluyendo también la cuota nueva.',
        spento: 'Ahora: con un recordatorio de octubre vencido y una cuota nueva en noviembre, el sistema sugiere «Enviar recordatorio» por la cuota nueva.',
    },
    {
        chiave: 'azione' as const,
        titolo: 'El sistema sugiere la próxima acción',
        esempio: 'Por ejemplo: en el bloque «Seguimiento de cobranza» del panel del condominio, junto a cada persona con cuotas vencidas.',
        spiegazione: 'Activado: cada persona muestra un botón con la acción sugerida y las demás opciones en el menú contiguo. Desactivado: cada persona muestra «Elegir acción» con todas las opciones sin destacar ninguna.',
        acceso: 'Ahora: con un recordatorio enviado y el plazo vencido, aparece el botón «Enviar notificación formal» con el menú para las demás acciones.',
        spento: 'Ahora: aparece «Elegir acción» con todas las acciones posibles y ninguna destacada.',
    },
];

const acceso = (chiave: 'salita' | 'azione') => (chiave === 'salita' ? salitaAvanti.value : suggerisce.value);
/** «Ahora: …» con l'interruttore com'è; acceso è la scelta di serie, e lo dice. */
const adesso = (r: (typeof RIGHE)[number]) => (acceso(r.chiave) ? `${r.acceso} Por defecto.` : r.spento);

function salva() {
    if (!cambiate.value || inCorso.value) return;
    inCorso.value = true;
    router.post(route(generateRoute('gestionale.impostazioni.update'), { condominio: props.condominio.id }), { ...scelte.value }, {
        preserveScroll: true,
        onFinish: () => { inCorso.value = false; },
    });
}

// Le assemblee: una testa o due teste nel caso misto, la scelta del condominio.
const unaTesta = ref(props.assemblee?.teste === 'una_testa');
const testeCambiate = computed(() => props.assemblee !== undefined && unaTesta.value !== (props.assemblee.teste === 'una_testa'));
const testeFerme = computed(() => !props.puo_modificare || !!props.assemblee?.ferma);
const testeInCorso = ref(false);
const ESEMPIO_TESTE = 'Por ejemplo: si un propietario tiene el Dpto. 101 a título individual y el Dpto. 102 en copropiedad. Dos votos por defecto: uno por el Dpto. 101 y otro aparte para el Dpto. 102; un solo voto: cuenta una sola vez con ambas unidades.';
const adessoDelleTeste = computed(() => (!props.assemblee ? '' : unaTesta.value ? props.assemblee.adesso.una_testa : `${props.assemblee.adesso.due_teste} Por defecto.`));
function salvaLeTeste() {
    if (!testeCambiate.value || testeInCorso.value || testeFerme.value) return;
    testeInCorso.value = true;
    router.patch(route(generateRoute('gestionale.assemblee.teste'), { condominio: props.condominio.id }), { assemblee_teste: unaTesta.value ? 'una_testa' : 'due_teste' }, {
        preserveScroll: true,
        onFinish: () => { testeInCorso.value = false; },
    });
}

// La guida che si apre di lato dal pulsante «Guida» dell'intestazione, come nelle altre pagine.
const mostraGuida = ref(false);

const pageGuides = [
    { title: 'Solo para este condominio', description: 'Cada condominio tiene su propia configuración: los cambios aquí no afectan a otros condominios ni a los ajustes generales.', icon: Building2, colorVariant: 'blue' as const },
    { title: 'Sugerencias, no envíos automáticos', description: 'Estas opciones definen qué sugiere el sistema en el bloque «Seguimiento de cobranza». Ninguna carta se envía sola: la decisión siempre es tuya.', icon: Lightbulb, colorVariant: 'amber' as const },
    { title: 'Por defecto', description: 'Ambos interruptores vienen activados de fábrica: «Una cuota nueva no hace retroceder el seguimiento» y «El sistema sugiere la próxima acción». Puedes cambiarlos cuando quieras.', icon: Settings2, colorVariant: 'emerald' as const },
];

const breadcrumbs = computed(() => [
    { title: 'Gestionale', href: generatePath('gestionale/:condominio', { condominio: props.condominio.id }) },
    { title: 'Struttura', href: generatePath('gestionale/:condominio/struttura', { condominio: props.condominio.id }) },
    { title: 'Impostazioni' },
]);

</script>

<template>
    <Head title="Impostazioni del condominio" />
    <GestionaleLayout>
        <div class="px-6 py-8 space-y-4">
            <PageHeaderGuide
                :storia="props.impostazioni_id ? { tipo: 'impostazioni_condominio', id: props.impostazioni_id } : null"
                page-title="Impostazioni del condominio"
                page-subtitle="Le scelte che valgono solo per questo condominio. Decidono che cosa il programma ti suggerisce: da solo non manda niente."
                :guides="pageGuides"
                :breadcrumbs="(breadcrumbs as any)"
                :video-url="null"
                :condominio="props.condominio"
                :condomini="props.condomini"
                has-text-guide
                text-guide-title="Guida"
                @open-text-guide="mostraGuida = true"
            />

            <div class="w-full">
                <StrutturaLayout>
                    <div class="container mx-auto p-0 mt-4 space-y-6">
                        <div v-if="flashMessage"><Alert :key="giroFlash" :message="flashMessage.message" :type="flashMessage.type" /></div>

                        <!-- Il recupero dei crediti -->
                        <section class="bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800/80 rounded-xl shadow-sm p-6 lg:p-8 text-sm" data-testid="sezione-recupero">
                            <h3 class="text-base font-bold text-slate-900 dark:text-white">Cobranzas y moras</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 max-w-3xl" data-testid="descrizione-sezione">
                                Cómo interpreta el sistema las cartas ya enviadas y qué te sugiere para los propietarios con cuotas vencidas en el bloque «Seguimiento de cobranza»
                                del panel del condominio. En ambos modos, una cuota aún dentro del periodo de tolerancia no altera la siguiente acción.
                            </p>

                            <div class="mt-6 space-y-4">
                                <div v-for="r in RIGHE" :key="r.chiave">
                                    <!-- Come le righe delle impostazioni generali: a sinistra il titolo e la spiegazione, a destra l'interruttore. -->
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border rounded-lg p-4 dark:border-slate-800" data-testid="riga-interruttore">
                                        <div class="flex-1">
                                            <div class="flex items-center gap-1.5 mb-1">
                                                <label :for="`interruttore-${r.chiave}`" class="block text-sm font-medium leading-none text-slate-900 dark:text-white" data-testid="titolo-scelta">{{ r.titolo }}</label>
                                                <TooltipProvider :delay-duration="200">
                                                    <Tooltip>
                                                        <TooltipTrigger as-child>
                                                            <span tabindex="0" role="img" :aria-label="r.esempio" :data-testid="`info-${r.chiave}`"
                                                                class="inline-flex items-center text-slate-400 hover:text-slate-600 dark:text-slate-500 dark:hover:text-slate-300 cursor-help rounded focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400">
                                                                <Info class="w-3.5 h-3.5" />
                                                            </span>
                                                        </TooltipTrigger>
                                                        <TooltipContent class="max-w-80 text-xs leading-snug"><p>{{ r.esempio }}</p></TooltipContent>
                                                    </Tooltip>
                                                </TooltipProvider>
                                            </div>
                                            <p class="text-sm text-muted-foreground" data-testid="spiegazione">{{ r.spiegazione }}</p>
                                            <!-- Che cosa succede con l'interruttore com'è: cambia appena lo si muove, prima di salvare. -->
                                            <p class="mt-2 rounded-md bg-slate-50 px-2.5 py-1.5 text-xs leading-snug text-slate-700 dark:bg-slate-800/50 dark:text-slate-300"
                                                data-testid="adesso">{{ adesso(r) }}</p>
                                        </div>
                                        <Switch v-if="r.chiave === 'salita'" :id="`interruttore-${r.chiave}`" v-model="salitaAvanti" :disabled="!puo_modificare" data-testid="interruttore-salita" />
                                        <Switch v-else :id="`interruttore-${r.chiave}`" v-model="suggerisce" :disabled="!puo_modificare" data-testid="interruttore-azione" />
                                    </div>
                                </div>
                            </div>

                            <ul v-if="errori.length" class="mt-4 text-xs text-rose-700 dark:text-rose-300 list-disc pl-4" data-testid="errori">
                                <li v-for="m in errori" :key="m">{{ m }}</li>
                            </ul>

                            <div class="mt-6 flex flex-col gap-2 border-t border-slate-100 pt-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    <template v-if="puo_modificare">Aplica solo para este condominio desde el momento en que guardas.</template>
                                    <template v-else>Solo puede modificarlas quien tenga permisos para editar el condominio.</template>
                                </p>
                                <Button v-if="puo_modificare" size="sm" class="h-9 w-full sm:w-auto" :disabled="!cambiate || inCorso" data-testid="salva" @click="salva">
                                    <Loader2 v-if="inCorso" class="mr-1 h-4 w-4 animate-spin" /> Guardar
                                </Button>
                            </div>
                        </section>

                        <!-- Le assemblee: le teste nel caso misto -->
                        <section v-if="assemblee" class="bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800/80 rounded-xl shadow-sm p-6 lg:p-8 text-sm" data-testid="sezione-assemblee">
                            <h3 class="text-base font-bold text-slate-900 dark:text-white">Asambleas</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 max-w-3xl">Cómo cuenta la sala los votos por persona en este condominio. Aplica solo aquí.</p>
                            <div class="mt-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border rounded-lg p-4 dark:border-slate-800" data-testid="riga-teste">
                                <div class="flex-1">
                                    <div class="flex items-center gap-1.5 mb-1">
                                        <label for="interruttore-teste" class="block text-sm font-medium leading-none text-slate-900 dark:text-white" data-testid="titolo-teste">Un solo voto para quien también tiene una copropiedad</label>
                                        <TooltipProvider :delay-duration="200">
                                            <Tooltip>
                                                <TooltipTrigger as-child>
                                                    <span tabindex="0" role="img" :aria-label="ESEMPIO_TESTE" data-testid="info-teste"
                                                        class="inline-flex items-center text-slate-400 hover:text-slate-600 dark:text-slate-500 dark:hover:text-slate-300 cursor-help rounded focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400">
                                                        <Info class="w-3.5 h-3.5" />
                                                    </span>
                                                </TooltipTrigger>
                                                <TooltipContent class="max-w-80 text-xs leading-snug"><p>{{ ESEMPIO_TESTE }}</p></TooltipContent>
                                            </Tooltip>
                                        </TooltipProvider>
                                    </div>
                                    <p class="text-sm text-muted-foreground">Desactivado (por defecto): dos votos, la persona por sus unidades individuales y la unidad en copropiedad aparte. Activado: un solo voto.</p>
                                    <p class="mt-2 rounded-md bg-slate-50 px-2.5 py-1.5 text-xs leading-snug text-slate-700 dark:bg-slate-800/50 dark:text-slate-300" data-testid="adesso-teste">{{ adessoDelleTeste }}</p>
                                    <p v-if="assemblee.ferma" class="mt-2 text-xs text-amber-800 dark:text-amber-300" data-testid="ferma-teste">{{ assemblee.ferma }} La sala cuenta con la regla fijada al inicio.</p>
                                </div>
                                <Switch id="interruttore-teste" v-model="unaTesta" :disabled="testeFerme" data-testid="interruttore-teste" />
                            </div>
                            <ul class="mt-4 list-disc space-y-0.5 pl-4 text-xs text-slate-600 dark:text-slate-400" data-testid="da-sapere">
                                <li>Las copropiedades originadas por títulos distintos se contabilizan por separado en la asamblea: quien tiene una unidad individual y otra en copropiedad cuenta dos veces, una por cada título.</li>
                                <li>Cada propietario representa un voto; cada unidad en copropiedad designa un representante común.</li>
                                <li>Por defecto son dos votos. Si el reglamento interno del condominio establece un solo voto por persona, activa el interruptor.</li>
                                <li>El cambio queda registrado en el historial de modificaciones.</li>
                            </ul>
                            <div class="mt-6 flex flex-col gap-2 border-t border-slate-100 pt-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
                                <p class="text-xs text-slate-500 dark:text-slate-400">Aplica solo para este condominio desde el momento en que guardas.</p>
                                <Button v-if="puo_modificare" size="sm" class="h-9 w-full sm:w-auto" :disabled="!testeCambiate || testeInCorso || testeFerme" data-testid="salva-teste" @click="salvaLeTeste">
                                    <Loader2 v-if="testeInCorso" class="mr-1 h-4 w-4 animate-spin" /> Guardar
                                </Button>
                            </div>
                        </section>
                    </div>
                </StrutturaLayout>
            </div>
        </div>
        <ImpostazioniCondominioGuide v-model:open="mostraGuida" />
    </GestionaleLayout>
</template>
