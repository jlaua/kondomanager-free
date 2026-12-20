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
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import {
  Ban,
  Building2,
  CalendarDays,
  CheckCircle2,
  Clock,
  Plus,
  Settings2,
  XCircle,
} from 'lucide-vue-next';
import type { Flash } from '@/types/flash';

interface ReservaItem {
  id: number;
  area_comun_id: number;
  area_nombre: string;
  condominio_id: number;
  condominio_nome: string;
  immobile_id: number;
  immobile_label: string;
  user_id: number;
  usuario_nombre: string;
  usuario_email: string;
  fecha: string;
  fecha_label: string;
  hora_inicio: string;
  hora_fin: string;
  cantidad_invitados: number | null;
  estado: 'pendiente' | 'aprobada' | 'rechazada' | 'cancelada';
  monto_tarifa: number;
  notas_residente: string | null;
  motivo_resolucion: string | null;
  resuelto_por: string | null;
  resuelto_en: string | null;
}

interface AreaOption {
  id: number;
  condominio_id: number;
  nombre: string;
  hora_apertura: string;
  hora_cierre: string;
  aforo_maximo: number | null;
  tarifa: number;
  requiere_aprobacion: boolean;
  activa: boolean;
}

interface ImmobileOption {
  id: number;
  condominio_id: number;
  label: string;
}

interface CondominioOption {
  id: number;
  nome: string;
}

const props = defineProps<{
  reservas: ReservaItem[];
  stats: {
    pendientes: number;
    aprobadas: number;
    rechazadas: number;
    canceladas: number;
  };
  condominios: CondominioOption[];
  areas: AreaOption[];
  immobili: ImmobileOption[];
  filters: {
    condominio_id: number | null;
    area_comun_id: number | null;
    estado: string | null;
    fecha: string | null;
    fecha_desde: string | null;
    fecha_hasta: string | null;
  };
}>();

const page = usePage<{ flash: { message?: Flash }; regional_tax?: { moneda_simbolo?: string } }>();
const flashMessage = computed(() => page.props.flash?.message);
const monedaSimbolo = computed(() => page.props.regional_tax?.moneda_simbolo ?? 'S/');

const filterCondominioId = ref(props.filters.condominio_id ? String(props.filters.condominio_id) : '');
const filterAreaId = ref(props.filters.area_comun_id ? String(props.filters.area_comun_id) : '');
const filterEstado = ref(props.filters.estado ?? '');
const filterFechaDesde = ref(props.filters.fecha_desde ?? '');
const filterFechaHasta = ref(props.filters.fecha_hasta ?? '');

const areasFiltradas = computed(() => {
  if (!filterCondominioId.value) return props.areas;
  return props.areas.filter((a) => String(a.condominio_id) === filterCondominioId.value);
});

function aplicarFiltros() {
  router.get(
    '/reservas-areas-comunes',
    {
      condominio_id: filterCondominioId.value || undefined,
      area_comun_id: filterAreaId.value || undefined,
      estado: filterEstado.value || undefined,
      fecha_desde: filterFechaDesde.value || undefined,
      fecha_hasta: filterFechaHasta.value || undefined,
    },
    { preserveState: true, preserveScroll: true },
  );
}

function limpiarFiltros() {
  filterCondominioId.value = '';
  filterAreaId.value = '';
  filterEstado.value = '';
  filterFechaDesde.value = '';
  filterFechaHasta.value = '';
  aplicarFiltros();
}

// Modal Nueva Reserva
const createModalOpen = ref(false);
const createForm = useForm({
  area_comun_id: '',
  immobile_id: '',
  fecha: new Date().toISOString().slice(0, 10),
  hora_inicio: '10:00',
  hora_fin: '12:00',
  cantidad_invitados: '' as string | number,
  notas_residente: '',
});

const areaSeleccionadaCrear = computed(() =>
  props.areas.find((a) => String(a.id) === createForm.area_comun_id) ?? null,
);

const immobiliParaAreaCrear = computed(() => {
  if (!areaSeleccionadaCrear.value) return props.immobili;
  return props.immobili.filter((i) => i.condominio_id === areaSeleccionadaCrear.value!.condominio_id);
});

function abrirNuevaReserva() {
  createForm.reset();
  createForm.clearErrors();
  const primeraActiva = props.areas.find((a) => a.activa);
  if (primeraActiva) {
    createForm.area_comun_id = String(primeraActiva.id);
  }
  createForm.fecha = new Date().toISOString().slice(0, 10);
  createForm.hora_inicio = '10:00';
  createForm.hora_fin = '12:00';
  createModalOpen.value = true;
}

function guardarReserva() {
  createForm
    .transform((data) => ({
      ...data,
      area_comun_id: Number(data.area_comun_id),
      immobile_id: Number(data.immobile_id),
      cantidad_invitados: data.cantidad_invitados === '' ? null : Number(data.cantidad_invitados),
    }))
    .post('/reservas-areas-comunes', {
      preserveScroll: true,
      onSuccess: () => {
        createModalOpen.value = false;
      },
    });
}

// Modal Resolución (Aprobar / Rechazar / Cancelar)
type AccionResolucion = 'aprobar' | 'rechazar' | 'cancelar';
const accionModalOpen = ref(false);
const accionTipo = ref<AccionResolucion>('aprobar');
const reservaObjetivo = ref<ReservaItem | null>(null);

const resolucionForm = useForm({
  motivo_resolucion: '',
});

function abrirAccion(reserva: ReservaItem, tipo: AccionResolucion) {
  reservaObjetivo.value = reserva;
  accionTipo.value = tipo;
  resolucionForm.reset();
  resolucionForm.clearErrors();
  accionModalOpen.value = true;
}

const tituloAccion = computed(() => {
  if (accionTipo.value === 'aprobar') return 'Aprobar Reserva';
  if (accionTipo.value === 'rechazar') return 'Rechazar Reserva';
  return 'Cancelar Reserva';
});

function confirmarAccion() {
  if (!reservaObjetivo.value) return;
  resolucionForm.post(`/reservas-areas-comunes/${reservaObjetivo.value.id}/${accionTipo.value}`, {
    preserveScroll: true,
    onSuccess: () => {
      accionModalOpen.value = false;
    },
  });
}

function etiquetaEstado(estado: ReservaItem['estado']): string {
  const map: Record<ReservaItem['estado'], string> = {
    pendiente: 'Pendiente',
    aprobada: 'Aprobada',
    rechazada: 'Rechazada',
    cancelada: 'Cancelada',
  };
  return map[estado] ?? estado;
}

function claseEstado(estado: ReservaItem['estado']): string {
  const map: Record<ReservaItem['estado'], string> = {
    pendiente: 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-950 dark:text-amber-300',
    aprobada: 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-950 dark:text-emerald-300',
    rechazada: 'bg-red-100 text-red-800 border-red-200 dark:bg-red-950 dark:text-red-300',
    cancelada: 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300',
  };
  return map[estado] ?? '';
}
</script>

<template>
  <Head title="Agenda y Reservas de Áreas Comunes" />

  <AppLayout :breadcrumbs="[]">
    <div class="px-6 py-8 space-y-6 max-w-7xl mx-auto">
      <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
            Agenda y Reservas de Áreas Comunes
          </h1>
          <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">
            Administra solicitudes pendientes, consulta la agenda por espacio y registra reservas administrativas.
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <Button variant="outline" as-child>
            <Link href="/areas-comunes">
              <Settings2 class="h-4 w-4" />
              Catálogo de Áreas
            </Link>
          </Button>
          <Button @click="abrirNuevaReserva">
            <Plus class="h-4 w-4" />
            Nueva Reserva
          </Button>
        </div>
      </div>

      <div v-if="flashMessage">
        <Alert :message="flashMessage.message" :type="flashMessage.type" />
      </div>

      <!-- Tarjetas de resumen -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <Card>
          <CardHeader class="pb-2">
            <CardTitle class="text-xs font-medium text-slate-500 uppercase">Pendientes</CardTitle>
          </CardHeader>
          <CardContent>
            <p class="text-2xl font-bold text-amber-600">{{ stats.pendientes }}</p>
          </CardContent>
        </Card>
        <Card>
          <CardHeader class="pb-2">
            <CardTitle class="text-xs font-medium text-slate-500 uppercase">Aprobadas</CardTitle>
          </CardHeader>
          <CardContent>
            <p class="text-2xl font-bold text-emerald-600">{{ stats.aprobadas }}</p>
          </CardContent>
        </Card>
        <Card>
          <CardHeader class="pb-2">
            <CardTitle class="text-xs font-medium text-slate-500 uppercase">Rechazadas</CardTitle>
          </CardHeader>
          <CardContent>
            <p class="text-2xl font-bold text-red-600">{{ stats.rechazadas }}</p>
          </CardContent>
        </Card>
        <Card>
          <CardHeader class="pb-2">
            <CardTitle class="text-xs font-medium text-slate-500 uppercase">Canceladas</CardTitle>
          </CardHeader>
          <CardContent>
            <p class="text-2xl font-bold text-slate-600">{{ stats.canceladas }}</p>
          </CardContent>
        </Card>
      </div>

      <!-- Filtros -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 p-4 shadow-sm">
        <div>
          <Label class="text-xs text-slate-500">Condominio</Label>
          <select
            v-model="filterCondominioId"
            @change="filterAreaId = ''; aplicarFiltros()"
            class="mt-1 flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm"
          >
            <option value="">Todos</option>
            <option v-for="c in condominios" :key="c.id" :value="String(c.id)">{{ c.nome }}</option>
          </select>
        </div>

        <div>
          <Label class="text-xs text-slate-500">Área común</Label>
          <select
            v-model="filterAreaId"
            @change="aplicarFiltros"
            class="mt-1 flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm"
          >
            <option value="">Todas</option>
            <option v-for="a in areasFiltradas" :key="a.id" :value="String(a.id)">{{ a.nombre }}</option>
          </select>
        </div>

        <div>
          <Label class="text-xs text-slate-500">Estado</Label>
          <select
            v-model="filterEstado"
            @change="aplicarFiltros"
            class="mt-1 flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm"
          >
            <option value="">Todos</option>
            <option value="pendiente">Pendiente</option>
            <option value="aprobada">Aprobada</option>
            <option value="rechazada">Rechazada</option>
            <option value="cancelada">Cancelada</option>
          </select>
        </div>

        <div>
          <Label class="text-xs text-slate-500">Desde</Label>
          <Input v-model="filterFechaDesde" type="date" class="mt-1" @change="aplicarFiltros" />
        </div>

        <div>
          <Label class="text-xs text-slate-500">Hasta</Label>
          <Input v-model="filterFechaHasta" type="date" class="mt-1" @change="aplicarFiltros" />
        </div>

        <div class="flex items-end gap-2">
          <Button variant="secondary" class="flex-1" @click="aplicarFiltros">Filtrar</Button>
          <Button variant="ghost" size="sm" @click="limpiarFiltros">Limpiar</Button>
        </div>
      </div>

      <!-- Tabla de reservas -->
      <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left">
          <thead class="bg-slate-50 dark:bg-slate-900/60 border-b border-slate-200 dark:border-slate-800 text-xs uppercase text-slate-500">
            <tr>
              <th class="px-4 py-3">Fecha y Horario</th>
              <th class="px-4 py-3">Área Común</th>
              <th class="px-4 py-3">Unidad / Residente</th>
              <th class="px-4 py-3">Tarifa</th>
              <th class="px-4 py-3">Estado</th>
              <th class="px-4 py-3 text-right">Acciones</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
            <tr v-if="reservas.length === 0">
              <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                No se encontraron reservas con los filtros seleccionados.
              </td>
            </tr>

            <tr v-for="r in reservas" :key="r.id" class="hover:bg-slate-50/60 dark:hover:bg-slate-900/30">
              <td class="px-4 py-3 whitespace-nowrap">
                <div class="font-semibold text-slate-900 dark:text-slate-100 flex items-center gap-1.5">
                  <CalendarDays class="h-3.5 w-3.5 text-slate-400" />
                  {{ r.fecha_label }}
                </div>
                <div class="text-xs text-slate-500 flex items-center gap-1 mt-0.5">
                  <Clock class="h-3 w-3" />
                  {{ r.hora_inicio }} – {{ r.hora_fin }}
                  <span v-if="r.cantidad_invitados">· {{ r.cantidad_invitados }} inv.</span>
                </div>
              </td>

              <td class="px-4 py-3">
                <div class="font-medium text-slate-900 dark:text-slate-100">{{ r.area_nombre }}</div>
                <div class="text-xs text-slate-500 flex items-center gap-1">
                  <Building2 class="h-3 w-3" /> {{ r.condominio_nome }}
                </div>
              </td>

              <td class="px-4 py-3">
                <div class="font-medium text-slate-900 dark:text-slate-100">{{ r.immobile_label }}</div>
                <div class="text-xs text-slate-500">{{ r.usuario_nombre }}</div>
                <p v-if="r.notas_residente" class="text-xs text-slate-500 italic mt-1 max-w-xs truncate">
                  "{{ r.notas_residente }}"
                </p>
              </td>

              <td class="px-4 py-3 whitespace-nowrap font-medium">
                {{ r.monto_tarifa > 0 ? `${monedaSimbolo} ${r.monto_tarifa.toFixed(2)}` : 'Gratuita' }}
              </td>

              <td class="px-4 py-3">
                <Badge variant="outline" :class="claseEstado(r.estado)">
                  {{ etiquetaEstado(r.estado) }}
                </Badge>
                <p v-if="r.motivo_resolucion" class="text-xs text-slate-500 mt-1 max-w-xs">
                  {{ r.motivo_resolucion }}
                </p>
                <p v-if="r.resuelto_por" class="text-[11px] text-slate-400">
                  {{ r.resuelto_por }} · {{ r.resuelto_en }}
                </p>
              </td>

              <td class="px-4 py-3 text-right whitespace-nowrap">
                <div class="inline-flex items-center gap-1">
                  <Button
                    v-if="r.estado === 'pendiente'"
                    size="sm"
                    variant="outline"
                    class="text-emerald-700 border-emerald-200 hover:bg-emerald-50"
                    @click="abrirAccion(r, 'aprobar')"
                  >
                    <CheckCircle2 class="h-3.5 w-3.5" />
                    Aprobar
                  </Button>
                  <Button
                    v-if="r.estado === 'pendiente'"
                    size="sm"
                    variant="outline"
                    class="text-red-700 border-red-200 hover:bg-red-50"
                    @click="abrirAccion(r, 'rechazar')"
                  >
                    <XCircle class="h-3.5 w-3.5" />
                    Rechazar
                  </Button>
                  <Button
                    v-if="r.estado === 'pendiente' || r.estado === 'aprobada'"
                    size="sm"
                    variant="ghost"
                    class="text-slate-600"
                    @click="abrirAccion(r, 'cancelar')"
                  >
                    <Ban class="h-3.5 w-3.5" />
                    Cancelar
                  </Button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Modal Nueva Reserva -->
    <Dialog v-model:open="createModalOpen">
      <DialogContent class="max-w-lg">
        <DialogHeader>
          <DialogTitle>Registrar Nueva Reserva</DialogTitle>
          <DialogDescription>
            El sistema validará automáticamente horarios, aforo, bloqueos y solapamientos.
          </DialogDescription>
        </DialogHeader>

        <form class="space-y-4" @submit.prevent="guardarReserva">
          <div>
            <Label for="res-area">Área Común *</Label>
            <select
              id="res-area"
              v-model="createForm.area_comun_id"
              required
              @change="createForm.immobile_id = ''"
              class="mt-1 flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm"
            >
              <option value="" disabled>Selecciona un área</option>
              <option v-for="a in areas.filter((x) => x.activa)" :key="a.id" :value="String(a.id)">
                {{ a.nombre }} ({{ a.hora_apertura }} - {{ a.hora_cierre }})
              </option>
            </select>
            <p v-if="createForm.errors.area_comun_id" class="text-xs text-destructive mt-1">
              {{ createForm.errors.area_comun_id }}
            </p>
          </div>

          <div>
            <Label for="res-unidad">Unidad Inmobiliaria *</Label>
            <select
              id="res-unidad"
              v-model="createForm.immobile_id"
              required
              class="mt-1 flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm"
            >
              <option value="" disabled>Selecciona una unidad</option>
              <option v-for="i in immobiliParaAreaCrear" :key="i.id" :value="String(i.id)">
                {{ i.label }}
              </option>
            </select>
            <p v-if="createForm.errors.immobile_id" class="text-xs text-destructive mt-1">
              {{ createForm.errors.immobile_id }}
            </p>
          </div>

          <div class="grid grid-cols-3 gap-3">
            <div>
              <Label for="res-fecha">Fecha *</Label>
              <Input id="res-fecha" v-model="createForm.fecha" type="date" required class="mt-1" />
              <p v-if="createForm.errors.fecha" class="text-xs text-destructive mt-1">
                {{ createForm.errors.fecha }}
              </p>
            </div>
            <div>
              <Label for="res-inicio">Inicio *</Label>
              <Input id="res-inicio" v-model="createForm.hora_inicio" type="time" required class="mt-1" />
              <p v-if="createForm.errors.hora_inicio" class="text-xs text-destructive mt-1">
                {{ createForm.errors.hora_inicio }}
              </p>
            </div>
            <div>
              <Label for="res-fin">Fin *</Label>
              <Input id="res-fin" v-model="createForm.hora_fin" type="time" required class="mt-1" />
              <p v-if="createForm.errors.hora_fin" class="text-xs text-destructive mt-1">
                {{ createForm.errors.hora_fin }}
              </p>
            </div>
          </div>

          <div>
            <Label for="res-invitados">Cantidad de invitados</Label>
            <Input
              id="res-invitados"
              v-model="createForm.cantidad_invitados"
              type="number"
              min="1"
              :placeholder="areaSeleccionadaCrear?.aforo_maximo ? `Máx. ${areaSeleccionadaCrear.aforo_maximo}` : 'Opcional'"
              class="mt-1"
            />
            <p v-if="createForm.errors.cantidad_invitados" class="text-xs text-destructive mt-1">
              {{ createForm.errors.cantidad_invitados }}
            </p>
          </div>

          <div>
            <Label for="res-notas">Notas</Label>
            <Textarea id="res-notas" v-model="createForm.notas_residente" rows="2" class="mt-1" />
          </div>

          <DialogFooter>
            <Button type="button" variant="outline" @click="createModalOpen = false">Cancelar</Button>
            <Button type="submit" :disabled="createForm.processing">Registrar Reserva</Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>

    <!-- Modal Resolución -->
    <Dialog v-model:open="accionModalOpen">
      <DialogContent class="max-w-md">
        <DialogHeader>
          <DialogTitle>{{ tituloAccion }}</DialogTitle>
          <DialogDescription v-if="reservaObjetivo">
            {{ reservaObjetivo.area_nombre }} · {{ reservaObjetivo.fecha_label }} ({{ reservaObjetivo.hora_inicio }} - {{ reservaObjetivo.hora_fin }})
          </DialogDescription>
        </DialogHeader>

        <form class="space-y-4" @submit.prevent="confirmarAccion">
          <div>
            <Label for="motivo-resolucion">Notas / Motivo (opcional)</Label>
            <Textarea
              id="motivo-resolucion"
              v-model="resolucionForm.motivo_resolucion"
              rows="3"
              placeholder="Agrega un comentario visible para el residente..."
              class="mt-1"
            />
          </div>

          <DialogFooter>
            <Button type="button" variant="outline" @click="accionModalOpen = false">Volver</Button>
            <Button
              type="submit"
              :variant="accionTipo === 'rechazar' || accionTipo === 'cancelar' ? 'destructive' : 'default'"
              :disabled="resolucionForm.processing"
            >
              Confirmar
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  </AppLayout>
</template>
