<!--
SPDX-License-Identifier: AGPL-3.0-or-later
Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
-->
<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Alert from '@/components/Alert.vue';
import { Button } from '@/components/ui/button';
import { ArrowLeft, ClipboardList, Save, Download } from 'lucide-vue-next';
import type { Flash } from '@/types/flash';

interface CondominioOption {
  id: number;
  nome: string;
}

interface BulkMedidorRow {
  id: number;
  immobile_label: string;
  tipo: 'agua' | 'luz' | 'gas';
  codigo: string;
  unidad_medida: string;
  lectura_anterior: number;
  ultima_fecha: string | null;
  ya_registrado_periodo: boolean;
  lectura_periodo_valor: number | null;
}

interface BatchEntry {
  medidor_id: number;
  lectura_actual: string;
  es_reemplazo_medidor: boolean;
  observaciones: string;
}

const props = defineProps<{
  condomini: CondominioOption[];
  selectedCondominioId: number | null;
  periodo: string;
  tipo: string | null;
  fechaActual: string;
  defaultPrecioUnitario?: number;
  medidores: BulkMedidorRow[];
}>();

const page = usePage<{ flash?: { message?: Flash }; regional_tax?: { moneda_simbolo?: string } }>();
const flashMessage = computed(() => page.props.flash?.message);
const monedaSimbolo = computed(() => page.props.regional_tax?.moneda_simbolo ?? 'S/');

const condominioId = ref<string>(props.selectedCondominioId ? String(props.selectedCondominioId) : '');
const periodo = ref<string>(props.periodo);
const tipo = ref<string>(props.tipo ?? '');

function buildEntries(list: BulkMedidorRow[]): BatchEntry[] {
  return list.map((m) => ({
    medidor_id: m.id,
    lectura_actual: '',
    es_reemplazo_medidor: false,
    observaciones: '',
  }));
}

const form = useForm({
  condominio_id: props.selectedCondominioId ?? ('' as string | number),
  periodo: props.periodo,
  fecha_lectura: props.fechaActual,
  precio_unitario: (props.defaultPrecioUnitario ?? 4.075) as string | number,
  lecturas: buildEntries(props.medidores),
});

watch(
  () => props.medidores,
  (newList) => {
    form.condominio_id = props.selectedCondominioId ?? '';
    form.periodo = props.periodo;
    form.lecturas = buildEntries(newList);
    form.clearErrors();
  }
);

function reloadFilter() {
  router.get(
    '/admin/medidores/masivo',
    {
      condominio_id: condominioId.value || undefined,
      periodo: periodo.value || undefined,
      tipo: tipo.value || undefined,
    },
    { preserveState: false }
  );
}

function calcConsumo(row: BulkMedidorRow, entry: BatchEntry): number | null {
  if (entry.lectura_actual === '' || entry.lectura_actual === null) return null;
  const actual = Number(entry.lectura_actual);
  if (Number.isNaN(actual)) return null;
  if (entry.es_reemplazo_medidor && actual < row.lectura_anterior) {
    return Number(actual.toFixed(3));
  }
  return Number((actual - row.lectura_anterior).toFixed(3));
}

const filledCount = computed(
  () => form.lecturas.filter((l) => l.lectura_actual !== '' && l.lectura_actual !== null).length
);

const totalConsumo = computed(() => {
  return props.medidores.reduce((acc, row, idx) => {
    const entry = form.lecturas[idx];
    if (!entry) return acc;
    const c = calcConsumo(row, entry);
    return c !== null && c >= 0 ? acc + c : acc;
  }, 0);
});

function calcMonto(row: BulkMedidorRow, entry: BatchEntry): number | null {
  const c = calcConsumo(row, entry);
  if (c === null || c < 0) return null;
  const tarifa = Number(form.precio_unitario);
  if (Number.isNaN(tarifa) || tarifa < 0) return null;
  return Number((c * tarifa).toFixed(2));
}

const totalMonto = computed(() => {
  return props.medidores.reduce((acc, row, idx) => {
    const entry = form.lecturas[idx];
    if (!entry) return acc;
    const m = calcMonto(row, entry);
    return m !== null ? acc + m : acc;
  }, 0);
});

function formatMoney(value: number | null): string {
  if (value === null || value === undefined) return '—';
  return `${monedaSimbolo.value} ${Number(value).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

const exportCsvUrl = computed(() => {
  const params = new URLSearchParams();
  if (condominioId.value) params.set('condominio_id', condominioId.value);
  if (periodo.value) params.set('periodo', periodo.value);
  if (tipo.value) params.set('tipo', tipo.value);
  return `/admin/medidores/exportar?${params.toString()}`;
});

function rowError(index: number): string | undefined {
  const errors = form.errors as Record<string, string>;
  return errors[`lecturas.${index}.lectura_actual`] || errors[`lecturas.${index}.medidor_id`];
}

function submitBatch() {
  form.condominio_id = Number(condominioId.value);
  form.periodo = periodo.value;
  form.post('/admin/medidores/masivo', {
    preserveScroll: true,
    onSuccess: () => {
      reloadFilter();
    },
  });
}

function formatNumber(value: number | null): string {
  if (value === null || value === undefined) return '—';
  return Number(value).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 3 });
}
</script>

<template>
  <Head title="Carga Masiva de Lecturas" />

  <AppLayout :breadcrumbs="[]">
    <div class="px-6 py-8 space-y-6">
      <!-- Encabezado -->
      <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
          <div class="mb-2">
            <Link href="/admin/medidores" class="inline-flex items-center gap-1 text-sm text-sky-600 hover:underline">
              <ArrowLeft class="h-4 w-4" />
              Volver al catálogo de medidores
            </Link>
          </div>
          <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2">
            <ClipboardList class="h-6 w-6 text-sky-600" />
            Carga Masiva de Lecturas
          </h1>
          <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">
            Ingresa las lecturas del periodo para todos los medidores activos del condominio y verifica el consumo en tiempo real.
          </p>
        </div>

        <a :href="exportCsvUrl">
          <Button variant="outline" size="sm">
            <Download class="h-4 w-4" />
            Exportar periodo CSV
          </Button>
        </a>
      </div>

      <div v-if="flashMessage">
        <Alert :message="flashMessage.message" :type="flashMessage.type" />
      </div>

      <div
        v-if="(form.errors as Record<string, string>).lecturas"
        class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700"
      >
        {{ (form.errors as Record<string, string>).lecturas }}
      </div>

      <!-- Selectores de Condominio, Periodo, Fecha y Tarifa -->
      <div class="border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-slate-950 p-4 shadow-sm">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-5">
          <div>
            <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Condominio</label>
            <select
              v-model="condominioId"
              class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
              @change="reloadFilter"
            >
              <option value="" disabled>Seleccione un condominio</option>
              <option v-for="c in condomini" :key="c.id" :value="String(c.id)">{{ c.nome }}</option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Periodo (AAAA-MM)</label>
            <input
              v-model="periodo"
              type="month"
              class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
              @change="reloadFilter"
            />
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Tipo de servicio</label>
            <select
              v-model="tipo"
              class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
              @change="reloadFilter"
            >
              <option value="">Todos</option>
              <option value="agua">Agua</option>
              <option value="luz">Luz</option>
              <option value="gas">Gas</option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Fecha de toma de lectura</label>
            <input
              v-model="form.fecha_lectura"
              type="date"
              required
              class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
            />
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">
              Tarifa unitaria ({{ monedaSimbolo }})
            </label>
            <input
              v-model="form.precio_unitario"
              type="number"
              step="0.0001"
              min="0"
              required
              class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
            />
          </div>
        </div>
      </div>

      <!-- Tabla de captura rápida -->
      <form @submit.prevent="submitBatch">
        <div class="border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-slate-950 overflow-hidden shadow-sm">
          <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
              <thead class="bg-slate-50 dark:bg-slate-900 text-xs uppercase text-slate-600 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                <tr>
                  <th class="px-4 py-3">Unidad</th>
                  <th class="px-4 py-3">Medidor</th>
                  <th class="px-4 py-3 text-right">Lectura anterior</th>
                  <th class="px-4 py-3 w-44">Lectura actual</th>
                  <th class="px-4 py-3 text-right">Consumo</th>
                  <th class="px-4 py-3 text-right">Monto ({{ monedaSimbolo }})</th>
                  <th class="px-4 py-3 text-center">Reemplazo</th>
                  <th class="px-4 py-3">Observaciones</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                <tr v-if="medidores.length === 0">
                  <td colspan="8" class="px-4 py-10 text-center text-slate-500">
                    No hay medidores activos para el condominio y filtro seleccionados.
                  </td>
                </tr>
                <tr
                  v-for="(row, index) in medidores"
                  :key="row.id"
                  class="hover:bg-slate-50/70 dark:hover:bg-slate-900/40"
                >
                  <td class="px-4 py-3 font-medium text-slate-900 dark:text-slate-100">
                    {{ row.immobile_label }}
                    <div
                      v-if="row.ya_registrado_periodo"
                      class="text-[11px] font-normal text-amber-600 dark:text-amber-400"
                    >
                      Ya tiene lectura en {{ periodo }} ({{ formatNumber(row.lectura_periodo_valor) }})
                    </div>
                  </td>
                  <td class="px-4 py-3">
                    <span class="font-mono text-xs">{{ row.codigo }}</span>
                    <span class="ml-1 text-xs uppercase text-slate-500">· {{ row.tipo }}</span>
                  </td>
                  <td class="px-4 py-3 text-right text-slate-700 dark:text-slate-300">
                    {{ formatNumber(row.lectura_anterior) }} {{ row.unidad_medida }}
                  </td>
                  <td class="px-4 py-3">
                    <input
                      v-if="form.lecturas[index]"
                      v-model="form.lecturas[index].lectura_actual"
                      type="number"
                      step="0.001"
                      min="0"
                      placeholder="Ingresar..."
                      class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1.5 text-sm text-right"
                    />
                    <p v-if="rowError(index)" class="text-xs text-red-600 mt-1">{{ rowError(index) }}</p>
                  </td>
                  <td class="px-4 py-3 text-right font-medium">
                    <template v-if="form.lecturas[index] && calcConsumo(row, form.lecturas[index]) !== null">
                      <span
                        :class="(calcConsumo(row, form.lecturas[index]) ?? 0) < 0
                          ? 'text-red-600'
                          : 'text-emerald-700 dark:text-emerald-400'"
                      >
                        {{ formatNumber(calcConsumo(row, form.lecturas[index])) }} {{ row.unidad_medida }}
                      </span>
                    </template>
                    <span v-else class="text-slate-400">—</span>
                  </td>
                  <td class="px-4 py-3 text-right font-medium text-slate-900 dark:text-slate-100 whitespace-nowrap">
                    <template v-if="form.lecturas[index] && calcMonto(row, form.lecturas[index]) !== null">
                      {{ formatMoney(calcMonto(row, form.lecturas[index])) }}
                    </template>
                    <span v-else class="text-slate-400">—</span>
                  </td>
                  <td class="px-4 py-3 text-center">
                    <input
                      v-if="form.lecturas[index]"
                      v-model="form.lecturas[index].es_reemplazo_medidor"
                      type="checkbox"
                      title="Marcar si el medidor fue reemplazado o reiniciado"
                      class="rounded border-slate-300"
                    />
                  </td>
                  <td class="px-4 py-3">
                    <input
                      v-if="form.lecturas[index]"
                      v-model="form.lecturas[index].observaciones"
                      type="text"
                      placeholder="Opcional"
                      class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1.5 text-sm"
                    />
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Footer de resumen y guardado -->
          <div
            v-if="medidores.length > 0"
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/60 px-4 py-3"
          >
            <div class="text-sm text-slate-600 dark:text-slate-400">
              Lecturas completadas: <strong>{{ filledCount }}</strong> de {{ medidores.length }}
              · Consumo acumulado: <strong>{{ formatNumber(totalConsumo) }}</strong>
              · Monto total estimado: <strong>{{ formatMoney(totalMonto) }}</strong>
            </div>

            <Button type="submit" :disabled="form.processing || filledCount === 0">
              <Save class="h-4 w-4" />
              Guardar lecturas ({{ filledCount }})
            </Button>
          </div>
        </div>
      </form>
    </div>
  </AppLayout>
</template>
