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
import QrCodeSvg from '@/components/accesos/QrCodeSvg.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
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
  Ban,
  Building2,
  Car,
  CheckCircle2,
  Clock,
  Plus,
  QrCode,
  Search,
  Trash2,
  UserCheck,
  Users,
} from 'lucide-vue-next';
import type { Flash } from '@/types/flash';

interface Acompanante {
  nombre: string;
  documento: string;
}

interface InvitacionItem {
  id: number;
  condominio_id: number;
  condominio_nome: string;
  immobile_id: number;
  immobile_label: string;
  user_id: number;
  usuario_nombre: string;
  codigo_acceso: string;
  nombre_visitante: string;
  tipo_documento: string;
  numero_documento: string;
  empresa: string | null;
  fecha_inicio: string | null;
  fecha_inicio_label: string;
  fecha_fin: string | null;
  fecha_fin_label: string;
  motivo: string;
  requiere_estacionamiento: boolean;
  placa_vehiculo: string | null;
  acompanantes: Acompanante[];
  observacion: string | null;
  estado: 'activa' | 'usada' | 'cancelada' | 'vencida';
  asistio_en: string | null;
  registrado_por: string | null;
  puede_marcar_asistencia: boolean;
  puede_cancelar: boolean;
}

interface CondominioOption {
  id: number;
  nome: string;
}

interface ImmobileOption {
  id: number;
  condominio_id: number;
  label: string;
}

const props = defineProps<{
  invitaciones: InvitacionItem[];
  stats: {
    activas: number;
    usadas: number;
    canceladas: number;
    vencidas: number;
    hoy: number;
  };
  condominios: CondominioOption[];
  immobili: ImmobileOption[];
  tipos_documento: string[];
  motivos: string[];
  filters: {
    condominio_id: number | null;
    estado: string | null;
    motivo: string | null;
    fecha: string | null;
    search: string;
  };
}>();

const page = usePage<{ flash: { message?: Flash } }>();
const flashMessage = computed(() => page.props.flash?.message);

const filterCondominioId = ref<string>(props.filters.condominio_id ? String(props.filters.condominio_id) : '');
const filterEstado = ref<string>(props.filters.estado ?? '');
const filterMotivo = ref<string>(props.filters.motivo ?? '');
const filterFecha = ref<string>(props.filters.fecha ?? '');
const filterSearch = ref<string>(props.filters.search ?? '');

function aplicarFiltros() {
  router.get(
    '/accesos/invitaciones',
    {
      condominio_id: filterCondominioId.value || undefined,
      estado: filterEstado.value || undefined,
      motivo: filterMotivo.value || undefined,
      fecha: filterFecha.value || undefined,
      search: filterSearch.value.trim() || undefined,
    },
    { preserveState: true, preserveScroll: true },
  );
}

function limpiarFiltros() {
  filterCondominioId.value = '';
  filterEstado.value = '';
  filterMotivo.value = '';
  filterFecha.value = '';
  filterSearch.value = '';
  aplicarFiltros();
}

function defaultDateTimeLocal(offsetHours = 0): string {
  const d = new Date(Date.now() + offsetHours * 3600 * 1000);
  const pad = (n: number) => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

const createModalOpen = ref(false);
const createCondominioId = ref<string>(props.condominios[0]?.id ? String(props.condominios[0].id) : '');

const form = useForm({
  immobile_id: props.immobili[0]?.id ? String(props.immobili[0].id) : '',
  nombre_visitante: '',
  tipo_documento: props.tipos_documento[0] ?? 'DNI',
  numero_documento: '',
  empresa: '',
  fecha_inicio: defaultDateTimeLocal(0),
  fecha_fin: defaultDateTimeLocal(4),
  motivo: props.motivos[0] ?? 'Visita',
  requiere_estacionamiento: false,
  placa_vehiculo: '',
  acompanantes: [] as Acompanante[],
  observacion: '',
});

const immobiliFiltradosModal = computed(() => {
  if (!createCondominioId.value) return props.immobili;
  return props.immobili.filter((i) => String(i.condominio_id) === createCondominioId.value);
});

function abrirModalCrear() {
  form.reset();
  form.clearErrors();
  form.fecha_inicio = defaultDateTimeLocal(0);
  form.fecha_fin = defaultDateTimeLocal(4);
  form.tipo_documento = props.tipos_documento[0] ?? 'DNI';
  form.motivo = props.motivos[0] ?? 'Visita';
  form.acompanantes = [];
  if (immobiliFiltradosModal.value.length > 0) {
    form.immobile_id = String(immobiliFiltradosModal.value[0].id);
  }
  createModalOpen.value = true;
}

function agregarAcompanante() {
  form.acompanantes.push({ nombre: '', documento: '' });
}

function quitarAcompanante(index: number) {
  form.acompanantes.splice(index, 1);
}

function submitInvitacion() {
  form.post('/accesos/invitaciones', {
    preserveScroll: true,
    onSuccess: () => {
      createModalOpen.value = false;
    },
  });
}

function marcarIngreso(inv: InvitacionItem) {
  router.post(
    `/accesos/invitaciones/${inv.id}/asistencia`,
    {},
    { preserveScroll: true },
  );
}

function cancelarInvitacion(inv: InvitacionItem) {
  if (!window.confirm(`¿Deseas cancelar la invitación ${inv.codigo_acceso} de ${inv.nombre_visitante}?`)) {
    return;
  }
  router.post(
    `/accesos/invitaciones/${inv.id}/cancelar`,
    {},
    { preserveScroll: true },
  );
}

const qrModalItem = ref<InvitacionItem | null>(null);

function estadoBadgeClass(estado: InvitacionItem['estado']): string {
  switch (estado) {
    case 'activa':
      return 'bg-emerald-100 text-emerald-800 border-emerald-200';
    case 'usada':
      return 'bg-blue-100 text-blue-800 border-blue-200';
    case 'cancelada':
      return 'bg-rose-100 text-rose-800 border-rose-200';
    case 'vencida':
      return 'bg-amber-100 text-amber-800 border-amber-200';
  }
}

function estadoLabel(estado: InvitacionItem['estado']): string {
  switch (estado) {
    case 'activa':
      return 'Activa';
    case 'usada':
      return 'Ingresó';
    case 'cancelada':
      return 'Cancelada';
    case 'vencida':
      return 'Vencida';
  }
}
</script>

<template>
  <Head title="Control de Accesos y Visitas" />

  <AppLayout>
    <div class="mx-auto max-w-7xl space-y-6 p-4 md:p-6">
      <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 class="text-2xl font-bold tracking-tight">Control de Accesos y Visitas</h1>
          <p class="text-sm text-muted-foreground">
            Valida códigos de acceso en portería, registra ingresos y gestiona invitaciones autorizadas.
          </p>
        </div>
        <Button @click="abrirModalCrear">
          <Plus class="mr-2 h-4 w-4" />
          Nueva invitación
        </Button>
      </div>

      <Alert v-if="flashMessage" :flash="flashMessage" />

      <!-- KPIs -->
      <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <Card>
          <CardHeader class="pb-2">
            <CardDescription>Activas vigentes</CardDescription>
            <CardTitle class="text-2xl text-emerald-600">{{ stats.activas }}</CardTitle>
          </CardHeader>
        </Card>
        <Card>
          <CardHeader class="pb-2">
            <CardDescription>Visitas hoy</CardDescription>
            <CardTitle class="text-2xl">{{ stats.hoy }}</CardTitle>
          </CardHeader>
        </Card>
        <Card>
          <CardHeader class="pb-2">
            <CardDescription>Ingresos registrados</CardDescription>
            <CardTitle class="text-2xl text-blue-600">{{ stats.usadas }}</CardTitle>
          </CardHeader>
        </Card>
        <Card>
          <CardHeader class="pb-2">
            <CardDescription>Vencidas</CardDescription>
            <CardTitle class="text-2xl text-amber-600">{{ stats.vencidas }}</CardTitle>
          </CardHeader>
        </Card>
        <Card>
          <CardHeader class="pb-2">
            <CardDescription>Canceladas</CardDescription>
            <CardTitle class="text-2xl text-rose-600">{{ stats.canceladas }}</CardTitle>
          </CardHeader>
        </Card>
      </div>

      <!-- Filtros y búsqueda de portería -->
      <Card>
        <CardContent class="pt-6">
          <form class="grid gap-3 md:grid-cols-6" @submit.prevent="aplicarFiltros">
            <div class="md:col-span-2">
              <Label for="search" class="mb-1 block text-xs">Buscar (código, DNI, nombre o placa)</Label>
              <div class="relative">
                <Search class="pointer-events-none absolute top-2.5 left-2.5 h-4 w-4 text-muted-foreground" />
                <Input
                  id="search"
                  v-model="filterSearch"
                  placeholder="Ej. VIS-AB12, 45678901, ABC-123..."
                  class="pl-8"
                />
              </div>
            </div>

            <div>
              <Label for="f_condominio" class="mb-1 block text-xs">Condominio</Label>
              <select
                id="f_condominio"
                v-model="filterCondominioId"
                class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs"
              >
                <option value="">Todos</option>
                <option v-for="c in condominios" :key="c.id" :value="String(c.id)">{{ c.nome }}</option>
              </select>
            </div>

            <div>
              <Label for="f_estado" class="mb-1 block text-xs">Estado</Label>
              <select
                id="f_estado"
                v-model="filterEstado"
                class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs"
              >
                <option value="">Todos</option>
                <option value="activa">Activa</option>
                <option value="usada">Ingresó</option>
                <option value="vencida">Vencida</option>
                <option value="cancelada">Cancelada</option>
              </select>
            </div>

            <div>
              <Label for="f_fecha" class="mb-1 block text-xs">Fecha vigente</Label>
              <Input id="f_fecha" v-model="filterFecha" type="date" />
            </div>

            <div class="flex items-end gap-2">
              <Button type="submit" class="flex-1">Filtrar</Button>
              <Button type="button" variant="outline" @click="limpiarFiltros">Limpiar</Button>
            </div>
          </form>
        </CardContent>
      </Card>

      <!-- Lista de invitaciones -->
      <div v-if="invitaciones.length === 0" class="rounded-lg border border-dashed p-10 text-center text-sm text-muted-foreground">
        No se encontraron invitaciones con los criterios seleccionados.
      </div>

      <div v-else class="grid gap-4">
        <Card v-for="inv in invitaciones" :key="inv.id">
          <CardContent class="flex flex-col gap-4 p-5 lg:flex-row lg:items-center lg:justify-between">
            <div class="space-y-2">
              <div class="flex flex-wrap items-center gap-2">
                <Badge variant="outline" class="font-mono text-xs font-semibold">
                  {{ inv.codigo_acceso }}
                </Badge>
                <Badge variant="outline" :class="estadoBadgeClass(inv.estado)">
                  {{ estadoLabel(inv.estado) }}
                </Badge>
                <Badge variant="secondary">{{ inv.motivo }}</Badge>
                <span v-if="inv.placa_vehiculo" class="inline-flex items-center gap-1 rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">
                  <Car class="h-3.5 w-3.5" />
                  {{ inv.placa_vehiculo }}
                  <span v-if="inv.requiere_estacionamiento" class="text-emerald-700">(Estac.)</span>
                </span>
              </div>

              <div>
                <h3 class="text-base font-semibold">
                  {{ inv.nombre_visitante }}
                  <span class="text-sm font-normal text-muted-foreground">
                    — {{ inv.tipo_documento }} {{ inv.numero_documento }}
                  </span>
                </h3>
                <p v-if="inv.empresa" class="text-xs text-muted-foreground">Empresa: {{ inv.empresa }}</p>
              </div>

              <div class="flex flex-wrap gap-x-5 gap-y-1 text-xs text-muted-foreground">
                <span class="inline-flex items-center gap-1">
                  <Building2 class="h-3.5 w-3.5" />
                  {{ inv.condominio_nome }} · {{ inv.immobile_label }}
                </span>
                <span class="inline-flex items-center gap-1">
                  <Clock class="h-3.5 w-3.5" />
                  {{ inv.fecha_inicio_label }} → {{ inv.fecha_fin_label }}
                </span>
                <span v-if="inv.asistio_en" class="inline-flex items-center gap-1 text-blue-700">
                  <CheckCircle2 class="h-3.5 w-3.5" />
                  Ingresó: {{ inv.asistio_en }}
                </span>
              </div>

              <div v-if="inv.acompanantes.length > 0" class="flex flex-wrap items-center gap-2 pt-1 text-xs">
                <span class="inline-flex items-center gap-1 font-medium text-foreground">
                  <Users class="h-3.5 w-3.5" />
                  Acompañantes ({{ inv.acompanantes.length }}):
                </span>
                <span
                  v-for="(ac, idx) in inv.acompanantes"
                  :key="idx"
                  class="rounded bg-muted px-2 py-0.5"
                >
                  {{ ac.nombre }} ({{ ac.documento }})
                </span>
              </div>

              <p v-if="inv.observacion" class="text-xs italic text-muted-foreground">
                Nota: {{ inv.observacion }}
              </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 lg:flex-col lg:items-end">
              <Button size="sm" variant="outline" @click="qrModalItem = inv">
                <QrCode class="mr-1.5 h-4 w-4" />
                Ver QR
              </Button>
              <Button
                v-if="inv.puede_marcar_asistencia"
                size="sm"
                class="bg-emerald-600 text-white hover:bg-emerald-700"
                @click="marcarIngreso(inv)"
              >
                <UserCheck class="mr-1.5 h-4 w-4" />
                Marcar ingreso
              </Button>
              <Button
                v-if="inv.puede_cancelar"
                size="sm"
                variant="destructive"
                @click="cancelarInvitacion(inv)"
              >
                <Ban class="mr-1.5 h-4 w-4" />
                Cancelar
              </Button>
            </div>
          </CardContent>
        </Card>
      </div>
    </div>

    <!-- Modal Crear Invitación -->
    <Dialog v-model:open="createModalOpen">
      <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
        <DialogHeader>
          <DialogTitle>Registrar invitación de visita</DialogTitle>
          <DialogDescription>
            Autoriza un ingreso desde portería o administración. Se generará un código único de acceso.
          </DialogDescription>
        </DialogHeader>

        <form class="space-y-4" @submit.prevent="submitInvitacion">
          <div class="grid gap-3 sm:grid-cols-2">
            <div>
              <Label for="m_condominio">Condominio</Label>
              <select
                id="m_condominio"
                v-model="createCondominioId"
                class="mt-1 flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm"
                @change="form.immobile_id = immobiliFiltradosModal[0] ? String(immobiliFiltradosModal[0].id) : ''"
              >
                <option value="">Todos</option>
                <option v-for="c in condominios" :key="c.id" :value="String(c.id)">{{ c.nome }}</option>
              </select>
            </div>
            <div>
              <Label for="m_immobile">Unidad destino *</Label>
              <select
                id="m_immobile"
                v-model="form.immobile_id"
                required
                class="mt-1 flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm"
              >
                <option value="" disabled>Selecciona una unidad</option>
                <option v-for="u in immobiliFiltradosModal" :key="u.id" :value="String(u.id)">
                  {{ u.label }}
                </option>
              </select>
              <p v-if="form.errors.immobile_id" class="mt-1 text-xs text-destructive">{{ form.errors.immobile_id }}</p>
            </div>
          </div>

          <div class="grid gap-3 sm:grid-cols-3">
            <div class="sm:col-span-2">
              <Label for="m_nombre">Nombre del visitante *</Label>
              <Input id="m_nombre" v-model="form.nombre_visitante" required placeholder="Nombre completo" class="mt-1" />
              <p v-if="form.errors.nombre_visitante" class="mt-1 text-xs text-destructive">{{ form.errors.nombre_visitante }}</p>
            </div>
            <div>
              <Label for="m_motivo">Motivo *</Label>
              <select
                id="m_motivo"
                v-model="form.motivo"
                class="mt-1 flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm"
              >
                <option v-for="m in motivos" :key="m" :value="m">{{ m }}</option>
              </select>
            </div>
          </div>

          <div class="grid gap-3 sm:grid-cols-3">
            <div>
              <Label for="m_tipo_doc">Tipo documento *</Label>
              <select
                id="m_tipo_doc"
                v-model="form.tipo_documento"
                class="mt-1 flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm"
              >
                <option v-for="t in tipos_documento" :key="t" :value="t">{{ t }}</option>
              </select>
            </div>
            <div>
              <Label for="m_num_doc">Número documento *</Label>
              <Input id="m_num_doc" v-model="form.numero_documento" required placeholder="Ej. 45678901" class="mt-1" />
              <p v-if="form.errors.numero_documento" class="mt-1 text-xs text-destructive">{{ form.errors.numero_documento }}</p>
            </div>
            <div>
              <Label for="m_empresa">Empresa (opcional)</Label>
              <Input id="m_empresa" v-model="form.empresa" placeholder="Ej. Movistar, Olva..." class="mt-1" />
            </div>
          </div>

          <div class="grid gap-3 sm:grid-cols-2">
            <div>
              <Label for="m_inicio">Válido desde *</Label>
              <Input id="m_inicio" v-model="form.fecha_inicio" type="datetime-local" required class="mt-1" />
            </div>
            <div>
              <Label for="m_fin">Válido hasta *</Label>
              <Input id="m_fin" v-model="form.fecha_fin" type="datetime-local" required class="mt-1" />
              <p v-if="form.errors.fecha_fin" class="mt-1 text-xs text-destructive">{{ form.errors.fecha_fin }}</p>
            </div>
          </div>

          <div class="grid gap-3 sm:grid-cols-2">
            <div class="flex items-center justify-between rounded-md border p-3">
              <div>
                <Label class="text-sm">Requiere estacionamiento</Label>
                <p class="text-xs text-muted-foreground">Marcar si ingresará con vehículo</p>
              </div>
              <Switch v-model:checked="form.requiere_estacionamiento" />
            </div>
            <div>
              <Label for="m_placa">Placa de vehículo (opcional)</Label>
              <Input id="m_placa" v-model="form.placa_vehiculo" placeholder="ABC-123" class="mt-1 uppercase" />
            </div>
          </div>

          <!-- Acompañantes dinámicos -->
          <div class="space-y-2 rounded-md border p-3">
            <div class="flex items-center justify-between">
              <Label class="text-sm font-medium">Acompañantes</Label>
              <Button type="button" size="sm" variant="outline" @click="agregarAcompanante">
                <Plus class="mr-1 h-3.5 w-3.5" />
                Agregar acompañante
              </Button>
            </div>

            <p v-if="form.acompanantes.length === 0" class="text-xs text-muted-foreground">
              Sin acompañantes adicionales registrados.
            </p>

            <div
              v-for="(ac, idx) in form.acompanantes"
              :key="idx"
              class="grid grid-cols-12 items-center gap-2"
            >
              <Input
                v-model="ac.nombre"
                placeholder="Nombre completo"
                required
                class="col-span-6"
              />
              <Input
                v-model="ac.documento"
                placeholder="N° documento"
                required
                class="col-span-5"
              />
              <Button
                type="button"
                size="icon"
                variant="ghost"
                class="col-span-1 text-destructive"
                @click="quitarAcompanante(idx)"
              >
                <Trash2 class="h-4 w-4" />
              </Button>
            </div>
          </div>

          <div>
            <Label for="m_obs">Observaciones</Label>
            <Textarea id="m_obs" v-model="form.observacion" rows="2" placeholder="Indicaciones para portería..." class="mt-1" />
          </div>

          <DialogFooter>
            <Button type="button" variant="outline" @click="createModalOpen = false">Cancelar</Button>
            <Button type="submit" :disabled="form.processing">Guardar invitación</Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>

    <!-- Modal QR de invitación -->
    <Dialog :open="qrModalItem !== null" @update:open="(v) => { if (!v) qrModalItem = null; }">
      <DialogContent class="sm:max-w-sm">
        <DialogHeader>
          <DialogTitle>Pase de Acceso</DialogTitle>
          <DialogDescription v-if="qrModalItem">
            {{ qrModalItem.nombre_visitante }} · {{ qrModalItem.immobile_label }}
          </DialogDescription>
        </DialogHeader>
        <div v-if="qrModalItem" class="flex flex-col items-center space-y-3 py-3">
          <QrCodeSvg :value="qrModalItem.codigo_acceso" :size="200" label="QR de visita" />
          <div class="rounded-md bg-muted px-4 py-1.5 font-mono text-lg font-bold tracking-wider">
            {{ qrModalItem.codigo_acceso }}
          </div>
          <p class="text-center text-xs text-muted-foreground">
            Vigente: {{ qrModalItem.fecha_inicio_label }} — {{ qrModalItem.fecha_fin_label }}
          </p>
        </div>
      </DialogContent>
    </Dialog>
  </AppLayout>
</template>
