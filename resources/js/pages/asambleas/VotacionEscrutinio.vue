<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Building2, Calendar, CheckCircle2, Lock, Search, ShieldCheck } from 'lucide-vue-next';

interface ResultadoItem {
    id: number;
    titulo: string;
    votos_unidad: number;
    votos_alicuota: number;
    porcentaje_unidad: number;
    porcentaje_alicuota: number;
}

interface ReciboItem {
    codigo_recibo: string;
    opcion_titulo: string;
    peso_unidad: number;
    peso_alicuota: number;
    emitido_en: string | null;
}

const props = defineProps<{
    votacion: {
        titulo: string;
        descripcion: string | null;
        condominio_nombre: string;
        modo_computo: 'alicuota' | 'unidad';
        inicia_en_legible: string | null;
        termina_en_legible: string | null;
        estado: string;
        puede_mostrar_resultados: boolean;
        total_habilitados: number;
        total_votaron: number;
        total_unidades_emitidas: number;
        total_alicuota_emitida: number;
    };
    resultados: ResultadoItem[];
    recibos: ReciboItem[];
}>();

const busqueda = ref('');

const recibosFiltrados = computed(() => {
    const q = busqueda.value.trim().toLowerCase();
    if (!q) return props.recibos;
    return props.recibos.filter((r) => r.codigo_recibo.toLowerCase().includes(q));
});
</script>

<template>
    <Head :title="`Escrutinio — ${votacion.titulo}`" />

    <div class="min-h-screen bg-slate-100 py-8 px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-3xl space-y-6">
            <div class="rounded-2xl bg-slate-900 p-6 text-white shadow-lg">
                <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-slate-200">
                    <Building2 class="h-3.5 w-3.5" />
                    {{ votacion.condominio_nombre }}
                </div>
                <h1 class="mt-3 text-2xl font-bold tracking-tight">Escrutinio Público — {{ votacion.titulo }}</h1>
                <div class="mt-4 flex flex-wrap gap-2 text-xs text-slate-200">
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-3 py-1.5 font-medium">
                        <Calendar class="h-4 w-4 text-emerald-400" />
                        {{ votacion.inicia_en_legible }} — {{ votacion.termina_en_legible }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-500/20 px-3 py-1.5 font-medium text-indigo-200">
                        <ShieldCheck class="h-4 w-4" />
                        Regla oficial: {{ votacion.modo_computo === 'alicuota' ? 'Ponderado por alícuota (%)' : '1 voto por unidad' }}
                    </span>
                </div>
            </div>

            <!-- Participación -->
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="text-xs text-slate-500">Habilitados</div>
                    <div class="mt-1 text-2xl font-bold text-slate-900">{{ votacion.total_habilitados }}</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="text-xs text-slate-500">Votos emitidos</div>
                    <div class="mt-1 text-2xl font-bold text-indigo-700">{{ votacion.total_votaron }}</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm col-span-2 sm:col-span-1">
                    <div class="text-xs text-slate-500">Alícuota votante</div>
                    <div class="mt-1 text-2xl font-bold text-emerald-700">{{ votacion.total_alicuota_emitida.toFixed(4) }}%</div>
                </div>
            </div>

            <!-- Resultados ocultos -->
            <div v-if="!votacion.puede_mostrar_resultados" class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm space-y-2">
                <Lock class="mx-auto h-9 w-9 text-slate-400" />
                <h2 class="text-lg font-bold text-slate-900">Resultados reservados hasta el cierre</h2>
                <p class="text-sm text-slate-600">
                    Para garantizar la neutralidad del proceso, el escrutinio y el verificador de recibos se publicarán automáticamente al cerrar la votación ({{ votacion.termina_en_legible }}).
                </p>
            </div>

            <!-- Resultados visibles -->
            <template v-else>
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                    <h2 class="text-lg font-bold text-slate-900">Resultados del escrutinio</h2>
                    <div class="space-y-4">
                        <div v-for="res in resultados" :key="res.id" class="space-y-1.5">
                            <div class="flex flex-wrap items-baseline justify-between gap-2 text-sm">
                                <span class="font-semibold text-slate-900">{{ res.titulo }}</span>
                                <span class="text-xs text-slate-600">
                                    <strong :class="votacion.modo_computo === 'alicuota' ? 'text-indigo-700' : 'text-slate-700'">
                                        {{ res.porcentaje_alicuota }}% alícuota ({{ res.votos_alicuota.toFixed(4) }}%)
                                    </strong>
                                    ·
                                    <strong :class="votacion.modo_computo === 'unidad' ? 'text-indigo-700' : 'text-slate-700'">
                                        {{ res.votos_unidad }} {{ res.votos_unidad === 1 ? 'unidad' : 'unidades' }} ({{ res.porcentaje_unidad }}%)
                                    </strong>
                                </span>
                            </div>
                            <div class="h-3 w-full rounded-full bg-slate-100 overflow-hidden">
                                <div
                                    class="h-full rounded-full bg-indigo-600 transition-all"
                                    :style="{ width: `${votacion.modo_computo === 'alicuota' ? res.porcentaje_alicuota : res.porcentaje_unidad}%` }"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Verificador de recibos anónimos -->
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="text-base font-bold text-slate-900 flex items-center gap-2">
                                <CheckCircle2 class="h-5 w-5 text-emerald-600" />
                                Urna anónima verificable ({{ recibos.length }} papeletas)
                            </h2>
                            <p class="text-xs text-slate-500">Busca tu código recibo para comprobar que tu voto fue incluido correctamente.</p>
                        </div>
                        <div class="relative">
                            <Search class="h-4 w-4 text-slate-400 absolute left-3 top-2.5" />
                            <input
                                v-model="busqueda"
                                type="text"
                                placeholder="Buscar VOT-XXXX..."
                                class="rounded-lg border border-slate-300 pl-9 pr-3 py-1.5 text-sm focus:border-slate-900 focus:outline-none"
                            />
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50 text-left uppercase text-slate-500">
                                <tr>
                                    <th class="px-3 py-2">Código Recibo</th>
                                    <th class="px-3 py-2">Opción contabilizada</th>
                                    <th class="px-3 py-2">Alícuota</th>
                                    <th class="px-3 py-2">Fecha/Hora</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-if="recibosFiltrados.length === 0">
                                    <td colspan="4" class="px-3 py-6 text-center text-slate-500">No hay papeletas que coincidan.</td>
                                </tr>
                                <tr v-for="r in recibosFiltrados" :key="r.codigo_recibo">
                                    <td class="px-3 py-2 font-mono font-bold text-slate-900">{{ r.codigo_recibo }}</td>
                                    <td class="px-3 py-2 text-slate-800">{{ r.opcion_titulo }}</td>
                                    <td class="px-3 py-2 font-mono text-slate-600">{{ r.peso_alicuota.toFixed(4) }}%</td>
                                    <td class="px-3 py-2 text-slate-500">{{ r.emitido_en }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </template>
        </div>
    </div>
</template>
