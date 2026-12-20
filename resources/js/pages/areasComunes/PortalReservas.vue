<!--
SPDX-License-Identifier: AGPL-3.0-or-later
Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
-->
<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Alert from '@/components/Alert.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import {
  Ban,
  Building2,
  CalendarDays,
  Clock,
  Info,
  Lock,
  ShieldCheck,
  Users,
} from 'lucide-vue-next';
import type { Flash } from '@/types/flash';

interface AreaPortal {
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
}

interface ImmobilePortal {
  id: number;
  condominio_id: number;
  condominio_nome: string;
  label: string;
}

interface MiReservaItem {
  id: number;
  area_comun_id: number;
  area_nombre: string;
  condominio_nome: string;
  immobile_id: number;
  immobile_label: string;
  fecha: string;
  fecha_label: string;
  hora_inicio: string;
  hora_fin: string;
  cantidad_invitados: number | null;
  estado: 'pendiente' | 'aprobada' | 'rechazada' | 'cancelada';
  monto_tarifa: number;
  notas_residente: string | null;
  motivo_resolucion: string | null;
  puede_cancelar: boolean;
}

interface DisponibilidadData {
  reservas: Array<{ id: number; hora_inicio: string; hora_fin: string; estado: string }>;
  bloqueos: Array<{ id: number; fecha_inicio: string; fecha_fin: string; motivo: string }>;
}

const props = defineProps<{
  areas: AreaPortal[];
  immobili: ImmobilePortal[];
  mis_reservas: MiReservaItem[];
  disponibilidad: DisponibilidadData | null;
  filters: {
    area_comun_id: number | null;
    fecha: string;
  };
}>();

const page = usePage<{ flash: { message?: Flash }; regional_tax?: { moneda_simbolo?: string } }>();
const flashMessage = computed(() => page.props.flash?.message);
const monedaSimbolo = computed(() => page.props.regional_tax?.moneda_simbolo ?? 'S/');

const todayIso = new Date().toISOString().slice(0, 10);

const form = useForm({
  immobile_id: props.immobili[0]?.id ? String(props.immobili[0].id) : '',
  area_comun_id: props.filters.area_comun_id ? String(props.filters.area_comun_id) : '',
  fecha: props.filters.fecha || todayIso,
  hora_inicio: '10:00',
  hora_fin: '12:00',
  cantidad_invitados: '' as string | number,
  notas_residente: '',
  acepto_reglamento: false,
});

const TIPO_ESPACIO_LABELS: Record<string, string> = {
  parrilla: 'Parrilla',
  sum: 'SUM',
  cochera_visita: 'Cochera de visita',
  piscina: 'Piscina',
  terraza: 'Terraza',
  gimnasio: 'Gimnasio',
  otro: 'Otro',
};

function etiquetaTipoEspacio(tipo: string): string {
  return TIPO_ESPACIO_LABELS[tipo] ?? 'Otro';
}

const unidadSeleccionada = computed(() =>
  props.immobili.find((i) => String(i.id) === form.immobile_id) ?? null,
);

const areasDisponiblesParaUnidad = computed(() => {
  if (!unidadSeleccionada.value) return props.areas;
  return props.areas.filter((a) => a.condominio_id === unidadSeleccionada.value!.condominio_id);
});

const areaSeleccionada = computed(() =>
  areasDisponiblesParaUnidad.value.find((a) => String(a.id) === form.area_comun_id) ?? null,
);

const disponibilidadLocal = ref<DisponibilidadData | null>(props.disponibilidad);
const cargandoDisponibilidad = ref(false);

async function consultarDisponibilidad() {
  if (!form.area_comun_id || !form.fecha) {
    disponibilidadLocal.value = null;
    return;
  }

  cargandoDisponibilidad.value = true;
  try {
    const resp = await fetch(
      `/portal/reservas/disponibilidad/${form.area_comun_id}?fecha=${encodeURIComponent(form.fecha)}`,
      { headers: { Accept: 'application/json' } },
    );
    if (resp.ok) {
      disponibilidadLocal.value = await resp.json();
    }
  } finally {
    cargandoDisponibilidad.value = false;
  }
}

watch(
  () => [form.area_comun_id, form.fecha],
  () => {
    consultarDisponibilidad();
  },
);

function seleccionarArea(area: AreaPortal) {
  form.area_comun_id = String(area.id);
  form.hora_inicio = area.hora_apertura;
  const [h, m] = area.hora_apertura.split(':').map(Number);
  const finHora = Math.min(h + 2, Number(area.hora_cierre.split(':')[0]));
  form.hora_fin = `${String(finHora).padStart(2, '0')}:${String(m).padStart(2, '0')}`;
}

function enviarReserva() {
  form
    .transform((data) => ({
      ...data,
      immobile_id: Number(data.immobile_id),
      area_comun_id: Number(data.area_comun_id),
      cantidad_invitados: data.cantidad_invitados === '' ? null : Number(data.cantidad_invitados),
    }))
    .post('/portal/reservas', {
      preserveScroll: true,
      onSuccess: () => {
        form.notas_residente = '';
        form.cantidad_invitados = '';
        form.acepto_reglamento = false;
        consultarDisponibilidad();
      },
    });
}

function cancelarMiReserva(reserva: MiReservaItem) {
  if (!window.confirm(`¿Deseas cancelar tu reserva de "${reserva.area_nombre}" para el ${reserva.fecha_label}?`)) {
    return;
  }
  router.post(`/portal/reservas/${reserva.id}/cancelar`, {}, { preserveScroll: true });
}

function etiquetaEstado(estado: MiReservaItem['estado']): string {
  const map: Record<MiReservaItem['estado'], string> = {
    pendiente: 'Pendiente de aprobación',
    aprobada: 'Aprobada',
    rechazada: 'Rechazada',
    cancelada: 'Cancelada',
  };
  return map[estado] ?? estado;
}

function claseEstado(estado: MiReservaItem['estado']): string {
  const map: Record<MiReservaItem['estado'], string> = {
    pendiente: 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-950 dark:text-amber-300',
    aprobada: 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-950 dark:text-emerald-300',
    rechazada: 'bg-red-100 text-red-800 border-red-200 dark:bg-red-950 dark:text-red-300',
    cancelada: 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300',
  };
  return map[estado] ?? '';
}
</script>

<template>
  <Head title="Reserva de Áreas Comunes" />

  <AppLayout :breadcrumbs="[]">
    <div class="px-6 py-8 space-y-8 max-w-7xl mx-auto">
      <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
          Reserva de Áreas Comunes
        </h1>
        <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">
          Consulta los espacios disponibles de tu edificio, verifica horarios libres y gestiona tus reservas.
        </p>
      </div>

      <div v-if="flashMessage">
        <Alert :message="flashMessage.message" :type="flashMessage.type" />
      </div>

      <div
        v-if="immobili.length === 0"
        class="rounded-2xl border border-amber-200 bg-amber-50 dark:bg-amber-950/30 dark:border-amber-900 p-6 text-sm text-amber-900 dark:text-amber-200"
      >
        Tu cuenta aún no tiene una unidad inmobiliaria asignada. Comunícate con la administración para habilitar reservas.
      </div>

      <div v-else class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Columna izquierda: catálogo de espacios -->
        <div class="lg:col-span-7 space-y-4">
          <div v-if="immobili.length > 1" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 p-4">
            <Label for="portal-unidad" class="text-xs text-slate-500">Reservar para la unidad</Label>
            <select
              id="portal-unidad"
              v-model="form.immobile_id"
              @change="form.area_comun_id = ''"
              class="mt-1 flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm"
            >
              <option v-for="i in immobili" :key="i.id" :value="String(i.id)">
                {{ i.label }} — {{ i.condominio_nome }}
              </option>
            </select>
          </div>

          <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">
            Espacios disponibles
          </h2>

          <div
            v-if="areasDisponiblesParaUnidad.length === 0"
            class="rounded-xl border border-dashed border-slate-300 dark:border-slate-700 p-8 text-center text-sm text-slate-500"
          >
            Tu condominio aún no tiene áreas comunes habilitadas para reserva.
          </div>

          <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <Card
              v-for="area in areasDisponiblesParaUnidad"
              :key="area.id"
              class="cursor-pointer transition-all hover:border-primary/60"
              :class="String(area.id) === form.area_comun_id ? 'ring-2 ring-primary border-primary' : 'border-slate-200 dark:border-slate-800'"
              @click="seleccionarArea(area)"
            >
              <CardHeader class="pb-2">
                <div class="flex items-start justify-between gap-2">
                  <div>
                    <CardTitle class="text-base">{{ area.nombre }}</CardTitle>
                    <Badge variant="outline" class="mt-1 text-[11px]">
                      {{ etiquetaTipoEspacio(area.tipo_espacio) }}
                    </Badge>
                  </div>
                  <Badge variant="secondary" class="shrink-0">
                    {{ area.tarifa > 0 ? `${monedaSimbolo} ${area.tarifa.toFixed(2)}` : 'Gratuita' }}
                  </Badge>
                </div>
                <CardDescription v-if="area.descripcion" class="text-xs line-clamp-2">
                  {{ area.descripcion }}
                </CardDescription>
              </CardHeader>
              <CardContent class="space-y-1.5 text-xs text-slate-600 dark:text-slate-400">
                <p class="flex items-center gap-1.5">
                  <Clock class="h-3.5 w-3.5" />
                  {{ area.hora_apertura }} – {{ area.hora_cierre }} (máx. {{ area.duracion_maxima_minutos }} min)
                </p>
                <p class="flex items-center gap-1.5">
                  <Users class="h-3.5 w-3.5" />
                  Aforo: {{ area.aforo_maximo ? `${area.aforo_maximo} personas` : 'Sin límite' }}
                </p>
                <p class="flex items-center gap-1.5">
                  <ShieldCheck class="h-3.5 w-3.5" />
                  {{ area.requiere_aprobacion ? 'Sujeta a aprobación' : 'Confirmación inmediata' }}
                </p>
              </CardContent>
            </Card>
          </div>
        </div>

        <!-- Columna derecha: formulario y disponibilidad -->
        <div class="lg:col-span-5">
          <Card class="sticky top-6 border-slate-200 dark:border-slate-800">
            <CardHeader>
              <CardTitle class="text-lg">Solicitar Reserva</CardTitle>
              <CardDescription>
                {{ areaSeleccionada ? `${areaSeleccionada.nombre} (${areaSeleccionada.hora_apertura} - ${areaSeleccionada.hora_cierre})` : 'Selecciona un área común de la lista para ver disponibilidad.' }}
              </CardDescription>
            </CardHeader>

            <CardContent>
              <form class="space-y-4" @submit.prevent="enviarReserva">
                <div>
                  <Label for="portal-area">Área común *</Label>
                  <select
                    id="portal-area"
                    v-model="form.area_comun_id"
                    required
                    class="mt-1 flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm"
                  >
                    <option value="" disabled>Elige un espacio</option>
                    <option v-for="a in areasDisponiblesParaUnidad" :key="a.id" :value="String(a.id)">
                      {{ a.nombre }}
                    </option>
                  </select>
                  <p v-if="form.errors.area_comun_id" class="text-xs text-destructive mt-1">
                    {{ form.errors.area_comun_id }}
                  </p>
                </div>

                <div>
                  <Label for="portal-fecha">Fecha *</Label>
                  <Input id="portal-fecha" v-model="form.fecha" type="date" :min="todayIso" required class="mt-1" />
                  <p v-if="form.errors.fecha" class="text-xs text-destructive mt-1">
                    {{ form.errors.fecha }}
                  </p>
                </div>

                <!-- Disponibilidad del día -->
                <div
                  v-if="form.area_comun_id && form.fecha"
                  class="rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/50 p-3 text-xs space-y-2"
                >
                  <p class="font-semibold text-slate-700 dark:text-slate-300 flex items-center gap-1.5">
                    <CalendarDays class="h-3.5 w-3.5" />
                    Disponibilidad para {{ form.fecha }}
                  </p>

                  <p v-if="cargandoDisponibilidad" class="text-slate-500">Consultando horarios...</p>

                  <template v-else-if="disponibilidadLocal">
                    <div v-if="disponibilidadLocal.bloqueos.length > 0" class="space-y-1">
                      <p
                        v-for="b in disponibilidadLocal.bloqueos"
                        :key="b.id"
                        class="text-red-700 dark:text-red-400 flex items-center gap-1"
                      >
                        <Lock class="h-3 w-3 shrink-0" />
                        Bloqueo: {{ b.fecha_inicio }} a {{ b.fecha_fin }} ({{ b.motivo }})
                      </p>
                    </div>

                    <div v-if="disponibilidadLocal.reservas.length > 0" class="space-y-1">
                      <p class="text-slate-600 dark:text-slate-400">Horarios ocupados:</p>
                      <div class="flex flex-wrap gap-1.5">
                        <Badge
                          v-for="r in disponibilidadLocal.reservas"
                          :key="r.id"
                          variant="outline"
                          class="bg-white dark:bg-slate-950"
                        >
                          {{ r.hora_inicio }} – {{ r.hora_fin }}
                        </Badge>
                      </div>
                    </div>

                    <p
                      v-if="disponibilidadLocal.reservas.length === 0 && disponibilidadLocal.bloqueos.length === 0"
                      class="text-emerald-700 dark:text-emerald-400"
                    >
                      Todo el horario está disponible para esta fecha.
                    </p>
                  </template>
                </div>

                <div class="grid grid-cols-2 gap-3">
                  <div>
                    <Label for="portal-inicio">Hora inicio *</Label>
                    <Input id="portal-inicio" v-model="form.hora_inicio" type="time" required class="mt-1" />
                    <p v-if="form.errors.hora_inicio" class="text-xs text-destructive mt-1">
                      {{ form.errors.hora_inicio }}
                    </p>
                  </div>
                  <div>
                    <Label for="portal-fin">Hora fin *</Label>
                    <Input id="portal-fin" v-model="form.hora_fin" type="time" required class="mt-1" />
                    <p v-if="form.errors.hora_fin" class="text-xs text-destructive mt-1">
                      {{ form.errors.hora_fin }}
                    </p>
                  </div>
                </div>

                <div>
                  <Label for="portal-invitados">Cantidad de invitados</Label>
                  <Input
                    id="portal-invitados"
                    v-model="form.cantidad_invitados"
                    type="number"
                    min="1"
                    :placeholder="areaSeleccionada?.aforo_maximo ? `Máximo ${areaSeleccionada.aforo_maximo}` : 'Opcional'"
                    class="mt-1"
                  />
                  <p v-if="form.errors.cantidad_invitados" class="text-xs text-destructive mt-1">
                    {{ form.errors.cantidad_invitados }}
                  </p>
                </div>

                <div>
                  <Label for="portal-notas">Notas adicionales</Label>
                  <Textarea
                    id="portal-notas"
                    v-model="form.notas_residente"
                    rows="2"
                    placeholder="Motivo del evento o indicaciones para administración..."
                    class="mt-1"
                  />
                </div>

                <div
                  v-if="areaSeleccionada?.reglamento"
                  class="rounded-lg border border-blue-200 dark:border-blue-900 bg-blue-50/70 dark:bg-blue-950/30 p-3 text-xs text-blue-900 dark:text-blue-200"
                >
                  <p class="font-semibold flex items-center gap-1 mb-1">
                    <Info class="h-3.5 w-3.5" /> Reglamento de uso
                  </p>
                  <p class="whitespace-pre-line">{{ areaSeleccionada.reglamento }}</p>
                </div>

                <div class="space-y-1">
                  <label class="flex items-start gap-2.5 text-xs text-slate-700 dark:text-slate-300 cursor-pointer">
                    <input
                      v-model="form.acepto_reglamento"
                      type="checkbox"
                      required
                      class="mt-0.5 rounded border-slate-300 dark:border-slate-700"
                    />
                    <span>
                      He leído y acepto el reglamento de uso y normas de convivencia del área común. *
                    </span>
                  </label>
                  <p v-if="form.errors.acepto_reglamento" class="text-xs text-destructive">
                    {{ form.errors.acepto_reglamento }}
                  </p>
                </div>

                <p v-if="form.errors.immobile_id" class="text-xs text-destructive">
                  {{ form.errors.immobile_id }}
                </p>

                <Button
                  type="submit"
                  class="w-full"
                  :disabled="form.processing || !form.area_comun_id || !form.acepto_reglamento"
                >
                  {{ areaSeleccionada?.requiere_aprobacion ? 'Enviar Solicitud de Reserva' : 'Confirmar Reserva' }}
                </Button>
              </form>
            </CardContent>
          </Card>
        </div>
      </div>

      <!-- Mis Reservas -->
      <div class="space-y-4">
        <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">
          Mis Reservas
        </h2>

        <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 shadow-sm overflow-x-auto">
          <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 dark:bg-slate-900/60 border-b border-slate-200 dark:border-slate-800 text-xs uppercase text-slate-500">
              <tr>
                <th class="px-4 py-3">Fecha y Hora</th>
                <th class="px-4 py-3">Área Común</th>
                <th class="px-4 py-3">Unidad</th>
                <th class="px-4 py-3">Tarifa</th>
                <th class="px-4 py-3">Estado</th>
                <th class="px-4 py-3 text-right">Acciones</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
              <tr v-if="mis_reservas.length === 0">
                <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                  Aún no has realizado ninguna reserva de áreas comunes.
                </td>
              </tr>

              <tr v-for="r in mis_reservas" :key="r.id">
                <td class="px-4 py-3 whitespace-nowrap">
                  <div class="font-semibold text-slate-900 dark:text-slate-100">{{ r.fecha_label }}</div>
                  <div class="text-xs text-slate-500">{{ r.hora_inicio }} – {{ r.hora_fin }}</div>
                </td>
                <td class="px-4 py-3">
                  <div class="font-medium text-slate-900 dark:text-slate-100">{{ r.area_nombre }}</div>
                  <div class="text-xs text-slate-500 flex items-center gap-1">
                    <Building2 class="h-3 w-3" /> {{ r.condominio_nome }}
                  </div>
                </td>
                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ r.immobile_label }}</td>
                <td class="px-4 py-3 whitespace-nowrap">
                  {{ r.monto_tarifa > 0 ? `${monedaSimbolo} ${r.monto_tarifa.toFixed(2)}` : 'Gratuita' }}
                </td>
                <td class="px-4 py-3">
                  <Badge variant="outline" :class="claseEstado(r.estado)">
                    {{ etiquetaEstado(r.estado) }}
                  </Badge>
                  <p v-if="r.motivo_resolucion" class="text-xs text-slate-500 mt-1">
                    {{ r.motivo_resolucion }}
                  </p>
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                  <Button
                    v-if="r.puede_cancelar"
                    variant="ghost"
                    size="sm"
                    class="text-destructive"
                    @click="cancelarMiReserva(r)"
                  >
                    <Ban class="h-3.5 w-3.5" />
                    Cancelar
                  </Button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
