<!--
SPDX-License-Identifier: AGPL-3.0-or-later
Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
-->
<script setup lang="ts">
/**
 * La scheda «La posta dello studio» (decisioni 572 e delle due schede): a che cosa serve, un avviso solo quando c'è qualcosa da fare, i campi di sempre già in
 * vista e in fondo la barra con «Prova l'invio» e «Salva la posta», che resta a portata mentre si scorre. Lo stato in una parola sta nella card in alto, non qui.
 *
 * Il modulo è quello di sempre (Coda 311): i campi ricevuti, la password vuota, che con il campo vuoto resta quella salvata e parte solo verso il suo
 * server. La prova usa i valori che si vedono, anche non salvati, e non li salva; con la password da ridigitare la finestra della conferma si apre sulla
 * pagina e la prova riparte con gli stessi dati (Coda 404). Dove la posta la prepara chi gestisce l'installazione il modulo non c'è.
 *
 * La password salvata che non si legge più, perché la chiave dell'installazione è cambiata (Coda 760), si dice in testa, con il pulsante che porta al campo.
 */
import { computed, nextTick, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import vSelect from 'vue-select';
import 'vue-select/dist/vue-select.css';
import { Eye, EyeOff, Globe, KeyRound, Lightbulb, Loader2, Save, Send, Server, Terminal, TriangleAlert } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Switch } from '@/components/ui/switch';
import InputError from '@/components/InputError.vue';
import { confermaPoiRiprova } from '@/composables/useConfermaPassword';
import EsitoDellaProva from './EsitoDellaProva.vue';
import EtichettaConEsempio from './EtichettaConEsempio.vue';
import { adessoNellOraDelloStudio, esitoDallErrore, mittenteFuoriDalSito, type EsitoDellaProva as Esito } from './aiuti';
import type { CampoDaCorreggere, CasellaDellaPosta, ImpostazioniDellaPosta, RispostaDellaProva } from './tipi';

const props = defineProps<{
    settings: ImpostazioniDellaPosta;
    passwordSet?: boolean;
    /** La password salvata c'è, ma con la chiave di adesso non si legge (Coda 760). */
    passwordIlleggibile?: boolean;
    casella: CasellaDellaPosta;
    /** L'indirizzo proposto per la prova: quello di chi è collegato. */
    destinatarioDiSerie?: string;
}>();

const form = useForm({
    mail_enabled: props.settings?.mail_enabled ?? false,
    mail_driver: props.settings?.mail_driver ?? 'smtp',
    mail_host: props.settings?.mail_host ?? '',
    mail_port: props.settings?.mail_port ?? '',
    mail_username: props.settings?.mail_username ?? '',
    mail_password: '',
    mail_encryption: props.settings?.mail_encryption ?? 'tls',
    mail_from_address: props.settings?.mail_from_address ?? '',
    mail_from_name: props.settings?.mail_from_name ?? '',
});

const CIFRATURE = [
    { valore: 'tls', etichetta: 'TLS', nota: 'con el puerto 587' },
    { valore: 'ssl', etichetta: 'SSL', nota: 'con el puerto 465' },
    { valore: 'null', etichetta: 'Ninguno', nota: 'solo en una red interna' },
];

const MODI = [
    { valore: 'smtp', titolo: 'Un servidor de correo (SMTP)', testo: 'Recomendado: el servidor de tu buzón, con usuario y contraseña.', icona: Server },
    { valore: 'phpmail', titolo: 'Correo del hosting', testo: 'Para Altervista y similares, que bloquean servidores externos.', icona: Globe },
    { valore: 'sendmail', titolo: 'Correo del servidor (Sendmail)', testo: 'Solo en un servidor dedicado, con el correo ya configurado por quien lo gestiona.', icona: Terminal },
];

const mostraPassword = ref(false);
const destinatario = ref(props.destinatarioDiSerie ?? '');
const inProva = ref(false);
const esito = ref<Esito | null>(null);
const riquadroEsito = ref<HTMLElement | null>(null);

const smtp = computed(() => form.mail_driver === 'smtp');
/** La posta dell'hosting (la funzione mail() di PHP, Coda 720): solo il mittente; l'avviso se è di un altro dominio rispetto al sito. */
const hosting = computed(() => form.mail_driver === 'phpmail');
const fuoriDalSito = computed(() => hosting.value && mittenteFuoriDalSito(form.mail_from_address, typeof window === 'undefined' ? '' : window.location.hostname));
const nonAndata = computed(() => props.casella.stato === 'non_andata' && props.casella.ultima_prova !== null);
/** La password salvata non è stata accettata: il campo si segna, e la riga sotto lo dice. */
const passwordRifiutata = computed(() => !esito.value && nonAndata.value && props.casella.ultima_prova?.motivo?.chiave === 'accesso');
/** La password da scrivere di nuovo si dice solo dove c'è un campo per farlo: casella accesa e server SMTP. */
const passwordDaScrivereDiNuovo = computed(() => !!props.passwordIlleggibile && form.mail_enabled && smtp.value);
const adessoDelloInterruttore = computed(() => form.mail_enabled
    ? 'Ahora: activado. Los correos salen desde este buzón.'
    : 'Ahora: desactivado. Los correos salen con el correo configurado en el servidor, si existe; si no, quedan anotados en el registro del programa.');

const ID_DEL_CAMPO: Record<string, string> = {
    password: 'posta-password', porta: 'posta-porta', server: 'posta-server', utente: 'posta-utente', cifratura: 'posta-cifratura',
    mittente: 'posta-mittente', prova: 'posta-prova',
};

/** L'azione di un avviso porta al campo da correggere, in mezzo allo schermo: la barra in fondo non lo deve coprire. */
async function correggi(campo: CampoDaCorreggere | 'prova') {
    if (campo === 'password') form.mail_password = '';
    await nextTick();
    const el = document.getElementById(ID_DEL_CAMPO[campo]);
    el?.scrollIntoView?.({ block: 'center' });
    el?.focus();
}

function salva() {
    form.post(route('admin.settings.mail.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset('mail_password'),
    });
}

async function provaLInvio() {
    if (!destinatario.value) return;
    // Il corpo si compone una volta: la prova rifatta dopo la conferma della password manda gli stessi dati.
    await inviaProva({ ...form.data(), test_email: destinatario.value });
}

async function inviaProva(corpo: Record<string, unknown>) {
    inProva.value = true;
    esito.value = null;
    const verso = String(corpo.test_email ?? '');
    try {
        const risposta = await axios.post(route('admin.settings.mail.test'), corpo);
        if (risposta.data?.success) {
            esito.value = { andata: true, quando: adessoNellOraDelloStudio(), destinatario: verso, motivo: null, testo: null, suggerimento: null };
        }
    } catch (errore: unknown) {
        const e = errore as { response?: { status?: number; data?: RispostaDellaProva } };
        // La password va ridigitata (Coda 404): la finestra si apre su questa pagina e la prova riparte da sola.
        if (confermaPoiRiprova(e.response?.status, () => inviaProva(corpo))) return;
        esito.value = esitoDallErrore(e.response?.status, e.response?.data, verso);
    } finally {
        inProva.value = false;
    }
    // Il pulsante della prova sta in fondo allo schermo, l'esito in fondo ai campi: lo si porta in vista.
    await nextTick();
    riquadroEsito.value?.scrollIntoView?.({ block: 'nearest' });
    // La card in alto segue la prova ricordata dal server.
    router.reload({ only: ['caselle', 'invii'] });
}

defineExpose({ form, esito, destinatario, provaLInvio, inProva });
</script>

<template>
    <div data-testid="casella-posta">
        <div class="flex flex-col gap-2.5 px-4 pt-4 sm:px-5">
            <p class="text-sm text-slate-500 dark:text-slate-400">Para los correos habituales: avisos de cuotas, recordatorios de pago, recibos, comunicados, invitaciones al portal.</p>
            <p v-if="casella.sola_lettura" class="mb-4 rounded-md bg-slate-100 px-3 py-2 text-sm leading-snug text-slate-700 dark:bg-slate-800/60 dark:text-slate-300"
                data-testid="posta-pronta">{{ casella.adesso }}</p>
            <p v-else-if="casella.consiglio" class="flex items-start gap-1.5 rounded-md border border-sky-200 bg-sky-50 px-3 py-2 text-xs leading-snug text-sky-900 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-200"
                data-testid="consiglio-casella"><Lightbulb class="mt-px h-3.5 w-3.5 shrink-0" /> {{ casella.consiglio }}</p>
        </div>

        <form v-if="!casella.sola_lettura" data-testid="modulo-posta" @submit.prevent="salva">
            <div class="flex flex-col gap-3.5 px-4 pt-3.5 pb-4 sm:px-5">
                <div v-if="passwordDaScrivereDiNuovo" class="flex flex-col gap-2 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900 sm:flex-row sm:items-center sm:justify-between dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                    <p class="flex items-start gap-1.5" role="status" data-testid="password-illeggibile">
                        <TriangleAlert class="mt-0.5 h-3.5 w-3.5 shrink-0" /> La contraseña guardada ya no se puede leer: la clave de esta instalación ha cambiado. Escríbela de nuevo y guarda.
                    </p>
                    <Button type="button" size="sm" variant="outline" class="h-8 shrink-0" data-testid="riscrivi-password-posta" @click="correggi('password')">Volver a escribir la contraseña</Button>
                </div>

                <EsitoDellaProva v-if="nonAndata && !esito && casella.ultima_prova" casella="posta" :andata="false" :quando="casella.ultima_prova.quando"
                    :destinatario="casella.ultima_prova.destinatario" :motivo="casella.ultima_prova.motivo" :testo="casella.ultima_prova.testo"
                    :puo-riprovare="!!destinatario" @correggi="correggi" @riprova="provaLInvio" />

                <div class="flex items-start gap-3.5 rounded-lg border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-950">
                    <div class="min-w-0 flex-1">
                        <EtichettaConEsempio per="posta-accesa" testo="Enviar correo desde este buzón"
                            esempio="Ejemplo: desactivado en una instalación nueva, un aviso de cuota no se envía y queda anotado en el registro del programa; útil mientras haces pruebas." />
                        <p class="text-sm text-slate-500 dark:text-slate-400">Desactivado, el programa usa el correo configurado en el servidor por quien lo instaló, si existe; si no existe,
                            los correos no salen y quedan anotados en el registro del programa.</p>
                        <p class="mt-2 rounded-md bg-slate-100 px-2.5 py-1.5 text-xs leading-snug text-slate-700 dark:bg-slate-800/60 dark:text-slate-300"
                            data-testid="adesso-interruttore">{{ adessoDelloInterruttore }}</p>
                    </div>
                    <Switch id="posta-accesa" v-model="form.mail_enabled" />
                </div>

                <template v-if="form.mail_enabled">
                    <div>
                        <EtichettaConEsempio testo="Cómo se envía" esempio="Ejemplo: con un buzón de tu dominio, como secretaria@estudiocosta.es, elige «Un servidor de correo»." />
                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                            <button v-for="m in MODI" :key="m.valore" type="button" :data-testid="`modo-${m.valore}`"
                                :class="['flex items-start gap-2.5 rounded-lg border bg-white px-3 py-2.5 text-left text-sm dark:bg-slate-950',
                                    form.mail_driver === m.valore ? 'border-slate-900 ring-1 ring-slate-900 dark:border-slate-200 dark:ring-slate-200' : 'border-slate-200 dark:border-slate-800']"
                                @click="form.mail_driver = m.valore">
                                <component :is="m.icona" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-slate-500" />
                                <span>
                                    <b class="block font-semibold text-slate-900 dark:text-slate-100">{{ m.titolo }}</b>
                                    <span class="text-xs leading-snug text-slate-500 dark:text-slate-400">{{ m.testo }}</span>
                                </span>
                            </button>
                        </div>
                    </div>

                    <template v-if="smtp">
                        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                            <div>
                                <EtichettaConEsempio per="posta-server" testo="Servidor de correo saliente"
                                    esempio="Ejemplo: smtp.estudiocosta.es. Lo encontrarás en las instrucciones de tu buzón, en el apartado «correo saliente» o «SMTP»." />
                                <Input id="posta-server" v-model="form.mail_host" type="text" autocomplete="off" class="bg-white text-sm dark:bg-slate-950" />
                                <InputError :message="form.errors.mail_host" />
                            </div>
                            <div>
                                <EtichettaConEsempio per="posta-porta" testo="Puerto" esempio="Ejemplo: 587 con TLS, o 465 con SSL." />
                                <Input id="posta-porta" v-model="form.mail_port" inputmode="numeric" class="bg-white text-sm tabular-nums dark:bg-slate-950" />
                                <InputError :message="form.errors.mail_port" />
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                            <div>
                                <EtichettaConEsempio per="posta-utente" testo="Usuario" esempio="Ejemplo: suele ser la dirección completa, secretaria@estudiocosta.es." />
                                <Input id="posta-utente" v-model="form.mail_username" type="text" autocomplete="off" class="bg-white text-sm dark:bg-slate-950" />
                            </div>
                            <div>
                                <EtichettaConEsempio per="posta-password" testo="Contraseña" />
                                <div class="relative">
                                    <Input id="posta-password" v-model="form.mail_password" :type="mostraPassword ? 'text' : 'password'" autocomplete="new-password"
                                        :class="['bg-white pr-10 text-sm dark:bg-slate-950', passwordRifiutata ? 'border-rose-500 ring-2 ring-rose-200 dark:ring-rose-900' : '']"
                                        :placeholder="passwordSet ? 'Déjalo vacío para mantener la guardada' : 'Escribe la contraseña del buzón'" />
                                    <button type="button" class="absolute top-2.5 right-3 text-slate-500 hover:text-slate-800 dark:hover:text-slate-200"
                                        :aria-label="mostraPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'" @click="mostraPassword = !mostraPassword">
                                        <EyeOff v-if="mostraPassword" class="h-4 w-4" /><Eye v-else class="h-4 w-4" />
                                    </button>
                                </div>
                                <InputError :message="form.errors.mail_password" />
                                <div class="mt-1.5 flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400" data-testid="stato-password-posta">
                                    <span :class="passwordSet
                                        ? 'inline-flex items-center gap-1 rounded-md border border-emerald-200 bg-emerald-50 px-2 py-0.5 font-medium text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300'
                                        : 'inline-flex items-center gap-1 rounded-md border border-amber-200 bg-amber-50 px-2 py-0.5 font-medium text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300'">
                                        <KeyRound class="h-3 w-3" /> {{ passwordSet ? 'Configurada' : passwordIlleggibile ? 'Por reescribir' : 'Por configurar' }}
                                    </span>
                                    <span v-if="passwordRifiutata">La guardada no fue aceptada: escribe una nueva.</span>
                                    <span v-else-if="passwordSet">Nunca se vuelve a mostrar: para cambiarla, escribe una nueva.</span>
                                </div>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                            <div class="menu-campo menu-casella">
                                <EtichettaConEsempio per="posta-cifratura" testo="Cifrado" esempio="Ejemplo: con el puerto 587 se elige TLS, con el 465 SSL." />
                                <v-select input-id="posta-cifratura" :options="CIFRATURE" label="etichetta" :reduce="(c: { valore: string }) => c.valore" :searchable="false"
                                    :clearable="false" :model-value="form.mail_encryption ?? 'null'" class="w-full bg-white text-sm dark:bg-slate-950"
                                    data-testid="cifratura-posta" @update:model-value="(v: string) => (form.mail_encryption = v)">
                                    <template #option="o">
                                        <span class="flex w-full justify-between gap-2"><span>{{ o.etichetta }}</span><span class="text-xs text-slate-500">{{ o.nota }}</span></span>
                                    </template>
                                </v-select>
                            </div>
                            <div>
                                <EtichettaConEsempio per="posta-mittente" testo="Dirección del remitente"
                                    esempio="Ejemplo: secretaria@estudiocosta.es. Es la dirección que ve el propietario cuando recibe el aviso de cuota." />
                                <Input id="posta-mittente" v-model="form.mail_from_address" type="email" class="bg-white text-sm dark:bg-slate-950" />
                                <InputError :message="form.errors.mail_from_address" />
                            </div>
                        </div>
                    </template>
                    <div v-else-if="hosting">
                        <p class="mb-3.5 rounded-md border border-sky-200 bg-sky-50 px-3 py-2 text-xs leading-snug text-sky-900 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-200"
                            data-testid="avviso-hosting">El hosting indica si aceptó el correo, no si llegó al destinatario. Altervista añade la dirección IP de quien lo envió.</p>
                        <EtichettaConEsempio per="posta-mittente" testo="Dirección del remitente"
                            esempio="Ejemplo: nombredetusitio@altervista.org, que activas en el panel de Altervista en el apartado «Alias Mail»." />
                        <Input id="posta-mittente" v-model="form.mail_from_address" type="email" class="bg-white text-sm dark:bg-slate-950" />
                        <InputError :message="form.errors.mail_from_address" />
                        <p v-if="fuoriDalSito" class="mt-1 flex items-start gap-1.5 text-xs text-amber-700 dark:text-amber-400" data-testid="mittente-fuori-dal-sito">
                            <TriangleAlert class="mt-px h-3.5 w-3.5 shrink-0" /> Con una dirección que no pertenece al sitio, los correos corren el riesgo de ir a spam o ser rechazados.
                        </p>
                        <p v-else class="mt-1 text-xs text-slate-500 dark:text-slate-400" data-testid="riga-mittente-hosting">
                            La de tu sitio, por ejemplo nombredetusitio@altervista.org.
                            {{ casella.risposte_allo_studio ? 'Las respuestas llegan a la administración.' : 'Para recibir las respuestas en la administración, escribe su correo en Configuración › Impresiones.' }}
                        </p>
                    </div>
                    <div v-else>
                        <EtichettaConEsempio per="posta-mittente" testo="Dirección del remitente"
                            esempio="Ejemplo: secretaria@estudiocosta.es. Es la dirección que ve el propietario cuando recibe el aviso de cuota." />
                        <Input id="posta-mittente" v-model="form.mail_from_address" type="email" class="bg-white text-sm dark:bg-slate-950" />
                        <InputError :message="form.errors.mail_from_address" />
                    </div>

                    <div>
                        <EtichettaConEsempio per="posta-nome" testo="Nombre del remitente"
                            esempio="Ejemplo: «Estudio Costa, administraciones». Es el nombre que ve el propietario junto a la dirección." />
                        <Input id="posta-nome" v-model="form.mail_from_name" type="text" class="bg-white text-sm dark:bg-slate-950" />
                    </div>

                    <div v-if="esito" ref="riquadroEsito" class="scroll-mb-40">
                        <EsitoDellaProva casella="posta" :hosting="hosting" :andata="esito.andata" :quando="esito.quando" :destinatario="esito.destinatario" :motivo="esito.motivo"
                            :testo="esito.testo" :suggerimento="esito.suggerimento" :puo-riprovare="!esito.andata && !!destinatario" @correggi="correggi" @riprova="provaLInvio" />
                    </div>
                </template>
            </div>

            <!-- La barra resta in fondo allo schermo mentre si scorrono i campi (dal tablet in su: al telefono coprirebbe mezzo schermo). -->
            <div class="z-10 flex flex-col gap-2 rounded-b-xl border-t border-slate-200 bg-white px-4 py-3 sm:sticky sm:bottom-0 sm:px-5 sm:shadow-[0_-6px_12px_-10px_rgba(15,23,42,0.25)] dark:border-slate-800 dark:bg-slate-950"
                data-testid="barra-posta">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <template v-if="form.mail_enabled">
                        <label for="posta-prova" class="shrink-0 text-sm font-medium text-slate-700 dark:text-slate-300">Probar envío a</label>
                        <Input id="posta-prova" v-model="destinatario" type="email" class="bg-white text-sm sm:max-w-xs dark:bg-slate-950" @keydown.enter.prevent="provaLInvio" />
                        <Button type="button" variant="outline" class="h-9 shrink-0 gap-2" :disabled="inProva || !destinatario" data-testid="prova-posta" @click="provaLInvio">
                            <Loader2 v-if="inProva" class="h-4 w-4 animate-spin" /><Send v-else class="h-4 w-4" /> Probar envío
                        </Button>
                    </template>
                    <Button type="submit" class="h-9 shrink-0 gap-2 sm:ml-auto" :disabled="form.processing" data-testid="salva-posta"><Save class="h-4 w-4" /> Guardar correo</Button>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ form.mail_enabled ? 'La prueba usa los valores que ves, aunque no los hayas guardado, y no los guarda. ' : '' }}Los cambios se aplican al guardar{{ smtp && form.mail_enabled ? '; la contraseña guardada solo se envía a este servidor' : '' }}.</p>
            </div>
        </form>
    </div>
</template>

<style scoped>
.menu-casella :deep(.vs__dropdown-toggle) {
    min-height: 2.25rem;
}
</style>
