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
import {
  Building2,
  CheckCircle2,
  Clock,
  Package,
  PackageCheck,
  Plus,
  Search,
  Trash2,
} from 'lucide-vue-next';
import type { Flash } from '@/types/flash';

interface PaqueteItem {
  id: number;
  condominio_id: number;
  condominio_nome: string;
  immobile_id: number;
  immobile_label: string;
  descripcion: string;
  remitente: string | null;
  recibido_por: string;
  hora_llegada: string | null;
  hora_llegada_label: string;
  estado: 'en_conserjeria' | 'entregado';
  hora_entrega: string | null;
  recogido_por: string | null;
  observaciones: string | null;
  registrado_por: string;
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
  paquetes: PaqueteItem[];
  stats: {
    en_conserjeria: number;
    entregados: number;
    hoy: number;
  };
  condominios: CondominioOption[];
  immobili: ImmobileOption[];
  usuario_actual: string;
  filters: {
    condominio_id: number | null;
    estado: string | null;
    search: string;
  };
}>();

const page = usePage<{ flash: { message?: Flash } }>();
const flashMessage = computed(() => page.props.flash?.message);

const filterCondominioId = ref<string>(props.filters.condominio_id ? String(props.filters.condominio_id) : '');
const filterEstado = ref<string>(props.filters.estado ?? '');
const filterSearch = ref<string>(props.filters.search ?? '');

function aplicarFiltros() {
  router.get(
    '/conserjeria/paquetes',
    {
      condominio_id: filterCondominioId.value || undefined,
      estado: filterEstado.value || undefined,
      search: filterSearch.value.trim() || undefined,
    },
    { preserveState: true, preserveScroll: true },
  );
}

function limpiarFiltros() {
  filterCondominioId.value = '';
  filterEstado.value = '';
  filterSearch.value = '';
  aplicarFiltros();
}

function nowDateTimeLocal(): string {
  const d = new Date();
  const pad = (n: number) => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

// Modal Registrar Paquete
const createModalOpen = ref(false);
const createCondominioId = ref<string>(props.condominios[0]?.id ? String(props.condominios[0].id) : '');

const createForm = useForm({
  immobile_id: props.immobili[0]?.id ? String(props.immobili[0].id) : '',
  descripcion: '',
  remitente: '',
  recibido_por: props.usuario_actual || '',
  hora_llegada: nowDateTimeLocal(),
  observaciones: '',
});

const immobiliFiltrados = computed(() => {
  if (!createCondominioId.value) return props.immobili;
  return props.immobili.filter((i) => String(i.condominio_id) === createCondominioId.value);
});

function abrirModalCrear() {
  createForm.reset();
  createForm.clearErrors();
  createForm.recibido_por = props.usuario_actual || '';
  createForm.hora_llegada = nowDateTimeLocal();
  if (immobiliFiltrados.value.length > 0) {
    createForm.immobile_id = String(immobiliFiltrados.value[0].id);
  }
  createModalOpen.value = true;
}

function submitPaquete() {
  createForm.post('/conserjeria/paquetes', {
    preserveScroll: true,
    onSuccess: () => {
      createModalOpen.value = false;
    },
  });
}

// Modal Entregar Paquete
const entregarItem = ref<PaqueteItem | null>(null);
const entregaForm = useForm({
  recogido_por: '',
  observaciones: '',
});

function abrirModalEntregar(p: PaqueteItem) {
  entregarItem.value = p;
  entregaForm.reset();
  entregaForm.clearErrors();
  entregaForm.observaciones = p.observaciones ?? '';
}

function submitEntrega() {
  if (!entregarItem.value) return;
  entregaForm.post(`/conserjeria/paquetes/${entregarItem.value.id}/entregar`, {
    preserveScroll: true,
    onSuccess: () => {
      entregarItem.value = null;
    },
  });
}

function eliminarPaquete(p: PaqueteItem) {
  if (!window.confirm(`¿Eliminar el registro del paquete "${p.descripcion}"?`)) {
    return;
  }
  router.delete(`/conserjeria/paquetes/${p.id}`, { preserveScroll: true });
}
</script>

<template>
  <Head title="Paquetería y Correspondencia — Conserjería" />

  <AppLayout>
    <div class="mx-auto max-w-7xl space-y-6 p-4 md:p-6">
      <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 class="text-2xl font-bold tracking-tight">Paquetería y Conserjería</h1>
          <p class="text-sm text-muted-foreground">
            Control de recepción en lobby y confirmación de entrega de paquetes a residentes.
          </p>
        </div>
        <Button @click="abrirModalCrear">
          <Plus class="mr-2 h-4 w-4" />
          Registrar paquete
        </Button>
      </div>

      <Alert v-if="flashMessage" :flash="flashMessage" />

      <!-- KPIs -->
      <div class="grid gap-4 sm:grid-cols-3">
        <Card>
          <CardHeader class="pb-2">
            <CardDescription>En conserjería (por recoger)</CardDescription>
            <CardTitle class="text-2xl text-amber-600">{{ stats.en_conserjeria }}</CardTitle>
          </CardHeader>
        </Card>
        <Card>
          <CardHeader class="pb-2">
            <CardDescription>Recibidos hoy</CardDescription>
            <CardTitle class="text-2xl">{{ stats.hoy }}</CardTitle>
          </CardHeader>
        </Card>
        <Card>
          <CardHeader class="pb-2">
            <CardDescription>Entregados</CardDescription>
            <CardTitle class="text-2xl text-emerald-600">{{ stats.entregados }}</CardTitle>
          </CardHeader>
        </Card>
      </div>

      <!-- Filtros -->
      <Card>
        <CardContent class="pt-6">
          <form class="grid gap-3 md:grid-cols-5" @submit.prevent="aplicarFiltros">
            <div class="md:col-span-2">
              <Label for="p_search" class="mb-1 block text-xs">Buscar (descripción, remitente, conserje o unidad)</Label>
              <div class="relative">
                <Search class="pointer-events-none absolute top-2.5 left-2.5 h-4 w-4 text-muted-foreground" />
                <Input id="p_search" v-model="filterSearch" placeholder="Ej. Amazon, Dpto 101, sobre..." class="pl-8" />
              </div>
            </div>
            <div>
              <Label for="p_cond" class="mb-1 block text-xs">Condominio</Label>
              <select
                id="p_cond"
                v-model="filterCondominioId"
                class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm"
              >
                <option value="">Todos</option>
                <option v-for="c in condominios" :key="c.id" :value="String(c.id)">{{ c.nome }}</option>
              </select>
            </div>
            <div>
              <Label for="p_estado" class="mb-1 block text-xs">Estado</Label>
              <select
                id="p_estado"
                v-model="filterEstado"
                class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm"
              >
                <option value="">Todos</option>
                <option value="en_conserjeria">En conserjería</option>
                <option value="entregado">Entregado</option>
              </select>
            </div>
            <div class="flex items-end gap-2">
              <Button type="submit" class="flex-1">Filtrar</Button>
              <Button type="button" variant="outline" @click="limpiarFiltros">Limpiar</Button>
            </div>
          </form>
        </CardContent>
      </Card>

      <!-- Lista -->
      <div v-if="paquetes.length === 0" class="rounded-lg border border-dashed p-10 text-center text-sm text-muted-foreground">
        No hay paquetes registrados con los filtros actuales.
      </div>

      <div v-else class="grid gap-4">
        <Card v-for="p in paquetes" :key="p.id">
          <CardContent class="flex flex-col justify-between gap-4 p-5 lg:flex-row lg:items-center">
            <div class="space-y-2">
              <div class="flex flex-wrap items-center gap-2">
                <Badge
                  variant="outline"
                  :class="
                    p.estado === 'en_conserjeria'
                      ? 'border-amber-200 bg-amber-100 text-amber-800'
                      : 'border-emerald-200 bg-emerald-100 text-emerald-800'
                  "
                >
                  {{ p.estado === 'en_conserjeria' ? 'En conserjería' : 'Entregado' }}
                </Badge>
                <span class="inline-flex items-center gap-1 text-xs font-medium text-muted-foreground">
                  <Building2 class="h-3.5 w-3.5" />
                  {{ p.condominio_nome }} · {{ p.immobile_label }}
                </span>
              </div>

              <div class="flex items-center gap-2">
                <Package class="h-4 w-4 text-muted-foreground" />
                <h3 class="text-base font-semibold">{{ p.descripcion }}</h3>
              </div>

              <div class="flex flex-wrap gap-x-5 gap-y-1 text-xs text-muted-foreground">
                <span v-if="p.remitente">Remitente: <strong>{{ p.remitente }}</strong></span>
                <span>Recibido por: <strong>{{ p.recibido_por }}</strong></span>
                <span class="inline-flex items-center gap-1">
                  <Clock class="h-3.5 w-3.5" />
                  Llegada: {{ p.hora_llegada_label }}
                </span>
                <span v-if="p.hora_entrega" class="inline-flex items-center gap-1 text-emerald-700">
                  <CheckCircle2 class="h-3.5 w-3.5" />
                  Entregado: {{ p.hora_entrega }} a <strong>{{ p.recogido_por }}</strong>
                </span>
              </div>

              <p v-if="p.observaciones" class="text-xs italic text-muted-foreground">
                Obs: {{ p.observaciones }}
              </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
              <Button
                v-if="p.estado === 'en_conserjeria'"
                size="sm"
                class="bg-emerald-600 text-white hover:bg-emerald-700"
                @click="abrirModalEntregar(p)"
              >
                <PackageCheck class="mr-1.5 h-4 w-4" />
                Marcar entregado
              </Button>
              <Button size="sm" variant="destructive" @click="eliminarPaquete(p)">
                <Trash2 class="mr-1.5 h-4 w-4" />
                Eliminar
              </Button>
            </div>
          </CardContent>
        </Card>
      </div>
    </div>

    <!-- Modal Registrar Paquete -->
    <Dialog v-model:open="createModalOpen">
      <DialogContent class="sm:max-w-lg">
        <DialogHeader>
          <DialogTitle>Registrar recepción de paquete</DialogTitle>
          <DialogDescription>
            Registra la llegada de correspondencia o encomiendas para notificar al residente.
          </DialogDescription>
        </DialogHeader>

        <form class="space-y-4" @submit.prevent="submitPaquete">
          <div class="grid gap-3 sm:grid-cols-2">
            <div>
              <Label for="c_cond">Condominio</Label>
              <select
                id="c_cond"
                v-model="createCondominioId"
                class="mt-1 flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm"
                @change="createForm.immobile_id = immobiliFiltrados[0] ? String(immobiliFiltrados[0].id) : ''"
              >
                <option value="">Todos</option>
                <option v-for="c in condominios" :key="c.id" :value="String(c.id)">{{ c.nome }}</option>
              </select>
            </div>
            <div>
              <Label for="c_immobile">Unidad destino *</Label>
              <select
                id="c_immobile"
                v-model="createForm.immobile_id"
                required
                class="mt-1 flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm"
              >
                <option value="" disabled>Selecciona una unidad</option>
                <option v-for="u in immobiliFiltrados" :key="u.id" :value="String(u.id)">{{ u.label }}</option>
              </select>
            </div>
          </div>

          <div>
            <Label for="c_desc">Descripción del paquete *</Label>
            <Input id="c_desc" v-model="createForm.descripcion" required placeholder="Ej. Caja mediana Mercado Libre" class="mt-1" />
            <p v-if="createForm.errors.descripcion" class="mt-1 text-xs text-destructive">{{ createForm.errors.descripcion }}</p>
          </div>

          <div class="grid gap-3 sm:grid-cols-2">
            <div>
              <Label for="c_remitente">Remitente / Courier</Label>
              <Input id="c_remitente" v-model="createForm.remitente" placeholder="Ej. Amazon, DHL, Olva" class="mt-1" />
            </div>
            <div>
              <Label for="c_recibido">Recibido por (conserje) *</Label>
              <Input id="c_recibido" v-model="createForm.recibido_por" required placeholder="Nombre del conserje" class="mt-1" />
            </div>
          </div>

          <div>
            <Label for="c_hora">Hora de llegada</Label>
            <Input id="c_hora" v-model="createForm.hora_llegada" type="datetime-local" class="mt-1" />
          </div>

          <div>
            <Label for="c_obs">Observaciones</Label>
            <Textarea id="c_obs" v-model="createForm.observaciones" rows="2" placeholder="Estado del paquete, ubicación en estante..." class="mt-1" />
          </div>

          <DialogFooter>
            <Button type="button" variant="outline" @click="createModalOpen = false">Cancelar</Button>
            <Button type="submit" :disabled="createForm.processing">Registrar paquete</Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>

    <!-- Modal Marcar Entregado -->
    <Dialog :open="entregarItem !== null" @update:open="(v) => { if (!v) entregarItem = null; }">
      <DialogContent class="sm:max-w-md">
        <DialogHeader>
          <DialogTitle>Confirmar entrega de paquete</DialogTitle>
          <DialogDescription v-if="entregarItem">
            {{ entregarItem.descripcion }} — {{ entregarItem.immobile_label }}
          </DialogDescription>
        </DialogHeader>

        <form class="space-y-4" @submit.prevent="submitEntrega">
          <div>
            <Label for="e_recogido">Recogido por *</Label>
            <Input
              id="e_recogido"
              v-model="entregaForm.recogido_por"
              required
              placeholder="Nombre de quien retira el paquete"
              class="mt-1"
            />
            <p v-if="entregaForm.errors.recogido_por" class="mt-1 text-xs text-destructive">
              {{ entregaForm.errors.recogido_por }}
            </p>
          </div>
          <div>
            <Label for="e_obs">Observaciones (opcional)</Label>
            <Textarea id="e_obs" v-model="entregaForm.observaciones" rows="2" class="mt-1" />
          </div>
          <DialogFooter>
            <Button type="button" variant="outline" @click="entregarItem = null">Cancelar</Button>
            <Button type="submit" :disabled="entregaForm.processing">Confirmar entrega</Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  </AppLayout>
</template>
