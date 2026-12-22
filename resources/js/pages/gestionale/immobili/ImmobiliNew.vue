<!--
SPDX-License-Identifier: AGPL-3.0-or-later
Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
-->
<script setup lang="ts">

import { computed, ref } from 'vue';
import { Link, Head, useForm, usePage } from '@inertiajs/vue3';
import GestionaleLayout from '@/layouts/GestionaleLayout.vue';
import { usePermission } from "@/composables/permissions";
import Alert from '@/components/Alert.vue';
import PageHeaderGuide from '@/components/PageHeaderGuide.vue';
import { Button } from '@/components/ui/button';
import { List, Plus, Users, LoaderCircle, Home, Hash, MapPin, Info } from 'lucide-vue-next';
import { Label } from '@/components/ui/label';
import { Input } from '@/components/ui/input';
import InputError from '@/components/InputError.vue';
import PertinenzaField from '@/components/gestionale/immobili/PertinenzaField.vue';
import { Textarea } from '@/components/ui/textarea';
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/card';
import vSelect from "vue-select";
import type { Building } from '@/types/buildings';
import CercaComune from '@/components/comuni/CercaComune.vue';
import type { BreadcrumbItem } from '@/types';
import type { Flash } from '@/types/flash';
import type { Palazzina } from '@/types/gestionale/palazzine';
import type { Scala } from '@/types/gestionale/scale';
import type { TipologiaImmobile } from '@/types/gestionale/tipologie-immobili';

const props = defineProps<{
  condominio: Building;
  condomini: Building[];
  palazzine: Palazzina[];
  scale: Scala[];
  tipologie: TipologiaImmobile[];
  unitaPrincipali: { id: number; etichetta: string }[];
}>()

const { generatePath, generateRoute } = usePermission();

const page = usePage<{ flash: { message?: Flash } }>();
const flashMessage = computed(() => page.props.flash.message);

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
  { title: 'Gestión', href: generatePath('gestionale/:condominio', { condominio: props.condominio.id }) },
  { title: props.condominio.nome, href: '#' },
  { title: 'Inmuebles', href: generatePath('gestionale/:condominio/immobili', { condominio: props.condominio.id }) },
  { title: 'Nuevo Inmueble', href: '#' },
]);

const pageGuides = computed(() => [
  {
    title: 'Datos Identificativos',
    description: "Define el nombre, el tipo y la ubicación física dentro del complejo.",
    icon: Home,
    colorVariant: 'blue' as const
  },
  {
    title: 'Características Físicas',
    description: "Ingresa piso, interior y medidas (ambientes/superficie) para los prorrateos de alícuotas.",
    icon: Info,
    colorVariant: 'emerald' as const
  },
  {
    title: 'Datos Catastrales / Registrales',
    description: "Información registral necesaria para el padrón del condominio y reportes tributarios.",
    icon: Hash,
    colorVariant: 'amber' as const
  }
]);

const form = useForm({
  nome: '',
  descrizione: '',
  note: '',
  comune_catasto: '',
  codice_catasto: '',
  sezione_catasto: '',
  foglio_catasto: '',
  particella_catasto: '',
  subalterno_catasto: '',
  interno: '',
  piano: '',
  superficie: '',
  numero_vani: '',
  palazzina_id: '',
  scala_id: '',
  tipologia_id: '',
  pertinenza_di_immobile_id: null as number | null,
  pertinenza_di_esterna: null as string | null,
});

/**
 * La categoria della tipologia scelta, che decide **solo l'evidenza** del campo «Pertinenza di» —
 * mai la sua disponibilità. Vedi la nota estesa in `PertinenzaField.vue`.
 */
const categoriaTipologiaScelta = computed(
  // `form.tipologia_id` parte come stringa vuota e diventa un numero alla selezione: il
  // confronto va normalizzato, o non trova mai niente.
  () => props.tipologie.find((t) => String(t.id) === String(form.tipologia_id))?.categoria ?? null,
);

/**
 * Il Comune scelto dall'elenco riempie **due** campi, non uno: senza il codice catastale accanto al
 * nome, l'aiuto avrebbe risparmiato la parte facile e lasciato quella che nessuno ricorda.
 */
const comuneScelto = (c: { nome: string; codice_catasto: string }) => {
  form.comune_catasto = c.nome;
  form.codice_catasto = c.codice_catasto;
};

const associaAnagrafiche = ref(false);

const submit = (associa: boolean = false) => {
    associaAnagrafiche.value = associa;

    form.transform((data) => ({ ...data, associa_anagrafica: associa }))
        .post(route(...generateRoute('gestionale.immobili.store', { condominio: props.condominio.id })), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset()
            }
        });
};
</script>

<template>
  <Head title="Crear nuevo inmueble" />

  <GestionaleLayout>
    <div class="px-6 py-8 space-y-6">

      <PageHeaderGuide
        page-title="Nuevo inmueble"
        :page-subtitle="`Registro de unidad inmobiliaria para: ${props.condominio.nome}`"
        :guides="pageGuides"
        :breadcrumbs="breadcrumbs"
        :back-url="generatePath('gestionale/:condominio/immobili', { condominio: props.condominio.id })"
        back-text="Volver al listado"
      >
      </PageHeaderGuide>

      <div v-if="flashMessage">
        <Alert :message="flashMessage.message" :type="flashMessage.type" />
      </div>

      <form id="immobileForm" @submit.prevent="submit(false)" class="space-y-6">

        <Card class="border-dashed shadow-sm bg-slate-50/50 dark:bg-slate-900/20">
          <CardHeader class="pb-3 border-b border-dashed mb-4">
            <CardTitle class="text-base font-semibold">Ubicación y tipo</CardTitle>
            <CardDescription>Define cómo está ubicada la unidad dentro del complejo.</CardDescription>
          </CardHeader>
          <CardContent class="space-y-6">
            <div class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-6">
              <div class="sm:col-span-3">
                <Label for="nome">Nombre del inmueble</Label>
                <Input 
                  id="nome" 
                  v-model="form.nome" 
                  placeholder="ej. Dpto. 101" 
                  class="mt-1 bg-white dark:bg-slate-950" 
                  v-on:focus="form.clearErrors('nome')" 
                />
                <InputError :message="form.errors.nome" />
              </div>

              <div class="sm:col-span-3">
                <Label for="tipologia">Tipo</Label>
                <v-select 
                  class="mt-1 bg-white dark:bg-slate-950 text-sm"
                  :options="tipologie" label="nome" v-model="form.tipologia_id"
                  :reduce="(t: TipologiaImmobile) => t.id" placeholder="Seleccionar..."
                  @update:modelValue="form.clearErrors('tipologia_id')" 
                />
                <InputError :message="form.errors.tipologia_id" />
              </div>

              <PertinenzaField
                :unita-principali="unitaPrincipali"
                :categoria-tipologia="categoriaTipologiaScelta"
                v-model:immobile-id="form.pertinenza_di_immobile_id"
                v-model:esterna="form.pertinenza_di_esterna"
                :errore-immobile="form.errors.pertinenza_di_immobile_id"
                :errore-esterna="form.errors.pertinenza_di_esterna"
              />

              <div class="sm:col-span-6">
                <Label for="descrizione">Descripción</Label>
                <Input 
                id="descrizione" 
                v-model="form.descrizione" 
                placeholder="ej. Departamento de 3 ambientes con vista al parque" 
                class="mt-1 bg-white dark:bg-slate-950" 
                v-on:focus="form.clearErrors('descrizione')"
                />
                <InputError :message="form.errors.descrizione" />
              </div>

              <div class="sm:col-span-3">
                <Label for="palazzina">Torre / Bloque</Label>
                <v-select 
                  class="mt-1 bg-white dark:bg-slate-950 text-sm" 
                  :options="palazzine" label="name" 
                  v-model="form.palazzina_id" 
                  :reduce="(p: Palazzina) => p.id" 
                  placeholder="Asociar torre / bloque..." 
                />
                <InputError :message="form.errors.palazzina_id" />
              </div>

              <div class="sm:col-span-3">
                <Label for="scala">Escalera / Ala</Label>
                <v-select 
                  class="mt-1 bg-white dark:bg-slate-950 text-sm" 
                  :options="scale" 
                  label="name" 
                  v-model="form.scala_id" 
                  :reduce="(s: Scala) => s.id" placeholder="Asociar escalera / ala..." 
                />
                <InputError :message="form.errors.scala_id" />
              </div>
            </div>
          </CardContent>
        </Card>

        <Card class="border-dashed shadow-sm bg-slate-50/50 dark:bg-slate-900/20">
          <CardHeader class="pb-3 border-b border-dashed mb-4">
            <CardTitle class="text-base font-semibold">Detalles estructurales</CardTitle>
            <CardDescription>Características físicas y notas internas.</CardDescription>
          </CardHeader>
          <CardContent class="space-y-6">
            <div class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-8">
              <div class="sm:col-span-2">
                <Label for="interno">Interior / Dpto.</Label>
                <Input 
                  id="interno" 
                  v-model="form.interno" 
                  placeholder="ej. 101" 
                  class="mt-1 bg-white dark:bg-slate-950" 
                  v-on:focus="form.clearErrors('interno')"
                />
                <InputError :message="form.errors.interno" />
              </div>
              <div class="sm:col-span-2">
                <Label for="piano">Piso</Label>
                <Input 
                  id="piano"
                  v-model="form.piano" 
                  placeholder="ej. PB, 1, 2..." 
                  class="mt-1 bg-white dark:bg-slate-950" 
                />
                <InputError :message="form.errors.piano" />
              </div>
              <div class="sm:col-span-2">
                <Label for="superficie">Superficie (m²)</Label>
                <Input 
                  id="superficie" 
                  v-model="form.superficie" 
                  placeholder="ej. 90" 
                  class="mt-1 bg-white dark:bg-slate-950" 
                />
                <InputError :message="form.errors.superficie" />
              </div>
              <div class="sm:col-span-2">
                <Label for="numero_vani">Número de ambientes</Label>
                <Input 
                  id="numero_vani" 
                  v-model="form.numero_vani"
                  placeholder="ej. 5" 
                  class="mt-1 bg-white dark:bg-slate-950" 
                />
                <InputError :message="form.errors.numero_vani" />
              </div>

              <div class="sm:col-span-8">
                <Label for="note">Notas reservadas</Label>
                <Textarea 
                  id="note" 
                  v-model="form.note" 
                  placeholder="Notas visibles solo para los administradores..." 
                  class="mt-1 bg-white dark:bg-slate-950"
                />
                <InputError :message="form.errors.note" />
              </div>
            </div>
          </CardContent>
        </Card>

        <Card class="border-dashed shadow-sm bg-slate-50/50 dark:bg-slate-900/20">
          <CardHeader class="pb-3 border-b border-dashed mb-4">
              <CardTitle class="text-base font-semibold">Datos catastrales / registrales</CardTitle>
              <CardDescription>Datos registrales y tributarios de la unidad.</CardDescription>
          </CardHeader>
          <CardContent class="space-y-6">
            <div class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-4">
              <div class="sm:col-span-3 font-sans">
                <Label for="comune_catasto">Distrito / Ubicación</Label>
                <div class="mt-1 flex items-center gap-2">
                  <Input 
                    id="comune_catasto" 
                    v-model="form.comune_catasto" 
                    class="bg-white dark:bg-slate-950" 
                    placeholder="ej. Miraflores, San Isidro..."
                  />
                  <CercaComune @scelto="comuneScelto" />
                </div>
                <InputError :message="form.errors.comune_catasto" />
              </div>
              <div class="sm:col-span-1 font-sans">
                <Label for="codice_catasto">Código</Label>
                <Input 
                  id="codice_catasto" 
                  v-model="form.codice_catasto" 
                  class="mt-1 bg-white dark:bg-slate-950" 
                  placeholder="ej. 150122"
                />
                <InputError :message="form.errors.codice_catasto" />
              </div>
              
              <div class="sm:col-span-1 font-sans">
                <Label for="sezione_catasto">Sección</Label>
                <Input 
                  id="sezione_catasto" 
                  v-model="form.sezione_catasto" 
                  class="mt-1 bg-white dark:bg-slate-950" 
                  placeholder="ej. A, B..."
                />
                <InputError :message="form.errors.sezione_catasto" />
              </div>
              <div class="sm:col-span-1 font-sans">
                <Label for="foglio_catasto">Partida</Label>
                <Input 
                  id="foglio_catasto" 
                  v-model="form.foglio_catasto" 
                  class="mt-1 bg-white dark:bg-slate-950" 
                  placeholder="ej. 12345678"
                />
                <InputError :message="form.errors.foglio_catasto" />
              </div>
              <div class="sm:col-span-1 font-sans">
                <Label for="particella_catasto">Lote</Label>
                <Input 
                  id="particella_catasto" 
                  v-model="form.particella_catasto" 
                  class="mt-1 bg-white dark:bg-slate-950" 
                  placeholder="ej. 12"
                />
                <InputError :message="form.errors.particella_catasto" />
              </div>
              <div class="sm:col-span-1 font-sans">
                <Label for="subalterno_catasto">Sublote</Label>
                <Input 
                  id="subalterno_catasto" 
                  v-model="form.subalterno_catasto" 
                  class="mt-1 bg-white dark:bg-slate-950" 
                  placeholder="ej. 01"
                />
                <InputError :message="form.errors.subalterno_catasto" />
              </div>
            </div>
          </CardContent>
        </Card>

        <div class="flex items-center justify-end gap-3">
            <Link
              :href="generatePath('gestionale/:condominio/immobili', { condominio: props.condominio.id })"
              class="inline-flex h-9 items-center justify-center gap-2 rounded-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 px-6 text-[10px] font-bold uppercase tracking-widest text-slate-700 dark:text-slate-300 shadow-sm hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors"
            >
              Cancelar
            </Link>

            <Button
              type="button"
              variant="outline"
              :disabled="form.processing"
              @click="submit(true)"
              class="h-9 px-8 text-[10px] font-bold uppercase tracking-widest shadow-md gap-2"
            >
              <LoaderCircle v-if="form.processing && associaAnagrafiche" class="h-4 w-4 animate-spin" />
              <Users v-else class="h-3.5 w-3.5" />
              Guardar y asociar titulares
            </Button>

            <Button
              type="submit"
              :disabled="form.processing"
              class="h-9 px-8 text-[10px] font-bold uppercase tracking-widest shadow-md gap-2"
            >
              <LoaderCircle v-if="form.processing && !associaAnagrafiche" class="h-4 w-4 animate-spin" />
              <Plus v-else class="h-3.5 w-3.5" />
              Guardar Inmueble
            </Button>
        </div>

      </form>
    </div>
  </GestionaleLayout>
</template>

<style src="vue-select/dist/vue-select.css"></style>