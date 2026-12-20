<!--
SPDX-License-Identifier: AGPL-3.0-or-later
Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
-->
<!--
  La pagina «Registri» delle impostazioni (fino alla 1.12.0-beta.13 «Audit & Logs»): la scheda «Email», il registro delle email inviate, e la scheda
  «Errori» (1.12.0-beta.14, decisione 698; bozza approvata docs/design/beta14_pagine_errore_grafica_bozza.html, scene 7–9), con il dettaglio di un errore
  nella sua finestra e «Guida» nel cassetto. La scheda si cambia senza ricaricare la pagina: una visita parziale che chiede solo le sue props.
-->
<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { useDebounceFn } from '@vueuse/core';
import {
    Mail,
    Search,
    CheckCircle2,
    FileText,
    AlertCircle,
    Activity,
    RotateCcw,
    Calendar as CalendarIcon,
    Bug,
    Search as SearchIcon,
    Send,
    ShieldCheck,
} from 'lucide-vue-next';
import SchedaErrori from '@/components/impostazioni/errori/SchedaErrori.vue';
import FinestraDellErrore from '@/components/impostazioni/errori/FinestraDellErrore.vue';
import RegistriGuide from '@/components/guides/RegistriGuide.vue';
import { etichettaNuovi, type DettaglioErrore, type FiltriErrori, type RigaErrore } from '@/lib/impostazioni/errori';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { Calendar } from '@/components/ui/calendar';
import PageHeaderGuide, { type GuideItem } from '@/components/PageHeaderGuide.vue';
import { parseDate } from '@internationalized/date';
import { trans } from 'laravel-vue-i18n';
import type { BreadcrumbItem } from '@/types';

// Props
const props = withDefaults(defineProps<{
    mailLogs: any;
    filters?: {
        search?: string;
        status?: string;
        mailer?: string;
        date_from?: string;
        date_to?: string;
        per_page?: number;
    };
    availableMailers?: string[];
    scheda?: 'email' | 'errori';
    erroriNuovi?: number;
    errori?: { data: RigaErrore[]; total: number; current_page: number; last_page: number; links: Array<{ url: string | null; label: string; active: boolean }> };
    erroriFiltri?: FiltriErrori;
    dettaglio?: DettaglioErrore | null;
    codiceNonTrovato?: string | null;
}>(), {
    filters: () => ({ search: '', status: 'tutti', mailer: 'tutti', date_from: '', date_to: '', per_page: 10 }),
    availableMailers: () => [],
    scheda: 'email',
    erroriNuovi: 0,
    errori: undefined,
    erroriFiltri: () => ({ cerca: '', stato: 'tutti', dal: '', al: '', per_page: 10 }),
    dettaglio: null,
    codiceNonTrovato: null,
});

// La scheda aperta e la finestra del dettaglio di un errore. «Apri» chiede solo il dettaglio (e il numero dei nuovi, che aprendolo cala); l'indirizzo
// tiene l'errore aperto, così un collegamento (il compito della Action inbox, l'email) porta dritto alla finestra.
const mostraGuida = ref(false);
const finestraAperta = ref(props.scheda === 'errori' && props.dettaglio !== null);
const cartellinoNuovi = computed(() => etichettaNuovi(props.erroriNuovi ?? 0));

function vaiAllaScheda(scheda: 'email' | 'errori') {
    if (scheda === props.scheda) return;
    router.get(route('logs.index'), scheda === 'errori' ? { scheda: 'errori' } : {}, {
        only: scheda === 'errori' ? ['scheda', 'errori', 'erroriFiltri', 'codiceNonTrovato', 'erroriNuovi'] : ['scheda', 'mailLogs', 'filters', 'availableMailers'],
        preserveScroll: true,
        replace: true,
    });
}

function apriErrore(id: number) {
    router.get(route('logs.index'), { ...(props.erroriFiltri?.cerca ? { cerca: props.erroriFiltri.cerca } : {}), scheda: 'errori', errore: id }, {
        only: ['dettaglio', 'erroriNuovi', 'errori'],
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onSuccess: () => (finestraAperta.value = true),
    });
}

function cambiaFinestra(aperta: boolean) {
    finestraAperta.value = aperta;
}

// Stato filtri
const search = ref(props.filters.search || '');
const status = ref(props.filters.status || 'tutti');
const mailer = ref(props.filters.mailer || 'tutti');
const dateFrom = ref(props.filters.date_from || '');
const dateTo = ref(props.filters.date_to || '');
const perPage = ref(String(props.filters.per_page || 10));

const apertoDal = ref(false);
const apertoAl = ref(false);

function applyFilters() {
    router.get(route('logs.index'), {
        search: search.value || undefined,
        status: status.value !== 'tutti' ? status.value : undefined,
        mailer: mailer.value !== 'tutti' ? mailer.value : undefined,
        date_from: dateFrom.value || undefined,
        date_to: dateTo.value || undefined,
        per_page: perPage.value !== '10' ? perPage.value : undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

const handleSearch = useDebounceFn(() => {
    applyFilters();
}, 300);

watch(search, () => {
    handleSearch();
});

function selezionaDal(val: any) {
    dateFrom.value = val ? val.toString() : '';
    apertoDal.value = false;
    applyFilters();
}

function selezionaAl(val: any) {
    dateTo.value = val ? val.toString() : '';
    apertoAl.value = false;
    applyFilters();
}

function cambioStato(val: any) {
    status.value = val;
    applyFilters();
}

function cambioMailer(val: any) {
    mailer.value = val;
    applyFilters();
}

function cambioPerPage(val: any) {
    perPage.value = val;
    applyFilters();
}

const haFiltriAttivi = computed(() => {
    return (
        search.value.trim() !== '' ||
        status.value !== 'tutti' ||
        mailer.value !== 'tutti' ||
        dateFrom.value !== '' ||
        dateTo.value !== '' ||
        perPage.value !== '10'
    );
});

function azzeraFiltri() {
    search.value = '';
    status.value = 'tutti';
    mailer.value = 'tutti';
    dateFrom.value = '';
    dateTo.value = '';
    perPage.value = '10';
    applyFilters();
}

function parseIsoDate(iso: string) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(iso)) return undefined;
    try {
        return parseDate(iso);
    } catch {
        return undefined;
    }
}

function formattaDataBreve(iso: string): string {
    const parti = iso.split('-');
    if (parti.length !== 3) return iso;
    return `${parti[2]}/${parti[1]}/${parti[0]}`;
}

const etichettaStato = computed(() => {
    if (status.value === 'sent') return 'Enviado';
    if (status.value === 'logged') return 'No enviado';
    if (status.value === 'failed') return 'Fallido';
    return 'Todos los estados';
});

const etichettaMailer = computed(() => {
    if (mailer.value === 'phpmail') return 'Correo del hosting';
    if (mailer.value !== 'tutti') return mailer.value.toUpperCase();
    return 'Todos los controladores';
});

// Breadcrumbs e Guide
const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    {
        title: trans('impostazioni.label.settings'),
        href: '/impostazioni',
    },
    {
        title: 'Registros',
        href: '/logs',
    },
]);

// Le tre card in alto seguono la scheda (bozza, scena 7): con «Errori» il codice, gli avvisi e il rapporto.
const guideDegliErrori: GuideItem[] = [
    {
        title: 'El código',
        description: 'Seis caracteres, iguales en la página de error y aquí: escríbelo en la búsqueda y el error se abrirá.',
        icon: SearchIcon,
        colorVariant: 'blue',
    },
    {
        title: 'Los avisos',
        description: 'Un propietario o colaborador te avisa desde la página de error: lo encuentras aquí y en la bandeja de acciones.',
        icon: Send,
        colorVariant: 'amber',
    },
    {
        title: 'El informe',
        description: 'Cópialo o descárgalo para quien te dé soporte. Sin contraseñas, sin datos de formularios ni valores de consultas; los nombres en los mensajes pueden permanecer: revísalo antes de enviarlo.',
        icon: ShieldCheck,
        colorVariant: 'emerald',
    },
];

const pageGuides = computed<GuideItem[]>(() => props.scheda === 'errori' ? guideDegliErrori : [
    {
        title: 'Registro de envíos',
        description: 'Registra todos los correos generados por el programa hacia propietarios y colaboradores.',
        icon: Mail,
        colorVariant: 'blue' as const,
    },
    {
        title: 'Diagnóstico de envíos fallidos',
        description: 'Si un correo no sale o el servidor rechaza la conexión, el motivo aparece debajo del destinatario.',
        icon: AlertCircle,
        colorVariant: 'amber' as const,
    },
    {
        title: 'Estado de entrega',
        description: 'Verifica si los mensajes fueron enviados (sent) o solo registrados en el log al no haber servidor SMTP.',
        icon: CheckCircle2,
        colorVariant: 'emerald' as const,
    },
]);

// Helper Formattazione Data
const formatDate = (dateString: string) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleString('it-IT', {
        day: '2-digit', month: '2-digit', year: 'numeric',
        hour: '2-digit', minute: '2-digit'
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="[]">
        <Head title="Registros" />

        <div class="px-4 py-6 space-y-6">
            <PageHeaderGuide
                page-title="Registros"
                page-subtitle="Los correos que ha enviado el programa, con el motivo de los no enviados, y los errores registrados, con el código para localizarlos."
                :icon="Activity"
                :guides="pageGuides"
                :breadcrumbs="breadcrumbs"
                back-url="/impostazioni"
                :back-text="trans('impostazioni.label.settings')"
                :video-url="null"
                has-text-guide
                @open-text-guide="mostraGuida = true"
            />
            <RegistriGuide v-model:open="mostraGuida" />

            <!-- Scheda e barra filtri -->
            <div class="border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-slate-950 overflow-hidden shadow-sm p-4 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <!-- Le due schede: «Email» e «Errori» (1.12.0-beta.14). «Attività Sistema» non c'è finché non ha dati (Coda 465). -->
                    <nav class="grid w-full grid-cols-2 gap-1.5 rounded-lg bg-slate-50 p-1.5 shadow-sm ring-1 ring-black/5 dark:bg-card sm:inline-flex sm:w-auto">
                        <Button
                            variant="ghost"
                            data-testid="scheda-email"
                            class="justify-center gap-2 sm:justify-start"
                            :class="props.scheda === 'email' ? 'bg-white shadow-sm dark:bg-slate-900' : 'text-slate-500'"
                            @click="vaiAllaScheda('email')"
                        >
                            <Mail class="h-4 w-4" :class="props.scheda === 'email' ? 'text-primary' : ''" />
                            Correos
                            <Badge variant="secondary" class="ml-1 h-5 px-1.5 text-xs pointer-events-none tabular-nums">
                                {{ props.mailLogs?.total ?? 0 }}
                            </Badge>
                        </Button>
                        <Button
                            variant="ghost"
                            data-testid="scheda-errori"
                            class="justify-center gap-2 sm:justify-start"
                            :class="props.scheda === 'errori' ? 'bg-white shadow-sm dark:bg-slate-900' : 'text-slate-500'"
                            @click="vaiAllaScheda('errori')"
                        >
                            <Bug class="h-4 w-4" :class="props.scheda === 'errori' ? 'text-primary' : ''" />
                            Errores
                            <span v-if="cartellinoNuovi" data-testid="errori-nuovi"
                                class="ml-1 inline-flex h-5 items-center rounded-md border border-rose-200 bg-rose-50 px-1.5 text-xs font-medium tabular-nums text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300">
                                {{ cartellinoNuovi }}
                            </span>
                        </Button>
                    </nav>

                    <span v-if="props.scheda === 'errori'" class="text-xs text-muted-foreground">Se conservan 90 días.</span>

                    <Button
                        v-if="props.scheda === 'email' && haFiltriAttivi"
                        type="button"
                        variant="ghost"
                        size="sm"
                        class="h-8 px-2.5 text-xs text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 self-end sm:self-auto gap-1.5"
                        @click="azzeraFiltri"
                    >
                        <RotateCcw class="w-3.5 h-3.5" />
                        <span>Limpiar filtros</span>
                    </Button>
                </div>

                <SchedaErrori v-if="props.scheda === 'errori' && props.errori" :errori="props.errori" :filtri="props.erroriFiltri"
                    :codice-non-trovato="props.codiceNonTrovato ?? null" @apri="apriErrore" @mostra="finestraAperta = props.dettaglio !== null" />

                <div v-if="props.scheda === 'email'" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 items-end pt-2 border-t border-slate-100 dark:border-slate-800">
                    <!-- Destinatario o oggetto -->
                    <div class="space-y-1">
                        <label class="text-xs font-medium text-muted-foreground">Destinatario o asunto</label>
                        <div class="relative w-full">
                            <Search class="absolute left-2.5 top-2 h-4 w-4 text-muted-foreground" />
                            <Input 
                                v-model="search" 
                                placeholder="Buscar..." 
                                class="pl-8 h-8 text-xs bg-white dark:bg-gray-950" 
                            />
                        </div>
                    </div>

                    <!-- Stato -->
                    <div class="space-y-1">
                        <label class="text-xs font-medium text-muted-foreground">Estado</label>
                        <Select :model-value="status" @update:model-value="cambioStato">
                            <SelectTrigger class="w-full h-8 text-xs">
                                <SelectValue>{{ etichettaStato }}</SelectValue>
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="tutti">Todos los estados</SelectItem>
                                <SelectItem value="sent">Enviado</SelectItem>
                                <SelectItem value="logged">No enviado (log)</SelectItem>
                                <SelectItem value="failed">Fallido</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <!-- Driver / Mailer -->
                    <div class="space-y-1">
                        <label class="text-xs font-medium text-muted-foreground">Controlador</label>
                        <Select :model-value="mailer" @update:model-value="cambioMailer">
                            <SelectTrigger class="w-full h-8 text-xs">
                                <SelectValue>{{ etichettaMailer }}</SelectValue>
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="tutti">Todos los controladores</SelectItem>
                                <SelectItem value="smtp">SMTP</SelectItem>
                                <SelectItem value="log">LOG</SelectItem>
                                <SelectItem value="sendmail">SENDMAIL</SelectItem>
                                <SelectItem value="phpmail">Correo del hosting</SelectItem>
                                <template v-for="m in props.availableMailers" :key="m">
                                    <SelectItem v-if="!['smtp', 'log', 'sendmail', 'phpmail'].includes(m.toLowerCase())" :value="m">
                                        {{ m.toUpperCase() }}
                                    </SelectItem>
                                </template>
                            </SelectContent>
                        </Select>
                    </div>

                    <!-- Dal -->
                    <div class="space-y-1">
                        <label class="text-xs font-medium text-muted-foreground">Desde</label>
                        <Popover v-model:open="apertoDal">
                            <PopoverTrigger as-child>
                                <button
                                    type="button"
                                    class="flex h-8 w-full items-center justify-between rounded-md border border-input bg-background px-3 py-1 text-xs ring-offset-background focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 text-start tabular-nums"
                                    :class="!dateFrom && 'text-muted-foreground'"
                                >
                                    <span class="truncate">{{ dateFrom ? formattaDataBreve(dateFrom) : 'dd/mm/aaaa' }}</span>
                                    <CalendarIcon class="h-3.5 w-3.5 opacity-50 shrink-0 ml-1.5" />
                                </button>
                            </PopoverTrigger>
                            <PopoverContent class="w-auto p-0" align="start">
                                <Calendar
                                    :model-value="parseIsoDate(dateFrom)"
                                    locale="es-ES"
                                    initial-focus
                                    @update:model-value="selezionaDal"
                                />
                            </PopoverContent>
                        </Popover>
                    </div>

                    <!-- Al -->
                    <div class="space-y-1">
                        <label class="text-xs font-medium text-muted-foreground">Hasta</label>
                        <Popover v-model:open="apertoAl">
                            <PopoverTrigger as-child>
                                <button
                                    type="button"
                                    class="flex h-8 w-full items-center justify-between rounded-md border border-input bg-background px-3 py-1 text-xs ring-offset-background focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 text-start tabular-nums"
                                    :class="!dateTo && 'text-muted-foreground'"
                                >
                                    <span class="truncate">{{ dateTo ? formattaDataBreve(dateTo) : 'dd/mm/aaaa' }}</span>
                                    <CalendarIcon class="h-3.5 w-3.5 opacity-50 shrink-0 ml-1.5" />
                                </button>
                            </PopoverTrigger>
                            <PopoverContent class="w-auto p-0" align="start">
                                <Calendar
                                    :model-value="parseIsoDate(dateTo)"
                                    locale="es-ES"
                                    initial-focus
                                    @update:model-value="selezionaAl"
                                />
                            </PopoverContent>
                        </Popover>
                    </div>
                </div>
            </div>

            <FinestraDellErrore :dettaglio="props.dettaglio ?? null" :open="finestraAperta" @update:open="cambiaFinestra" />

            <!-- Tabella log e paginazione -->
            <div v-if="props.scheda === 'email'" class="w-full shadow ring-1 ring-black/5 md:rounded-lg p-4 bg-white dark:bg-card">
                <section class="w-full space-y-4">
                    <div class="rounded-md border">
                        <Table>
                            <TableHeader>
                                <TableRow class="bg-muted/50">
                                    <TableHead class="w-[60px] text-center">Estado</TableHead>
                                    <TableHead>Destinatario</TableHead>
                                    <TableHead class="hidden md:table-cell">Asunto</TableHead>
                                    <TableHead class="hidden lg:table-cell">Controlador</TableHead>
                                    <TableHead class="text-right whitespace-nowrap">Fecha de envío</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-for="log in mailLogs.data" :key="log.id" class="hover:bg-muted/50">
                                    <TableCell class="text-center p-2">
                                        <!-- La posta dell'hosting (Coda 720): l'hosting dice solo se ha preso l'email, non se è arrivata. -->
                                        <div v-if="log.status === 'sent' && log.mailer === 'phpmail'" data-presa-dall-hosting
                                             title="El hosting aceptó el correo: no se sabe si llegó al destinatario."
                                             class="inline-flex flex-col items-center justify-center rounded-full text-green-600">
                                            <CheckCircle2 class="w-4 h-4" />
                                            <span class="text-xs leading-tight">Aceptado por el hosting</span>
                                        </div>
                                        <div v-else-if="log.status === 'sent'" class="inline-flex items-center justify-center w-8 h-8 rounded-full text-green-600">
                                            <CheckCircle2 class="w-4 h-4" />
                                        </div>
                                        <!-- Senza un server di posta (trasporto log) il messaggio non è partito: lo dice il registro, come la guida della posta. -->
                                        <div v-else-if="log.status === 'logged'" data-non-partita
                                             title="No hay ningún servidor de correo configurado: el mensaje solo se registró, no se envió."
                                             class="inline-flex flex-col items-center justify-center rounded-full text-blue-600">
                                            <FileText class="w-4 h-4" />
                                            <span class="text-xs leading-tight">No enviado</span>
                                        </div>
                                        <div v-else class="inline-flex items-center justify-center w-8 h-8 rounded-full text-red-600">
                                            <AlertCircle class="w-4 h-4" />
                                        </div>
                                    </TableCell>
                                    <TableCell class="font-medium text-sm">
                                        {{ log.recipient }}
                                        <!-- Coda 121: il motivo di un invio fallito, sotto il destinatario (si legge anche con «Oggetto» e «Driver» nascosti). -->
                                        <div v-if="log.error_message" data-motivo-invio :title="log.error_message"
                                             class="mt-0.5 max-w-[420px] break-words text-xs font-normal text-red-600 dark:text-red-400">
                                            {{ log.error_message }}
                                        </div>
                                    </TableCell>
                                    <TableCell class="hidden md:table-cell text-sm max-w-[250px]">
                                        <div class="truncate" :title="log.subject">{{ log.subject }}</div>
                                    </TableCell>
                                    <TableCell class="hidden lg:table-cell">
                                        <Badge variant="outline" :class="['text-xs', log.mailer === 'phpmail' ? '' : 'uppercase']">{{ log.mailer === 'phpmail' ? 'Correo del hosting' : log.mailer }}</Badge>
                                    </TableCell>
                                    <TableCell class="text-right text-xs text-muted-foreground whitespace-nowrap tabular-nums">
                                        {{ formatDate(log.sent_at) }}
                                    </TableCell>
                                </TableRow>
                                
                                <TableRow v-if="mailLogs.data.length === 0">
                                    <TableCell colspan="5" class="h-32 text-center text-muted-foreground">
                                        <div class="flex flex-col items-center gap-2">
                                            <Mail class="w-8 h-8 opacity-20" />
                                            <span>No se encontraron registros de correo</span>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>

                    <!-- Paginazione e righe per pagina -->
                    <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-2">
                        <div class="flex items-center gap-3 text-xs text-muted-foreground">
                            <span v-if="mailLogs.links && mailLogs.links.length > 3">
                                Pág. {{ mailLogs.current_page }} de {{ mailLogs.last_page }}
                            </span>
                            <span v-if="mailLogs.total !== undefined" class="tabular-nums">
                                ({{ mailLogs.total }} {{ mailLogs.total === 1 ? 'correo' : 'correos' }})
                            </span>
                            <div class="flex items-center gap-1.5 ml-2">
                                <span>Filas:</span>
                                <Select :model-value="perPage" @update:model-value="cambioPerPage">
                                    <SelectTrigger class="h-7 w-16 text-xs tabular-nums">
                                        <SelectValue>{{ perPage }}</SelectValue>
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="10">10</SelectItem>
                                        <SelectItem value="25">25</SelectItem>
                                        <SelectItem value="50">50</SelectItem>
                                        <SelectItem value="100">100</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div v-if="mailLogs.links && mailLogs.links.length > 3" class="flex gap-1">
                            <!-- Coda 464: «precedente» e «successiva» si riconoscono dalla posizione, perché l'etichetta arriva nella lingua dell'applicazione
                                 (e con le entità HTML); senza un indirizzo (prima e ultima pagina) non sono un collegamento. -->
                            <Button 
                                v-for="(link, i) in mailLogs.links" :key="i"
                                :as="link.url ? Link : 'button'" 
                                :href="link.url ?? undefined" 
                                :variant="link.active ? 'default' : 'outline'"
                                size="icon"
                                class="h-8 w-8"
                                :disabled="!link.url"
                                v-html="i === 0 ? '<' : i === mailLogs.links.length - 1 ? '>' : link.label"
                            />
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
