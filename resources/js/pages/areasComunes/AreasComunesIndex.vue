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
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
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
import { Switch } from '@/components/ui/switch';
import {
  Building2,
  CalendarDays,
  Clock,
  Lock,
  Pencil,
  Plus,
  Search,
  ShieldCheck,
  Trash2,
  Users,
  Wrench,
} from 'lucide-vue-next';
import type { Flash } from '@/types/flash';

interface BloqueoItem {
  id: number;
  area_comun_id: number;
  fecha_inicio: string;
  fecha_fin: string;
  fecha_inicio_label: string;
  fecha_fin_label: string;
  motivo: string;
  creado_por: string;
}

interface AreaComunItem {
  id: number;
  condominio_id: number;
  condominio_nome: string;
  nombre: string;
  tipo_espacio: string;
  descripcion: string | null;
  aforo_maximo: number | null;
  hora_apertura: string;
  hora_cierre: string;
  duracion_maxima_minutos: number;
  anticipacion_maxima_dias: number;
  max_reservas_activas_unidad: number;
  tarifa: number;
  requiere_aprobacion: boolean;
  reglamento: string | null;
  activa: boolean;
  reservas_activas_count: number;
  bloqueos: BloqueoItem[];
}

interface CondominioOption {
  id: number;
  nome: string;
}

const props = defineProps<{
  areas: AreaComunItem[];
  condominios: CondominioOption[];
  filters: {
    condominio_id: number | null;
    search: string;
  };
}>();

const page = usePage<{ flash: { message?: Flash }; regional_tax?: { moneda_simbolo?: string } }>();
const flashMessage = computed(() => page.props.flash?.message);
const monedaSimbolo = computed(() => page.props.regional_tax?.moneda_simbolo ?? 'S/');

const filterCondominioId = ref<string>(props.filters.condominio_id ? String(props.filters.condominio_id) : '');
const filterSearch = ref<string>(props.filters.search ?? '');

function aplicarFiltros() {
  router.get(
    '/areas-comunes',
    {
      condominio_id: filterCondominioId.value || undefined,
      search: filterSearch.value.trim() || undefined,
    },
    { preserveState: true, preserveScroll: true },
  );
}

// Modal Crear / Editar Área Común
const areaModalOpen = ref(false);
const editingAreaId = ref<number | null>(null);

const areaForm = useForm({
  condominio_id: props.condominios[0]?.id ? String(props.condominios[0].id) : '',
  nombre: '',
  tipo_espacio: 'otro',
  descripcion: '',
  aforo_maximo: '' as string | number,
  hora_apertura: '08:00',
  hora_cierre: '22:00',
  duracion_maxima_minutos: 240,
  anticipacion_maxima_dias: 30,
  max_reservas_activas_unidad: 2,
  tarifa: 0,
  requiere_aprobacion: true,
  reglamento: '',
  activa: true,
});

function abrirCrearArea() {
  editingAreaId.value = null;
  areaForm.reset();
  areaForm.clearErrors();
  areaForm.condominio_id = filterCondominioId.value || (props.condominios[0]?.id ? String(props.condominios[0].id) : '');
  areaForm.tipo_espacio = 'otro';
  areaForm.hora_apertura = '08:00';
  areaForm.hora_cierre = '22:00';
  areaForm.duracion_maxima_minutos = 240;
  areaForm.anticipacion_maxima_dias = 30;
  areaForm.max_reservas_activas_unidad = 2;
  areaForm.tarifa = 0;
  areaForm.requiere_aprobacion = true;
  areaForm.activa = true;
  areaModalOpen.value = true;
}

function abrirEditarArea(area: AreaComunItem) {
  editingAreaId.value = area.id;
  areaForm.clearErrors();
  areaForm.condominio_id = String(area.condominio_id);
  areaForm.nombre = area.nombre;
  areaForm.tipo_espacio = area.tipo_espacio || 'otro';
  areaForm.descripcion = area.descripcion ?? '';
  areaForm.aforo_maximo = area.aforo_maximo ?? '';
  areaForm.hora_apertura = area.hora_apertura;
  areaForm.hora_cierre = area.hora_cierre;
  areaForm.duracion_maxima_minutos = area.duracion_maxima_minutos;
  areaForm.anticipacion_maxima_dias = area.anticipacion_maxima_dias;
  areaForm.max_reservas_activas_unidad = area.max_reservas_activas_unidad;
  areaForm.tarifa = area.tarifa;
  areaForm.requiere_aprobacion = area.requiere_aprobacion;
  areaForm.reglamento = area.reglamento ?? '';
  areaForm.activa = area.activa;
  areaModalOpen.value = true;
}

function guardarArea() {
  const payload = {
    ...areaForm.data(),
    condominio_id: Number(areaForm.condominio_id),
    aforo_maximo: areaForm.aforo_maximo === '' ? null : Number(areaForm.aforo_maximo),
    duracion_maxima_minutos: Number(areaForm.duracion_maxima_minutos),
    anticipacion_maxima_dias: Number(areaForm.anticipacion_maxima_dias),
    max_reservas_activas_unidad: Number(areaForm.max_reservas_activas_unidad),
    tarifa: Number(areaForm.tarifa),
  };

  if (editingAreaId.value === null) {
    areaForm.transform(() => payload).post('/areas-comunes', {
      preserveScroll: true,
      onSuccess: () => {
        areaModalOpen.value = false;
      },
    });
  } else {
    areaForm.transform(() => payload).put(`/areas-comunes/${editingAreaId.value}`, {
      preserveScroll: true,
      onSuccess: () => {
        areaModalOpen.value = false;
      },
    });
  }
}

function eliminarArea(area: AreaComunItem) {
  if (!window.confirm(`¿Deseas eliminar el área común "${area.nombre}"?`)) {
    return;
  }
  router.delete(`/areas-comunes/${area.id}`, { preserveScroll: true });
}

// Modal Bloqueos de Mantenimiento
const bloqueosModalOpen = ref(false);
const areaParaBloqueosId = ref<number | null>(null);

const areaParaBloqueos = computed(() =>
  props.areas.find((a) => a.id === areaParaBloqueosId.value) ?? null,
);

const bloqueoForm = useForm({
  fecha_inicio: '',
  fecha_fin: '',
  motivo: '',
});

function abrirBloqueos(area: AreaComunItem) {
  areaParaBloqueosId.value = area.id;
  bloqueoForm.reset();
  bloqueoForm.clearErrors();
  bloqueosModalOpen.value = true;
}

function guardarBloqueo() {
  if (!areaParaBloqueos.value) return;
  bloqueoForm.post(`/areas-comunes/${areaParaBloqueos.value.id}/bloqueos`, {
    preserveScroll: true,
    onSuccess: () => {
      bloqueoForm.reset();
    },
  });
}

function eliminarBloqueo(bloqueoId: number) {
  if (!window.confirm('¿Deseas eliminar este bloqueo de mantenimiento?')) {
    return;
  }
  router.delete(`/bloqueos-areas-comunes/${bloqueoId}`, { preserveScroll: true });
}

const TIPOS_ESPACIO: Array<{ value: string; label: string }> = [
  { value: 'parrilla', label: 'Parrilla' },
  { value: 'sum', label: 'SUM (Salón de Usos Múltiples)' },
  { value: 'cochera_visita', label: 'Cochera de visita' },
  { value: 'piscina', label: 'Piscina' },
  { value: 'terraza', label: 'Terraza' },
  { value: 'gimnasio', label: 'Gimnasio' },
  { value: 'otro', label: 'Otro' },
];

function etiquetaTipoEspacio(tipo: string): string {
  return TIPOS_ESPACIO.find((t) => t.value === tipo)?.label ?? 'Otro';
}

function formatearTarifa(monto: number): string {
  if (!monto || monto <= 0) return 'Gratuita';
  return `${monedaSimbolo.value} ${monto.toFixed(2)}`;
}
</script>

<template>
  <Head title="Catálogo de Áreas Comunes" />

  <AppLayout :breadcrumbs="[]">
    <div class="px-6 py-8 space-y-6 max-w-7xl mx-auto">
      <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
            Áreas Comunes
          </h1>
          <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">
            Configura espacios compartidos, horarios, tarifas, reglas de aprobación y bloqueos por mantenimiento.
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <Button variant="outline" as-child>
            <Link href="/reservas-areas-comunes">
              <CalendarDays class="h-4 w-4" />
              Agenda y Reservas
            </Link>
          </Button>
          <Button @click="abrirCrearArea">
            <Plus class="h-4 w-4" />
            Nueva Área Común
          </Button>
        </div>
      </div>

      <div v-if="flashMessage">
        <Alert :message="flashMessage.message" :type="flashMessage.type" />
      </div>

      <!-- Filtros -->
      <div class="flex flex-col sm:flex-row gap-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 p-4 shadow-sm">
        <div class="w-full sm:w-64">
          <Label for="filtro-condominio" class="text-xs text-slate-500">Condominio</Label>
          <select
            id="filtro-condominio"
            v-model="filterCondominioId"
            @change="aplicarFiltros"
            class="mt-1 flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
          >
            <option value="">Todos los condominios</option>
            <option v-for="c in condominios" :key="c.id" :value="String(c.id)">
              {{ c.nome }}
            </option>
          </select>
        </div>

        <div class="flex-1">
          <Label for="filtro-busqueda" class="text-xs text-slate-500">Buscar área</Label>
          <div class="relative mt-1">
            <Search class="absolute left-2.5 top-2.5 h-4 w-4 text-slate-400" />
            <Input
              id="filtro-busqueda"
              v-model="filterSearch"
              placeholder="Ej. Zona de Parrillas, SUM, Piscina..."
              class="pl-8"
              @keyup.enter="aplicarFiltros"
            />
          </div>
        </div>

        <div class="flex items-end">
          <Button variant="secondary" @click="aplicarFiltros">Filtrar</Button>
        </div>
      </div>

      <!-- Catálogo -->
      <div
        v-if="areas.length === 0"
        class="rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 p-12 text-center"
      >
        <Building2 class="mx-auto h-10 w-10 text-slate-400" />
        <h3 class="mt-3 text-base font-semibold text-slate-900 dark:text-slate-100">
          No hay áreas comunes registradas
        </h3>
        <p class="mt-1 text-sm text-slate-500">
          Crea la primera área común (parrilla, SUM, terraza, piscina) para habilitar reservas.
        </p>
        <Button class="mt-4" @click="abrirCrearArea">
          <Plus class="h-4 w-4" />
          Crear primera área común
        </Button>
      </div>

      <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        <Card
          v-for="area in areas"
          :key="area.id"
          class="flex flex-col justify-between border-slate-200 dark:border-slate-800"
        >
          <CardHeader class="pb-3">
            <div class="flex items-start justify-between gap-2">
              <div>
                <p class="text-xs font-medium text-slate-500 flex items-center gap-1">
                  <Building2 class="h-3.5 w-3.5" />
                  {{ area.condominio_nome }}
                </p>
                <CardTitle class="text-lg mt-1">{{ area.nombre }}</CardTitle>
              </div>
              <Badge :variant="area.activa ? 'default' : 'secondary'">
                {{ area.activa ? 'Activa' : 'Inactiva' }}
              </Badge>
            </div>
            <CardDescription v-if="area.descripcion" class="line-clamp-2 mt-1">
              {{ area.descripcion }}
            </CardDescription>
          </CardHeader>

          <CardContent class="space-y-2.5 text-sm text-slate-700 dark:text-slate-300">
            <div class="flex items-center justify-between">
              <span class="flex items-center gap-1.5 text-slate-500">
                <Clock class="h-4 w-4" /> Horario
              </span>
              <span class="font-medium">{{ area.hora_apertura }} – {{ area.hora_cierre }}</span>
            </div>

            <div class="flex items-center justify-between">
              <span class="flex items-center gap-1.5 text-slate-500">
                <Users class="h-4 w-4" /> Aforo máximo
              </span>
              <span class="font-medium">
                {{ area.aforo_maximo ? `${area.aforo_maximo} personas` : 'Sin límite' }}
              </span>
            </div>

            <div class="flex items-center justify-between">
              <span class="text-slate-500">Duración máx.</span>
              <span class="font-medium">{{ area.duracion_maxima_minutos }} min</span>
            </div>

            <div class="flex items-center justify-between">
              <span class="text-slate-500">Tarifa</span>
              <span class="font-semibold text-emerald-700 dark:text-emerald-400">
                {{ formatearTarifa(area.tarifa) }}
              </span>
            </div>

            <div class="flex items-center justify-between">
              <span class="text-slate-500">Límite por unidad</span>
              <span class="font-medium">{{ area.max_reservas_activas_unidad }} activas / {{ area.anticipacion_maxima_dias }}d ant.</span>
            </div>

            <div class="flex flex-wrap gap-1.5 pt-2">
              <Badge variant="outline" class="text-xs">
                {{ etiquetaTipoEspacio(area.tipo_espacio) }}
              </Badge>
              <Badge variant="outline" class="text-xs">
                <ShieldCheck class="h-3 w-3" />
                {{ area.requiere_aprobacion ? 'Requiere aprobación' : 'Aprobación automática' }}
              </Badge>
              <Badge v-if="area.bloqueos.length > 0" variant="destructive" class="text-xs">
                <Lock class="h-3 w-3" />
                {{ area.bloqueos.length }} bloqueo(s)
              </Badge>
              <Badge variant="secondary" class="text-xs">
                {{ area.reservas_activas_count }} reserva(s) activa(s)
              </Badge>
            </div>
          </CardContent>

          <CardFooter class="flex items-center justify-between gap-2 border-t border-slate-100 dark:border-slate-800 pt-3">
            <Button variant="outline" size="sm" @click="abrirBloqueos(area)">
              <Wrench class="h-3.5 w-3.5" />
              Bloqueos
            </Button>

            <div class="flex items-center gap-1.5">
              <Button variant="ghost" size="sm" @click="abrirEditarArea(area)">
                <Pencil class="h-3.5 w-3.5" />
                Editar
              </Button>
              <Button variant="ghost" size="icon-sm" class="text-destructive" @click="eliminarArea(area)">
                <Trash2 class="h-4 w-4" />
              </Button>
            </div>
          </CardFooter>
        </Card>
      </div>
    </div>

    <!-- Modal Crear / Editar Área Común -->
    <Dialog v-model:open="areaModalOpen">
      <DialogContent class="max-w-2xl max-h-[90vh] overflow-y-auto">
        <DialogHeader>
          <DialogTitle>
            {{ editingAreaId === null ? 'Nueva Área Común' : 'Editar Área Común' }}
          </DialogTitle>
          <DialogDescription>
            Define las reglas de reserva, horarios, aforo y tarifa del espacio compartido.
          </DialogDescription>
        </DialogHeader>

        <form class="space-y-4" @submit.prevent="guardarArea">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <Label for="area-condominio">Condominio *</Label>
              <select
                id="area-condominio"
                v-model="areaForm.condominio_id"
                required
                class="mt-1 flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs"
              >
                <option value="" disabled>Selecciona un condominio</option>
                <option v-for="c in condominios" :key="c.id" :value="String(c.id)">
                  {{ c.nome }}
                </option>
              </select>
              <p v-if="areaForm.errors.condominio_id" class="text-xs text-destructive mt-1">
                {{ areaForm.errors.condominio_id }}
              </p>
            </div>

            <div>
              <Label for="area-nombre">Nombre del espacio *</Label>
              <Input
                id="area-nombre"
                v-model="areaForm.nombre"
                required
                placeholder="Ej. Zona de Parrillas, SUM, Piscina"
                class="mt-1"
              />
              <p v-if="areaForm.errors.nombre" class="text-xs text-destructive mt-1">
                {{ areaForm.errors.nombre }}
              </p>
            </div>
          </div>

          <div>
            <Label for="area-tipo-espacio">Tipo de espacio *</Label>
            <select
              id="area-tipo-espacio"
              v-model="areaForm.tipo_espacio"
              required
              class="mt-1 flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs"
            >
              <option v-for="t in TIPOS_ESPACIO" :key="t.value" :value="t.value">
                {{ t.label }}
              </option>
            </select>
            <p v-if="areaForm.errors.tipo_espacio" class="text-xs text-destructive mt-1">
              {{ areaForm.errors.tipo_espacio }}
            </p>
          </div>

          <div>
            <Label for="area-descripcion">Descripción</Label>
            <Textarea
              id="area-descripcion"
              v-model="areaForm.descripcion"
              rows="2"
              placeholder="Ubicación, equipamiento incluido, etc."
              class="mt-1"
            />
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div>
              <Label for="area-apertura">Hora apertura *</Label>
              <Input id="area-apertura" v-model="areaForm.hora_apertura" type="time" required class="mt-1" />
              <p v-if="areaForm.errors.hora_apertura" class="text-xs text-destructive mt-1">
                {{ areaForm.errors.hora_apertura }}
              </p>
            </div>

            <div>
              <Label for="area-cierre">Hora cierre *</Label>
              <Input id="area-cierre" v-model="areaForm.hora_cierre" type="time" required class="mt-1" />
              <p v-if="areaForm.errors.hora_cierre" class="text-xs text-destructive mt-1">
                {{ areaForm.errors.hora_cierre }}
              </p>
            </div>

            <div>
              <Label for="area-aforo">Aforo máximo</Label>
              <Input id="area-aforo" v-model="areaForm.aforo_maximo" type="number" min="1" placeholder="Ej. 20" class="mt-1" />
            </div>

            <div>
              <Label for="area-tarifa">Tarifa ({{ monedaSimbolo }}) *</Label>
              <Input id="area-tarifa" v-model="areaForm.tarifa" type="number" step="0.01" min="0" required class="mt-1" />
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <Label for="area-duracion">Duración máx. (min) *</Label>
              <Input id="area-duracion" v-model="areaForm.duracion_maxima_minutos" type="number" min="15" max="1440" required class="mt-1" />
            </div>

            <div>
              <Label for="area-anticipacion">Anticipación máx. (días) *</Label>
              <Input id="area-anticipacion" v-model="areaForm.anticipacion_maxima_dias" type="number" min="1" max="365" required class="mt-1" />
            </div>

            <div>
              <Label for="area-max-unidad">Máx. activas / unidad *</Label>
              <Input id="area-max-unidad" v-model="areaForm.max_reservas_activas_unidad" type="number" min="1" max="50" required class="mt-1" />
            </div>
          </div>

          <div>
            <Label for="area-reglamento">Reglamento de uso</Label>
            <Textarea
              id="area-reglamento"
              v-model="areaForm.reglamento"
              rows="3"
              placeholder="Normas de convivencia, limpieza, horarios de música, garantía..."
              class="mt-1"
            />
          </div>

          <div class="flex flex-col sm:flex-row gap-6 pt-2">
            <div class="flex items-center gap-3">
              <Switch
                id="area-aprobacion"
                :model-value="areaForm.requiere_aprobacion"
                @update:model-value="(v: boolean) => (areaForm.requiere_aprobacion = v)"
              />
              <Label for="area-aprobacion" class="cursor-pointer">
                Requiere aprobación del administrador
              </Label>
            </div>

            <div class="flex items-center gap-3">
              <Switch
                id="area-activa"
                :model-value="areaForm.activa"
                @update:model-value="(v: boolean) => (areaForm.activa = v)"
              />
              <Label for="area-activa" class="cursor-pointer">
                Área activa para reservas
              </Label>
            </div>
          </div>

          <DialogFooter class="pt-4">
            <Button type="button" variant="outline" @click="areaModalOpen = false">
              Cancelar
            </Button>
            <Button type="submit" :disabled="areaForm.processing">
              {{ editingAreaId === null ? 'Crear Área' : 'Guardar Cambios' }}
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>

    <!-- Modal Bloqueos por Mantenimiento -->
    <Dialog v-model:open="bloqueosModalOpen">
      <DialogContent class="max-w-xl max-h-[90vh] overflow-y-auto">
        <DialogHeader>
          <DialogTitle>Bloqueos por Mantenimiento</DialogTitle>
          <DialogDescription v-if="areaParaBloqueos">
            {{ areaParaBloqueos.nombre }} — {{ areaParaBloqueos.condominio_nome }}
          </DialogDescription>
        </DialogHeader>

        <form class="space-y-3 border-b border-slate-200 dark:border-slate-800 pb-4" @submit.prevent="guardarBloqueo">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <Label for="bloqueo-inicio">Desde *</Label>
              <Input id="bloqueo-inicio" v-model="bloqueoForm.fecha_inicio" type="datetime-local" required class="mt-1" />
              <p v-if="bloqueoForm.errors.fecha_inicio" class="text-xs text-destructive mt-1">
                {{ bloqueoForm.errors.fecha_inicio }}
              </p>
            </div>
            <div>
              <Label for="bloqueo-fin">Hasta *</Label>
              <Input id="bloqueo-fin" v-model="bloqueoForm.fecha_fin" type="datetime-local" required class="mt-1" />
              <p v-if="bloqueoForm.errors.fecha_fin" class="text-xs text-destructive mt-1">
                {{ bloqueoForm.errors.fecha_fin }}
              </p>
            </div>
          </div>

          <div>
            <Label for="bloqueo-motivo">Motivo *</Label>
            <Input
              id="bloqueo-motivo"
              v-model="bloqueoForm.motivo"
              required
              placeholder="Ej. Fumigación, mantenimiento de parrillas, limpieza profunda"
              class="mt-1"
            />
            <p v-if="bloqueoForm.errors.motivo" class="text-xs text-destructive mt-1">
              {{ bloqueoForm.errors.motivo }}
            </p>
          </div>

          <div class="flex justify-end">
            <Button type="submit" size="sm" :disabled="bloqueoForm.processing">
              <Lock class="h-3.5 w-3.5" />
              Agregar Bloqueo
            </Button>
          </div>
        </form>

        <div class="space-y-2 pt-2">
          <h4 class="text-sm font-semibold text-slate-800 dark:text-slate-200">
            Bloqueos programados
          </h4>

          <p
            v-if="!areaParaBloqueos || areaParaBloqueos.bloqueos.length === 0"
            class="text-sm text-slate-500 py-3 text-center"
          >
            No hay bloqueos registrados para esta área.
          </p>

          <div
            v-for="b in areaParaBloqueos?.bloqueos ?? []"
            :key="b.id"
            class="flex items-start justify-between gap-3 rounded-lg border border-slate-200 dark:border-slate-800 p-3 text-sm"
          >
            <div>
              <p class="font-medium text-slate-900 dark:text-slate-100">{{ b.motivo }}</p>
              <p class="text-xs text-slate-500 mt-0.5">
                {{ b.fecha_inicio_label }} → {{ b.fecha_fin_label }}
              </p>
              <p class="text-xs text-slate-400">Registrado por: {{ b.creado_por }}</p>
            </div>
            <Button variant="ghost" size="icon-sm" class="text-destructive" @click="eliminarBloqueo(b.id)">
              <Trash2 class="h-4 w-4" />
            </Button>
          </div>
        </div>
      </DialogContent>
    </Dialog>
  </AppLayout>
</template>
