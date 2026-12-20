<!--
SPDX-License-Identifier: AGPL-3.0-or-later
Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
-->
<script setup lang="ts">

import { Head, useForm, Link } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import Heading from '@/components/Heading.vue';
import { Label } from '@/components/ui/label';
import { Input } from '@/components/ui/input';
import InputError from '@/components/InputError.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { HoverCard, HoverCardContent, HoverCardTrigger } from '@/components/ui/hover-card';
import { visibilityConstants } from '@/lib/eventi/constants';
import { Textarea } from '@/components/ui/textarea';
import { LoaderCircle, Plus, List, Info } from 'lucide-vue-next';
import vSelect from "vue-select";
import axios from 'axios';
import { usePermission } from "@/composables/permissions";
import type { Anagrafica } from '@/types/anagrafiche';
import type { CategoriaEvento } from '@/types/categorie-eventi';
import type { Evento, VisibilityType } from '@/types/eventi';
import type { Building } from '@/types/buildings';

// Tipo con nome per le opzioni { label, value } dei v-select (ricorrenza, condomini):
// un tipo oggetto inline scritto direttamente dentro l'espressione :reduce="..." nel
// template manda in errore il parser di vue-tsc (TS1005), un tipo con nome no.
interface OpzioneSelect {
  label: string;
  value: string;
}

const { generatePath, generateRoute } = usePermission();

const props = defineProps<{
  evento: Evento;
  condomini: Building[];  
  anagrafiche: Anagrafica[];
  categorie: CategoriaEvento[];
  mode?: string;
  occurrenceDate?: string;
}>();

const mode = ref(props.mode ?? 'only_this');
const occurrenceDate = ref(props.occurrenceDate ?? null);

const anagraficheOptions = ref<Anagrafica[]>(props.anagrafiche);
// Toggle recurrence if editing and recurrence exists
const showRecurrence = ref(!!props.evento?.recurrence);

const form = useForm({
  title: props.evento?.title ?? '',
  description: props.evento?.description ?? '',
  condomini_ids: props.evento?.condomini_ids ?? [],
  category_id: props.evento?.category_id ?? null,
  note: props.evento?.note ?? '',
  visibility: props.evento?.visibility,
  start_time: props.evento?.start_time ?? '',
  end_time: props.evento?.end_time ?? '',
  recurrence_frequency: props.evento?.recurrence?.frequency ?? null,
  recurrence_interval: props.evento?.recurrence?.interval ?? 1,
  recurrence_by_day: props.evento?.recurrence?.by_day ?? [],
  recurrence_until: props.evento?.recurrence?.until ?? '',
  anagrafiche: props.evento?.anagrafiche.map(a => a.id) ?? [],
  mode: mode.value,
  occurrence_date: occurrenceDate.value,
});

const frequencies = [
  { label: 'Diaria', value: 'daily' },
  { label: 'Semanal', value: 'weekly' },
  { label: 'Mensual', value: 'monthly' },
  { label: 'Anual', value: 'yearly' },
];

const weekdays = [
  { label: 'Lunes', value: 'MO' },
  { label: 'Martes', value: 'TU' },
  { label: 'Miércoles', value: 'WE' },
  { label: 'Jueves', value: 'TH' },
  { label: 'Viernes', value: 'FR' },
  { label: 'Sábado', value: 'SA' },
  { label: 'Domingo', value: 'SU' },
]; 

const fetchAnagrafiche = async (condomini_ids: number[]) => {
  try {
    const response = await axios.get(generatePath('fetch-anagrafiche'), {
      params: { condomini_ids },
    });

    form.anagrafiche = []; // clear selected items
    anagraficheOptions.value = response.data.map((item: { id: number, nome: string }) => ({
      id: item.id,
      nome: item.nome,
    }));
  } catch (error) {
    console.error('Error fetching anagrafiche:', error);
  }
};

watch(() => form.condomini_ids, fetchAnagrafiche);

watch(mode, (val) => {
  form.mode = val;
});
watch(occurrenceDate, (val) => {
  form.occurrence_date = val;
});


const toggleDay = (value: string) => {
  if (!Array.isArray(form.recurrence_by_day)) {
    form.recurrence_by_day = [];
  }
  const index = form.recurrence_by_day.indexOf(value);
  if (index > -1) {
    form.recurrence_by_day.splice(index, 1); // uncheck
  } else {
    form.recurrence_by_day.push(value); // check
  }
};

const submit = () => {

   if (!showRecurrence.value) {
    form.recurrence_frequency = null;
    form.recurrence_interval = 1;
    form.recurrence_by_day = [];
    form.recurrence_until = '';
  }
  
  form.put(route(generateRoute('eventi.update'), { id: props.evento.id }), {
    preserveScroll: true
  });
};

</script>


<template>
  <Head title="Editar evento" />

  <AppLayout>
    <div class="px-4 py-6">
      <Heading title="Editar vencimiento en agenda" description="Completa el siguiente formulario para editar el vencimiento en la agenda del condominio" />

      <form class="space-y-2" @submit.prevent="submit">

        <!-- Action buttons -->
        <div class="flex flex-col lg:flex-row lg:justify-end gap-2 w-full">
            <Button :disabled="form.processing" class="h-8 w-full lg:w-auto">
                <Plus class="w-4 h-4" v-if="!form.processing" />
                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                Guardar
            </Button>

            <Link
                as="button"
                :href="route(generateRoute('eventi.index'))"
                class="w-full lg:w-auto inline-flex items-center justify-center gap-2 rounded-md bg-primary px-3 py-1.5 text-sm font-medium text-primary-foreground hover:bg-primary/90"
            >
                <List class="w-4 h-4" />
                <span>Listado</span>
            </Link>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-3">
          
          <!-- Main Form -->
          <div class="lg:col-span-3 space-y-4 bg-white p-4 border rounded">

            <div>
              <Label for="title">Asunto</Label>
              <Input id="title" v-model="form.title" @focus="form.clearErrors('title')" />
              <InputError :message="form.errors.title" />
            </div>

            <div>
              <Label for="description">Descripción</Label>
              <Textarea id="description" v-model="form.description" class="min-h-[120px]" @focus="form.clearErrors('description')" />
              <InputError :message="form.errors.description" />
            </div>

            <div class="mt-6 grid grid-cols-1 gap-y-6 gap-x-4 sm:grid-cols-6">
              <div class="sm:col-span-6">
                <Label for="note">Notas adicionales</Label>
                <Textarea 
                    id="note" 
                    placeholder="Escribe una nota aquí" 
                    v-model="form.note" 
                    v-on:focus="form.clearErrors('note')"
                />
                </div>

              <InputError :message="form.errors.note" />
        
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div>
                <Label>Inicio</Label>
                <Input type="datetime-local" v-model="form.start_time" /> 
                <InputError :message="form.errors.start_time" />
              </div>
              <div>
                <Label>Fin</Label>
                <Input type="datetime-local" v-model="form.end_time" />
                <InputError :message="form.errors.end_time" />
              </div>
            </div>

            <div class="flex items-center space-x-2">
              <Checkbox class="size-4"  id="recurrenceToggle" v-model="showRecurrence" />
              <Label for="recurrenceToggle">Configurar evento recurrente</Label>
              <HoverCard>
                <HoverCardTrigger as-child>
                  <button type="button" class="cursor-pointer">
                      <Info class="w-4 h-4 text-muted-foreground" />
                  </button>
                </HoverCardTrigger>
                <HoverCardContent class="w-80">
                <div class="flex justify-between space-x-4">
                  <div class="space-y-1">
                      <h4 class="text-sm font-semibold">
                          Evento recurrente
                      </h4>
                      <p class="text-sm">
                          Al seleccionar esta opción se habilitarán los campos para configurar la recurrencia del evento.
                      </p>
                  </div>
                </div>
                </HoverCardContent>
              </HoverCard>

            </div> 

            <div v-if="showRecurrence">
              <Label>Recurrencia</Label>
              <div class="grid grid-cols-2 gap-4">
                <v-select 
                  :options="frequencies" 
                  label="label" 
                  v-model="form.recurrence_frequency" 
                  :reduce="(opt: OpzioneSelect) => opt.value"
                  placeholder="Frecuencia" 
                />
                <Input type="number" min="1" v-model="form.recurrence_interval" placeholder="Intervalo" />
              </div>

              <div class="mt-4">
                <Label>Días específicos</Label>
                <div class="grid grid-cols-3 gap-2 mt-2">
                  <div v-for="day in weekdays" :key="day.value" class="flex items-center gap-2">
                    <Checkbox
                      class="size-4"
                      :id="day.value"
                      :checked="form.recurrence_by_day.includes(day.value)"
                      @update:checked="toggleDay(day.value)"
                    />
                    <label :for="day.value">{{ day.label }}</label>
                  </div>
                </div>
              </div>

              <div class="mt-4">
                <Label>Repetir hasta</Label>
                <Input type="datetime-local" v-model="form.recurrence_until" />

                 <InputError :message="form.errors.recurrence_until" />
              </div>

            </div> 

          </div>

          <!-- Side Form -->
          <div class="space-y-4 bg-white p-4 border rounded">

                <div class="grid grid-cols-1 sm:grid-cols-6">
                  <div class="sm:col-span-6">
                    <Label for="stato">Estado de publicación</Label>
                    <v-select 
                      id="stato" 
                      :options="visibilityConstants" 
                      label="label" 
                      v-model="form.visibility"
                      placeholder="Estado de publicación"
                      @update:modelValue="form.clearErrors('visibility')" 
                      :reduce="(visibility: VisibilityType) => visibility.value"
                    />
                    <InputError :message="form.errors.visibility" />
                  </div>
                </div>

            <div>
              <Label>Categorías</Label>

              <v-select
                :options="categorie"
                label="name"
                v-model="form.category_id"
                :reduce="(option: CategoriaEvento) => option.id"
                placeholder="Selecciona categoría"
                class="flex-1"
                @update:modelValue="form.clearErrors('category_id')" 
              />

              <InputError :message="form.errors.category_id" />
            </div> 

            <div>
              <Label>Condominios</Label>

              <v-select 
                multiple 
                :options="condomini" 
                label="label" 
                v-model="form.condomini_ids" 
                :reduce="(opt: OpzioneSelect) => opt.value"
                @update:modelValue="form.clearErrors('condomini_ids')" 
                placeholder="Selecciona condominios" 
              />

              <InputError :message="form.errors.condomini_ids" />
            </div> 

            <div class="pt-3 grid grid-cols-1 sm:grid-cols-6">
              <div class="sm:col-span-6">
                  <Label for="condomini">Contactos</Label>

                  <v-select
                    multiple
                    id="anagrafiche"
                    :options="anagraficheOptions"
                    label="nome"
                    v-model="form.anagrafiche"
                    placeholder="Contactos"
                    @update:modelValue="form.clearErrors('anagrafiche')"
                    :reduce="(anagrafica: Anagrafica) => anagrafica.id"
                    :disabled="form.condomini_ids.length === 0"
                  />

                  <InputError :message="form.errors.anagrafiche" />
              </div>
            </div>

          </div>

        </div>

      </form>
    </div>
  </AppLayout>
</template>

<style src="vue-select/dist/vue-select.css"></style>
