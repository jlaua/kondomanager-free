<!--
SPDX-License-Identifier: AGPL-3.0-or-later
Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
-->
<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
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
  CheckCircle2,
  Clock,
  FileText,
  Receipt,
  Search,
  XCircle,
} from 'lucide-vue-next';
import type { Flash } from '@/types/flash';

interface CondominioOption {
  id: number;
  nome: string;
}

interface VoucherRow {
  id: number;
  condominio_id: number;
  condominio_nome: string;
  immobile_id: number;
  immobile_label: string;
  user_id: number;
  residente_nombre: string;
  residente_email: string;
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
  created_at: string | null;
}

interface VoucherStats {
  pendientes: number;
  procesados: number;
  rechazados: number;
  monto_pendiente: number;
  monto_procesado: number;
}

const props = defineProps<{
  vouchers: VoucherRow[];
  stats: VoucherStats;
  condomini: CondominioOption[];
  bancos: string[];
  filters: {
    condominio_id: number | null;
    periodo: string | null;
    estado: string | null;
    banco: string | null;
    search: string;
  };
  periodoActual: string;
}>();

const page = usePage<{ flash?: { message?: Flash }; regional_tax?: { moneda_simbolo?: string } }>();
const flashMessage = computed(() => page.props.flash?.message);
const monedaSimbolo = computed(() => page.props.regional_tax?.moneda_simbolo ?? 'S/');

const filterCondominioId = ref<string>(props.filters.condominio_id ? String(props.filters.condominio_id) : '');
const filterPeriodo = ref<string>(props.filters.periodo ?? '');
const filterEstado = ref<string>(props.filters.estado ?? '');
const filterBanco = ref<string>(props.filters.banco ?? '');
const filterSearch = ref<string>(props.filters.search ?? '');

function applyFilters() {
  router.get(
    '/admin/vouchers',
    {
      condominio_id: filterCondominioId.value || undefined,
      periodo: filterPeriodo.value || undefined,
      estado: filterEstado.value || undefined,
      banco: filterBanco.value || undefined,
      search: filterSearch.value.trim() || undefined,
    },
    { preserveState: true, preserveScroll: true }
  );
}

// Modal Procesar / Rechazar
const actionDialogOpen = ref(false);
const actionType = ref<'procesar' | 'rechazar'>('procesar');
const selectedVoucher = ref<VoucherRow | null>(null);

const actionForm = useForm({
  comentario_admin: '',
});

function openActionDialog(voucher: VoucherRow, type: 'procesar' | 'rechazar') {
  selectedVoucher.value = voucher;
  actionType.value = type;
  actionForm.reset();
  actionForm.clearErrors();
  actionDialogOpen.value = true;
}

function submitAction() {
  if (!selectedVoucher.value) return;
  const endpoint =
    actionType.value === 'procesar'
      ? `/admin/vouchers/${selectedVoucher.value.id}/procesar`
      : `/admin/vouchers/${selectedVoucher.value.id}/rechazar`;

  actionForm.post(endpoint, {
    preserveScroll: true,
    onSuccess: () => {
      actionDialogOpen.value = false;
      selectedVoucher.value = null;
    },
  });
}

function formatMoney(value: number): string {
  return `${monedaSimbolo.value} ${Number(value || 0).toLocaleString('es-PE', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })}`;
}

function estadoLabel(estado: VoucherRow['estado']): string {
  if (estado === 'procesado') return 'Procesado';
  if (estado === 'rechazado') return 'Rechazado';
  return 'Pendiente';
}

function estadoBadgeClass(estado: VoucherRow['estado']): string {
  if (estado === 'procesado') return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300';
  if (estado === 'rechazado') return 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300';
  return 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300';
}
</script>

<template>
  <Head title="Conciliación de Comprobantes de Pago" />

  <AppLayout :breadcrumbs="[]">
    <div class="px-6 py-8 space-y-6">
      <!-- Encabezado -->
      <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 flex items-center gap-2">
          <Receipt class="h-6 w-6 text-emerald-600" />
          Comprobantes de Pago (Vouchers)
        </h1>
        <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">
          Revisa, valida y concilia los depósitos y transferencias bancarias reportados por los residentes.
        </p>
      </div>

      <div v-if="flashMessage">
        <Alert :message="flashMessage.message" :type="flashMessage.type" />
      </div>

      <!-- KPIs -->
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-amber-200 dark:border-amber-900/60 bg-amber-50/60 dark:bg-amber-950/20 p-4 shadow-sm">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wide text-amber-800 dark:text-amber-300">
              Pendientes
            </span>
            <Clock class="h-4 w-4 text-amber-600" />
          </div>
          <div class="mt-2 flex items-baseline justify-between">
            <span class="text-2xl font-bold text-slate-900 dark:text-slate-100">{{ stats.pendientes }}</span>
            <span class="text-sm font-semibold text-amber-700 dark:text-amber-300">
              {{ formatMoney(stats.monto_pendiente) }}
            </span>
          </div>
        </div>

        <div class="rounded-2xl border border-emerald-200 dark:border-emerald-900/60 bg-emerald-50/60 dark:bg-emerald-950/20 p-4 shadow-sm">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wide text-emerald-800 dark:text-emerald-300">
              Procesados
            </span>
            <CheckCircle2 class="h-4 w-4 text-emerald-600" />
          </div>
          <div class="mt-2 flex items-baseline justify-between">
            <span class="text-2xl font-bold text-slate-900 dark:text-slate-100">{{ stats.procesados }}</span>
            <span class="text-sm font-semibold text-emerald-700 dark:text-emerald-300">
              {{ formatMoney(stats.monto_procesado) }}
            </span>
          </div>
        </div>

        <div class="rounded-2xl border border-red-200 dark:border-red-900/60 bg-red-50/60 dark:bg-red-950/20 p-4 shadow-sm">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wide text-red-800 dark:text-red-300">
              Rechazados
            </span>
            <XCircle class="h-4 w-4 text-red-600" />
          </div>
          <div class="mt-2 flex items-baseline justify-between">
            <span class="text-2xl font-bold text-slate-900 dark:text-slate-100">{{ stats.rechazados }}</span>
            <span class="text-xs text-slate-500">Comprobantes observados</span>
          </div>
        </div>
      </div>

      <!-- Filtros -->
      <div class="border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-slate-950 p-4 shadow-sm">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-6">
          <div>
            <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Condominio</label>
            <select
              v-model="filterCondominioId"
              class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
              @change="applyFilters"
            >
              <option value="">Todos</option>
              <option v-for="c in condomini" :key="c.id" :value="String(c.id)">{{ c.nome }}</option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Periodo</label>
            <input
              v-model="filterPeriodo"
              type="month"
              class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
              @change="applyFilters"
            />
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Estado</label>
            <select
              v-model="filterEstado"
              class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
              @change="applyFilters"
            >
              <option value="">Todos</option>
              <option value="pendiente">Pendiente</option>
              <option value="procesado">Procesado</option>
              <option value="rechazado">Rechazado</option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Banco / Medio</label>
            <select
              v-model="filterBanco"
              class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
              @change="applyFilters"
            >
              <option value="">Todos</option>
              <option v-for="b in bancos" :key="b" :value="b">{{ b }}</option>
            </select>
          </div>

          <div class="md:col-span-2">
            <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Buscar operación o unidad</label>
            <div class="flex gap-2">
              <input
                v-model="filterSearch"
                type="text"
                placeholder="N.º operación, unidad, residente..."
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

      <!-- Tabla de Comprobantes -->
      <div class="border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-slate-950 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
          <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 dark:bg-slate-900 text-xs uppercase text-slate-600 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
              <tr>
                <th class="px-4 py-3">Fecha / Periodo</th>
                <th class="px-4 py-3">Unidad / Residente</th>
                <th class="px-4 py-3">Banco / Operación</th>
                <th class="px-4 py-3 text-right">Monto</th>
                <th class="px-4 py-3">Comprobante</th>
                <th class="px-4 py-3">Estado</th>
                <th class="px-4 py-3 text-right">Acciones</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
              <tr v-if="vouchers.length === 0">
                <td colspan="7" class="px-4 py-10 text-center text-slate-500">
                  No se encontraron comprobantes de pago con los filtros seleccionados.
                </td>
              </tr>

              <tr
                v-for="v in vouchers"
                :key="v.id"
                class="hover:bg-slate-50/70 dark:hover:bg-slate-900/50 transition-colors"
              >
                <td class="px-4 py-3 whitespace-nowrap">
                  <div class="font-medium text-slate-900 dark:text-slate-100">{{ v.fecha_pago_label }}</div>
                  <div class="text-xs text-slate-500">Periodo {{ v.periodo }}</div>
                </td>
                <td class="px-4 py-3">
                  <div class="font-medium text-slate-900 dark:text-slate-100">{{ v.immobile_label }}</div>
                  <div class="text-xs text-slate-500">{{ v.condominio_nome }} · {{ v.residente_nombre }}</div>
                  <div v-if="v.comentario_residente" class="text-xs text-slate-600 dark:text-slate-400 mt-1 italic">
                    "{{ v.comentario_residente }}"
                  </div>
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
                    Ver archivo
                  </a>
                  <span v-else class="text-xs text-slate-400">Sin adjunto</span>
                </td>
                <td class="px-4 py-3">
                  <span
                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                    :class="estadoBadgeClass(v.estado)"
                  >
                    {{ estadoLabel(v.estado) }}
                  </span>
                  <div v-if="v.revisado_por_nombre" class="text-[11px] text-slate-500 mt-1">
                    {{ v.revisado_por_nombre }} · {{ v.revisado_en }}
                  </div>
                  <div v-if="v.comentario_admin" class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                    {{ v.comentario_admin }}
                  </div>
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                  <div v-if="v.estado === 'pendiente'" class="flex justify-end gap-1.5">
                    <Button
                      size="sm"
                      variant="outline"
                      class="text-emerald-700 border-emerald-300 hover:bg-emerald-50 dark:text-emerald-400 dark:border-emerald-800"
                      @click="openActionDialog(v, 'procesar')"
                    >
                      <CheckCircle2 class="h-3.5 w-3.5" />
                      Procesar
                    </Button>
                    <Button
                      size="sm"
                      variant="outline"
                      class="text-red-700 border-red-300 hover:bg-red-50 dark:text-red-400 dark:border-red-800"
                      @click="openActionDialog(v, 'rechazar')"
                    >
                      <XCircle class="h-3.5 w-3.5" />
                      Rechazar
                    </Button>
                  </div>
                  <span v-else class="text-xs text-slate-400">—</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Modal Confirmar Procesar / Rechazar -->
      <Dialog v-model:open="actionDialogOpen">
        <DialogContent class="sm:max-w-md">
          <DialogHeader>
            <DialogTitle>
              {{ actionType === 'procesar' ? 'Procesar comprobante de pago' : 'Rechazar comprobante de pago' }}
            </DialogTitle>
            <DialogDescription v-if="selectedVoucher">
              {{ selectedVoucher.immobile_label }} · {{ selectedVoucher.banco }} Op.
              <strong>{{ selectedVoucher.numero_operacion }}</strong> ·
              <strong>{{ formatMoney(selectedVoucher.monto) }}</strong>
            </DialogDescription>
          </DialogHeader>

          <form class="space-y-4" @submit.prevent="submitAction">
            <div>
              <label class="block text-sm font-medium mb-1">
                Comentario de administración ({{ actionType === 'rechazar' ? 'motivo recomendado' : 'opcional' }})
              </label>
              <textarea
                v-model="actionForm.comentario_admin"
                rows="3"
                :placeholder="
                  actionType === 'procesar'
                    ? 'Ej. Conciliado en estado de cuenta BCP...'
                    : 'Ej. Número de operación no figura en el extracto bancario...'
                "
                class="w-full rounded-md border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm"
              />
              <p v-if="actionForm.errors.comentario_admin" class="text-xs text-red-600 mt-1">
                {{ actionForm.errors.comentario_admin }}
              </p>
            </div>

            <DialogFooter>
              <Button type="button" variant="outline" @click="actionDialogOpen = false">Cancelar</Button>
              <Button
                type="submit"
                :variant="actionType === 'rechazar' ? 'destructive' : 'default'"
                :disabled="actionForm.processing"
              >
                {{ actionType === 'procesar' ? 'Confirmar procesamiento' : 'Confirmar rechazo' }}
              </Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>
    </div>
  </AppLayout>
</template>
