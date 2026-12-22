<!--
SPDX-License-Identifier: AGPL-3.0-or-later
Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
-->
<script setup lang="ts">

import { computed } from "vue";
import { Head, usePage } from '@inertiajs/vue3';
import GestionaleLayout from '@/layouts/GestionaleLayout.vue';
import StrutturaLayout from '@/layouts/gestionale/StrutturaLayout.vue';
import DataTable from '@/components/gestionale/casse/DataTable.vue';
import { getColumns } from '@/components/gestionale/casse/columns';
import Alert from "@/components/Alert.vue";
import { usePermission } from "@/composables/permissions";
import PageHeaderGuide from '@/components/PageHeaderGuide.vue';
import { Landmark, Wallet, ShieldCheck } from 'lucide-vue-next';
import type { Flash } from '@/types/flash';
import type { Cassa } from '@/types/gestionale/casse';
import type { Building } from '@/types/buildings';
import type { PaginationMeta } from '@/types/pagination';

const props = defineProps<{
  condominio: Building;
  condomini: Building[];
  casse: Cassa[];
  meta: PaginationMeta;
}>()

const { generatePath } = usePermission();

const columns = computed(() => getColumns(props.condominio));

const page = usePage<{ flash: { message?: Flash } }>();
const flashMessage = computed(() => page.props.flash.message);

// Breadcrumbs testuali per il nuovo componente Header
const headerBreadcrumbs = computed(() => [
  { title: 'Gestión', href: generatePath('gestionale/:condominio', { condominio: props.condominio.id }) },
  { title: 'Estructura', href: '#' },
  { title: 'Cajas y Fondos' }
]);

// Configurazione della guida per Risorse e Fondi
const pageGuides = [
  {
    title: 'Cuentas Corrientes',
    description: 'Escribe con cuidado el IBAN/CCI y los datos del banco: el número de cuenta se puede incluir en las comunicaciones para transferencias y aparece en los comprobantes de pago.',
    icon: Landmark,
    colorVariant: 'blue' as const
  },
  {
    title: 'Fondos y Reservas',
    description: 'Además de la cuenta principal, puedes gestionar cajas de efectivo o fondos reservados (ej. Fondo laboral o Fondo de morosidad).',
    icon: Wallet,
    colorVariant: 'emerald' as const
  },
  {
    title: 'Saldos Iniciales',
    description: 'Asegúrate de ingresar el saldo inicial correcto para cada cuenta para garantizar el cuadre exacto entre el sistema y el banco.',
    icon: ShieldCheck,
    colorVariant: 'amber' as const
  }
];
</script>

<template>
  <Head title="Listado de cajas y fondos" />

  <GestionaleLayout>

    <div class="px-6 py-8 space-y-4">
      
      <PageHeaderGuide
        :storia="{ tipo: 'casse', id: props.condominio.id }"
        page-title="Cajas y fondos"
        page-subtitle="Configura las cuentas bancarias, las cajas y los fondos del condominio. Una correcta configuración es la base para una tesorería ordenada."
        :guides="pageGuides"
        :breadcrumbs="headerBreadcrumbs"
        :video-url="null /* 'https://youtube.com/...' */"
        :condominio="props.condominio"
        :condomini="props.condomini"
      >
      </PageHeaderGuide>

      <div class="w-full">
        <StrutturaLayout>

          <div class="container mx-auto p-0 mt-4 space-y-4">
            
            <div v-if="flashMessage">
                <Alert :message="flashMessage.message" :type="flashMessage.type" />
            </div>

            <div>
              <DataTable 
                :columns="columns" 
                :data="props.casse" 
                :meta="props.meta" 
                :condominio="props.condominio"
              /> 
            </div>

          </div>

        </StrutturaLayout>
      </div>

    </div>

  </GestionaleLayout>
</template>