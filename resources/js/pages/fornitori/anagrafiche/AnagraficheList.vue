<!--
SPDX-License-Identifier: AGPL-3.0-or-later
Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
-->
<script setup lang="ts">
import { computed } from "vue";
import { Head, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import FornitoreLayout from '@/layouts/fornitori/FornitoreLayout.vue';
import DataTable from '@/components/fornitori/anagrafiche/DataTable.vue';
import { createColumns } from '@/components/fornitori/anagrafiche/columns'
import Alert from "@/components/Alert.vue";
import PageHeaderGuide from '@/components/PageHeaderGuide.vue';
import { usePermission } from "@/composables/permissions";
import { Users, Phone, Key } from 'lucide-vue-next';
import type { Flash } from '@/types/flash';
import type { Fornitore } from '@/types/fornitori';
import type { BreadcrumbItem } from '@/types';

const props = defineProps<{
  fornitore: Fornitore;
}>()

const { generatePath, generateRoute } = usePermission();

const page = usePage<{ flash: { message?: Flash } }>();
const flashMessage = computed(() => page.props.flash.message);

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Proveedores', href: route(generateRoute('fornitori.index')) },
  { title: props.fornitore.ragione_sociale, href: generatePath('fornitori/:fornitore', { fornitore: props.fornitore.id }) },
  { title: 'Representantes', href: '#' }
];

const pageGuides = [
  {
    title: 'Representantes de la empresa',
    description: 'Gestiona los contactos directos de la empresa. Serán tus interlocutores para solicitudes e intervenciones.',
    icon: Users,
    colorVariant: 'blue' as const
  },
  {
    title: 'Administración',
    description: 'Puedes definir contactos específicos para asuntos contables y administrativos.',
    icon: Phone,
    colorVariant: 'amber' as const
  },
  {
    title: 'Acceso al portal',
    description: 'Verifica qué representantes cuentan con credenciales para acceder al sistema e interactuar de forma autónoma.',
    icon: Key,
    colorVariant: 'emerald' as const
  }
];

</script>

<template>
  <AppLayout>
    <Head title="Lista de representantes del proveedor" />

    <div class="px-6 py-8 space-y-4">
      <div v-if="flashMessage" class="mb-6">
        <Alert :message="flashMessage.message" :type="flashMessage.type" />
      </div>

      <PageHeaderGuide
        :page-title="`Representantes: ${fornitore.ragione_sociale}`"
        page-subtitle="Gestiona los representantes de este proveedor y el rol de cada uno"
        :guides="pageGuides"
        :breadcrumbs="breadcrumbs"
        :video-url="null"
        :back-url="generatePath('fornitori/:fornitore', { fornitore: fornitore.id })"
        back-text="Volver a detalles"
      />

      <div class="w-full">
        <FornitoreLayout>

          <div class="border border-slate-200 dark:border-slate-800 rounded-2xl bg-white dark:bg-slate-950 overflow-hidden shadow-sm p-4">
            <DataTable 
              :columns="createColumns(props.fornitore)"
              :data="props.fornitore.referenti ?? []" 
            />
          </div>

        </FornitoreLayout>
      </div>
    </div>
  </AppLayout>
</template>
