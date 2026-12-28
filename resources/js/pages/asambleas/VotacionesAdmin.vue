<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import {
    AlertCircle,
    Camera,
    CheckCircle2,
    Clock,
    Copy,
    Download,
    ExternalLink,
    Lock,
    Mail,
    Pencil,
    Plus,
    Send,
    Settings2,
    UserPlus,
    Vote,
} from 'lucide-vue-next';

interface CondominioItem {
    id: number;
    nome: string;
    modo_votacion_default: 'alicuota' | 'unidad';
    requerir_selfie_dni_default: boolean;
}

interface ResultadoItem {
    id: number;
    titulo: string;
    descripcion: string | null;
    votos_unidad: number;
    votos_alicuota: number;
    porcentaje_unidad: number;
    porcentaje_alicuota: number;
}

interface ElectorItem {
    id: number;
    unidad_texto: string;
    nombre_elector: string;
    email: string;
    alicuota_porcentaje: number;
    habilitado: boolean;
    url_voto: string;
    invitacion_enviada_en: string | null;
    voto_emitido_en: string | null;
    tiene_selfie_dni: boolean;
    selfie_dni_url: string | null;
}

interface VotacionItem {
    id: number;
    condominio_id: number;
    condominio_nombre: string;
    titulo: string;
    descripcion: string | null;
    codigo_publico: string;
    url_escrutinio: string;
    modo_computo: 'alicuota' | 'unidad';
    inicia_en: string | null;
    termina_en: string | null;
    inicia_en_legible: string | null;
    termina_en_legible: string | null;
    ocultar_resultados_hasta_cierre: boolean;
    requerir_selfie_dni: boolean;
    puede_editar: boolean;
    puede_mostrar_resultados: boolean;
    esta_en_ventana_activa: boolean;
    estado: 'borrador' | 'abierta' | 'cerrada';
    total_habilitados: number;
    total_votaron: number;
    alicuota_habilitada: number;
    total_unidades_emitidas: number;
    total_alicuota_emitida: number;
    resultados: ResultadoItem[];
    electores: ElectorItem[];
}

const props = defineProps<{
    condominios: CondominioItem[];
    votaciones: VotacionItem[];
    flash?: {
        success?: string | null;
        error?: string | null;
    };
}>();

const selectedId = ref<number | null>(props.votaciones[0]?.id ?? null);
const showCreateModal = ref(false);
const showEditModal = ref(false);
const showElectorModal = ref(false);
const copiedKey = ref<string | null>(null);
const sendingElectorId = ref<number | null>(null);
const sendingBulk = ref(false);
const notice = ref<{ type: 'success' | 'error'; message: string } | null>(null);

watch(
    () => [props.flash?.success, props.flash?.error],
    ([ok, err]) => {
        if (ok) {
            notice.value = { type: 'success', message: ok };
        } else if (err) {
            notice.value = { type: 'error', message: err };
        }
    },
    { immediate: true }
);

const activeVotacion = computed(() =>
    props.votaciones.find((v) => v.id === selectedId.value) ?? props.votaciones[0] ?? null
);

const firstCondo = props.condominios[0];

const createForm = useForm({
    condominio_id: firstCondo?.id ?? '',
    titulo: '',
    descripcion: '',
    modo_computo: (firstCondo?.modo_votacion_default ?? 'alicuota') as 'alicuota' | 'unidad',
    inicia_en: '2027-01-10T08:00',
    termina_en: '2027-01-10T16:00',
    ocultar_resultados_hasta_cierre: true,
    requerir_selfie_dni: firstCondo?.requerir_selfie_dni_default ?? false,
    codigo_publico: '',
    opciones: ['Empresa Dragon', 'Empresa Copropiedad', 'Empresa Vision and Work', 'Empresa Company'],
});

const electorForm = useForm({
    unidad_texto: '',
    nombre_elector: '',
    email: '',
    alicuota_porcentaje: '' as string | number,
    habilitado: true,
});

const editForm = useForm({
    titulo: '',
    descripcion: '',
    modo_computo: 'alicuota' as 'alicuota' | 'unidad',
    inicia_en: '',
    termina_en: '',
    ocultar_resultados_hasta_cierre: true,
    requerir_selfie_dni: false,
    opciones: [] as string[],
});

const abrirEditar = (v: VotacionItem) => {
    editForm.titulo = v.titulo;
    editForm.descripcion = v.descripcion ?? '';
    editForm.modo_computo = v.modo_computo;
    editForm.inicia_en = v.inicia_en ?? '';
    editForm.termina_en = v.termina_en ?? '';
    editForm.ocultar_resultados_hasta_cierre = v.ocultar_resultados_hasta_cierre;
    editForm.requerir_selfie_dni = v.requerir_selfie_dni;
    editForm.opciones = v.resultados.map((r) => r.titulo);
    if (editForm.opciones.length < 2) {
        editForm.opciones = ['', ''];
    }
    showEditModal.value = true;
};

const addEditOption = () => editForm.opciones.push('');
const removeEditOption = (idx: number) => {
    if (editForm.opciones.length > 2) editForm.opciones.splice(idx, 1);
};

const guardarEdicion = () => {
    if (!activeVotacion.value) return;
    editForm.put(`/asambleas/votaciones/${activeVotacion.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            showEditModal.value = false;
        },
    });
};

const onCondoChange = () => {
    const c = props.condominios.find((x) => x.id === Number(createForm.condominio_id));
    if (c) {
        createForm.modo_computo = c.modo_votacion_default;
        createForm.requerir_selfie_dni = c.requerir_selfie_dni_default;
    }
};

const addOption = () => createForm.opciones.push('');
const removeOption = (idx: number) => {
    if (createForm.opciones.length > 2) createForm.opciones.splice(idx, 1);
};

const crearVotacion = () => {
    createForm.post('/asambleas/votaciones', {
        preserveScroll: true,
        onSuccess: () => {
            showCreateModal.value = false;
            createForm.reset('titulo', 'descripcion', 'codigo_publico');
        },
    });
};

const guardarElector = () => {
    if (!activeVotacion.value) return;
    electorForm.post(`/asambleas/votaciones/${activeVotacion.value.id}/electores`, {
        preserveScroll: true,
        onSuccess: () => {
            showElectorModal.value = false;
            electorForm.reset();
        },
    });
};

const actualizarConfigCondominio = (condo: CondominioItem, payload: Record<string, any>) => {
    router.patch(`/asambleas/votaciones/condominio/${condo.id}/modo`, payload, { preserveScroll: true });
};

const actualizarConfig = (v: VotacionItem, payload: Record<string, any>) => {
    router.patch(`/asambleas/votaciones/${v.id}/config`, payload, { preserveScroll: true });
};

const toggleElector = (elector: ElectorItem) => {
    router.patch(`/asambleas/votaciones/electores/${elector.id}/toggle`, {}, { preserveScroll: true });
};

const enviarInvitacion = (elector: ElectorItem) => {
    sendingElectorId.value = elector.id;
    notice.value = null;
    router.post(
        `/asambleas/votaciones/electores/${elector.id}/invitar`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                sendingElectorId.value = null;
            },
        }
    );
};

const enviarMasivas = (v: VotacionItem) => {
    if (!confirm('¿Enviar el enlace personal de votación por correo a todos los propietarios habilitados que aún no han votado?')) return;
    sendingBulk.value = true;
    notice.value = null;
    router.post(
        `/asambleas/votaciones/${v.id}/invitar-todos`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                sendingBulk.value = false;
            },
        }
    );
};

const copiarTexto = async (key: string, text: string) => {
    try {
        await navigator.clipboard.writeText(text);
        copiedKey.value = key;
        setTimeout(() => {
            if (copiedKey.value === key) copiedKey.value = null;
        }, 2500);
    } catch {
        window.prompt('Copia este enlace:', text);
    }
};
</script>

<template>
    <Head title="Votaciones de Asambleas" />

    <AppLayout :breadcrumbs="[{ title: 'Condominios', href: '/condomini' }, { title: 'Votaciones', href: '/asambleas/votaciones' }]">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 space-y-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Votaciones Electrónicas Verificables</h1>
                    <p class="text-sm text-slate-600 mt-1">
                        Voto secreto con recibo auditable, enlaces únicos por propietario y cómputo configurable por alícuota (%) o por unidad.
                    </p>
                </div>
                <button
                    type="button"
                    @click="showCreateModal = true"
                    class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 transition"
                >
                    <Plus class="h-4 w-4" />
                    Nueva votación
                </button>
            </div>

            <!-- Configuración por condominio -->
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-500 mb-3">
                    <Settings2 class="h-4 w-4" />
                    Reglas predeterminadas por condominio (cómputo y verificación selfie + DNI)
                </div>
                <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                    <div v-for="c in condominios" :key="c.id" class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5">
                        <span class="text-sm font-medium text-slate-800 truncate">{{ c.nome }}</span>
                        <div class="flex flex-wrap items-center gap-3">
                            <select
                                :value="c.modo_votacion_default"
                                @change="actualizarConfigCondominio(c, { modo_votacion_default: ($event.target as HTMLSelectElement).value })"
                                class="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-800"
                            >
                                <option value="alicuota">Por alícuota (%)</option>
                                <option value="unidad">1 voto por unidad</option>
                            </select>
                            <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700 cursor-pointer">
                                <input
                                    type="checkbox"
                                    :checked="c.requerir_selfie_dni_default"
                                    @change="actualizarConfigCondominio(c, { requerir_selfie_dni_default: ($event.target as HTMLInputElement).checked })"
                                />
                                Pedir Selfie + DNI
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="votaciones.length === 0" class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <Vote class="mx-auto h-10 w-10 text-slate-400" />
                <h2 class="mt-3 text-base font-semibold text-slate-900">Aún no hay votaciones creadas</h2>
                <p class="mt-1 text-sm text-slate-500">Crea tu primera votación para gestionar el padrón y enviar enlaces únicos.</p>
            </div>

            <div v-else class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Lista de votaciones -->
                <div class="lg:col-span-4 space-y-3">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Procesos de votación</h2>
                    <button
                        v-for="v in votaciones"
                        :key="v.id"
                        type="button"
                        @click="selectedId = v.id"
                        class="w-full text-left rounded-xl border p-4 transition"
                        :class="activeVotacion?.id === v.id ? 'border-slate-900 bg-slate-50 shadow-sm' : 'border-slate-200 bg-white hover:border-slate-300'"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs text-slate-500">{{ v.condominio_nombre }}</span>
                            <span
                                class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold capitalize"
                                :class="v.estado === 'abierta' ? 'bg-emerald-100 text-emerald-800' : v.estado === 'cerrada' ? 'bg-slate-200 text-slate-700' : 'bg-amber-100 text-amber-800'"
                            >
                                {{ v.estado }}
                            </span>
                        </div>
                        <p class="mt-1 text-sm font-semibold text-slate-900">{{ v.titulo }}</p>
                        <div class="mt-2 flex items-center justify-between text-xs text-slate-600">
                            <span class="inline-flex items-center gap-1">
                                <Clock class="h-3.5 w-3.5" />
                                {{ v.inicia_en_legible }}
                            </span>
                            <span class="font-semibold text-slate-900">{{ v.total_votaron }}/{{ v.total_habilitados }} votos</span>
                        </div>
                    </button>
                </div>

                <!-- Panel detalle -->
                <div v-if="activeVotacion" class="lg:col-span-8 space-y-5">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm space-y-4">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <div class="text-xs font-semibold uppercase text-slate-500">{{ activeVotacion.condominio_nombre }}</div>
                                <h2 class="text-lg font-bold text-slate-900 mt-0.5">{{ activeVotacion.titulo }}</h2>
                                <p v-if="activeVotacion.descripcion" class="text-sm text-slate-600 mt-1">{{ activeVotacion.descripcion }}</p>
                                <div class="text-xs text-slate-500 mt-1.5">
                                    Horario: <strong>{{ activeVotacion.inicia_en_legible }}</strong> al <strong>{{ activeVotacion.termina_en_legible }}</strong>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <button
                                    v-if="activeVotacion.puede_editar"
                                    type="button"
                                    @click="abrirEditar(activeVotacion)"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-300 bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100"
                                >
                                    <Pencil class="h-3.5 w-3.5" />
                                    Editar
                                </button>
                                <span
                                    v-else
                                    title="Bloqueada por integridad: ya existen votos emitidos o la votación está cerrada"
                                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-medium text-slate-500"
                                >
                                    <Lock class="h-3.5 w-3.5" />
                                    Edición bloqueada
                                </span>
                                <select
                                    :value="activeVotacion.modo_computo"
                                    @change="actualizarConfig(activeVotacion, { modo_computo: ($event.target as HTMLSelectElement).value })"
                                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-800"
                                >
                                    <option value="alicuota">Cómputo: Alícuota (%)</option>
                                    <option value="unidad">Cómputo: 1 voto/unidad</option>
                                </select>
                                <select
                                    :value="activeVotacion.estado"
                                    @change="actualizarConfig(activeVotacion, { estado: ($event.target as HTMLSelectElement).value })"
                                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-800"
                                >
                                    <option value="borrador">Borrador</option>
                                    <option value="abierta">Abierta</option>
                                    <option value="cerrada">Cerrada</option>
                                </select>
                                <a
                                    :href="`/asambleas/votaciones/${activeVotacion.id}/exportar`"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                >
                                    <Download class="h-3.5 w-3.5" />
                                    CSV
                                </a>
                            </div>
                        </div>

                        <!-- Enlace de escrutinio + visibilidad -->
                        <div class="rounded-lg bg-slate-50 border border-slate-200 p-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <div class="text-[11px] font-semibold uppercase text-slate-500">Escrutinio público y verificador de recibos</div>
                                <a :href="activeVotacion.url_escrutinio" target="_blank" class="text-xs font-medium text-blue-700 hover:underline break-all">
                                    {{ activeVotacion.url_escrutinio }}
                                </a>
                            </div>
                            <div class="flex flex-wrap items-center gap-3 shrink-0">
                                <label class="inline-flex items-center gap-1.5 text-xs text-slate-700 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        :checked="activeVotacion.requerir_selfie_dni"
                                        @change="actualizarConfig(activeVotacion, { requerir_selfie_dni: ($event.target as HTMLInputElement).checked })"
                                    />
                                    Selfie + DNI
                                </label>
                                <label class="inline-flex items-center gap-1.5 text-xs text-slate-700 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        :checked="activeVotacion.ocultar_resultados_hasta_cierre"
                                        @change="actualizarConfig(activeVotacion, { ocultar_resultados_hasta_cierre: ($event.target as HTMLInputElement).checked })"
                                    />
                                    Ocultar hasta cierre
                                </label>
                                <a
                                    :href="activeVotacion.url_escrutinio"
                                    target="_blank"
                                    class="inline-flex items-center gap-1 rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800"
                                >
                                    Abrir
                                    <ExternalLink class="h-3 w-3" />
                                </a>
                            </div>
                        </div>

                        <!-- KPIs -->
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <div class="rounded-lg border border-slate-200 p-3">
                                <div class="text-xs text-slate-500">Habilitados</div>
                                <div class="mt-1 text-xl font-bold text-slate-900">{{ activeVotacion.total_habilitados }}</div>
                            </div>
                            <div class="rounded-lg border border-slate-200 p-3">
                                <div class="text-xs text-slate-500">Votos emitidos</div>
                                <div class="mt-1 text-xl font-bold text-indigo-700">{{ activeVotacion.total_votaron }}</div>
                            </div>
                            <div class="rounded-lg border border-slate-200 p-3">
                                <div class="text-xs text-slate-500">Alícuota padrón</div>
                                <div class="mt-1 text-xl font-bold text-slate-900">{{ activeVotacion.alicuota_habilitada.toFixed(4) }}%</div>
                            </div>
                            <div class="rounded-lg border border-slate-200 p-3">
                                <div class="text-xs text-slate-500">Alícuota votante</div>
                                <div class="mt-1 text-xl font-bold text-emerald-700">{{ activeVotacion.total_alicuota_emitida.toFixed(4) }}%</div>
                            </div>
                        </div>

                        <!-- Resultados en consola -->
                        <div class="space-y-2.5 pt-1">
                            <div class="text-xs font-semibold uppercase text-slate-500">Resultados acumulados (ambas métricas)</div>
                            <div v-for="res in activeVotacion.resultados" :key="res.id" class="space-y-1">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-semibold text-slate-900">{{ res.titulo }}</span>
                                    <span class="text-slate-600">
                                        <strong :class="activeVotacion.modo_computo === 'alicuota' ? 'text-indigo-700' : ''">{{ res.porcentaje_alicuota }}% alíc. ({{ res.votos_alicuota.toFixed(4) }}%)</strong>
                                        ·
                                        <strong :class="activeVotacion.modo_computo === 'unidad' ? 'text-indigo-700' : ''">{{ res.votos_unidad }} unid. ({{ res.porcentaje_unidad }}%)</strong>
                                    </span>
                                </div>
                                <div class="h-2.5 w-full rounded-full bg-slate-100 overflow-hidden">
                                    <div
                                        class="h-full rounded-full bg-indigo-600"
                                        :style="{ width: `${activeVotacion.modo_computo === 'alicuota' ? res.porcentaje_alicuota : res.porcentaje_unidad}%` }"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Padrón de electores -->
                    <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                        <div
                            v-if="notice"
                            class="flex items-center justify-between gap-3 border-b px-5 py-3 text-sm font-medium"
                            :class="notice.type === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900'"
                        >
                            <div class="flex items-center gap-2">
                                <CheckCircle2 v-if="notice.type === 'success'" class="h-4 w-4 text-emerald-600 shrink-0" />
                                <AlertCircle v-else class="h-4 w-4 text-rose-600 shrink-0" />
                                <span>{{ notice.message }}</span>
                            </div>
                            <button type="button" @click="notice = null" class="text-xs font-bold opacity-70 hover:opacity-100">&times;</button>
                        </div>
                        <div class="border-b border-slate-200 px-5 py-3.5 flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold text-slate-900">Padrón de propietarios ({{ activeVotacion.electores.length }})</h3>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="showElectorModal = true"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                >
                                    <UserPlus class="h-3.5 w-3.5" />
                                    Agregar elector
                                </button>
                                <button
                                    type="button"
                                    :disabled="sendingBulk"
                                    @click="enviarMasivas(activeVotacion)"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700 disabled:opacity-50"
                                >
                                    <Send class="h-3.5 w-3.5" />
                                    {{ sendingBulk ? 'Enviando correos...' : 'Enviar enlaces por correo' }}
                                </button>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                                    <tr>
                                        <th class="px-4 py-3">Unidad</th>
                                        <th class="px-4 py-3">Propietario / Correo</th>
                                        <th class="px-4 py-3">Alícuota</th>
                                        <th class="px-4 py-3">Estado</th>
                                        <th class="px-4 py-3 text-right">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-if="activeVotacion.electores.length === 0">
                                        <td colspan="5" class="px-4 py-8 text-center text-slate-500">Aún no hay electores en el padrón.</td>
                                    </tr>
                                    <tr v-for="el in activeVotacion.electores" :key="el.id" class="hover:bg-slate-50/70">
                                        <td class="px-4 py-3 font-semibold text-slate-900">{{ el.unidad_texto }}</td>
                                        <td class="px-4 py-3">
                                            <div class="font-medium text-slate-900">{{ el.nombre_elector }}</div>
                                            <div class="text-xs text-slate-500">{{ el.email }}</div>
                                            <div v-if="el.invitacion_enviada_en" class="mt-0.5 inline-flex items-center gap-1 text-[11px] font-medium text-emerald-700">
                                                <CheckCircle2 class="h-3 w-3" />
                                                Correo enviado: {{ el.invitacion_enviada_en }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ el.alicuota_porcentaje.toFixed(4) }}%</td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span v-if="el.voto_emitido_en" class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                                                <CheckCircle2 class="h-3.5 w-3.5" />
                                                Votó ({{ el.voto_emitido_en }})
                                            </span>
                                            <button
                                                v-else
                                                type="button"
                                                @click="toggleElector(el)"
                                                class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                                :class="el.habilitado ? 'bg-blue-100 text-blue-800' : 'bg-rose-100 text-rose-800'"
                                            >
                                                {{ el.habilitado ? 'Habilitado' : 'Inhabilitado' }}
                                            </button>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-right">
                                            <div class="inline-flex items-center gap-1.5">
                                                <a
                                                    v-if="el.tiene_selfie_dni && el.selfie_dni_url"
                                                    :href="el.selfie_dni_url"
                                                    target="_blank"
                                                    class="inline-flex items-center gap-1 rounded-md bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-100"
                                                >
                                                    <Camera class="h-3.5 w-3.5" />
                                                    Selfie DNI
                                                </a>
                                                <button
                                                    type="button"
                                                    @click="copiarTexto(`el-${el.id}`, el.url_voto)"
                                                    class="inline-flex items-center gap-1 rounded-md border border-slate-300 bg-white px-2 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                                >
                                                    <Copy class="h-3.5 w-3.5" />
                                                    {{ copiedKey === `el-${el.id}` ? '¡Copiado!' : 'Link' }}
                                                </button>
                                                <button
                                                    v-if="el.habilitado && !el.voto_emitido_en"
                                                    type="button"
                                                    :disabled="sendingElectorId === el.id"
                                                    @click="enviarInvitacion(el)"
                                                    class="inline-flex items-center gap-1 rounded-md bg-indigo-50 px-2 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 disabled:opacity-50"
                                                >
                                                    <Mail class="h-3.5 w-3.5" />
                                                    {{ sendingElectorId === el.id ? 'Enviando...' : (el.invitacion_enviada_en ? 'Reenviar' : 'Enviar') }}
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal nueva votación -->
        <div v-if="showCreateModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 overflow-y-auto">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-900">Nueva votación electrónica</h3>
                    <button type="button" @click="showCreateModal = false" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button>
                </div>
                <form @submit.prevent="crearVotacion" class="space-y-3">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Condominio</label>
                            <select v-model="createForm.condominio_id" @change="onCondoChange" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option v-for="c in condominios" :key="c.id" :value="c.id">{{ c.nome }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Regla de cómputo</label>
                            <select v-model="createForm.modo_computo" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="alicuota">Ponderado por alícuota (%)</option>
                                <option value="unidad">1 voto por unidad</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Título</label>
                        <input v-model="createForm.titulo" type="text" required placeholder="Ej. Elección de Empresa Administradora 2027" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Inicia</label>
                            <input v-model="createForm.inicia_en" type="datetime-local" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Termina</label>
                            <input v-model="createForm.termina_en" type="datetime-local" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Descripción (opcional)</label>
                        <textarea v-model="createForm.descripcion" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-semibold text-slate-700">Opciones de voto</label>
                            <button type="button" @click="addOption" class="text-xs font-semibold text-indigo-600 hover:underline">+ Agregar opción</button>
                        </div>
                        <div v-for="(_, idx) in createForm.opciones" :key="idx" class="flex gap-2">
                            <input v-model="createForm.opciones[idx]" type="text" required class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm" :placeholder="`Opción ${idx + 1}`" />
                            <button v-if="createForm.opciones.length > 2" type="button" @click="removeOption(idx)" class="text-xs text-rose-600 px-2">Quitar</button>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="flex items-center gap-2 text-xs text-slate-700">
                            <input v-model="createForm.requerir_selfie_dni" type="checkbox" />
                            Solicitar selfie mostrando DNI antes de elegir opción
                        </label>
                        <label class="flex items-center gap-2 text-xs text-slate-700">
                            <input v-model="createForm.ocultar_resultados_hasta_cierre" type="checkbox" />
                            Ocultar resultados públicos hasta la hora de cierre
                        </label>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showCreateModal = false" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Cancelar</button>
                        <button type="submit" :disabled="createForm.processing" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Crear votación</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal editar votación (solo sin votos emitidos) -->
        <div v-if="showEditModal && activeVotacion" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 overflow-y-auto">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-900">Editar votación</h3>
                    <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button>
                </div>
                <form @submit.prevent="guardarEdicion" class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Título</label>
                        <input v-model="editForm.titulo" type="text" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Regla de cómputo</label>
                        <select v-model="editForm.modo_computo" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="alicuota">Ponderado por alícuota (%)</option>
                            <option value="unidad">1 voto por unidad</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Inicia</label>
                            <input v-model="editForm.inicia_en" type="datetime-local" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Termina</label>
                            <input v-model="editForm.termina_en" type="datetime-local" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Descripción (opcional)</label>
                        <textarea v-model="editForm.descripcion" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-semibold text-slate-700">Opciones de voto</label>
                            <button type="button" @click="addEditOption" class="text-xs font-semibold text-indigo-600 hover:underline">+ Agregar opción</button>
                        </div>
                        <div v-for="(_, idx) in editForm.opciones" :key="idx" class="flex gap-2">
                            <input v-model="editForm.opciones[idx]" type="text" required class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm" :placeholder="`Opción ${idx + 1}`" />
                            <button v-if="editForm.opciones.length > 2" type="button" @click="removeEditOption(idx)" class="text-xs text-rose-600 px-2">Quitar</button>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="flex items-center gap-2 text-xs text-slate-700">
                            <input v-model="editForm.requerir_selfie_dni" type="checkbox" />
                            Solicitar selfie mostrando DNI antes de elegir opción
                        </label>
                        <label class="flex items-center gap-2 text-xs text-slate-700">
                            <input v-model="editForm.ocultar_resultados_hasta_cierre" type="checkbox" />
                            Ocultar resultados públicos hasta la hora de cierre
                        </label>
                    </div>
                    <p v-if="editForm.errors.titulo" class="text-xs text-rose-600">{{ editForm.errors.titulo }}</p>
                    <p v-if="editForm.errors.termina_en" class="text-xs text-rose-600">{{ editForm.errors.termina_en }}</p>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showEditModal = false" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Cancelar</button>
                        <button type="submit" :disabled="editForm.processing" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white">
                            {{ editForm.processing ? 'Guardando...' : 'Guardar cambios' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal agregar elector -->
        <div v-if="showElectorModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-900">Agregar propietario al padrón</h3>
                    <button type="button" @click="showElectorModal = false" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button>
                </div>
                <form @submit.prevent="guardarElector" class="space-y-3">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Departamento / Unidad *</label>
                            <input v-model="electorForm.unidad_texto" type="text" required placeholder="Ej. 309C" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Alícuota % (auto si vacío)</label>
                            <input v-model="electorForm.alicuota_porcentaje" type="number" step="0.0001" placeholder="Ej. 0.2901" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre completo *</label>
                        <input v-model="electorForm.nombre_elector" type="text" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Correo electrónico *</label>
                        <input v-model="electorForm.email" type="email" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showElectorModal = false" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Cancelar</button>
                        <button type="submit" :disabled="electorForm.processing" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
