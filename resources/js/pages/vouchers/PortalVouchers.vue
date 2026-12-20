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
import { FileText, Plus, Receipt } from 'lucide-vue-next';
import type { Flash } from '@/types/flash';

interface ImmobileOption {
  id: number;
  condominio_id: number;
  condominio_nome: string;
  label: string;
}

interface PortalVoucherRow {
  id: number;
  condominio_nome: string;
  immobile_id: number;
  immobile_label: string;
  periodo: string;
  banco: string;
  numero_operacion: string;
  fecha_pago: string | null;
  fecha_pago_label: string;
  monto: number;
  has_comprobante: boolean;
  comprobante_url: string | null;
  estado: 'pendiente' | 'procesado' | 'rechazado';
  comentario_residente: string | null;
  comentario_admin: string | null;
  revisado_por_nombre: string | null;
  revisado_en: string | null;
}

const props = defineProps<{
  vouchers: PortalVoucherRow[];
  immobili: ImmobileOption[];
  bancos: string[];
  periodoActual: string;
  fechaActual: string;
  sinAnagrafica: boolean;
}>();

const page = usePage<{ flash?: { message?: Flash }; regional_tax?: { moneda_simbolo?: string } }>();
const flashMessage = computed(() => page.props.flash?.message);
const monedaSimbolo = computed(() => page.props.regional_tax?.moneda_simbolo ?? 'S/');

const dialogOpen = ref(false);

const form = useForm({
  immobile_id: props.immobili[0]?.id ? String(props.immobili[0].id) : '',
  periodo: props.periodoActual,
  banco: 'BCP',
  numero_operacion: '',
  fecha_pago: props.fechaActual,
  monto: '' as string | number,
  comentario_residente: '',
  comprobante: null as File | null,
});

function openCreateDialog() {
  form.reset();
  form.clearErrors();
  form.immobile_id = props.immobili[0]?.id ? String(props.immobili[0].id) : '';
  form.periodo = props.periodoActual;
  form.banco = 'BCP';
  form.fecha_pago = props.fechaActual;
  form.comprobante = null;
  dialogOpen.value = true;
}

function onFileChange(event: Event) {
  const input = event.target as HTMLInputElement;
  form.comprobante = input.files && input.files[0] ? input.files[0] : null;
}

function submitVoucher() {
  form.post('/portal/vouchers', {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      dialogOpen.value = false;
    },
  });
}

function formatMoney(value: number): string {
  return `${monedaSimbolo.value} ${Number(value || 0).toLocaleString('es-PE', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })}`;
}

function estadoLabel(estado: PortalVoucherRow['estado']): string {
  if (estado === 'procesado') return 'Procesado';
  if (estado === 'rechazado') return 'Rechazado';
  return 'Pendiente de revisión';
}

function estadoBadgeClass(estado: PortalVoucherRow['estado']): string {
  if (estado === 'procesado') return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300';
  if (estado === 'rechazado') return 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300';
  return 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300';
}
</script>

<template>
  <Head title="Mis Comprobantes de Pago" />

  <AppLayout :breadcrumbs="[]">
    <div class="px-6 py-8 space-y-6">
      <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2">
            <Receipt class="h-6 w-6 text-emerald-600" />
            Mis comprobantes de pago
          </h1>
          <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">
            Registra tus transferencias, depósitos o pagos por Yape/Plin y consulta el estado de validación de la administración.
          </p>
        </div>

        <Button v-if="!sinAnagrafica && immobili.length > 0" size="sm" @click="openCreateDialog">
          <Plus class="h-4 w-4" />
          Registrar comprobante
        </Button>
      </div>

      <div v-if="flashMessage">
        <Alert :message="flashMessage.message" :type="flashMessage.type" />
      </div>

      <div
        v-if="sinAnagrafica || immobili.length === 0"
        class="rounded-2xl border border-amber-200 bg-amber-50 dark:bg-amber-950/30 dark:border-amber-900 p-6 text-sm text-amber-800 dark:text-amber-200"
      >
        Tu cuenta aún no está vinculada a una unidad inmobiliaria. Comunícate con la administración del condominio para habilitar el registro de comprobantes.
      </div>

      <div
        v-else
        class="border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-slate-950 overflow-hidden shadow-sm"
      >
        <div class="overflow-x-auto">
          <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 dark:bg-slate-900 text-xs uppercase text-slate-600 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
              <tr>
                <th class="px-4 py-3">Fecha / Periodo</th>
                <th class="px-4 py-3">Unidad</th>
                <th class="px-4 py-3">Banco / N.º Operación</th>
                <th class="px-4 py-3 text-right">Monto</th>
                <th class="px-4 py-3">Archivo</th>
                <th class="px-4 py-3">Estado</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
              <tr v-if="vouchers.length === 0">
                <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                  Aún no has registrado comprobantes de pago. Haz clic en «Registrar comprobante» para enviar tu primer voucher.
                </td>
              </tr>

              <tr v-for="v in vouchers" :key="v.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-900/40">
                <td class="px-4 py-3 whitespace-nowrap">
                  <div class="font-medium text-slate-900 dark:text-slate-100">{{ v.fecha_pago_label }}</div>
                  <div class="text-xs text-slate-500">Periodo {{ v.periodo }}</div>
                </td>
                <td class="px-4 py-3">
                  <div class="font-medium text-slate-900 dark:text-slate-100">{{ v.immobile_label }}</div>
                  <div class="text-xs text-slate-500">{{ v.condominio_nome }}</div>
                </td>
                <td class="px-4 py-3">
                  <div class="font-medium text-slate-900 dark:text-slate-100">{{ v.banco }}</div>
                  <div class="font-mono text-xs text-slate-600 dark:text-slate-400">Op: {{ v.numero_operacion }}</div>
                </td>
                <td class="px-4 py-3 text-right font-semibold text-slate-900 dark:text-slate-100 whitespace-nowrap">
                  {{ formatMoney(v.monto) }}
                </td>
                <td class="px-4 py-3">
                  <a
                    v-if="v.has_comprobante && v.comprobante_url"
                    :href="v.comprobante_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1 text-xs font-medium text-sky-600 hover:underline"
                  >
                    <FileText class="h-3.5 w-3.5" />
                    Ver comprobante
                  </a>
                  <span v-else class="text-xs text-slate-400">—</span>
                </td>
                <td class="px-4 py-3">
                  <span
                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                    :class="estadoBadgeClass(v.estado)"
                  >
                    {{ estadoLabel(v.estado) }}
                  </span>
                  <div v-if="v.comentario_admin" class="text-xs text-slate-600 dark:text-slate-400 mt-1">
                    Admin: {{ v.comentario_admin }}
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Modal Registrar Comprobante -->
      <Dialog v-model:open="dialogOpen">
        <DialogContent class="sm:max-w-lg">
          <DialogHeader>
            <DialogTitle>Registrar comprobante de pago</DialogTitle>
            <DialogDescription>
              Ingresa los datos de tu transferencia o pago para que la administración realice la conciliación.
            </DialogDescription>
          </DialogHeader>

          <form class="space-y-4" @submit.prevent="submitVoucher">
            <div>
              <label class="block text-sm font-medium mb-1">Unidad inmobiliaria *</label>
              <select
                v-model="form.immobile_id"
                required
                class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
              >
                <option value="" disabled>Seleccione una unidad</option>
                <option v-for="im in immobili" :key="im.id" :value="String(im.id)">
                  {{ im.label }} — {{ im.condominio_nome }}
                </option>
              </select>
              <p v-if="form.errors.immobile_id" class="text-xs text-red-600 mt-1">{{ form.errors.immobile_id }}</p>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block text-sm font-medium mb-1">Banco / Medio *</label>
                <select
                  v-model="form.banco"
                  required
                  class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
                >
                  <option v-for="b in bancos" :key="b" :value="b">{{ b }}</option>
                </select>
                <p v-if="form.errors.banco" class="text-xs text-red-600 mt-1">{{ form.errors.banco }}</p>
              </div>

              <div>
                <label class="block text-sm font-medium mb-1">N.º de operación *</label>
                <input
                  v-model="form.numero_operacion"
                  type="text"
                  required
                  placeholder="Ej. 00489231"
                  class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
                />
                <p v-if="form.errors.numero_operacion" class="text-xs text-red-600 mt-1">
                  {{ form.errors.numero_operacion }}
                </p>
              </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
              <div>
                <label class="block text-sm font-medium mb-1">Fecha de pago *</label>
                <input
                  v-model="form.fecha_pago"
                  type="date"
                  required
                  class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
                />
                <p v-if="form.errors.fecha_pago" class="text-xs text-red-600 mt-1">{{ form.errors.fecha_pago }}</p>
              </div>

              <div>
                <label class="block text-sm font-medium mb-1">Periodo *</label>
                <input
                  v-model="form.periodo"
                  type="month"
                  required
                  class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
                />
                <p v-if="form.errors.periodo" class="text-xs text-red-600 mt-1">{{ form.errors.periodo }}</p>
              </div>

              <div>
                <label class="block text-sm font-medium mb-1">Monto ({{ monedaSimbolo }}) *</label>
                <input
                  v-model="form.monto"
                  type="number"
                  step="0.01"
                  min="0.01"
                  required
                  placeholder="0.00"
                  class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
                />
                <p v-if="form.errors.monto" class="text-xs text-red-600 mt-1">{{ form.errors.monto }}</p>
              </div>
            </div>

            <div>
              <label class="block text-sm font-medium mb-1">Archivo comprobante (JPG, PNG, WebP o PDF, máx. 5 MB)</label>
              <input
                type="file"
                accept="image/*,.pdf"
                class="w-full text-sm text-slate-600 dark:text-slate-300"
                @change="onFileChange"
              />
              <p v-if="form.errors.comprobante" class="text-xs text-red-600 mt-1">{{ form.errors.comprobante }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium mb-1">Comentario (opcional)</label>
              <textarea
                v-model="form.comentario_residente"
                rows="2"
                placeholder="Ej. Pago cuota de mantenimiento + agua..."
                class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
              />
            </div>

            <DialogFooter>
              <Button type="button" variant="outline" @click="dialogOpen = false">Cancelar</Button>
              <Button type="submit" :disabled="form.processing">Enviar comprobante</Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>
    </div>
  </AppLayout>
</template>
