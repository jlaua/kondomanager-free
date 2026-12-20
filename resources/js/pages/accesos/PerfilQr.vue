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
import { Switch } from '@/components/ui/switch';
import {
  Bike,
  Building2,
  Car,
  Check,
  Copy,
  Pencil,
  Plus,
  ShieldCheck,
  Trash2,
} from 'lucide-vue-next';
import type { Flash } from '@/types/flash';

interface ImmobilePortal {
  id: number;
  condominio_id: number;
  condominio_nome: string;
  label: string;
}

interface VehiculoItem {
  id: number;
  condominio_id: number;
  condominio_nome: string;
  immobile_id: number;
  immobile_label: string;
  placa: string;
  marca: string | null;
  modelo: string | null;
  color: string | null;
  tipo: 'auto' | 'camioneta' | 'moto' | 'bicicleta';
  activo: boolean;
}

const props = defineProps<{
  codigo_residente: string;
  residente: {
    id: number;
    name: string;
    email: string;
  };
  immobili: ImmobilePortal[];
  vehiculos: VehiculoItem[];
  tipos_vehiculo: string[];
}>();

const page = usePage<{ flash: { message?: Flash } }>();
const flashMessage = computed(() => page.props.flash?.message);

const copied = ref(false);
async function copiarCodigoPersonal() {
  try {
    await navigator.clipboard.writeText(props.codigo_residente);
    copied.value = true;
    setTimeout(() => {
      copied.value = false;
    }, 2000);
  } catch {
    copied.value = false;
  }
}

const modalOpen = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
  immobile_id: props.immobili[0]?.id ? String(props.immobili[0].id) : '',
  placa: '',
  marca: '',
  modelo: '',
  color: '',
  tipo: 'auto',
  activo: true,
});

function abrirCrear() {
  editingId.value = null;
  form.reset();
  form.clearErrors();
  form.immobile_id = props.immobili[0]?.id ? String(props.immobili[0].id) : '';
  form.tipo = 'auto';
  form.activo = true;
  modalOpen.value = true;
}

function abrirEditar(v: VehiculoItem) {
  editingId.value = v.id;
  form.clearErrors();
  form.immobile_id = String(v.immobile_id);
  form.placa = v.placa;
  form.marca = v.marca ?? '';
  form.modelo = v.modelo ?? '';
  form.color = v.color ?? '';
  form.tipo = v.tipo;
  form.activo = v.activo;
  modalOpen.value = true;
}

function guardarVehiculo() {
  if (editingId.value === null) {
    form.post('/portal/vehiculos', {
      preserveScroll: true,
      onSuccess: () => {
        modalOpen.value = false;
      },
    });
  } else {
    form.put(`/portal/vehiculos/${editingId.value}`, {
      preserveScroll: true,
      onSuccess: () => {
        modalOpen.value = false;
      },
    });
  }
}

function eliminarVehiculo(v: VehiculoItem) {
  if (!window.confirm(`¿Deseas eliminar el vehículo de placa ${v.placa}?`)) {
    return;
  }
  router.delete(`/portal/vehiculos/${v.id}`, { preserveScroll: true });
}

function tipoLabel(tipo: string): string {
  switch (tipo) {
    case 'auto':
      return 'Auto';
    case 'camioneta':
      return 'Camioneta';
    case 'moto':
      return 'Moto';
    case 'bicicleta':
      return 'Bicicleta';
    default:
      return tipo;
  }
}
</script>

<template>
  <Head title="Mi QR de Residente y Vehículos" />

  <AppLayout>
    <div class="mx-auto max-w-5xl space-y-6 p-4 md:p-6">
      <div>
        <h1 class="text-2xl font-bold tracking-tight">Mi QR de Acceso y Vehículos</h1>
        <p class="text-sm text-muted-foreground">
          Credencial digital personal para identificación en portería y padrón de tus vehículos autorizados.
        </p>
      </div>

      <Alert v-if="flashMessage" :flash="flashMessage" />

      <div class="grid gap-6 lg:grid-cols-12">
        <!-- Tarjeta QR Personal -->
        <Card class="lg:col-span-5">
          <CardHeader class="text-center">
            <div class="mx-auto mb-2 flex h-10 w-10 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
              <ShieldCheck class="h-5 w-5" />
            </div>
            <CardTitle>Pase Digital de Residente</CardTitle>
            <CardDescription>{{ residente.name }}</CardDescription>
          </CardHeader>
          <CardContent class="flex flex-col items-center space-y-4">
            <QrCodeSvg :value="codigo_residente" :size="210" label="Código QR personal de residente" />

            <div class="flex items-center gap-2">
              <span class="rounded-md bg-muted px-4 py-1.5 font-mono text-base font-bold tracking-wider">
                {{ codigo_residente }}
              </span>
              <Button size="icon" variant="outline" @click="copiarCodigoPersonal" title="Copiar código">
                <Check v-if="copied" class="h-4 w-4 text-emerald-600" />
                <Copy v-else class="h-4 w-4" />
              </Button>
            </div>

            <div class="w-full space-y-2 border-t pt-4 text-xs">
              <p class="font-medium text-muted-foreground">Unidades vinculadas</p>
              <p v-if="immobili.length === 0" class="text-muted-foreground">Sin unidades asignadas.</p>
              <div
                v-for="u in immobili"
                :key="u.id"
                class="flex items-center gap-2 rounded-md bg-muted/60 px-3 py-2"
              >
                <Building2 class="h-4 w-4 text-muted-foreground" />
                <span>{{ u.condominio_nome }} · <strong>{{ u.label }}</strong></span>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Gestión de Vehículos -->
        <Card class="lg:col-span-7">
          <CardHeader class="flex flex-row items-center justify-between space-y-0">
            <div>
              <CardTitle>Mis Vehículos Registrados</CardTitle>
              <CardDescription>Mantén actualizadas tus placas para el control vehicular en garita.</CardDescription>
            </div>
            <Button size="sm" :disabled="immobili.length === 0" @click="abrirCrear">
              <Plus class="mr-1.5 h-4 w-4" />
              Agregar vehículo
            </Button>
          </CardHeader>

          <CardContent class="space-y-3">
            <div
              v-if="vehiculos.length === 0"
              class="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground"
            >
              No tienes vehículos registrados todavía.
            </div>

            <div
              v-for="v in vehiculos"
              :key="v.id"
              class="flex flex-col justify-between gap-3 rounded-lg border p-4 sm:flex-row sm:items-center"
            >
              <div class="flex items-start gap-3">
                <div class="mt-0.5 rounded-md bg-slate-100 p-2 text-slate-700">
                  <Bike v-if="v.tipo === 'bicicleta' || v.tipo === 'moto'" class="h-5 w-5" />
                  <Car v-else class="h-5 w-5" />
                </div>
                <div class="space-y-1">
                  <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-base font-bold">{{ v.placa }}</span>
                    <Badge variant="secondary">{{ tipoLabel(v.tipo) }}</Badge>
                    <Badge
                      variant="outline"
                      :class="v.activo ? 'border-emerald-200 bg-emerald-100 text-emerald-800' : 'border-slate-200 bg-slate-100 text-slate-600'"
                    >
                      {{ v.activo ? 'Activo' : 'Inactivo' }}
                    </Badge>
                  </div>
                  <p class="text-xs text-muted-foreground">
                    {{ [v.marca, v.modelo, v.color].filter(Boolean).join(' · ') || 'Sin detalles adicionales' }}
                  </p>
                  <p class="text-xs text-muted-foreground">
                    {{ v.condominio_nome }} · {{ v.immobile_label }}
                  </p>
                </div>
              </div>

              <div class="flex items-center gap-2">
                <Button size="sm" variant="outline" @click="abrirEditar(v)">
                  <Pencil class="mr-1 h-3.5 w-3.5" />
                  Editar
                </Button>
                <Button size="sm" variant="destructive" @click="eliminarVehiculo(v)">
                  <Trash2 class="mr-1 h-3.5 w-3.5" />
                  Eliminar
                </Button>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>
    </div>

    <!-- Modal Crear / Editar Vehículo -->
    <Dialog v-model:open="modalOpen">
      <DialogContent class="sm:max-w-md">
        <DialogHeader>
          <DialogTitle>{{ editingId === null ? 'Registrar vehículo' : 'Editar vehículo' }}</DialogTitle>
          <DialogDescription>
            Asocia un vehículo a una de tus unidades para facilitar el acceso vehicular.
          </DialogDescription>
        </DialogHeader>

        <form class="space-y-4" @submit.prevent="guardarVehiculo">
          <div>
            <Label for="v_immobile">Unidad *</Label>
            <select
              id="v_immobile"
              v-model="form.immobile_id"
              required
              class="mt-1 flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm"
            >
              <option v-for="u in immobili" :key="u.id" :value="String(u.id)">
                {{ u.condominio_nome }} — {{ u.label }}
              </option>
            </select>
          </div>

          <div class="grid gap-3 sm:grid-cols-2">
            <div>
              <Label for="v_placa">Placa / Identificador *</Label>
              <Input id="v_placa" v-model="form.placa" required placeholder="ABC-123" class="mt-1 uppercase" />
              <p v-if="form.errors.placa" class="mt-1 text-xs text-destructive">{{ form.errors.placa }}</p>
            </div>
            <div>
              <Label for="v_tipo">Tipo *</Label>
              <select
                id="v_tipo"
                v-model="form.tipo"
                class="mt-1 flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm"
              >
                <option v-for="t in tipos_vehiculo" :key="t" :value="t">{{ tipoLabel(t) }}</option>
              </select>
            </div>
          </div>

          <div class="grid gap-3 sm:grid-cols-3">
            <div>
              <Label for="v_marca">Marca</Label>
              <Input id="v_marca" v-model="form.marca" placeholder="Toyota" class="mt-1" />
            </div>
            <div>
              <Label for="v_modelo">Modelo</Label>
              <Input id="v_modelo" v-model="form.modelo" placeholder="Corolla" class="mt-1" />
            </div>
            <div>
              <Label for="v_color">Color</Label>
              <Input id="v_color" v-model="form.color" placeholder="Gris" class="mt-1" />
            </div>
          </div>

          <div class="flex items-center justify-between rounded-md border p-3">
            <div>
              <Label class="text-sm">Vehículo activo</Label>
              <p class="text-xs text-muted-foreground">Desactívalo temporalmente si ya no lo usas</p>
            </div>
            <Switch v-model:checked="form.activo" />
          </div>

          <DialogFooter>
            <Button type="button" variant="outline" @click="modalOpen = false">Cancelar</Button>
            <Button type="submit" :disabled="form.processing">
              {{ editingId === null ? 'Guardar vehículo' : 'Actualizar' }}
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  </AppLayout>
</template>
