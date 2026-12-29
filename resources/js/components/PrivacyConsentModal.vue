<!--
SPDX-License-Identifier: AGPL-3.0-or-later
Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
-->
<script setup lang="ts">
import { computed, ref } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { ShieldCheck, LoaderCircle } from 'lucide-vue-next';

const page = usePage();
const user = computed(() => (page.props.auth as any)?.user ?? null);
const open = computed(() => Boolean(user.value?.needs_privacy_consent));

const checked = ref(false);
const form = useForm({
    accepted: false,
});

const accept = () => {
    if (!checked.value || form.processing) return;
    form.accepted = true;
    form.post(route('privacy.accept'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Dialog :open="open">
        <DialogContent
            :show-close-button="false"
            class="sm:max-w-[540px] p-0 gap-0 overflow-hidden"
            @pointer-down-outside.prevent
            @escape-key-down.prevent
        >
            <div class="border-b px-6 py-4 bg-slate-50/80 dark:bg-slate-900/60">
                <div class="flex items-center gap-2 text-blue-600 dark:text-blue-400 text-xs font-bold uppercase tracking-wider mb-1">
                    <ShieldCheck class="w-4 h-4" />
                    Ley N.º 29733 · Protección de Datos Personales (Perú)
                </div>
                <DialogTitle class="text-base font-bold">Aceptación de la Política de Privacidad</DialogTitle>
                <DialogDescription class="text-xs text-muted-foreground mt-1">
                    Antes de continuar usando la plataforma, confirma que has leído cómo tratamos y protegemos tus datos personales.
                </DialogDescription>
            </div>

            <div class="px-6 py-5 space-y-4 text-sm text-slate-600 dark:text-slate-300">
                <p class="leading-relaxed">
                    Tus datos personales (identificación, contacto, unidad inmobiliaria, cuotas y operaciones del condominio) se tratan conforme a la
                    <strong>Ley N.º 29733</strong> y el <strong>D.S. N.º 016-2024-JUS</strong>, con almacenamiento seguro en servidores cloud (flujo transfronterizo cifrado) y pleno respeto a tus <strong>Derechos ARCO</strong>.
                </p>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Puedes revisar el documento completo en cualquier momento en
                    <a href="/privacidad" target="_blank" rel="noopener noreferrer" class="text-blue-600 dark:text-blue-400 font-semibold underline">
                        Política de Privacidad (abrir en nueva pestaña ↗)
                    </a>.
                </p>

                <label class="flex items-start gap-3 rounded-lg border border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-900/40 p-3.5 cursor-pointer">
                    <Checkbox v-model="checked" class="mt-0.5" />
                    <span class="text-xs leading-relaxed text-slate-700 dark:text-slate-200">
                        Declaro haber leído y acepto la <strong>Política de Privacidad y Tratamiento de Datos Personales</strong> (Ley N.º 29733 y D.S. N.º 016-2024-JUS), incluyendo la información sobre flujo transfronterizo y canales de Derechos ARCO.
                    </span>
                </label>

                <p v-if="form.errors.accepted" class="text-xs text-red-600 font-medium">
                    {{ form.errors.accepted }}
                </p>
            </div>

            <div class="flex items-center justify-end gap-3 border-t bg-muted/30 px-6 py-3.5">
                <Button type="button" :disabled="!checked || form.processing" @click="accept">
                    <LoaderCircle v-if="form.processing" class="w-4 h-4 mr-2 animate-spin" />
                    Aceptar y continuar
                </Button>
            </div>
        </DialogContent>
    </Dialog>
</template>
