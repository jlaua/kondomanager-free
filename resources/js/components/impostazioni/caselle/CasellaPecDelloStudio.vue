<!--
SPDX-License-Identifier: AGPL-3.0-or-later
Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
-->
<script setup lang="ts">
/**
 * La scheda «La casella PEC» (decisioni 564, 572 e delle due schede): a che cosa serve, un avviso solo quando c'è qualcosa da fare, i campi già in vista
 * (l'indirizzo proposto dalla carta dello studio, il server, la porta, la cifratura SSL o TLS, l'utente proposto uguale all'indirizzo, la password, che non si
 * rilegge mai) e in fondo la barra con la prova (di serie verso la stessa casella) e «Salva la casella PEC». Lo stato in una parola sta nella card in alto.
 *
 * La password salvata parte solo verso il server, la porta e la cifratura per cui è scritta: cambiati, la pagina chiede di riscriverla prima che lo dica
 * il server. Con la password da ridigitare la finestra della conferma si apre sulla pagina e il gesto riparte con gli stessi dati (Coda 404).
 *
 * «Togli la casella PEC» (decisione 577), con la conferma: per un cambio di gestore, o per fermare le PEC. La casella torna «Da impostare» e «Manda le PEC»
 * lo dice. Che cosa fa il programma e che cosa resta fuori (la ricevuta di consegna da trascinare) sta nella Guida.
 */
import { computed, nextTick, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import vSelect from 'vue-select';
import 'vue-select/dist/vue-select.css';
import { Eye, EyeOff, KeyRound, Loader2, Save, Send, Trash2, TriangleAlert } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import { Input } from '@/components/ui/input';
import InputError from '@/components/InputError.vue';
import { confermaPoiRiprova } from '@/composables/useConfermaPassword';
import EsitoDellaProva from './EsitoDellaProva.vue';
import EtichettaConEsempio from './EtichettaConEsempio.vue';
import { adessoNellOraDelloStudio, esitoDallErrore, type EsitoDellaProva as Esito } from './aiuti';
import type { CampoDaCorreggere, CasellaPecDelloStudio, RispostaDellaProva } from './tipi';

const props = defineProps<{ casella: CasellaPecDelloStudio }>();

const v = props.casella.valori;
const indirizzoIniziale = v.indirizzo ?? props.casella.dalla_carta ?? '';
const form = useForm({
    indirizzo: indirizzoIniziale,
    server: v.server ?? '',
    porta: v.porta ?? 465,
    cifratura: v.cifratura ?? 'ssl',
    utente: v.utente ?? indirizzoIniziale,
    password: '',
});

const CIFRATURE = [
    { valore: 'ssl', etichetta: 'SSL', nota: 'con el puerto 465' },
    { valore: 'tls', etichetta: 'TLS', nota: 'con el puerto 587' },
];

// L'utente e l'indirizzo della prova seguono l'indirizzo finché non li si cambia a mano (proposte 8 e 10).
const utenteSegue = ref(!v.utente || v.utente === indirizzoIniziale);
const destinatario = ref(indirizzoIniziale);
const destinatarioSegue = ref(true);
watch(() => form.indirizzo, (nuovo) => {
    if (utenteSegue.value) form.utente = nuovo;
    if (destinatarioSegue.value) destinatario.value = nuovo;
});
function utenteScritto(valore: string | number) {
    form.utente = String(valore);
    utenteSegue.value = form.utente === form.indirizzo;
}
function destinatarioScritto(valore: string | number) {
    destinatario.value = String(valore);
    destinatarioSegue.value = destinatario.value === form.indirizzo;
}
// La porta segue la cifratura quando è quella dell'altra: SSL con la 465, TLS con la 587.
function cifraturaScelta(valore: 'ssl' | 'tls') {
    form.cifratura = valore;
    if (valore === 'tls' && Number(form.porta) === 465) form.porta = 587;
    if (valore === 'ssl' && Number(form.porta) === 587) form.porta = 465;
}

const mostraPassword = ref(false);
const inProva = ref(false);
const esito = ref<Esito | null>(null);
const riquadroEsito = ref<HTMLElement | null>(null);

const daImpostare = computed(() => props.casella.stato === 'da_impostare');
/** La password salvata c'è, ma con la chiave di adesso non si legge: la casella è impostata e va solo riscritta la password (Coda 881). */
const passwordIlleggibile = computed(() => !!props.casella.password_illeggibile);
const nonAndata = computed(() => props.casella.stato === 'non_andata' && props.casella.ultima_prova !== null);
const passwordRifiutata = computed(() => !esito.value && nonAndata.value && props.casella.ultima_prova?.motivo?.chiave === 'accesso');
const dallaCarta = computed(() => !!props.casella.dalla_carta && form.indirizzo.trim().toLowerCase() === props.casella.dalla_carta.toLowerCase());
/**
 * Server, porta o cifratura cambiati con la password salvata e il campo vuoto: va riscritta (Coda 311), e la pagina lo dice prima del server. Il confronto
 * è con la casella salvata adesso (la prop), non con quella dell'apertura: dopo «Salva» la salvata è la nuova.
 */
const passwordDaRiscrivere = computed(() => {
    const salvata = props.casella.valori;

    return props.casella.password_impostata && form.password === '' && (form.server.trim().toLowerCase() !== (salvata.server ?? '').trim().toLowerCase()
        || Number(form.porta) !== Number(salvata.porta) || form.cifratura !== salvata.cifratura);
});

const ID_DEL_CAMPO: Record<string, string> = {
    password: 'pec-password', porta: 'pec-porta', server: 'pec-server', utente: 'pec-utente', cifratura: 'pec-cifratura', mittente: 'pec-indirizzo',
    prova: 'pec-prova',
};

/** L'azione di un avviso porta al campo da correggere, in mezzo allo schermo: la barra in fondo non lo deve coprire. */
async function correggi(campo: CampoDaCorreggere | 'prova') {
    if (campo === 'password') form.password = '';
    await nextTick();
    const el = document.getElementById(ID_DEL_CAMPO[campo]);
    el?.scrollIntoView?.({ block: 'center' });
    el?.focus();
}

// «Togli la casella PEC»: la conferma dice che cosa succede, poi la casella torna da impostare.
const confermaTogli = ref(false);
const togliendo = ref(false);
function togli() {
    confermaTogli.value = false;
    togliendo.value = true;
    router.delete(route('admin.settings.pec.destroy'), {
        preserveScroll: true,
        onSuccess: () => {
            // Il modulo riparte vuoto, con l'indirizzo della carta dello studio proposto come la prima volta.
            const proposto = props.casella.dalla_carta ?? '';
            form.defaults({ indirizzo: proposto, server: '', porta: 465, cifratura: 'ssl', utente: proposto, password: '' });
            form.reset();
        },
        onFinish: () => { togliendo.value = false; },
    });
}

function salva() {
    form.post(route('admin.settings.pec.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset('password'),
    });
}

async function provaLInvio() {
    if (!destinatario.value) return;
    await inviaProva({ ...form.data(), test_email: destinatario.value });
}

async function inviaProva(corpo: Record<string, unknown>) {
    inProva.value = true;
    esito.value = null;
    const verso = String(corpo.test_email ?? '');
    try {
        const risposta = await axios.post(route('admin.settings.pec.prova'), corpo);
        if (risposta.data?.success) {
            esito.value = { andata: true, quando: risposta.data.prova?.quando ?? adessoNellOraDelloStudio(), destinatario: verso, motivo: null, testo: null,
                suggerimento: null };
        }
    } catch (errore: unknown) {
        const e = errore as { response?: { status?: number; data?: RispostaDellaProva } };
        if (confermaPoiRiprova(e.response?.status, () => inviaProva(corpo))) return;
        esito.value = esitoDallErrore(e.response?.status, e.response?.data, verso);
    } finally {
        inProva.value = false;
    }
    // Il pulsante della prova sta in fondo allo schermo, l'esito in fondo ai campi: lo si porta in vista.
    await nextTick();
    riquadroEsito.value?.scrollIntoView?.({ block: 'nearest' });
    router.reload({ only: ['caselle', 'invii'] });
}

defineExpose({ form, esito, destinatario, provaLInvio, inProva, utenteScritto, destinatarioScritto, cifraturaScelta });
</script>

<template>
    <div data-testid="casella-pec">
        <div class="px-4 pt-4 sm:px-5">
            <p class="text-sm text-slate-500 dark:text-slate-400">Para las convocatorias de asambleas y las cartas a morosos que elijas enviar por PEC (aviso, requerimiento, notificación formal). Los correos habituales nunca salen desde aquí.</p>
        </div>

        <form data-testid="modulo-pec" @submit.prevent="salva">
            <div class="flex flex-col gap-3.5 px-4 pt-3.5 pb-4 sm:px-5">
                <div v-if="passwordIlleggibile" class="flex flex-col gap-2 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900 sm:flex-row sm:items-center sm:justify-between dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                    <p class="flex items-start gap-1.5" role="status" data-testid="password-illeggibile">
                        <TriangleAlert class="mt-0.5 h-3.5 w-3.5 shrink-0" /> La contraseña guardada ya no se puede leer: la clave de esta instalación ha cambiado. Escríbela de nuevo y guarda.
                    </p>
                    <Button type="button" size="sm" variant="outline" class="h-8 shrink-0" data-testid="riscrivi-password-pec" @click="correggi('password')">Volver a escribir la contraseña</Button>
                </div>

                <EsitoDellaProva v-if="nonAndata && !esito && casella.ultima_prova" casella="pec" :andata="false" :quando="casella.ultima_prova.quando"
                    :destinatario="casella.ultima_prova.destinatario" :motivo="casella.ultima_prova.motivo" :testo="casella.ultima_prova.testo"
                    :puo-riprovare="!!destinatario" @correggi="correggi" @riprova="provaLInvio" />
                <p v-if="nonAndata && !esito" class="text-xs text-slate-500 dark:text-slate-400">La prueba fallida también figura en el historial de correos,
                    en «Registros», pestaña «Correos», con la respuesta del servidor.</p>

                <div>
                    <EtichettaConEsempio per="pec-indirizzo" testo="Dirección PEC"
                        esempio="Ejemplo: andrea.costa@pec.estudiocosta.es. Es el remitente de las convocatorias y cartas por PEC: el propietario lo ve en la PEC que recibe." />
                    <Input id="pec-indirizzo" v-model="form.indirizzo" type="email" autocomplete="off" class="bg-white text-sm dark:bg-slate-950" />
                    <InputError :message="form.errors.indirizzo" />
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400" data-testid="pec-indirizzo-nota">
                        <template v-if="dallaCarta">Tomada de la ficha de la administración (Configuración › Impresiones). Es el remitente de las convocatorias y cartas por PEC.</template>
                        <template v-else>Es el remitente de las convocatorias y cartas por PEC.</template>
                    </p>
                </div>
                <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                    <div>
                        <EtichettaConEsempio per="pec-server" testo="Servidor de correo saliente"
                            esempio="Ejemplo: smtps.pec.proveedor.es. Lo encontrarás en las instrucciones de tu proveedor PEC, en el apartado «correo saliente» o «SMTP»." />
                        <Input id="pec-server" v-model="form.server" type="text" autocomplete="off" class="bg-white text-sm dark:bg-slate-950" />
                        <InputError :message="form.errors.server" />
                    </div>
                    <div>
                        <EtichettaConEsempio per="pec-porta" testo="Puerto" esempio="Ejemplo: casi todos los proveedores PEC usan el 465 con SSL. Si el tuyo indica 587, elige TLS." />
                        <Input id="pec-porta" v-model="form.porta" inputmode="numeric" class="bg-white text-sm tabular-nums dark:bg-slate-950" />
                        <InputError :message="form.errors.porta" />
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                    <div class="menu-campo menu-casella">
                        <EtichettaConEsempio per="pec-cifratura" testo="Cifrado" esempio="Ejemplo: 465 con SSL. La PEC no se envía sin cifrado: por eso no aparece la opción «Ninguno»." />
                        <v-select input-id="pec-cifratura" :options="CIFRATURE" label="etichetta" :reduce="(c: { valore: string }) => c.valore" :searchable="false"
                            :clearable="false" :model-value="form.cifratura" class="w-full bg-white text-sm dark:bg-slate-950" data-testid="cifratura-pec"
                            @update:model-value="cifraturaScelta">
                            <template #option="o">
                                <span class="flex w-full justify-between gap-2"><span>{{ o.etichetta }}</span><span class="text-xs text-slate-500">{{ o.nota }}</span></span>
                            </template>
                        </v-select>
                        <InputError :message="form.errors.cifratura" />
                    </div>
                    <div>
                        <EtichettaConEsempio per="pec-utente" testo="Usuario" esempio="Ejemplo: suele ser la dirección PEC completa, andrea.costa@pec.estudiocosta.es." />
                        <Input id="pec-utente" :model-value="form.utente" type="text" autocomplete="off" class="bg-white text-sm dark:bg-slate-950"
                            @update:model-value="utenteScritto" />
                        <InputError :message="form.errors.utente" />
                        <p v-if="form.utente !== '' && form.utente === form.indirizzo" class="mt-1 text-xs text-slate-500 dark:text-slate-400">Se propone igual a la dirección.</p>
                    </div>
                </div>
                <div>
                    <EtichettaConEsempio per="pec-password" testo="Contraseña" />
                    <div class="relative">
                        <Input id="pec-password" v-model="form.password" :type="mostraPassword ? 'text' : 'password'" autocomplete="new-password"
                            :class="['bg-white pr-10 text-sm dark:bg-slate-950', passwordRifiutata || passwordDaRiscrivere ? 'border-rose-500 ring-2 ring-rose-200 dark:ring-rose-900' : '']"
                            :placeholder="casella.password_impostata && !passwordRifiutata ? 'Déjalo vacío para mantener la guardada' : 'Escribe la contraseña del buzón PEC'" />
                        <button type="button" class="absolute top-2.5 right-3 text-slate-500 hover:text-slate-800 dark:hover:text-slate-200"
                            :aria-label="mostraPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'" @click="mostraPassword = !mostraPassword">
                            <EyeOff v-if="mostraPassword" class="h-4 w-4" /><Eye v-else class="h-4 w-4" />
                        </button>
                    </div>
                    <InputError :message="form.errors.password" />
                    <div class="mt-1.5 flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400" data-testid="stato-password-pec">
                        <span :class="casella.password_impostata
                            ? 'inline-flex items-center gap-1 rounded-md border border-emerald-200 bg-emerald-50 px-2 py-0.5 font-medium text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-300'
                            : 'inline-flex items-center gap-1 rounded-md border border-amber-200 bg-amber-50 px-2 py-0.5 font-medium text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300'">
                            <KeyRound class="h-3 w-3" /> {{ casella.password_impostata ? 'Configurada' : passwordIlleggibile ? 'Por reescribir' : 'Por configurar' }}
                        </span>
                        <span v-if="passwordRifiutata">La guardada no fue aceptada: escribe una nueva.</span>
                        <span v-else-if="passwordDaRiscrivere" class="text-rose-700 dark:text-rose-300" data-testid="password-da-riscrivere">
                            Has cambiado servidor, puerto o cifrado: vuelve a escribir la contraseña.
                        </span>
                        <span v-else-if="casella.password_impostata">Nunca se vuelve a mostrar. Si cambias servidor, puerto o cifrado, deberás escribirla de nuevo.</span>
                    </div>
                </div>
                <div v-if="esito" ref="riquadroEsito" class="scroll-mb-40">
                    <EsitoDellaProva casella="pec" :andata="esito.andata" :quando="esito.quando" :destinatario="esito.destinatario" :motivo="esito.motivo"
                        :testo="esito.testo" :puo-riprovare="!esito.andata && !!destinatario" @correggi="correggi" @riprova="provaLInvio" />
                </div>

                <div v-if="!daImpostare || passwordIlleggibile">
                    <Button type="button" variant="ghost" class="h-9 gap-2 px-2 text-rose-700 hover:text-rose-800 dark:text-rose-300" :disabled="togliendo"
                        data-testid="togli-pec" @click="confermaTogli = true"><Trash2 class="h-4 w-4" /> Quitar buzón PEC</Button>
                </div>
            </div>

            <!-- La barra resta in fondo allo schermo mentre si scorrono i campi (dal tablet in su: al telefono coprirebbe mezzo schermo). -->
            <div class="z-10 flex flex-col gap-2 rounded-b-xl border-t border-slate-200 bg-white px-4 py-3 sm:sticky sm:bottom-0 sm:px-5 sm:shadow-[0_-6px_12px_-10px_rgba(15,23,42,0.25)] dark:border-slate-800 dark:bg-slate-950"
                data-testid="barra-pec">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <div class="shrink-0 [&>*]:mb-0">
                        <EtichettaConEsempio per="pec-prova" testo="Probar envío a"
                            esempio="Ejemplo: el mismo buzón PEC. Recibirás el acuse de aceptación y el de entrega, comprobando que el proveedor aceptó la prueba." />
                    </div>
                    <Input id="pec-prova" :model-value="destinatario" type="email" aria-label="Dirección de prueba" class="bg-white text-sm sm:max-w-xs dark:bg-slate-950"
                        @update:model-value="destinatarioScritto" @keydown.enter.prevent="provaLInvio" />
                    <Button type="button" variant="outline" class="h-9 shrink-0 gap-2" :disabled="inProva || !destinatario" data-testid="prova-pec" @click="provaLInvio">
                        <Loader2 v-if="inProva" class="h-4 w-4 animate-spin" /><Send v-else class="h-4 w-4" /> Probar envío
                    </Button>
                    <Button type="submit" class="h-9 shrink-0 gap-2 sm:ml-auto" :disabled="form.processing" data-testid="salva-pec"><Save class="h-4 w-4" /> Guardar buzón PEC</Button>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400">Por defecto la prueba se envía al mismo buzón PEC. Usa los valores que ves, aunque no los hayas guardado, y no los guarda.
                    Las convocatorias y cartas por PEC usan este buzón desde que guardas.</p>
            </div>
        </form>
        <ConfirmDialog v-model="confermaTogli" title="¿Quitar el buzón PEC de la administración?" confirm-text="Quitar buzón PEC" cancel-text="Cancelar" variant="destructive"
            description="El buzón volverá a «Por configurar»: las convocatorias y cartas por PEC no se enviarán, y «Enviar PEC» lo indicará, hasta que lo configures de nuevo. Las PEC ya enviadas y sus recibos se conservan. El cambio queda registrado en el «Historial»."
            @confirm="togli" />
    </div>
</template>

<style scoped>
.menu-casella :deep(.vs__dropdown-toggle) {
    min-height: 2.25rem;
}
</style>
