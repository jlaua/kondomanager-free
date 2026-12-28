<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Building2, Calendar, Camera, CheckCircle2, ExternalLink, Lock, RefreshCw, ShieldCheck, Upload, Vote } from 'lucide-vue-next';

interface Opcion {
    id: number;
    titulo: string;
    descripcion: string | null;
}

interface VotacionPublicaData {
    titulo: string;
    descripcion: string | null;
    condominio_nombre: string;
    codigo_publico: string;
    modo_computo: 'alicuota' | 'unidad';
    inicia_en_legible: string | null;
    termina_en_legible: string | null;
    estado: 'borrador' | 'abierta' | 'cerrada';
    estado_ventana?: 'borrador' | 'antes_de_inicio' | 'activa' | 'finalizada' | 'cerrada';
    requerir_selfie_dni: boolean;
    esta_en_ventana_activa: boolean;
    url_escrutinio: string;
    opciones: Opcion[];
}

interface ElectorData {
    unidad_texto: string;
    nombre_elector: string;
    alicuota_porcentaje: number;
    habilitado: boolean;
    ya_voto: boolean;
    voto_emitido_en: string | null;
    token: string;
}

interface ReciboData {
    codigo_recibo: string;
    emitido_en: string;
    email: string;
}

const props = defineProps<{
    votacion: VotacionPublicaData;
    elector: ElectorData;
    recibo?: ReciboData | null;
}>();

const form = useForm<{ opcion_id: number | null; selfie_dni: File | null }>({
    opcion_id: null,
    selfie_dni: null,
});

const previewUrl = ref<string | null>(null);

const onSelfieSelected = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    form.selfie_dni = file;
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }
    if (file) {
        previewUrl.value = URL.createObjectURL(file);
    }
};

const limpiarSelfie = () => {
    form.selfie_dni = null;
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }
};

const identidadVerificada = computed(() => !props.votacion.requerir_selfie_dni || form.selfie_dni !== null);

const emitirVoto = () => {
    if (!form.opcion_id || !identidadVerificada.value) return;
    form.post(`/votacion/${props.votacion.codigo_publico}/${props.elector.token}`, {
        forceFormData: true,
        preserveScroll: true,
    });
};
</script>

<template>
    <Head :title="`Votación — ${votacion.titulo}`" />

    <div class="min-h-screen bg-slate-100 py-8 px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl space-y-6">
            <!-- Cabecera -->
            <div class="rounded-2xl bg-slate-900 p-6 text-white shadow-lg">
                <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-slate-200">
                    <Building2 class="h-3.5 w-3.5" />
                    {{ votacion.condominio_nombre }}
                </div>
                <h1 class="mt-3 text-2xl font-bold tracking-tight">{{ votacion.titulo }}</h1>
                <p v-if="votacion.descripcion" class="mt-2 text-sm text-slate-300 leading-relaxed">
                    {{ votacion.descripcion }}
                </p>
                <div class="mt-4 flex flex-wrap gap-2 text-xs text-slate-200">
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-3 py-1.5 font-medium">
                        <Calendar class="h-4 w-4 text-emerald-400" />
                        {{ votacion.inicia_en_legible }} — {{ votacion.termina_en_legible }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-500/20 px-3 py-1.5 font-medium text-indigo-200">
                        <ShieldCheck class="h-4 w-4" />
                        {{ votacion.modo_computo === 'alicuota' ? 'Voto ponderado por alícuota (%)' : '1 voto por unidad / departamento' }}
                    </span>
                </div>
            </div>

            <!-- Tarjeta del elector -->
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm flex flex-wrap items-center justify-between gap-3 text-sm">
                <div>
                    <div class="text-xs text-slate-500">Propietario / Elector</div>
                    <div class="font-semibold text-slate-900">{{ elector.nombre_elector }} · Unidad {{ elector.unidad_texto }}</div>
                </div>
                <div class="text-right">
                    <div class="text-xs text-slate-500">Peso de voto</div>
                    <div class="font-mono font-semibold text-slate-900">
                        {{ votacion.modo_computo === 'alicuota' ? `${elector.alicuota_porcentaje.toFixed(4)}%` : '1 unidad' }}
                    </div>
                </div>
            </div>

            <!-- Recibo recién emitido -->
            <div v-if="recibo" class="rounded-2xl border border-emerald-200 bg-white p-6 shadow-sm space-y-4">
                <div class="flex items-start gap-3">
                    <CheckCircle2 class="h-8 w-8 text-emerald-600 shrink-0 mt-0.5" />
                    <div>
                        <h2 class="text-xl font-bold text-slate-900">¡Voto secreto registrado!</h2>
                        <p class="mt-1 text-sm text-slate-600">
                            Tu voto ha sido depositado en la urna anónima. Guarda este código verificable para comprobar tu papeleta en el escrutinio público:
                        </p>
                    </div>
                </div>

                <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 text-center">
                    <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Código Recibo Verificable</div>
                    <div class="mt-1 font-mono text-2xl font-bold text-slate-900">{{ recibo.codigo_recibo }}</div>
                    <div class="mt-1 text-xs text-slate-500">Emitido: {{ recibo.emitido_en }} · Copia enviada a {{ recibo.email }}</div>
                </div>

                <a
                    :href="votacion.url_escrutinio"
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white hover:bg-slate-800 transition"
                >
                    Ir al escrutinio público y verificador
                    <ExternalLink class="h-4 w-4" />
                </a>
            </div>

            <!-- Ya votó anteriormente -->
            <div v-else-if="elector.ya_voto" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm text-center space-y-3">
                <CheckCircle2 class="mx-auto h-10 w-10 text-emerald-600" />
                <h2 class="text-lg font-bold text-slate-900">Ya registraste tu voto</h2>
                <p class="text-sm text-slate-600">
                    El voto correspondiente a la unidad <strong>{{ elector.unidad_texto }}</strong> fue emitido el {{ elector.voto_emitido_en }}.
                    Por secreto de voto, no mostramos la opción elegida.
                </p>
                <a
                    :href="votacion.url_escrutinio"
                    class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 transition"
                >
                    Ver escrutinio público
                    <ExternalLink class="h-4 w-4" />
                </a>
            </div>

            <!-- No habilitado -->
            <div v-else-if="!elector.habilitado" class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-center space-y-2">
                <Lock class="mx-auto h-8 w-8 text-amber-600" />
                <h2 class="text-lg font-bold text-amber-950">Unidad no habilitada</h2>
                <p class="text-sm text-amber-800">
                    La unidad <strong>{{ elector.unidad_texto }}</strong> figura como no habilitada en el padrón actual. Comunícate con la Junta Directiva si ya regularizaste tus cuotas.
                </p>
            </div>

            <!-- Fuera de ventana horaria -->
            <div v-else-if="!votacion.esta_en_ventana_activa" class="rounded-2xl border border-slate-200 bg-white p-6 text-center space-y-3 shadow-sm">
                <Lock class="mx-auto h-9 w-9 text-slate-400" />
                <h2 class="text-lg font-bold text-slate-900">
                    {{
                        votacion.estado_ventana === 'cerrada' || votacion.estado === 'cerrada'
                            ? 'Votación cerrada'
                            : votacion.estado_ventana === 'finalizada'
                              ? 'Horario de votación finalizado'
                              : votacion.estado_ventana === 'borrador'
                                ? 'Votación pendiente de apertura'
                                : 'Votación aún no iniciada'
                    }}
                </h2>
                <p class="text-sm text-slate-600">
                    Horario habilitado: <strong>{{ votacion.inicia_en_legible }}</strong> al <strong>{{ votacion.termina_en_legible }}</strong>.
                </p>
                <a
                    :href="votacion.url_escrutinio"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                >
                    Ver página de escrutinio
                    <ExternalLink class="h-4 w-4" />
                </a>
            </div>

            <!-- Boleta de votación -->
            <form v-else @submit.prevent="emitirVoto" class="space-y-5">
                <!-- Paso 1: Selfie con DNI (si está activo para el condominio/votación) -->
                <div v-if="votacion.requerir_selfie_dni" class="rounded-2xl border bg-white p-6 shadow-sm space-y-4" :class="form.selfie_dni ? 'border-emerald-300' : 'border-indigo-300'">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-semibold" :class="form.selfie_dni ? 'bg-emerald-100 text-emerald-800' : 'bg-indigo-100 text-indigo-800'">
                                {{ form.selfie_dni ? 'Paso 1 completado' : 'Paso 1 obligatorio' }}
                            </span>
                            <h2 class="mt-1.5 text-lg font-bold text-slate-900 flex items-center gap-2">
                                <Camera class="h-5 w-5 text-indigo-600" />
                                Verificación de identidad (Selfie con DNI)
                            </h2>
                            <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                Antes de seleccionar una opción, tómate una selfie sosteniendo tu <strong>DNI o Carné de Extranjería</strong> junto a tu rostro. Esta foto solo valida tu identidad en el padrón y <strong>nunca se asocia a tu voto secreto</strong>.
                            </p>
                        </div>
                    </div>

                    <div v-if="previewUrl" class="space-y-3">
                        <div class="relative overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                            <img :src="previewUrl" alt="Vista previa selfie con DNI" class="mx-auto max-h-72 object-contain" />
                        </div>
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="inline-flex items-center gap-1.5 font-semibold text-emerald-700">
                                <CheckCircle2 class="h-4 w-4" />
                                Foto lista · Ya puedes elegir tu opción abajo
                            </span>
                            <button type="button" @click="limpiarSelfie" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-50">
                                <RefreshCw class="h-3.5 w-3.5" />
                                Tomar otra foto
                            </button>
                        </div>
                    </div>

                    <div v-else class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-3.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition">
                            <Camera class="h-5 w-5" />
                            Tomar selfie con cámara
                            <input type="file" accept="image/*" capture="user" class="hidden" @change="onSelfieSelected" />
                        </label>
                        <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-3.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                            <Upload class="h-4 w-4" />
                            Subir foto desde archivo
                            <input type="file" accept="image/jpeg,image/png,image/webp" class="hidden" @change="onSelfieSelected" />
                        </label>
                    </div>

                    <p v-if="form.errors.selfie_dni" class="text-sm font-medium text-rose-600">{{ form.errors.selfie_dni }}</p>
                </div>

                <!-- Paso 2 (o único paso): Selección de empresa -->
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5 transition" :class="!identidadVerificada ? 'opacity-55 pointer-events-none select-none' : ''">
                    <div>
                        <span v-if="votacion.requerir_selfie_dni" class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700 mb-1.5">
                            Paso 2
                        </span>
                        <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                            <Vote class="h-5 w-5 text-indigo-600" />
                            Selecciona una opción
                        </h2>
                        <p class="text-xs text-slate-500 mt-1">
                            {{ !identidadVerificada
                                ? 'Completa primero la selfie con tu DNI en el Paso 1 para desbloquear la boleta de votación.'
                                : 'Tu voto es secreto e irreversible. Una vez emitido, recibirás un código verificable.' }}
                        </p>
                    </div>

                    <div class="space-y-3">
                        <label
                            v-for="op in votacion.opciones"
                            :key="op.id"
                            class="flex items-start gap-3 rounded-xl border p-4 cursor-pointer transition"
                            :class="form.opcion_id === op.id ? 'border-indigo-600 bg-indigo-50/70 ring-1 ring-indigo-600' : 'border-slate-200 hover:border-slate-300 bg-white'"
                        >
                            <input
                                v-model="form.opcion_id"
                                :value="op.id"
                                :disabled="!identidadVerificada"
                                type="radio"
                                name="opcion_id"
                                class="mt-1 h-4 w-4 text-indigo-600 focus:ring-indigo-500"
                            />
                            <div class="min-w-0">
                                <div class="font-semibold text-slate-900">{{ op.titulo }}</div>
                                <p v-if="op.descripcion" class="text-xs text-slate-600 mt-0.5">{{ op.descripcion }}</p>
                            </div>
                        </label>
                    </div>

                    <p v-if="form.errors.opcion_id" class="text-sm font-medium text-rose-600">{{ form.errors.opcion_id }}</p>

                    <button
                        type="submit"
                        :disabled="!form.opcion_id || !identidadVerificada || form.processing"
                        class="w-full rounded-xl bg-indigo-600 px-5 py-3.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 disabled:opacity-50 transition"
                    >
                        {{ form.processing ? 'Registrando voto secreto...' : 'Confirmar y emitir voto secreto' }}
                    </button>
                </div>
            </form>

            <p class="text-center text-xs text-slate-500">
                KondoManager · Voto secreto con recibo verificable
            </p>
        </div>
    </div>
</template>
