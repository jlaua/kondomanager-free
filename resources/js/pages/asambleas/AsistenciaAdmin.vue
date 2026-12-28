<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import {
    CheckCircle2,
    Clock,
    Copy,
    Download,
    ExternalLink,
    FileText,
    Plus,
    Users,
    Video,
    XCircle,
} from 'lucide-vue-next';

interface CondominioItem {
    id: number;
    nome: string;
    codice_identificativo?: string | null;
}

interface RegistroItem {
    id: number;
    unidad_texto: string;
    immobile_id: number | null;
    nombre_asistente: string;
    dni: string;
    email: string;
    telefono: string | null;
    tipo_participacion: 'propietario' | 'copropietario' | 'carta_poder' | 'inquilino' | 'invitado';
    modalidad_asistencia: 'presencial' | 'virtual';
    propietario_representado: string | null;
    alicuota_porcentaje: number;
    tiene_carta_poder: boolean;
    carta_poder_url: string | null;
    estado_validacion: 'confirmado' | 'pendiente' | 'observado';
    check_in_en: string | null;
    observaciones: string | null;
}

interface SesionItem {
    id: number;
    condominio_id: number;
    condominio_nombre: string;
    titulo: string;
    descripcion: string | null;
    fecha_hora: string | null;
    fecha_hora_legible: string | null;
    enlace_videollamada: string | null;
    codigo_publico: string;
    url_publica: string;
    estado: 'abierta' | 'en_curso' | 'cerrada';
    total_asistentes: number;
    total_confirmados: number;
    total_pendientes: number;
    quorum_porcentaje: number;
    quorum_total_registrado: number;
    registros: RegistroItem[];
}

const props = defineProps<{
    condominios: CondominioItem[];
    sesiones: SesionItem[];
}>();

const selectedSesionId = ref<number | null>(props.sesiones[0]?.id ?? null);
const showModal = ref(false);
const copiedId = ref<number | null>(null);

const activeSesion = computed(() =>
    props.sesiones.find((s) => s.id === selectedSesionId.value) ?? props.sesiones[0] ?? null
);

const form = useForm({
    condominio_id: props.condominios[0]?.id ?? '',
    titulo: '',
    descripcion: '',
    fecha_hora: '2026-12-27T11:00',
    enlace_videollamada: 'https://teams.live.com/meet/',
    codigo_publico: '',
});

const crearSesion = () => {
    form.post('/asambleas/asistencia', {
        preserveScroll: true,
        onSuccess: () => {
            showModal.value = false;
            form.reset('titulo', 'descripcion', 'codigo_publico');
        },
    });
};

const copiarEnlace = async (sesion: SesionItem) => {
    try {
        await navigator.clipboard.writeText(sesion.url_publica);
        copiedId.value = sesion.id;
        setTimeout(() => {
            if (copiedId.value === sesion.id) copiedId.value = null;
        }, 2500);
    } catch {
        window.prompt('Copia este enlace público de registro:', sesion.url_publica);
    }
};

const cambiarEstadoSesion = (sesion: SesionItem, estado: 'abierta' | 'en_curso' | 'cerrada') => {
    router.patch(`/asambleas/asistencia/${sesion.id}/estado`, { estado }, { preserveScroll: true });
};

const validarRegistro = (registro: RegistroItem, estado_validacion: 'confirmado' | 'pendiente' | 'observado') => {
    router.patch(`/asambleas/asistencia/registros/${registro.id}/validar`, { estado_validacion }, { preserveScroll: true });
};

const etiquetaTipo = (tipo: string) => {
    const map: Record<string, string> = {
        propietario: 'Propietario',
        copropietario: 'Copropietario',
        carta_poder: 'Carta Poder',
        inquilino: 'Inquilino',
        invitado: 'Invitado',
    };
    return map[tipo] ?? tipo;
};

const claseEstadoSesion = (estado: string) => {
    if (estado === 'abierta') return 'bg-emerald-100 text-emerald-800 border-emerald-200';
    if (estado === 'en_curso') return 'bg-blue-100 text-blue-800 border-blue-200';
    return 'bg-slate-100 text-slate-700 border-slate-200';
};

const claseValidacion = (estado: string) => {
    if (estado === 'confirmado') return 'bg-emerald-100 text-emerald-800';
    if (estado === 'pendiente') return 'bg-amber-100 text-amber-800';
    return 'bg-rose-100 text-rose-800';
};
</script>

<template>
    <Head title="Asistencia a asambleas" />

    <AppLayout :breadcrumbs="[{ title: 'Condominios', href: '/condomini' }, { title: 'Asistencia a asambleas', href: '/asambleas/asistencia' }]">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 space-y-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Control de Asistencia a Asambleas</h1>
                    <p class="text-sm text-slate-600 mt-1">
                        Genera enlaces públicos de check-in con acceso a Microsoft Teams, valida cartas poder y controla el quórum en tiempo real.
                    </p>
                </div>
                <button
                    type="button"
                    @click="showModal = true"
                    class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 transition"
                >
                    <Plus class="h-4 w-4" />
                    Nueva sesión de asamblea
                </button>
            </div>

            <div v-if="sesiones.length === 0" class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <Users class="mx-auto h-10 w-10 text-slate-400" />
                <h2 class="mt-3 text-base font-semibold text-slate-900">Aún no hay sesiones de asamblea creadas</h2>
                <p class="mt-1 text-sm text-slate-500">Crea tu primera sesión para obtener el enlace público de registro y conectarlo con Microsoft Teams.</p>
            </div>

            <div v-else class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Lista de sesiones -->
                <div class="lg:col-span-4 space-y-3">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Sesiones registradas</h2>
                    <button
                        v-for="sesion in sesiones"
                        :key="sesion.id"
                        type="button"
                        @click="selectedSesionId = sesion.id"
                        class="w-full text-left rounded-xl border p-4 transition"
                        :class="activeSesion?.id === sesion.id ? 'border-slate-900 bg-slate-50 shadow-sm' : 'border-slate-200 bg-white hover:border-slate-300'"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <span class="text-xs font-medium text-slate-500">{{ sesion.condominio_nombre }}</span>
                            <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-semibold capitalize" :class="claseEstadoSesion(sesion.estado)">
                                {{ sesion.estado.replace('_', ' ') }}
                            </span>
                        </div>
                        <p class="mt-1 text-sm font-semibold text-slate-900 line-clamp-2">{{ sesion.titulo }}</p>
                        <div class="mt-2 flex items-center justify-between text-xs text-slate-600">
                            <span class="inline-flex items-center gap-1">
                                <Clock class="h-3.5 w-3.5" />
                                {{ sesion.fecha_hora_legible }}
                            </span>
                            <span class="font-semibold text-slate-900">{{ sesion.total_asistentes }} asistentes</span>
                        </div>
                    </button>
                </div>

                <!-- Panel de detalle y quórum -->
                <div v-if="activeSesion" class="lg:col-span-8 space-y-5">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm space-y-4">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ activeSesion.condominio_nombre }}</div>
                                <h2 class="text-lg font-bold text-slate-900 mt-0.5">{{ activeSesion.titulo }}</h2>
                                <p v-if="activeSesion.descripcion" class="text-sm text-slate-600 mt-1">{{ activeSesion.descripcion }}</p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <select
                                    :value="activeSesion.estado"
                                    @change="cambiarEstadoSesion(activeSesion, ($event.target as HTMLSelectElement).value as any)"
                                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800"
                                >
                                    <option value="abierta">Registro abierto</option>
                                    <option value="en_curso">En curso</option>
                                    <option value="cerrada">Cerrada</option>
                                </select>
                                <a
                                    :href="`/asambleas/asistencia/${activeSesion.id}/exportar`"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                >
                                    <Download class="h-3.5 w-3.5" />
                                    CSV
                                </a>
                            </div>
                        </div>

                        <!-- Enlace público + Teams -->
                        <div class="rounded-lg bg-slate-50 border border-slate-200 p-3.5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <div class="text-[11px] font-semibold uppercase text-slate-500">Enlace público de registro para vecinos</div>
                                <a :href="activeSesion.url_publica" target="_blank" class="text-sm font-medium text-blue-700 hover:underline break-all">
                                    {{ activeSesion.url_publica }}
                                </a>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <button
                                    type="button"
                                    @click="copiarEnlace(activeSesion)"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800"
                                >
                                    <Copy class="h-3.5 w-3.5" />
                                    {{ copiedId === activeSesion.id ? '¡Copiado!' : 'Copiar enlace' }}
                                </button>
                                <a
                                    v-if="activeSesion.enlace_videollamada"
                                    :href="activeSesion.enlace_videollamada"
                                    target="_blank"
                                    rel="noopener"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700"
                                >
                                    <Video class="h-3.5 w-3.5" />
                                    Abrir Teams
                                    <ExternalLink class="h-3 w-3" />
                                </a>
                            </div>
                        </div>

                        <!-- KPIs de quórum -->
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <div class="rounded-lg border border-slate-200 p-3">
                                <div class="text-xs text-slate-500">Registrados</div>
                                <div class="mt-1 text-xl font-bold text-slate-900">{{ activeSesion.total_asistentes }}</div>
                            </div>
                            <div class="rounded-lg border border-slate-200 p-3">
                                <div class="text-xs text-slate-500">Confirmados</div>
                                <div class="mt-1 text-xl font-bold text-emerald-700">{{ activeSesion.total_confirmados }}</div>
                            </div>
                            <div class="rounded-lg border border-slate-200 p-3">
                                <div class="text-xs text-slate-500">Por validar</div>
                                <div class="mt-1 text-xl font-bold text-amber-600">{{ activeSesion.total_pendientes }}</div>
                            </div>
                            <div class="rounded-lg border border-slate-200 p-3">
                                <div class="text-xs text-slate-500">Quórum validado</div>
                                <div class="mt-1 text-xl font-bold text-slate-900">{{ activeSesion.quorum_porcentaje.toFixed(4) }}%</div>
                            </div>
                        </div>
                    </div>

                    <!-- Tabla de asistentes -->
                    <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                        <div class="border-b border-slate-200 px-5 py-3.5 flex items-center justify-between">
                            <h3 class="text-sm font-semibold text-slate-900">Lista de asistentes ({{ activeSesion.registros.length }})</h3>
                            <span class="text-xs text-slate-500">Fecha programada: {{ activeSesion.fecha_hora_legible }}</span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                                    <tr>
                                        <th class="px-4 py-3">Unidad</th>
                                        <th class="px-4 py-3">Asistente / DNI</th>
                                        <th class="px-4 py-3">Condición</th>
                                        <th class="px-4 py-3">Alícuota</th>
                                        <th class="px-4 py-3">Estado</th>
                                        <th class="px-4 py-3 text-right">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-if="activeSesion.registros.length === 0">
                                        <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                                            Aún no se han registrado asistentes en esta sesión.
                                        </td>
                                    </tr>
                                    <tr v-for="reg in activeSesion.registros" :key="reg.id" class="hover:bg-slate-50/70">
                                        <td class="px-4 py-3 font-semibold text-slate-900 whitespace-nowrap">
                                            {{ reg.unidad_texto }}
                                            <div class="text-[11px] font-normal text-slate-500">{{ reg.check_in_en }}</div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="font-medium text-slate-900">{{ reg.nombre_asistente }}</div>
                                            <div class="text-xs text-slate-500">
                                                DNI/CE: {{ reg.dni }} · {{ reg.email }}<span v-if="reg.telefono"> · {{ reg.telefono }}</span>
                                            </div>
                                            <div v-if="reg.propietario_representado" class="text-[11px] text-amber-700 mt-0.5">
                                                Representa a: {{ reg.propietario_representado }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="text-xs font-medium text-slate-700">{{ etiquetaTipo(reg.tipo_participacion) }}</span>
                                                <span
                                                    class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                                    :class="reg.modalidad_asistencia === 'presencial' ? 'bg-slate-100 text-slate-700' : 'bg-indigo-50 text-indigo-700'"
                                                >
                                                    {{ reg.modalidad_asistencia === 'presencial' ? 'Presencial' : 'Virtual' }}
                                                </span>
                                            </div>
                                            <div v-if="reg.tiene_carta_poder && reg.carta_poder_url" class="mt-1">
                                                <a :href="reg.carta_poder_url" class="inline-flex items-center gap-1 text-xs font-semibold text-blue-700 hover:underline">
                                                    <FileText class="h-3.5 w-3.5" />
                                                    Carta poder
                                                </a>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap font-mono text-xs text-slate-700">
                                            {{ reg.alicuota_porcentaje.toFixed(4) }}%
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize" :class="claseValidacion(reg.estado_validacion)">
                                                {{ reg.estado_validacion }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-right">
                                            <div class="inline-flex items-center gap-1.5">
                                                <button
                                                    v-if="reg.estado_validacion !== 'confirmado'"
                                                    type="button"
                                                    @click="validarRegistro(reg, 'confirmado')"
                                                    title="Confirmar asistencia"
                                                    class="inline-flex items-center gap-1 rounded-md bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-100"
                                                >
                                                    <CheckCircle2 class="h-3.5 w-3.5" />
                                                    Validar
                                                </button>
                                                <button
                                                    v-if="reg.estado_validacion !== 'observado'"
                                                    type="button"
                                                    @click="validarRegistro(reg, 'observado')"
                                                    title="Marcar como observado"
                                                    class="inline-flex items-center gap-1 rounded-md bg-rose-50 px-2 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100"
                                                >
                                                    <XCircle class="h-3.5 w-3.5" />
                                                    Observar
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

        <!-- Modal nueva sesión -->
        <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-900">Nueva sesión de asamblea</h3>
                    <button type="button" @click="showModal = false" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
                </div>

                <form @submit.prevent="crearSesion" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Condominio</label>
                        <select v-model="form.condominio_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option v-for="c in condominios" :key="c.id" :value="c.id">{{ c.nome }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Título de la asamblea</label>
                        <input v-model="form.titulo" type="text" required placeholder="Ej. Asamblea General Ordinaria 2026" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Fecha y hora</label>
                            <input v-model="form.fecha_hora" type="datetime-local" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Código URL (opcional)</label>
                            <input v-model="form.codigo_publico" type="text" placeholder="ej. mambo-27dic-2026" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Enlace de Microsoft Teams / Videollamada</label>
                        <input v-model="form.enlace_videollamada" type="url" placeholder="https://teams.live.com/meet/..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Agenda / Indicaciones (opcional)</label>
                        <textarea v-model="form.descripcion" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Puntos de agenda o instrucciones para los vecinos..." />
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showModal = false" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                            Cancelar
                        </button>
                        <button type="submit" :disabled="form.processing" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50">
                            {{ form.processing ? 'Guardando...' : 'Crear sesión' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
