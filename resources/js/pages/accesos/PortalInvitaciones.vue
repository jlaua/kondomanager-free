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
  Car,
  Check,
  Clock,
  Copy,
  Plus,
  QrCode,
  Trash2,
  Users,
} from 'lucide-vue-next';
import type { Flash } from '@/types/flash';

interface Acompanante {
  nombre: string;
  documento: string;
}

interface InvitacionPortalItem {
  id: number;
  condominio_nome: string;
  immobile_id: number;
  immobile_label: string;
  codigo_acceso: string;
  nombre_visitante: string;
  tipo_documento: string;
  numero_documento: string;
  empresa: string | null;
  fecha_inicio_label: string;
  fecha_fin_label: string;
  motivo: string;
  requiere_estacionamiento: boolean;
  placa_vehiculo: string | null;
  acompanantes: Acompanante[];
  observacion: string | null;
  estado: 'activa' | 'usada' | 'cancelada' | 'vencida';
  asistio_en: string | null;
  puede_cancelar: boolean;
}

interface ImmobilePortal {
  id: number;
  condominio_id: number;
  condominio_nome: string;
  label: string;
}

const props = defineProps<{
  invitaciones: InvitacionPortalItem[];
  immobili: ImmobilePortal[];
  tipos_documento: string[];
  motivos: string[];
}>();

const page = usePage<{ flash: { message?: Flash } }>();
const flashMessage = computed(() => page.props.flash?.message);

function defaultDateTimeLocal(offsetHours = 0): string {
  const d = new Date(Date.now() + offsetHours * 3600 * 1000);
  const pad = (n: number) => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

const modalOpen = ref(false);
const qrItem = ref<InvitacionPortalItem | null>(null);
const copiedCode = ref<string | null>(null);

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

function abrirModal() {
  form.reset();
  form.clearErrors();
  form.immobile_id = props.immobili[0]?.id ? String(props.immobili[0].id) : '';
  form.fecha_inicio = defaultDateTimeLocal(0);
  form.fecha_fin = defaultDateTimeLocal(4);
  form.tipo_documento = props.tipos_documento[0] ?? 'DNI';
  form.motivo = props.motivos[0] ?? 'Visita';
  form.acompanantes = [];
  modalOpen.value = true;
}

function agregarAcompanante() {
  form.acompanantes.push({ nombre: '', documento: '' });
}

function quitarAcompanante(index: number) {
  form.acompanantes.splice(index, 1);
}

function crearInvitacion() {
  form.post('/portal/invitaciones', {
    preserveScroll: true,
    onSuccess: () => {
      modalOpen.value = false;
    },
  });
}

function cancelar(inv: InvitacionPortalItem) {
  if (!window.confirm(`¿Deseas cancelar la invitación para ${inv.nombre_visitante}?`)) {
    return;
  }
  router.post(`/portal/invitaciones/${inv.id}/cancelar`, {}, { preserveScroll: true });
}

async function copiarCodigo(inv: InvitacionPortalItem) {
  const texto = `Pase de acceso (${inv.condominio_nome} - ${inv.immobile_label})\nVisitante: ${inv.nombre_visitante}\nCódigo: ${inv.codigo_acceso}\nVálido: ${inv.fecha_inicio_label} a ${inv.fecha_fin_label}`;
  try {
    await navigator.clipboard.writeText(texto);
    copiedCode.value = inv.codigo_acceso;
    setTimeout(() => {
      if (copiedCode.value === inv.codigo_acceso) copiedCode.value = null;
    }, 2000);
  } catch {
    copiedCode.value = null;
  }
}

function estadoBadgeClass(estado: InvitacionPortalItem['estado']): string {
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

function estadoLabel(estado: InvitacionPortalItem['estado']): string {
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
  <Head title="Mis Invitaciones de Visita" />

  <AppLayout>
    <div class="mx-auto max-w-5xl space-y-6 p-4 md:p-6">
      <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 class="text-2xl font-bold tracking-tight">Mis Invitaciones de Visita</h1>
          <p class="text-sm text-muted-foreground">
            Genera pases de acceso con código QR para tus invitados, delivery o personal técnico.
          </p>
        </div>
        <Button :disabled="immobili.length === 0" @click="abrirModal">
          <Plus class="mr-2 h-4 w-4" />
          Crear invitación
        </Button>
      </div>

      <Alert v-if="flashMessage" :flash="flashMessage" />

      <div v-if="immobili.length === 0" class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
        Aún no tienes unidades asignadas en tu perfil para emitir invitaciones de visita.
      </div>

      <div v-if="invitaciones.length === 0" class="rounded-lg border border-dashed p-10 text-center text-sm text-muted-foreground">
        Todavía no has creado invitaciones de visita. Haz clic en «Crear invitación» para autorizar a un visitante.
      </div>

      <div v-else class="grid gap-4 md:grid-cols-2">
        <Card v-for="inv in invitaciones" :key="inv.id" class="flex flex-col justify-between">
          <CardHeader class="pb-3">
            <div class="flex items-start justify-between gap-2">
              <div>
                <CardTitle class="text-base">{{ inv.nombre_visitante }}</CardTitle>
                <CardDescription>
                  {{ inv.tipo_documento }} {{ inv.numero_documento }}
                  <span v-if="inv.empresa"> · {{ inv.empresa }}</span>
                </CardDescription>
              </div>
              <Badge variant="outline" :class="estadoBadgeClass(inv.estado)">
                {{ estadoLabel(inv.estado) }}
              </Badge>
            </div>
          </CardHeader>

          <CardContent class="space-y-3 text-xs">
            <div class="flex flex-wrap items-center gap-2">
              <Badge variant="outline" class="font-mono text-xs font-semibold">
                {{ inv.codigo_acceso }}
              </Badge>
              <Badge variant="secondary">{{ inv.motivo }}</Badge>
              <span v-if="inv.placa_vehiculo" class="inline-flex items-center gap-1 rounded bg-slate-100 px-2 py-0.5 text-slate-700">
                <Car class="h-3.5 w-3.5" />
                {{ inv.placa_vehiculo }}
              </span>
            </div>

            <div class="space-y-1 text-muted-foreground">
              <p>{{ inv.condominio_nome }} · {{ inv.immobile_label }}</p>
              <p class="inline-flex items-center gap-1">
                <Clock class="h-3.5 w-3.5" />
                {{ inv.fecha_inicio_label }} → {{ inv.fecha_fin_label }}
              </p>
              <p v-if="inv.asistio_en" class="text-blue-700">Ingresó el {{ inv.asistio_en }}</p>
            </div>

            <div v-if="inv.acompanantes.length > 0" class="space-y-1 rounded bg-muted/60 p-2">
              <p class="inline-flex items-center gap-1 font-medium">
                <Users class="h-3.5 w-3.5" />
                Acompañantes ({{ inv.acompanantes.length }})
              </p>
              <ul class="list-disc pl-4 text-muted-foreground">
                <li v-for="(ac, idx) in inv.acompanantes" :key="idx">
                  {{ ac.nombre }} — {{ ac.documento }}
                </li>
              </ul>
            </div>

            <div class="flex flex-wrap gap-2 pt-2">
              <Button size="sm" variant="outline" @click="qrItem = inv">
                <QrCode class="mr-1.5 h-3.5 w-3.5" />
                Mostrar QR
              </Button>
              <Button size="sm" variant="outline" @click="copiarCodigo(inv)">
                <Check v-if="copiedCode === inv.codigo_acceso" class="mr-1.5 h-3.5 w-3.5 text-emerald-600" />
                <Copy v-else class="mr-1.5 h-3.5 w-3.5" />
                {{ copiedCode === inv.codigo_acceso ? 'Copiado' : 'Compartir código' }}
              </Button>
              <Button
                v-if="inv.puede_cancelar"
                size="sm"
                variant="destructive"
                @click="cancelar(inv)"
              >
                <Ban class="mr-1.5 h-3.5 w-3.5" />
                Cancelar
              </Button>
            </div>
          </CardContent>
        </Card>
      </div>
    </div>

    <!-- Modal Crear Invitación -->
    <Dialog v-model:open="modalOpen">
      <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
        <DialogHeader>
          <DialogTitle>Nueva invitación de visita</DialogTitle>
          <DialogDescription>
            Completa los datos de tu visitante. Podrás compartir el código QR al instante.
          </DialogDescription>
        </DialogHeader>

        <form class="space-y-4" @submit.prevent="crearInvitacion">
          <div class="grid gap-3 sm:grid-cols-2">
            <div>
              <Label for="p_immobile">Tu unidad *</Label>
              <select
                id="p_immobile"
                v-model="form.immobile_id"
                required
                class="mt-1 flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm"
              >
                <option v-for="u in immobili" :key="u.id" :value="String(u.id)">
                  {{ u.condominio_nome }} — {{ u.label }}
                </option>
              </select>
            </div>
            <div>
              <Label for="p_motivo">Motivo *</Label>
              <select
                id="p_motivo"
                v-model="form.motivo"
                class="mt-1 flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm"
              >
                <option v-for="m in motivos" :key="m" :value="m">{{ m }}</option>
              </select>
            </div>
          </div>

          <div class="grid gap-3 sm:grid-cols-3">
            <div class="sm:col-span-2">
              <Label for="p_nombre">Nombre del visitante *</Label>
              <Input id="p_nombre" v-model="form.nombre_visitante" required placeholder="Nombre completo" class="mt-1" />
              <p v-if="form.errors.nombre_visitante" class="mt-1 text-xs text-destructive">{{ form.errors.nombre_visitante }}</p>
            </div>
            <div>
              <Label for="p_empresa">Empresa (opcional)</Label>
              <Input id="p_empresa" v-model="form.empresa" placeholder="Opcional" class="mt-1" />
            </div>
          </div>

          <div class="grid gap-3 sm:grid-cols-2">
            <div>
              <Label for="p_tipo_doc">Tipo de documento *</Label>
              <select
                id="p_tipo_doc"
                v-model="form.tipo_documento"
                class="mt-1 flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm"
              >
                <option v-for="t in tipos_documento" :key="t" :value="t">{{ t }}</option>
              </select>
            </div>
            <div>
              <Label for="p_num_doc">Número de documento *</Label>
              <Input id="p_num_doc" v-model="form.numero_documento" required placeholder="N° documento" class="mt-1" />
            </div>
          </div>

          <div class="grid gap-3 sm:grid-cols-2">
            <div>
              <Label for="p_inicio">Válido desde *</Label>
              <Input id="p_inicio" v-model="form.fecha_inicio" type="datetime-local" required class="mt-1" />
            </div>
            <div>
              <Label for="p_fin">Válido hasta *</Label>
              <Input id="p_fin" v-model="form.fecha_fin" type="datetime-local" required class="mt-1" />
              <p v-if="form.errors.fecha_fin" class="mt-1 text-xs text-destructive">{{ form.errors.fecha_fin }}</p>
            </div>
          </div>

          <div class="grid gap-3 sm:grid-cols-2">
            <div class="flex items-center justify-between rounded-md border p-3">
              <div>
                <Label class="text-sm">Requiere estacionamiento</Label>
                <p class="text-xs text-muted-foreground">Solicitar espacio de visitas</p>
              </div>
              <Switch v-model:checked="form.requiere_estacionamiento" />
            </div>
            <div>
              <Label for="p_placa">Placa vehicular (opcional)</Label>
              <Input id="p_placa" v-model="form.placa_vehiculo" placeholder="ABC-123" class="mt-1 uppercase" />
            </div>
          </div>

          <div class="space-y-2 rounded-md border p-3">
            <div class="flex items-center justify-between">
              <Label class="text-sm font-medium">Acompañantes</Label>
              <Button type="button" size="sm" variant="outline" @click="agregarAcompanante">
                <Plus class="mr-1 h-3.5 w-3.5" />
                Agregar
              </Button>
            </div>
            <p v-if="form.acompanantes.length === 0" class="text-xs text-muted-foreground">
              Agrega acompañantes si el visitante ingresará con más personas.
            </p>
            <div v-for="(ac, idx) in form.acompanantes" :key="idx" class="grid grid-cols-12 items-center gap-2">
              <Input v-model="ac.nombre" placeholder="Nombre" required class="col-span-6" />
              <Input v-model="ac.documento" placeholder="Documento" required class="col-span-5" />
              <Button type="button" size="icon" variant="ghost" class="col-span-1 text-destructive" @click="quitarAcompanante(idx)">
                <Trash2 class="h-4 w-4" />
              </Button>
            </div>
          </div>

          <div>
            <Label for="p_obs">Observaciones</Label>
            <Textarea id="p_obs" v-model="form.observacion" rows="2" placeholder="Indicaciones para conserjería..." class="mt-1" />
          </div>

          <DialogFooter>
            <Button type="button" variant="outline" @click="modalOpen = false">Cancelar</Button>
            <Button type="submit" :disabled="form.processing">Crear pase</Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>

    <!-- Modal QR -->
    <Dialog :open="qrItem !== null" @update:open="(v) => { if (!v) qrItem = null; }">
      <DialogContent class="sm:max-w-sm">
        <DialogHeader>
          <DialogTitle>Pase QR para visitante</DialogTitle>
          <DialogDescription v-if="qrItem">
            Presenta este código en portería al ingresar.
          </DialogDescription>
        </DialogHeader>
        <div v-if="qrItem" class="flex flex-col items-center space-y-3 py-3">
          <QrCodeSvg :value="qrItem.codigo_acceso" :size="200" label="QR de invitación" />
          <div class="rounded-md bg-muted px-4 py-1.5 font-mono text-lg font-bold tracking-wider">
            {{ qrItem.codigo_acceso }}
          </div>
          <div class="text-center text-xs text-muted-foreground">
            <p class="font-medium text-foreground">{{ qrItem.nombre_visitante }}</p>
            <p>{{ qrItem.condominio_nome }} · {{ qrItem.immobile_label }}</p>
            <p>{{ qrItem.fecha_inicio_label }} — {{ qrItem.fecha_fin_label }}</p>
          </div>
          <Button size="sm" variant="outline" @click="copiarCodigo(qrItem)">
            <Copy class="mr-1.5 h-3.5 w-3.5" />
            Copiar datos del pase
          </Button>
        </div>
      </DialogContent>
    </Dialog>
  </AppLayout>
</template>
