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
import DataTable from '@/components/fornitori/documenti/DataTable.vue';
import { createColumns } from '@/components/fornitori/documenti/columns'
import Alert from "@/components/Alert.vue";
import PageHeaderGuide from '@/components/PageHeaderGuide.vue';
import { usePermission } from "@/composables/permissions";
import { FileText, ShieldCheck, UploadCloud } from 'lucide-vue-next';
import type { Flash } from '@/types/flash';
import type { Fornitore } from '@/types/fornitori';
import type { Documento } from '@/types/documenti';
import type { PaginationMeta } from '@/types/pagination';
import type { BreadcrumbItem } from '@/types';

const props = defineProps<{
  fornitore: Fornitore;
  documenti: Documento[];
  meta: PaginationMeta;
}>()
 
const { generatePath, generateRoute } = usePermission();

const page = usePage<{ flash: { message?: Flash } }>();
const flashMessage = computed(() => page.props.flash.message);

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
  { title: 'Proveedores', href: route(generateRoute('fornitori.index')) },
  { title: props.fornitore.ragione_sociale, href: generatePath('fornitori/:fornitore', { fornitore: props.fornitore.id }) },
  { title: 'Documentos', href: '#' }
]);

const pageGuides = [
  {
    title: 'Archivo documental',
    description: 'Gestiona todos los documentos relacionados con el proveedor, como contratos, presupuestos y certificaciones.',
    icon: FileText,
    colorVariant: 'blue' as const
  },
  {
    title: 'Vigencia y vencimientos',
    description: 'Mantén bajo control las fechas de vencimiento de documentos importantes para el cumplimiento.',
    icon: ShieldCheck,
    colorVariant: 'amber' as const
  },
  {
    title: 'Compartir documentos',
    description: 'Carga y comparte de forma segura los documentos necesarios para la gestión.',
    icon: UploadCloud,
    colorVariant: 'emerald' as const
  }
];

</script>

<template>

  <AppLayout>
    <Head title="Documentos del proveedor" />

    <div class="px-6 py-8 space-y-4">
      <div v-if="flashMessage" class="mb-6">
        <Alert :message="flashMessage.message" :type="flashMessage.type" />
      </div>

      <PageHeaderGuide
        :page-title="`Documentos: ${fornitore.ragione_sociale}`"
        page-subtitle="Gestiona los documentos adjuntos de este proveedor"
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
              :data="props.documenti" 
              :fornitore="props.fornitore" 
              :meta="meta" 
            />
          </div>

        </FornitoreLayout>
      </div>
    </div>
  </AppLayout>
</template>
