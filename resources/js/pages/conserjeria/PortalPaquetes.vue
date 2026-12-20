<!--
SPDX-License-Identifier: AGPL-3.0-or-later
Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
-->
<script setup lang="ts">
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Alert from '@/components/Alert.vue';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { CheckCircle2, Clock, Package, PackageOpen } from 'lucide-vue-next';
import type { Flash } from '@/types/flash';

interface PaquetePortalItem {
  id: number;
  condominio_nome: string;
  immobile_id: number;
  immobile_label: string;
  descripcion: string;
  remitente: string | null;
  recibido_por: string;
  hora_llegada_label: string;
  estado: 'en_conserjeria' | 'entregado';
  hora_entrega_label: string | null;
  recogido_por: string | null;
  observaciones: string | null;
}

const props = defineProps<{
  paquetes: PaquetePortalItem[];
  immobili: Array<{ id: number; condominio_id: number; condominio_nome: string; label: string }>;
}>();

const page = usePage<{ flash: { message?: Flash } }>();
const flashMessage = computed(() => page.props.flash?.message);

const enConserjeria = computed(() => props.paquetes.filter((p) => p.estado === 'en_conserjeria'));
const entregados = computed(() => props.paquetes.filter((p) => p.estado === 'entregado'));
</script>

<template>
  <Head title="Mis Paquetes en Conserjería" />

  <AppLayout>
    <div class="mx-auto max-w-5xl space-y-6 p-4 md:p-6">
      <div>
        <h1 class="text-2xl font-bold tracking-tight">Mis Paquetes y Correspondencia</h1>
        <p class="text-sm text-muted-foreground">
          Consulta los paquetes pendientes de recojo en conserjería y tu historial de entregas.
        </p>
      </div>

      <Alert v-if="flashMessage" :flash="flashMessage" />

      <!-- Pendientes en lobby -->
      <section class="space-y-3">
        <div class="flex items-center gap-2">
          <PackageOpen class="h-5 w-5 text-amber-600" />
          <h2 class="text-lg font-semibold">Pendientes en conserjería ({{ enConserjeria.length }})</h2>
        </div>

        <div
          v-if="enConserjeria.length === 0"
          class="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground"
        >
          No tienes paquetes pendientes de recojo en este momento.
        </div>

        <div v-else class="grid gap-3 md:grid-cols-2">
          <Card v-for="p in enConserjeria" :key="p.id" class="border-amber-200 bg-amber-50/30">
            <CardHeader class="pb-2">
              <div class="flex items-start justify-between gap-2">
                <CardTitle class="text-base">{{ p.descripcion }}</CardTitle>
                <Badge variant="outline" class="border-amber-300 bg-amber-100 text-amber-800">
                  En conserjería
                </Badge>
              </div>
              <CardDescription>{{ p.condominio_nome }} · {{ p.immobile_label }}</CardDescription>
            </CardHeader>
            <CardContent class="space-y-1 text-xs text-muted-foreground">
              <p v-if="p.remitente">Remitente: <strong class="text-foreground">{{ p.remitente }}</strong></p>
              <p>Recibido por conserje: <strong class="text-foreground">{{ p.recibido_por }}</strong></p>
              <p class="inline-flex items-center gap-1">
                <Clock class="h-3.5 w-3.5" />
                Llegada: {{ p.hora_llegada_label }}
              </p>
              <p v-if="p.observaciones" class="pt-1 italic">{{ p.observaciones }}</p>
            </CardContent>
          </Card>
        </div>
      </section>

      <!-- Historial entregados -->
      <section class="space-y-3">
        <div class="flex items-center gap-2">
          <Package class="h-5 w-5 text-emerald-600" />
          <h2 class="text-lg font-semibold">Historial de paquetes entregados ({{ entregados.length }})</h2>
        </div>

        <div
          v-if="entregados.length === 0"
          class="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground"
        >
          Aún no hay paquetes entregados registrados en tu historial.
        </div>

        <div v-else class="grid gap-3">
          <Card v-for="p in entregados" :key="p.id">
            <CardContent class="flex flex-col justify-between gap-2 p-4 sm:flex-row sm:items-center">
              <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                  <span class="font-medium">{{ p.descripcion }}</span>
                  <Badge variant="outline" class="border-emerald-200 bg-emerald-100 text-emerald-800">
                    Entregado
                  </Badge>
                </div>
                <p class="text-xs text-muted-foreground">
                  {{ p.condominio_nome }} · {{ p.immobile_label }}
                  <span v-if="p.remitente"> · Remitente: {{ p.remitente }}</span>
                </p>
                <p class="text-xs text-muted-foreground">
                  Recibido el {{ p.hora_llegada_label }} por {{ p.recibido_por }}
                </p>
              </div>
              <div class="text-xs text-emerald-700 sm:text-right">
                <p class="inline-flex items-center gap-1 font-medium">
                  <CheckCircle2 class="h-3.5 w-3.5" />
                  {{ p.hora_entrega_label }}
                </p>
                <p v-if="p.recogido_por">Retirado por: {{ p.recogido_por }}</p>
              </div>
            </CardContent>
          </Card>
        </div>
      </section>
    </div>
  </AppLayout>
</template>
