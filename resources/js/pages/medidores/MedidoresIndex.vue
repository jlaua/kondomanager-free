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
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import {
  Droplets,
  Zap,
  Flame,
  Plus,
  Download,
  ClipboardList,
  History,
  Pencil,
  Trash2,
  Gauge,
  Search,
} from 'lucide-vue-next';
import type { Flash } from '@/types/flash';

interface CondominioOption {
  id: number;
  nome: string;
}

interface ImmobileOption {
  id: number;
  condominio_id: number;
  label: string;
}

interface MedidorRow {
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
  ultima_fecha: string | null;
  ultimo_periodo: string | null;
  ultimo_consumo: number | null;
  ultimo_precio_unitario: number | null;
  ultimo_monto_calculado: number | null;
  lecturas_count: number;
  lecturas_pendientes_count: number;
  activo: boolean;
  notas: string | null;
}

const props = defineProps<{
  condomini: CondominioOption[];
  immobili: ImmobileOption[];
  medidores: MedidorRow[];
  filters: {
    condominio_id: number | null;
    tipo: string | null;
    activo: string | null;
    search: string;
  };
  periodoActual: string;
  fechaActual: string;
  defaultPrecioUnitario?: number;
}>();

const page = usePage<{ flash?: { message?: Flash }; regional_tax?: { moneda_simbolo?: string } }>();
const flashMessage = computed(() => page.props.flash?.message);
const monedaSimbolo = computed(() => page.props.regional_tax?.moneda_simbolo ?? 'S/');
const defaultTarifa = computed(() => props.defaultPrecioUnitario ?? 4.075);

const filterCondominioId = ref<string>(props.filters.condominio_id ? String(props.filters.condominio_id) : '');
const filterTipo = ref<string>(props.filters.tipo ?? '');
const filterActivo = ref<string>(props.filters.activo ?? '');
const filterSearch = ref<string>(props.filters.search ?? '');

function applyFilters() {
  router.get(
    '/admin/medidores',
    {
      condominio_id: filterCondominioId.value || undefined,
      tipo: filterTipo.value || undefined,
      activo: filterActivo.value || undefined,
      search: filterSearch.value.trim() || undefined,
    },
    { preserveState: true, preserveScroll: true }
  );
}

const exportCsvUrl = computed(() => {
  const params = new URLSearchParams();
  if (filterCondominioId.value) params.set('condominio_id', filterCondominioId.value);
  if (filterTipo.value) params.set('tipo', filterTipo.value);
  const qs = params.toString();
  return `/admin/medidores/exportar${qs ? `?${qs}` : ''}`;
});

const bulkUrl = computed(() => {
  const params = new URLSearchParams();
  if (filterCondominioId.value) params.set('condominio_id', filterCondominioId.value);
  params.set('periodo', props.periodoActual);
  return `/admin/medidores/masivo?${params.toString()}`;
});

// Modal Crear / Editar Medidor
const meterDialogOpen = ref(false);
const editingMeter = ref<MedidorRow | null>(null);

const meterForm = useForm({
  condominio_id: '' as string | number,
  immobile_id: '' as string | number,
  tipo: 'agua' as 'agua' | 'luz' | 'gas',
  codigo: '',
  unidad_medida: 'm3',
  lectura_inicial: 0 as number | string,
  activo: true,
  notas: '',
});

const availableImmobili = computed(() => {
  const cid = Number(meterForm.condominio_id);
  if (!cid) return props.immobili;
  return props.immobili.filter((im) => im.condominio_id === cid);
});

watch(
  () => meterForm.tipo,
  (newTipo) => {
    if (!editingMeter.value) {
      meterForm.unidad_medida = newTipo === 'luz' ? 'kWh' : 'm3';
    }
  }
);

watch(
  () => meterForm.condominio_id,
  (newCid, oldCid) => {
    if (oldCid && newCid !== oldCid && !editingMeter.value) {
      meterForm.immobile_id = '';
    }
  }
);

function openCreateMeter() {
  editingMeter.value = null;
  meterForm.reset();
  meterForm.clearErrors();
  meterForm.condominio_id = filterCondominioId.value || (props.condomini[0]?.id ?? '');
  meterForm.tipo = 'agua';
  meterForm.unidad_medida = 'm3';
  meterForm.lectura_inicial = 0;
  meterForm.activo = true;
  meterDialogOpen.value = true;
}

function openEditMeter(medidor: MedidorRow) {
  editingMeter.value = medidor;
  meterForm.clearErrors();
  meterForm.condominio_id = medidor.condominio_id;
  meterForm.immobile_id = medidor.immobile_id;
  meterForm.tipo = medidor.tipo;
  meterForm.codigo = medidor.codigo;
  meterForm.unidad_medida = medidor.unidad_medida;
  meterForm.lectura_inicial = medidor.lectura_inicial;
  meterForm.activo = medidor.activo;
  meterForm.notas = medidor.notas ?? '';
  meterDialogOpen.value = true;
}

function submitMeter() {
  if (editingMeter.value) {
    meterForm.put(`/admin/medidores/${editingMeter.value.id}`, {
      preserveScroll: true,
      onSuccess: () => {
        meterDialogOpen.value = false;
      },
    });
  } else {
    meterForm.post('/admin/medidores', {
      preserveScroll: true,
      onSuccess: () => {
        meterDialogOpen.value = false;
      },
    });
  }
}

function deleteMeter(medidor: MedidorRow) {
  if (!window.confirm(`¿Desea eliminar el medidor "${medidor.codigo}" (${medidor.immobile_label})?`)) {
    return;
  }
  router.delete(`/admin/medidores/${medidor.id}`, { preserveScroll: true });
}

// Modal Registro Rápido de Lectura
const readingDialogOpen = ref(false);
const selectedMeter = ref<MedidorRow | null>(null);

const readingForm = useForm({
  periodo: props.periodoActual,
  fecha_lectura: props.fechaActual,
  lectura_actual: '' as string | number,
  precio_unitario: (props.defaultPrecioUnitario ?? 4.075) as string | number,
  es_reemplazo_medidor: false,
  observaciones: '',
  foto: null as File | null,
});

const estimatedConsumption = computed(() => {
  if (!selectedMeter.value || readingForm.lectura_actual === '' || readingForm.lectura_actual === null) {
    return null;
  }
  const actual = Number(readingForm.lectura_actual);
  if (Number.isNaN(actual)) return null;
  const anterior = selectedMeter.value.ultima_lectura;
  if (readingForm.es_reemplazo_medidor && actual < anterior) {
    return actual;
  }
  return Number((actual - anterior).toFixed(3));
});

const estimatedAmount = computed(() => {
  if (estimatedConsumption.value === null || estimatedConsumption.value < 0) return null;
  const tarifa = Number(readingForm.precio_unitario);
  if (Number.isNaN(tarifa) || tarifa < 0) return null;
  return Number((estimatedConsumption.value * tarifa).toFixed(2));
});

function openQuickReading(medidor: MedidorRow) {
  selectedMeter.value = medidor;
  readingForm.reset();
  readingForm.clearErrors();
  readingForm.periodo = props.periodoActual;
  readingForm.fecha_lectura = props.fechaActual;
  readingForm.lectura_actual = '';
  readingForm.precio_unitario = defaultTarifa.value;
  readingForm.es_reemplazo_medidor = false;
  readingForm.observaciones = '';
  readingForm.foto = null;
  readingDialogOpen.value = true;
}

function onPhotoChange(event: Event) {
  const input = event.target as HTMLInputElement;
  readingForm.foto = input.files && input.files[0] ? input.files[0] : null;
}

function submitReading() {
  if (!selectedMeter.value) return;
  readingForm.post(`/admin/medidores/${selectedMeter.value.id}/lecturas`, {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      readingDialogOpen.value = false;
    },
  });
}

function tipoLabel(tipo: string): string {
  if (tipo === 'agua') return 'Agua';
  if (tipo === 'luz') return 'Luz';
  if (tipo === 'gas') return 'Gas';
  return tipo;
}

function tipoBadgeClass(tipo: string): string {
  if (tipo === 'agua') return 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300';
  if (tipo === 'luz') return 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300';
  return 'bg-orange-100 text-orange-800 dark:bg-orange-900/40 dark:text-orange-300';
}

function formatNumber(value: number | null): string {
  if (value === null || value === undefined) return '—';
  return Number(value).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 3 });
}

function formatMoney(value: number | null): string {
  if (value === null || value === undefined) return '—';
  return `${monedaSimbolo.value} ${Number(value).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}
</script>

<template>
  <Head title="Medidores y Lecturas" />

  <AppLayout :breadcrumbs="[]">
    <div class="px-6 py-8 space-y-6">
      <!-- Encabezado -->
      <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
          <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2">
            <Gauge class="h-6 w-6 text-sky-600" />
            Lecturas de Medidores
          </h1>
          <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">
            Administra los medidores de agua, luz y gas por unidad, registra consumos mensuales y exporta reportes para liquidación.
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <Link :href="bulkUrl">
            <Button variant="outline" size="sm">
              <ClipboardList class="h-4 w-4" />
              Carga masiva mensual
            </Button>
          </Link>
          <a :href="exportCsvUrl">
            <Button variant="outline" size="sm">
              <Download class="h-4 w-4" />
              Exportar CSV
            </Button>
          </a>
          <Button size="sm" @click="openCreateMeter">
            <Plus class="h-4 w-4" />
            Nuevo medidor
          </Button>
        </div>
      </div>

      <div v-if="flashMessage">
        <Alert :message="flashMessage.message" :type="flashMessage.type" />
      </div>

      <!-- Filtros -->
      <div class="border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-slate-950 p-4 shadow-sm">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-5">
          <div>
            <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Condominio</label>
            <select
              v-model="filterCondominioId"
              class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
              @change="applyFilters"
            >
              <option value="">Todos los condominios</option>
              <option v-for="c in condomini" :key="c.id" :value="String(c.id)">
                {{ c.nome }}
              </option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Servicio</label>
            <select
              v-model="filterTipo"
              class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
              @change="applyFilters"
            >
              <option value="">Todos</option>
              <option value="agua">Agua</option>
              <option value="luz">Luz</option>
              <option value="gas">Gas</option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Estado</label>
            <select
              v-model="filterActivo"
              class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
              @change="applyFilters"
            >
              <option value="">Todos</option>
              <option value="1">Activos</option>
              <option value="0">Inactivos</option>
            </select>
          </div>

          <div class="md:col-span-2">
            <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Buscar código o unidad</label>
            <div class="flex gap-2">
              <input
                v-model="filterSearch"
                type="text"
                placeholder="Ej. AG-101, Int. 201..."
                class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
                @keyup.enter="applyFilters"
              />
              <Button variant="secondary" size="sm" @click="applyFilters">
                <Search class="h-4 w-4" />
                Buscar
              </Button>
            </div>
          </div>
        </div>
      </div>

      <!-- Tabla de Medidores -->
      <div class="border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-slate-950 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
          <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 dark:bg-slate-900 text-xs uppercase text-slate-600 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
              <tr>
                <th class="px-4 py-3">Condominio / Unidad</th>
                <th class="px-4 py-3">Tipo</th>
                <th class="px-4 py-3">Código / Serie</th>
                <th class="px-4 py-3 text-right">Última lectura</th>
                <th class="px-4 py-3 text-right">Último consumo</th>
                <th class="px-4 py-3">Estado</th>
                <th class="px-4 py-3 text-right">Acciones</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
              <tr v-if="medidores.length === 0">
                <td colspan="7" class="px-4 py-10 text-center text-slate-500">
                  No se encontraron medidores con los filtros seleccionados.
                </td>
              </tr>
              <tr
                v-for="m in medidores"
                :key="m.id"
                class="hover:bg-slate-50/70 dark:hover:bg-slate-900/50 transition-colors"
              >
                <td class="px-4 py-3">
                  <div class="font-medium text-slate-900 dark:text-slate-100">{{ m.immobile_label }}</div>
                  <div class="text-xs text-slate-500">{{ m.condominio_nome }}</div>
                </td>
                <td class="px-4 py-3">
                  <span
                    class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium"
                    :class="tipoBadgeClass(m.tipo)"
                  >
                    <Droplets v-if="m.tipo === 'agua'" class="h-3 w-3" />
                    <Zap v-else-if="m.tipo === 'luz'" class="h-3 w-3" />
                    <Flame v-else class="h-3 w-3" />
                    {{ tipoLabel(m.tipo) }}
                  </span>
                </td>
                <td class="px-4 py-3 font-mono text-xs text-slate-800 dark:text-slate-200">
                  {{ m.codigo }}
                  <span class="text-slate-400 ml-1">({{ m.unidad_medida }})</span>
                </td>
                <td class="px-4 py-3 text-right">
                  <div class="font-medium text-slate-900 dark:text-slate-100">
                    {{ formatNumber(m.ultima_lectura) }} {{ m.unidad_medida }}
                  </div>
                  <div class="text-xs text-slate-500">
                    {{ m.ultima_fecha ? `${m.ultimo_periodo} (${m.ultima_fecha})` : 'Lectura inicial' }}
                  </div>
                </td>
                <td class="px-4 py-3 text-right">
                  <template v-if="m.ultimo_consumo !== null">
                    <div class="font-medium text-emerald-700 dark:text-emerald-400">
                      {{ formatNumber(m.ultimo_consumo) }} {{ m.unidad_medida }}
                    </div>
                    <div v-if="m.ultimo_monto_calculado !== null" class="text-xs text-slate-500">
                      {{ formatMoney(m.ultimo_monto_calculado) }}
                    </div>
                  </template>
                  <span v-else class="text-slate-400">—</span>
                </td>
                <td class="px-4 py-3">
                  <div class="flex flex-col gap-1">
                    <span
                      class="inline-flex w-fit items-center rounded-full px-2 py-0.5 text-xs font-medium"
                      :class="m.activo
                        ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300'
                        : 'bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-300'"
                    >
                      {{ m.activo ? 'Activo' : 'Inactivo' }}
                    </span>
                    <span
                      v-if="m.lecturas_pendientes_count > 0"
                      class="inline-flex w-fit items-center rounded-full bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 px-2 py-0.5 text-[11px] font-medium"
                    >
                      {{ m.lecturas_pendientes_count }} pendiente(s)
                    </span>
                  </div>
                </td>
                <td class="px-4 py-3 text-right">
                  <div class="flex justify-end items-center gap-1">
                    <Button
                      v-if="m.activo"
                      variant="outline"
                      size="sm"
                      title="Registrar lectura"
                      @click="openQuickReading(m)"
                    >
                      + Lectura
                    </Button>
                    <Link :href="`/admin/medidores/${m.id}/historial`">
                      <Button variant="ghost" size="icon-sm" title="Ver historial">
                        <History class="h-4 w-4" />
                      </Button>
                    </Link>
                    <Button variant="ghost" size="icon-sm" title="Editar medidor" @click="openEditMeter(m)">
                      <Pencil class="h-4 w-4" />
                    </Button>
                    <Button
                      variant="ghost"
                      size="icon-sm"
                      class="text-red-600 hover:text-red-700"
                      title="Eliminar medidor"
                      @click="deleteMeter(m)"
                    >
                      <Trash2 class="h-4 w-4" />
                    </Button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Modal Alta / Edición de Medidor -->
      <Dialog v-model:open="meterDialogOpen">
        <DialogContent class="sm:max-w-lg">
          <DialogHeader>
            <DialogTitle>{{ editingMeter ? 'Editar medidor' : 'Nuevo medidor' }}</DialogTitle>
            <DialogDescription>
              Asocia un medidor de agua, luz o gas a una unidad inmobiliaria del condominio.
            </DialogDescription>
          </DialogHeader>

          <form class="space-y-4" @submit.prevent="submitMeter">
            <div v-if="!editingMeter">
              <label class="block text-sm font-medium mb-1">Condominio</label>
              <select
                v-model="meterForm.condominio_id"
                required
                class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
              >
                <option value="" disabled>Seleccione un condominio</option>
                <option v-for="c in condomini" :key="c.id" :value="c.id">{{ c.nome }}</option>
              </select>
              <p v-if="meterForm.errors.condominio_id" class="text-xs text-red-600 mt-1">
                {{ meterForm.errors.condominio_id }}
              </p>
            </div>

            <div>
              <label class="block text-sm font-medium mb-1">Unidad inmobiliaria</label>
              <select
                v-model="meterForm.immobile_id"
                required
                class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
              >
                <option value="" disabled>Seleccione una unidad</option>
                <option v-for="im in availableImmobili" :key="im.id" :value="im.id">
                  {{ im.label }}
                </option>
              </select>
              <p v-if="meterForm.errors.immobile_id" class="text-xs text-red-600 mt-1">
                {{ meterForm.errors.immobile_id }}
              </p>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-sm font-medium mb-1">Tipo de servicio</label>
                <select
                  v-model="meterForm.tipo"
                  required
                  class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
                >
                  <option value="agua">Agua</option>
                  <option value="luz">Luz</option>
                  <option value="gas">Gas</option>
                </select>
              </div>

              <div>
                <label class="block text-sm font-medium mb-1">Unidad de medida</label>
                <input
                  v-model="meterForm.unidad_medida"
                  type="text"
                  required
                  placeholder="m3 o kWh"
                  class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
                />
              </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-sm font-medium mb-1">Código / N.º de serie</label>
                <input
                  v-model="meterForm.codigo"
                  type="text"
                  required
                  placeholder="Ej. AG-101"
                  class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
                />
                <p v-if="meterForm.errors.codigo" class="text-xs text-red-600 mt-1">{{ meterForm.errors.codigo }}</p>
              </div>

              <div>
                <label class="block text-sm font-medium mb-1">Lectura inicial</label>
                <input
                  v-model="meterForm.lectura_inicial"
                  type="number"
                  step="0.001"
                  min="0"
                  required
                  class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
                />
                <p v-if="meterForm.errors.lectura_inicial" class="text-xs text-red-600 mt-1">
                  {{ meterForm.errors.lectura_inicial }}
                </p>
              </div>
            </div>

            <div>
              <label class="block text-sm font-medium mb-1">Notas (opcional)</label>
              <textarea
                v-model="meterForm.notas"
                rows="2"
                placeholder="Ubicación del medidor, observaciones..."
                class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
              />
            </div>

            <label class="flex items-center gap-2 text-sm">
              <input v-model="meterForm.activo" type="checkbox" class="rounded border-slate-300" />
              Medidor activo
            </label>

            <DialogFooter>
              <Button type="button" variant="outline" @click="meterDialogOpen = false">Cancelar</Button>
              <Button type="submit" :disabled="meterForm.processing">
                {{ editingMeter ? 'Guardar cambios' : 'Registrar medidor' }}
              </Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>

      <!-- Modal Registro Rápido de Lectura -->
      <Dialog v-model:open="readingDialogOpen">
        <DialogContent class="sm:max-w-lg">
          <DialogHeader>
            <DialogTitle>Registrar lectura</DialogTitle>
            <DialogDescription v-if="selectedMeter">
              Medidor <strong>{{ selectedMeter.codigo }}</strong> — {{ selectedMeter.immobile_label }}
              (Última lectura: <strong>{{ formatNumber(selectedMeter.ultima_lectura) }} {{ selectedMeter.unidad_medida }}</strong>)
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
                <p v-if="readingForm.errors.periodo" class="text-xs text-red-600 mt-1">
                  {{ readingForm.errors.periodo }}
                </p>
              </div>

              <div>
                <label class="block text-sm font-medium mb-1">Fecha de lectura</label>
                <input
                  v-model="readingForm.fecha_lectura"
                  type="date"
                  required
                  class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
                />
                <p v-if="readingForm.errors.fecha_lectura" class="text-xs text-red-600 mt-1">
                  {{ readingForm.errors.fecha_lectura }}
                </p>
              </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-sm font-medium mb-1">
                  Lectura actual ({{ selectedMeter?.unidad_medida }})
                </label>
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
                <label class="block text-sm font-medium mb-1">
                  Tarifa unitaria ({{ monedaSimbolo }})
                </label>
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

            <div
              v-if="estimatedConsumption !== null"
              class="rounded-md px-3 py-2 text-xs"
              :class="estimatedConsumption < 0
                ? 'bg-red-50 text-red-700 dark:bg-red-950/50 dark:text-red-300'
                : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300'"
            >
              <span v-if="estimatedConsumption < 0">
                La lectura es menor que la anterior. Si el medidor fue reemplazado, marca la casilla de reemplazo.
              </span>
              <span v-else>
                Consumo calculado: <strong>{{ formatNumber(estimatedConsumption) }} {{ selectedMeter?.unidad_medida }}</strong>
                <template v-if="estimatedAmount !== null">
                  · Monto estimado: <strong>{{ formatMoney(estimatedAmount) }}</strong>
                </template>
              </span>
            </div>

            <label class="flex items-center gap-2 text-sm">
              <input
                v-model="readingForm.es_reemplazo_medidor"
                type="checkbox"
                class="rounded border-slate-300"
              />
              Reemplazo o reinicio de medidor (permite lectura menor a la anterior)
            </label>

            <div>
              <label class="block text-sm font-medium mb-1">Foto de evidencia (opcional, máx. 5 MB)</label>
              <input
                type="file"
                accept="image/*"
                class="w-full text-sm text-slate-600 dark:text-slate-300"
                @change="onPhotoChange"
              />
              <p v-if="readingForm.errors.foto" class="text-xs text-red-600 mt-1">{{ readingForm.errors.foto }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium mb-1">Observaciones (opcional)</label>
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
