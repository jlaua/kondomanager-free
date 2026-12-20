<!--
SPDX-License-Identifier: AGPL-3.0-or-later
Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
-->
<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Alert from '@/components/Alert.vue';
import { Button } from '@/components/ui/button';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import { ArrowLeft, Camera, CheckCircle2, XCircle, Plus, History } from 'lucide-vue-next';
import type { Flash } from '@/types/flash';

interface MedidorDetail {
  id: number;
  condominio_id: number;
  condominio_nome: string | null;
  immobile_id: number;
  immobile_label: string;
  tipo: 'agua' | 'luz' | 'gas';
  codigo: string;
  unidad_medida: string;
  lectura_inicial: number;
  ultima_lectura: number;
  activo: boolean;
  notas: string | null;
}

interface LecturaRow {
  id: number;
  periodo: string;
  fecha_lectura: string | null;
  lectura_anterior: number;
  lectura_actual: number;
  consumo: number;
  precio_unitario: number;
  monto_calculado: number;
  es_reemplazo_medidor: boolean;
  estado: 'validada' | 'pendiente' | 'rechazada';
  has_foto: boolean;
  foto_url: string | null;
  registrado_por_nombre: string;
  observaciones: string | null;
  created_at: string | null;
}

const props = defineProps<{
  medidor: MedidorDetail;
  lecturas: LecturaRow[];
  filters: {
    periodo: string | null;
    estado: string | null;
  };
  periodoActual: string;
  fechaActual: string;
  defaultPrecioUnitario?: number;
}>();

const page = usePage<{ flash?: { message?: Flash }; regional_tax?: { moneda_simbolo?: string } }>();
const flashMessage = computed(() => page.props.flash?.message);
const monedaSimbolo = computed(() => page.props.regional_tax?.moneda_simbolo ?? 'S/');

const filterEstado = ref<string>(props.filters.estado ?? '');
const readingDialogOpen = ref(false);

const readingForm = useForm({
  periodo: props.periodoActual,
  fecha_lectura: props.fechaActual,
  lectura_actual: '' as string | number,
  precio_unitario: (props.defaultPrecioUnitario ?? 4.075) as string | number,
  es_reemplazo_medidor: false,
  observaciones: '',
  foto: null as File | null,
});

function applyFilters() {
  router.get(
    `/admin/medidores/${props.medidor.id}/historial`,
    {
      estado: filterEstado.value || undefined,
    },
    { preserveState: true, preserveScroll: true }
  );
}

function openNewReading() {
  readingForm.reset();
  readingForm.clearErrors();
  readingForm.periodo = props.periodoActual;
  readingForm.fecha_lectura = props.fechaActual;
  readingForm.precio_unitario = props.defaultPrecioUnitario ?? 4.075;
  readingDialogOpen.value = true;
}

function onPhotoChange(event: Event) {
  const input = event.target as HTMLInputElement;
  readingForm.foto = input.files && input.files[0] ? input.files[0] : null;
}

function submitReading() {
  readingForm.post(`/admin/medidores/${props.medidor.id}/lecturas`, {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      readingDialogOpen.value = false;
    },
  });
}

function cambiarEstado(lectura: LecturaRow, estado: 'validada' | 'rechazada') {
  const accion = estado === 'validada' ? 'validar' : 'rechazar';
  if (!window.confirm(`¿Desea ${accion} la lectura del periodo ${lectura.periodo}?`)) {
    return;
  }
  router.patch(
    `/admin/medidores/lecturas/${lectura.id}/estado`,
    { estado },
    { preserveScroll: true }
  );
}

const totalConsumoValidado = computed(() =>
  props.lecturas
    .filter((l) => l.estado === 'validada')
    .reduce((sum, l) => sum + Number(l.consumo || 0), 0)
);

const totalMontoValidado = computed(() =>
  props.lecturas
    .filter((l) => l.estado === 'validada')
    .reduce((sum, l) => sum + Number(l.monto_calculado || 0), 0)
);

function estadoBadgeClass(estado: string): string {
  if (estado === 'validada') return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300';
  if (estado === 'pendiente') return 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300';
  return 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300';
}

function estadoLabel(estado: string): string {
  if (estado === 'validada') return 'Validada';
  if (estado === 'pendiente') return 'Pendiente';
  return 'Rechazada';
}

function formatNumber(value: number | null): string {
  if (value === null || value === undefined) return '—';
  return Number(value).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 3 });
}

function formatMoney(value: number | null, decimals = 2): string {
  if (value === null || value === undefined) return '—';
  return `${monedaSimbolo.value} ${Number(value).toLocaleString('es-PE', { minimumFractionDigits: decimals, maximumFractionDigits: decimals })}`;
}
</script>

<template>
  <Head :title="`Historial Medidor ${medidor.codigo}`" />

  <AppLayout :breadcrumbs="[]">
    <div class="px-6 py-8 space-y-6">
      <!-- Encabezado -->
      <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
          <div class="mb-2">
            <Link
              :href="`/admin/medidores?condominio_id=${medidor.condominio_id}`"
              class="inline-flex items-center gap-1 text-sm text-sky-600 hover:underline"
            >
              <ArrowLeft class="h-4 w-4" />
              Volver al catálogo de medidores
            </Link>
          </div>
          <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2">
            <History class="h-6 w-6 text-sky-600" />
            Medidor {{ medidor.codigo }}
          </h1>
          <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">
            {{ medidor.condominio_nome }} · {{ medidor.immobile_label }} · Servicio: <strong class="uppercase">{{ medidor.tipo }}</strong> ({{ medidor.unidad_medida }})
          </p>
        </div>

        <Button v-if="medidor.activo" size="sm" @click="openNewReading">
          <Plus class="h-4 w-4" />
          Registrar lectura
        </Button>
      </div>

      <div v-if="flashMessage">
        <Alert :message="flashMessage.message" :type="flashMessage.type" />
      </div>

      <!-- Tarjetas de resumen -->
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 p-4 shadow-sm">
          <div class="text-xs font-medium text-slate-500">Lectura inicial</div>
          <div class="mt-1 text-xl font-semibold text-slate-900 dark:text-slate-100">
            {{ formatNumber(medidor.lectura_inicial) }} {{ medidor.unidad_medida }}
          </div>
        </div>

        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 p-4 shadow-sm">
          <div class="text-xs font-medium text-slate-500">Última lectura validada</div>
          <div class="mt-1 text-xl font-semibold text-sky-700 dark:text-sky-400">
            {{ formatNumber(medidor.ultima_lectura) }} {{ medidor.unidad_medida }}
          </div>
        </div>

        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 p-4 shadow-sm">
          <div class="text-xs font-medium text-slate-500">Consumo acumulado (validadas)</div>
          <div class="mt-1 text-xl font-semibold text-emerald-700 dark:text-emerald-400">
            {{ formatNumber(totalConsumoValidado) }} {{ medidor.unidad_medida }}
          </div>
        </div>

        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 p-4 shadow-sm">
          <div class="text-xs font-medium text-slate-500">Monto acumulado (validadas)</div>
          <div class="mt-1 text-xl font-semibold text-slate-900 dark:text-slate-100">
            {{ formatMoney(totalMontoValidado) }}
          </div>
        </div>
      </div>

      <!-- Filtro de estado -->
      <div class="flex items-center justify-between">
        <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">Historial cronológico</h2>
        <select
          v-model="filterEstado"
          class="rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-1.5 text-sm"
          @change="applyFilters"
        >
          <option value="">Todos los estados</option>
          <option value="validada">Validadas</option>
          <option value="pendiente">Pendientes</option>
          <option value="rechazada">Rechazadas</option>
        </select>
      </div>

      <!-- Tabla de historial -->
      <div class="border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-slate-950 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
          <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 dark:bg-slate-900 text-xs uppercase text-slate-600 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
              <tr>
                <th class="px-4 py-3">Periodo / Fecha</th>
                <th class="px-4 py-3 text-right">Lectura anterior</th>
                <th class="px-4 py-3 text-right">Lectura actual</th>
                <th class="px-4 py-3 text-right">Consumo</th>
                <th class="px-4 py-3 text-right">Tarifa / Monto</th>
                <th class="px-4 py-3">Estado</th>
                <th class="px-4 py-3">Evidencia</th>
                <th class="px-4 py-3">Registrado por / Notas</th>
                <th class="px-4 py-3 text-right">Acciones</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
              <tr v-if="lecturas.length === 0">
                <td colspan="9" class="px-4 py-10 text-center text-slate-500">
                  Aún no hay lecturas registradas para este medidor.
                </td>
              </tr>
              <tr v-for="l in lecturas" :key="l.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-900/40">
                <td class="px-4 py-3">
                  <div class="font-medium text-slate-900 dark:text-slate-100">{{ l.periodo }}</div>
                  <div class="text-xs text-slate-500">{{ l.fecha_lectura }}</div>
                </td>
                <td class="px-4 py-3 text-right">
                  {{ formatNumber(l.lectura_anterior) }} {{ medidor.unidad_medida }}
                </td>
                <td class="px-4 py-3 text-right font-medium text-slate-900 dark:text-slate-100">
                  {{ formatNumber(l.lectura_actual) }} {{ medidor.unidad_medida }}
                  <span
                    v-if="l.es_reemplazo_medidor"
                    class="block text-[11px] font-normal text-amber-600 dark:text-amber-400"
                  >
                    Reemplazo de medidor
                  </span>
                </td>
                <td class="px-4 py-3 text-right font-semibold text-emerald-700 dark:text-emerald-400">
                  {{ formatNumber(l.consumo) }} {{ medidor.unidad_medida }}
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                  <div class="font-semibold text-slate-900 dark:text-slate-100">
                    {{ formatMoney(l.monto_calculado) }}
                  </div>
                  <div class="text-[11px] text-slate-500">
                    {{ formatMoney(l.precio_unitario, 4) }} / {{ medidor.unidad_medida }}
                  </div>
                </td>
                <td class="px-4 py-3">
                  <span
                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                    :class="estadoBadgeClass(l.estado)"
                  >
                    {{ estadoLabel(l.estado) }}
                  </span>
                </td>
                <td class="px-4 py-3">
                  <a
                    v-if="l.has_foto && l.foto_url"
                    :href="l.foto_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1 text-xs font-medium text-sky-600 hover:underline"
                  >
                    <Camera class="h-3.5 w-3.5" />
                    Ver foto
                  </a>
                  <span v-else class="text-xs text-slate-400">—</span>
                </td>
                <td class="px-4 py-3">
                  <div class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ l.registrado_por_nombre }}</div>
                  <div v-if="l.observaciones" class="text-xs text-slate-500 mt-0.5">{{ l.observaciones }}</div>
                </td>
                <td class="px-4 py-3 text-right">
                  <div v-if="l.estado === 'pendiente'" class="flex justify-end gap-1">
                    <Button
                      variant="ghost"
                      size="icon-sm"
                      class="text-emerald-600 hover:text-emerald-700"
                      title="Validar lectura"
                      @click="cambiarEstado(l, 'validada')"
                    >
                      <CheckCircle2 class="h-4 w-4" />
                    </Button>
                    <Button
                      variant="ghost"
                      size="icon-sm"
                      class="text-red-600 hover:text-red-700"
                      title="Rechazar lectura"
                      @click="cambiarEstado(l, 'rechazada')"
                    >
                      <XCircle class="h-4 w-4" />
                    </Button>
                  </div>
                  <span v-else class="text-xs text-slate-400">—</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Modal Nueva Lectura -->
      <Dialog v-model:open="readingDialogOpen">
        <DialogContent class="sm:max-w-lg">
          <DialogHeader>
            <DialogTitle>Registrar lectura — {{ medidor.codigo }}</DialogTitle>
            <DialogDescription>
              Última lectura validada: <strong>{{ formatNumber(medidor.ultima_lectura) }} {{ medidor.unidad_medida }}</strong>
            </DialogDescription>
          </DialogHeader>

          <form class="space-y-4" @submit.prevent="submitReading">
            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-sm font-medium mb-1">Periodo (AAAA-MM)</label>
                <input
                  v-model="readingForm.periodo"
                  type="month"
                  required
                  class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
                />
              </div>
              <div>
                <label class="block text-sm font-medium mb-1">Fecha de lectura</label>
                <input
                  v-model="readingForm.fecha_lectura"
                  type="date"
                  required
                  class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
                />
              </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-sm font-medium mb-1">Lectura actual ({{ medidor.unidad_medida }})</label>
                <input
                  v-model="readingForm.lectura_actual"
                  type="number"
                  step="0.001"
                  min="0"
                  required
                  class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
                />
                <p v-if="readingForm.errors.lectura_actual" class="text-xs text-red-600 mt-1">
                  {{ readingForm.errors.lectura_actual }}
                </p>
              </div>
              <div>
                <label class="block text-sm font-medium mb-1">Tarifa unitaria ({{ monedaSimbolo }})</label>
                <input
                  v-model="readingForm.precio_unitario"
                  type="number"
                  step="0.0001"
                  min="0"
                  required
                  class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
                />
                <p v-if="readingForm.errors.precio_unitario" class="text-xs text-red-600 mt-1">
                  {{ readingForm.errors.precio_unitario }}
                </p>
              </div>
            </div>

            <label class="flex items-center gap-2 text-sm">
              <input v-model="readingForm.es_reemplazo_medidor" type="checkbox" class="rounded border-slate-300" />
              Reemplazo o reinicio de medidor
            </label>

            <div>
              <label class="block text-sm font-medium mb-1">Foto de evidencia (opcional)</label>
              <input type="file" accept="image/*" class="w-full text-sm" @change="onPhotoChange" />
            </div>

            <div>
              <label class="block text-sm font-medium mb-1">Observaciones</label>
              <textarea
                v-model="readingForm.observaciones"
                rows="2"
                class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
              />
            </div>

            <DialogFooter>
              <Button type="button" variant="outline" @click="readingDialogOpen = false">Cancelar</Button>
              <Button type="submit" :disabled="readingForm.processing">Guardar lectura</Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>
    </div>
  </AppLayout>
</template>
