<!--
SPDX-License-Identifier: AGPL-3.0-or-later
Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
-->
<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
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
import { Droplets, Zap, Flame, Camera, Gauge, Send } from 'lucide-vue-next';
import type { Flash } from '@/types/flash';

interface PortalLectura {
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
  observaciones: string | null;
}

interface PortalMedidor {
  id: number;
  condominio_nome: string | null;
  immobile_id: number;
  immobile_label: string;
  tipo: 'agua' | 'luz' | 'gas';
  codigo: string;
  unidad_medida: string;
  lectura_inicial: number;
  ultima_lectura: number;
  activo: boolean;
  lecturas: PortalLectura[];
}

const props = defineProps<{
  medidores: PortalMedidor[];
  periodoActual: string;
  fechaActual: string;
  sinAnagrafica: boolean;
}>();

const page = usePage<{ flash?: { message?: Flash }; regional_tax?: { moneda_simbolo?: string } }>();
const flashMessage = computed(() => page.props.flash?.message);
const monedaSimbolo = computed(() => page.props.regional_tax?.moneda_simbolo ?? 'S/');

const reportDialogOpen = ref(false);
const selectedMeter = ref<PortalMedidor | null>(null);

const reportForm = useForm({
  periodo: props.periodoActual,
  fecha_lectura: props.fechaActual,
  lectura_actual: '' as string | number,
  observaciones: '',
  foto: null as File | null,
});

function openReportDialog(medidor: PortalMedidor) {
  selectedMeter.value = medidor;
  reportForm.reset();
  reportForm.clearErrors();
  reportForm.periodo = props.periodoActual;
  reportForm.fecha_lectura = props.fechaActual;
  reportDialogOpen.value = true;
}

function onPhotoChange(event: Event) {
  const input = event.target as HTMLInputElement;
  reportForm.foto = input.files && input.files[0] ? input.files[0] : null;
}

function submitReport() {
  if (!selectedMeter.value) return;
  reportForm.post(`/user/medidores/${selectedMeter.value.id}/reportar`, {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      reportDialogOpen.value = false;
    },
  });
}

function tipoLabel(tipo: string): string {
  if (tipo === 'agua') return 'Agua';
  if (tipo === 'luz') return 'Luz';
  if (tipo === 'gas') return 'Gas';
  return tipo;
}

function estadoBadgeClass(estado: string): string {
  if (estado === 'validada') return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300';
  if (estado === 'pendiente') return 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300';
  return 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300';
}

function estadoLabel(estado: string): string {
  if (estado === 'validada') return 'Validada';
  if (estado === 'pendiente') return 'Pendiente de validación';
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
  <Head title="Mis Medidores y Consumos" />

  <AppLayout :breadcrumbs="[]">
    <div class="px-6 py-8 space-y-6">
      <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2">
          <Gauge class="h-6 w-6 text-sky-600" />
          Mis Medidores y Consumos
        </h1>
        <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">
          Consulta el historial de lecturas y consumos de tus unidades asignadas, o reporta una lectura con fotografía para validación de la administración.
        </p>
      </div>

      <div v-if="flashMessage">
        <Alert :message="flashMessage.message" :type="flashMessage.type" />
      </div>

      <div
        v-if="sinAnagrafica"
        class="rounded-2xl border border-amber-200 bg-amber-50 dark:bg-amber-950/30 dark:border-amber-900 p-6 text-sm text-amber-800 dark:text-amber-200"
      >
        Tu cuenta aún no está vinculada a una ficha de residente o unidad inmobiliaria. Contacta a la administración del condominio.
      </div>

      <div
        v-else-if="medidores.length === 0"
        class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 p-10 text-center text-sm text-slate-500"
      >
        No hay medidores registrados para tus unidades inmobiliarias.
      </div>

      <div v-else class="space-y-6">
        <div
          v-for="m in medidores"
          :key="m.id"
          class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 shadow-sm overflow-hidden"
        >
          <!-- Cabecera de la tarjeta del medidor -->
          <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between border-b border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/50 px-5 py-4">
            <div>
              <div class="flex items-center gap-2">
                <Droplets v-if="m.tipo === 'agua'" class="h-4 w-4 text-sky-600" />
                <Zap v-else-if="m.tipo === 'luz'" class="h-4 w-4 text-amber-600" />
                <Flame v-else class="h-4 w-4 text-orange-600" />
                <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">
                  {{ tipoLabel(m.tipo) }} — Medidor {{ m.codigo }}
                </h2>
              </div>
              <p class="text-xs text-slate-500 mt-0.5">
                {{ m.condominio_nome }} · {{ m.immobile_label }} · Última lectura validada:
                <strong>{{ formatNumber(m.ultima_lectura) }} {{ m.unidad_medida }}</strong>
              </p>
            </div>

            <Button v-if="m.activo" variant="outline" size="sm" @click="openReportDialog(m)">
              <Send class="h-4 w-4" />
              Reportar lectura
            </Button>
          </div>

          <!-- Historial de lecturas del medidor -->
          <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
              <thead class="bg-slate-50/50 dark:bg-slate-900/30 text-xs uppercase text-slate-600 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                <tr>
                  <th class="px-5 py-2.5">Periodo</th>
                  <th class="px-5 py-2.5">Fecha</th>
                  <th class="px-5 py-2.5 text-right">Lectura anterior</th>
                  <th class="px-5 py-2.5 text-right">Lectura actual</th>
                  <th class="px-5 py-2.5 text-right">Consumo</th>
                  <th class="px-5 py-2.5 text-right">Tarifa / Monto</th>
                  <th class="px-5 py-2.5">Estado</th>
                  <th class="px-5 py-2.5">Evidencia</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                <tr v-if="m.lecturas.length === 0">
                  <td colspan="8" class="px-5 py-6 text-center text-slate-500">
                    Todavía no hay lecturas registradas para este medidor.
                  </td>
                </tr>
                <tr v-for="l in m.lecturas" :key="l.id">
                  <td class="px-5 py-3 font-medium text-slate-900 dark:text-slate-100">{{ l.periodo }}</td>
                  <td class="px-5 py-3 text-slate-600 dark:text-slate-400">{{ l.fecha_lectura }}</td>
                  <td class="px-5 py-3 text-right">{{ formatNumber(l.lectura_anterior) }} {{ m.unidad_medida }}</td>
                  <td class="px-5 py-3 text-right font-medium">{{ formatNumber(l.lectura_actual) }} {{ m.unidad_medida }}</td>
                  <td class="px-5 py-3 text-right font-semibold text-emerald-700 dark:text-emerald-400">
                    {{ formatNumber(l.consumo) }} {{ m.unidad_medida }}
                  </td>
                  <td class="px-5 py-3 text-right whitespace-nowrap">
                    <div class="font-semibold text-slate-900 dark:text-slate-100">
                      {{ formatMoney(l.monto_calculado) }}
                    </div>
                    <div class="text-[11px] text-slate-500">
                      {{ formatMoney(l.precio_unitario, 4) }} / {{ m.unidad_medida }}
                    </div>
                  </td>
                  <td class="px-5 py-3">
                    <span
                      class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                      :class="estadoBadgeClass(l.estado)"
                    >
                      {{ estadoLabel(l.estado) }}
                    </span>
                  </td>
                  <td class="px-5 py-3">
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
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Modal Autorreporte de Residente -->
      <Dialog v-model:open="reportDialogOpen">
        <DialogContent class="sm:max-w-lg">
          <DialogHeader>
            <DialogTitle>Reportar lectura de medidor</DialogTitle>
            <DialogDescription v-if="selectedMeter">
              Medidor <strong>{{ selectedMeter.codigo }}</strong> ({{ selectedMeter.immobile_label }}).
              Última lectura validada: <strong>{{ formatNumber(selectedMeter.ultima_lectura) }} {{ selectedMeter.unidad_medida }}</strong>.
              Tu lectura quedará en estado pendiente hasta ser validada por la administración.
            </DialogDescription>
          </DialogHeader>

          <form class="space-y-4" @submit.prevent="submitReport">
            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-sm font-medium mb-1">Periodo (AAAA-MM)</label>
                <input
                  v-model="reportForm.periodo"
                  type="month"
                  required
                  class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
                />
              </div>
              <div>
                <label class="block text-sm font-medium mb-1">Fecha</label>
                <input
                  v-model="reportForm.fecha_lectura"
                  type="date"
                  required
                  class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
                />
              </div>
            </div>

            <div>
              <label class="block text-sm font-medium mb-1">
                Lectura actual ({{ selectedMeter?.unidad_medida }})
              </label>
              <input
                v-model="reportForm.lectura_actual"
                type="number"
                step="0.001"
                min="0"
                required
                class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
              />
              <p v-if="reportForm.errors.lectura_actual" class="text-xs text-red-600 mt-1">
                {{ reportForm.errors.lectura_actual }}
              </p>
            </div>

            <div>
              <label class="block text-sm font-medium mb-1">Fotografía del medidor (recomendado)</label>
              <input type="file" accept="image/*" class="w-full text-sm" @change="onPhotoChange" />
              <p v-if="reportForm.errors.foto" class="text-xs text-red-600 mt-1">{{ reportForm.errors.foto }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium mb-1">Observaciones (opcional)</label>
              <textarea
                v-model="reportForm.observaciones"
                rows="2"
                class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
              />
            </div>

            <DialogFooter>
              <Button type="button" variant="outline" @click="reportDialogOpen = false">Cancelar</Button>
              <Button type="submit" :disabled="reportForm.processing">Enviar lectura</Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>
    </div>
  </AppLayout>
</template>
