<!--
SPDX-License-Identifier: AGPL-3.0-or-later
Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
-->
<script setup lang="ts">

import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Alert from '@/components/Alert.vue';
import type { Flash } from '@/types/flash';
import { Button } from '@/components/ui/button';
import Heading from '@/components/Heading.vue';
import { Label } from '@/components/ui/label';
import { Input } from '@/components/ui/input';
import InputError from '@/components/InputError.vue';
import { Separator } from '@/components/ui/separator';
import { Textarea } from '@/components/ui/textarea';
import VueDatePicker from '@vuepic/vue-datepicker';
import { LoaderCircle } from 'lucide-vue-next';
import '@vuepic/vue-datepicker/dist/main.css';
import vSelect from "vue-select";
import { usePermission } from '@/composables/permissions';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Nuevo perfil personal',
        href: '/user/anagrafiche/create',
    },
];

const { generateRoute } = usePermission();

// Chi arriva qui dal portale senza un'anagrafica collegata all'account legge perché (decisione 134.4,
// `CheckHasAnagrafica`): la frase arriva dal server come avviso.
const page = usePage<{ flash: { message?: Flash } }>();
const flashMessage = computed(() => page.props.flash?.message);

type DocumentType = {
  label: string;
  id: string;
};

const documents = [
  {
      label: 'Pasaporte',
      id: 'passport',
  },
  {
      label: 'Documento de identidad',
      id: 'id_card',
  }
];

const form = useForm({
    nome: '',
    indirizzo: '',
    email: '',
    email_secondaria: '',
    pec: '',
    codice_fiscale: '',
    tipologia_documento: '',
    numero_documento: '',
    scadenza_documento: '',
    luogo_nascita: '',
    data_nascita: '',
    telefono: '',
    cellulare: '',
    note: '',
    buildings: [],
});

const submit = () => {
    form.post(route(generateRoute('anagrafiche.store')), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset()
        }
    });
};

</script>


<template>

    <Head title="Crear nuevo perfil" />
  
    <AppLayout :breadcrumbs="breadcrumbs">
  
      <div class="px-4 py-6">
        
        <Heading title="Crear perfil personal" description="Completa el siguiente formulario para crear tus datos personales" />

        <div v-if="flashMessage" class="py-2">
            <Alert :message="flashMessage.message" :type="flashMessage.type" />
        </div>
      
            <div class="mt-3 flex flex-col">
                <div class="-my-2 -mx-4 sm:-mx-6 lg:-mx-8">
                    <div class="inline-block min-w-full py-2 align-middle md:px-6 lg:px-8">
                        <div class="border md:rounded-lg" >
                            <form class="space-y-2 p-2" @submit.prevent="submit">

                                <div class="pt-3">
                                    <h3 class="text-lg font-medium leading-6 text-gray-900">Datos personales</h3>
                                    <p class="mt-1 text-sm text-gray-500">A continuación puedes especificar tus datos personales</p>
                                </div>

                                <Separator class="my-4" />

                                <div class="pt-3">
                                    
                                    <!--  Name field -->
                                    <div class="mt-2 grid grid-cols-1 gap-y-6 gap-x-4 sm:grid-cols-6">
                                        <div class="sm:col-span-3">
                                          <Label for="nome">Nombre y apellidos</Label>
                                          <Input 
                                            id="nome" 
                                            class="mt-1 block w-full"
                                             v-model="form.nome" 
                                             v-on:focus="form.clearErrors('nome')"
                                             placeholder="Nombre y apellidos" 
                                          />
                                          
                                          <InputError :message="form.errors.nome" />
                               
                                        </div>
                                    </div> 

                                    <!--  Indirizzo field -->
                                    <div class="mt-6 grid grid-cols-1 gap-y-6 gap-x-4 sm:grid-cols-6">
                                        <div class="sm:col-span-6">
                                          <Label for="indirizzo">Dirección de residencia</Label>
                                          <Input 
                                            id="indirizzo" 
                                            class="mt-1 block w-full"
                                             v-model="form.indirizzo" 
                                             v-on:focus="form.clearErrors('indirizzo')"
                                             placeholder="Dirección de residencia" 
                                          />
                                          
                                          <InputError class="mt-2" :message="form.errors.indirizzo" />
                               
                                        </div>
                                    </div>

                                    <!-- telefoni field -->
                                    <div class="mt-6 grid grid-cols-1 gap-y-6 gap-x-4 sm:grid-cols-6">
                                        <div class="sm:col-span-2">
                                          <Label for="telefono">Teléfono fijo</Label>
                                          <Input 
                                            id="telefono" 
                                            class="mt-1 block w-full"
                                             v-model="form.telefono" 
                                             v-on:focus="form.clearErrors('telefono')"
                                             placeholder="Teléfono fijo" 
                                          />
                                          
                                          <InputError class="mt-2" :message="form.errors.telefono" />
                               
                                        </div>

                                        <div class="sm:col-span-2">
                                          <Label for="cellulare">Teléfono móvil</Label>
                                          <Input 
                                            id="cellulare" 
                                            class="mt-1 block w-full"
                                             v-model="form.cellulare" 
                                             v-on:focus="form.clearErrors('cellulare')"
                                             placeholder="Teléfono móvil" 
                                          />
                                          
                                          <InputError class="mt-2" :message="form.errors.cellulare" />
                               
                                        </div>

                                    </div>

                                    <!--  Contatti fields -->
                                    <div class="mt-6 grid grid-cols-1 gap-y-6 gap-x-4 sm:grid-cols-6">
                                        <div class="sm:col-span-2">
                                          <Label for="email">Correo electrónico principal</Label>
                                          <Input 
                                            id="email" 
                                            class="mt-1 block w-full"
                                             v-model="form.email" 
                                             v-on:focus="form.clearErrors('email')"
                                             placeholder="Correo electrónico principal" 
                                          />
                                          
                                          <InputError class="mt-2" :message="form.errors.email" />
                               
                                        </div>

                                        <div class="sm:col-span-2">
                                          <Label for="email_secondaria">Correo electrónico secundario</Label>
                                          <Input 
                                            id="email_secondaria" 
                                            class="mt-1 block w-full"
                                             v-model="form.email_secondaria" 
                                             v-on:focus="form.clearErrors('email_secondaria')"
                                             placeholder="Correo electrónico secundario" 
                                          />
                                          
                                          <InputError class="mt-2" :message="form.errors.email_secondaria" />
                               
                                        </div>

                                        <div class="sm:col-span-2">
                                          <Label for="pec">Correo electrónico certificado (PEC)</Label>
                                          <Input 
                                            id="pec" 
                                            class="mt-1 block w-full"
                                             v-model="form.pec" 
                                             v-on:focus="form.clearErrors('pec')"
                                             placeholder="Correo electrónico certificado (PEC)" 
                                          />
                                          
                                          <InputError class="mt-2" :message="form.errors.pec" />
                               
                                        </div>
                                    </div>

                                    <!--  documenti fields -->
                                    <div class="mt-6 grid grid-cols-1 gap-y-6 gap-x-4 sm:grid-cols-6">
                                        <div class="sm:col-span-2">
                                          <Label for="tipologia_documento">Tipo de documento</Label>

                                          <v-select 
                                            :options="documents" 
                                            label="label" 
                                            v-model="form.tipologia_documento"
                                            placeholder="Selecciona tipo de documento"
                                            :reduce="(document: DocumentType) => document.id"

                                          />
                               
                                        </div>

                                        <div class="sm:col-span-2">
                                          <Label for="numero_documento">Número de documento</Label>
                                          <Input 
                                            id="numero_documento" 
                                            class="mt-1 block w-full"
                                             v-model="form.numero_documento" 
                                             v-on:focus="form.clearErrors('numero_documento')"
                                             placeholder="Número de documento" 
                                          />
                                          
                                          <InputError class="mt-2" :message="form.errors.numero_documento" />
                               
                                        </div>

                                        <div class="sm:col-span-2">
                                          <Label for="scadenza_documento">Fecha de vencimiento</Label>

                                          <VueDatePicker 
                                            v-model="form.scadenza_documento" 
                                            format="dd/MM/yyyy" 
                                            locale="es"
                                            :enable-time-picker="false"
                                            position="left"
                                            auto-position="bottom"
                                            :action-row="{ showSelect: false, showCancel: false, }"
                                            auto-apply
                                            placeholder="Fecha de vencimiento"
                                            class="block w-full py-1" 
  
                                          />

                                          <InputError class="mt-2" :message="form.errors.scadenza_documento || ''" />
                               
                                        </div>
                                    </div>

                                    <div class="mt-6 grid grid-cols-1 gap-y-6 gap-x-4 sm:grid-cols-6">
                                        <div class="sm:col-span-2">
                                         
                                          <Label for="codice_fiscale">Código fiscal / NIF</Label>

                                          <Input 
                                            id="codice_fiscale" 
                                            class="mt-1 block w-full"
                                             v-model="form.codice_fiscale" 
                                             v-on:focus="form.clearErrors('codice_fiscale')"
                                             placeholder="Código fiscal / NIF" 
                                          />
                                          
                                          <InputError class="mt-2" :message="form.errors.codice_fiscale" />
                               
                                        </div>

                                        <div class="sm:col-span-2">
                                          <Label for="luogo_nascita">Lugar de nacimiento</Label>
                                          <Input 
                                            id="luogo_nascita" 
                                            class="mt-1 block w-full"
                                             v-model="form.luogo_nascita" 
                                             v-on:focus="form.clearErrors('luogo_nascita')"
                                             placeholder="Lugar de nacimiento" 
                                          />
                                          
                                          <InputError class="mt-2" :message="form.errors.luogo_nascita" />
                               
                                        </div>

                                        <div class="sm:col-span-2">
                                          <Label for="scadenza_documento">Fecha de nacimiento</Label>

                                          <VueDatePicker 
                                            v-model="form.data_nascita" 
                                            format="dd/MM/yyyy" 
                                            locale="es"
                                            :enable-time-picker="false"
                                            position="left"
                                            auto-position="bottom"
                                            :action-row="{ showSelect: false, showCancel: false, }"
                                            auto-apply
                                            placeholder="Fecha de nacimiento"
                                            class="block w-full py-1" 
  
                                          />

                                          <InputError class="mt-2" :message="form.errors.data_nascita || ''" />
                               
                                        </div>
                                    </div>

                                     <!--  Note -->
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
                                 
                                </div>

                                <div class="pt-5">
                                    <div class="flex">

                                      <Button :disabled="form.processing">
                                          <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                                          Crear perfil
                                      </Button>

                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div> 
  
      </div>
    </AppLayout> 
  
  </template>

<style src="vue-select/dist/vue-select.css"></style>