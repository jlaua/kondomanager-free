<!--
SPDX-License-Identifier: AGPL-3.0-or-later
Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
-->
<script setup lang="ts">
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { Check, Coins, FileSpreadsheet, Globe, Loader2, SlidersHorizontal } from 'lucide-vue-next';
import AppLayout from '@/layouts/AppLayout.vue';
import PageHeaderGuide from '@/components/PageHeaderGuide.vue';
import Alert from '@/components/Alert.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import type { Flash } from '@/types/flash';

interface RegionalTaxConfig {
    pais_codigo: string;
    pais_nombre: string;
    moneda_codigo: string;
    moneda_simbolo: string;
    formato_locale: string;
    etiqueta_id_fiscal: string;
    longitud_id_fiscal: number;
    etiqueta_doc_identidad: string;
    nombre_impuesto: string;
    tasa_impuesto_defecto: number;
    mostrar_f24: boolean;
    mostrar_pec: boolean;
    mostrar_ateco: boolean;
}

const props = defineProps<{
    impostazioni: RegionalTaxConfig;
    perfiles: Record<string, RegionalTaxConfig>;
}>();

const page = usePage<{ flash?: { message?: Flash } }>();
const flashMessage = computed(() => page.props.flash?.message);

const form = useForm<RegionalTaxConfig>({
    pais_codigo: props.impostazioni.pais_codigo,
    pais_nombre: props.impostazioni.pais_nombre,
    moneda_codigo: props.impostazioni.moneda_codigo,
    moneda_simbolo: props.impostazioni.moneda_simbolo,
    formato_locale: props.impostazioni.formato_locale,
    etiqueta_id_fiscal: props.impostazioni.etiqueta_id_fiscal,
    longitud_id_fiscal: Number(props.impostazioni.longitud_id_fiscal),
    etiqueta_doc_identidad: props.impostazioni.etiqueta_doc_identidad,
    nombre_impuesto: props.impostazioni.nombre_impuesto,
    tasa_impuesto_defecto: Number(props.impostazioni.tasa_impuesto_defecto),
    mostrar_f24: Boolean(props.impostazioni.mostrar_f24),
    mostrar_pec: Boolean(props.impostazioni.mostrar_pec),
    mostrar_ateco: Boolean(props.impostazioni.mostrar_ateco),
});

const listaPerfiles = computed(() => Object.entries(props.perfiles).map(([codigo, perfil]) => ({ codigo, ...perfil })));

function aplicarPerfil(perfil: RegionalTaxConfig): void {
    form.pais_codigo = perfil.pais_codigo;
    form.pais_nombre = perfil.pais_nombre;
    form.moneda_codigo = perfil.moneda_codigo;
    form.moneda_simbolo = perfil.moneda_simbolo;
    form.formato_locale = perfil.formato_locale;
    form.etiqueta_id_fiscal = perfil.etiqueta_id_fiscal;
    form.longitud_id_fiscal = Number(perfil.longitud_id_fiscal);
    form.etiqueta_doc_identidad = perfil.etiqueta_doc_identidad;
    form.nombre_impuesto = perfil.nombre_impuesto;
    form.tasa_impuesto_defecto = Number(perfil.tasa_impuesto_defecto);
    form.mostrar_f24 = Boolean(perfil.mostrar_f24);
    form.mostrar_pec = Boolean(perfil.mostrar_pec);
    form.mostrar_ateco = Boolean(perfil.mostrar_ateco);
}

const vistaPreviaMoneda = computed(() => {
    const montoEjemplo = 1250.5;
    try {
        const numero = new Intl.NumberFormat(form.formato_locale || 'es-PE', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }).format(montoEjemplo);
        return `${form.moneda_simbolo || ''} ${numero}`.trim();
    } catch {
        return `${form.moneda_simbolo || ''} 1,250.50`.trim();
    }
});

function guardar(): void {
    form.put(route('impostazioni.regionale.update'), {
        preserveScroll: true,
    });
}

const breadcrumbs = [
    { title: 'Configuración', href: '/impostazioni' },
    { title: 'Configuración regional y tributaria', href: '/impostazioni/regionale' },
];

const pageGuides = [
    {
        title: 'Perfiles de país en un clic',
        description: 'Selecciona Perú, Italia, España, Colombia, México, Chile o Genérico para rellenar automáticamente moneda, impuestos y documentos.',
        icon: Globe,
        colorVariant: 'blue' as const,
    },
    {
        title: 'Moneda e impuestos locales',
        description: 'Define el símbolo monetario, formato numérico, etiqueta de identificación fiscal (RUC, NIT, RFC, NIF) y la tasa de impuesto por defecto.',
        icon: Coins,
        colorVariant: 'emerald' as const,
    },
    {
        title: 'Módulos fiscales opcionales',
        description: 'Activa o desactiva los módulos exclusivos de la normativa italiana (F24, correo certificado PEC y códigos ATECO).',
        icon: SlidersHorizontal,
        colorVariant: 'amber' as const,
    },
];

const filaSwitch = 'flex flex-col justify-between gap-4 rounded-lg border p-4 sm:flex-row sm:items-center dark:border-slate-800';
</script>

<template>
    <Head title="Configuración regional y tributaria" />
    <AppLayout :breadcrumbs="[]">
        <div class="space-y-6 px-4 py-6">
            <PageHeaderGuide
                page-title="Configuración regional y tributaria"
                page-subtitle="Adapta el país, la moneda, los documentos de identificación, el impuesto principal y los módulos fiscales opcionales para toda la administración."
                :icon="Globe"
                :guides="pageGuides"
                :breadcrumbs="breadcrumbs"
                back-url="/impostazioni"
                back-text="Configuración"
                :video-url="null"
            />

            <div v-if="flashMessage">
                <Alert :message="flashMessage.message" :type="flashMessage.type" />
            </div>

            <form class="space-y-6" @submit.prevent="guardar">
                <!-- Perfiles predefinidos -->
                <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 text-sm shadow-sm lg:p-8 dark:border-slate-800/80 dark:bg-slate-950" data-testid="sezione-perfiles">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Perfil rápido de país</h2>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Haz clic en un perfil para precargar los valores habituales de ese país. Luego puedes ajustar cualquier campo antes de guardar.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <button
                            v-for="perfil in listaPerfiles"
                            :key="perfil.codigo"
                            type="button"
                            :data-testid="`perfil-${perfil.codigo}`"
                            class="flex flex-col items-start rounded-lg border p-3.5 text-left transition-colors hover:border-primary/60 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900"
                            :class="form.pais_codigo.toUpperCase() === perfil.codigo ? 'border-primary bg-primary/5 ring-1 ring-primary/30' : 'border-slate-200'"
                            @click="aplicarPerfil(perfil)"
                        >
                            <div class="flex w-full items-center justify-between gap-2">
                                <span class="font-semibold text-slate-900 dark:text-white">{{ perfil.pais_nombre }}</span>
                                <span
                                    v-if="form.pais_codigo.toUpperCase() === perfil.codigo"
                                    class="inline-flex items-center gap-1 rounded-full bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary"
                                >
                                    <Check class="h-3 w-3" /> Activo
                                </span>
                                <span v-else class="text-xs font-mono text-muted-foreground">{{ perfil.codigo }}</span>
                            </div>
                            <p class="mt-1.5 text-xs text-muted-foreground">
                                {{ perfil.moneda_simbolo }} ({{ perfil.moneda_codigo }}) · {{ perfil.etiqueta_id_fiscal }} · {{ perfil.nombre_impuesto }} {{ perfil.tasa_impuesto_defecto }}%
                            </p>
                        </button>
                    </div>
                </section>

                <!-- País y moneda -->
                <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 text-sm shadow-sm lg:p-8 dark:border-slate-800/80 dark:bg-slate-950" data-testid="sezione-moneda">
                    <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                        <div>
                            <h2 class="flex items-center gap-2 text-base font-semibold text-slate-900 dark:text-white">
                                <Coins class="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
                                País, moneda y formato regional
                            </h2>
                            <p class="mt-1 text-sm text-muted-foreground">
                                Define cómo se muestran los importes monetarios y el idioma/formato numérico en reportes y pantallas.
                            </p>
                        </div>
                        <div class="rounded-md bg-slate-50 px-3 py-2 text-xs text-slate-700 dark:bg-slate-900 dark:text-slate-300">
                            Vista previa: <strong class="font-semibold text-slate-900 dark:text-white">{{ vistaPreviaMoneda }}</strong>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div class="space-y-1.5">
                            <Label for="pais_codigo">Código de país</Label>
                            <Input id="pais_codigo" v-model="form.pais_codigo" maxlength="5" placeholder="PE" />
                            <InputError :message="form.errors.pais_codigo" />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="pais_nombre">Nombre del país</Label>
                            <Input id="pais_nombre" v-model="form.pais_nombre" maxlength="80" placeholder="Perú" />
                            <InputError :message="form.errors.pais_nombre" />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="formato_locale">Formato regional (locale)</Label>
                            <Input id="formato_locale" v-model="form.formato_locale" maxlength="15" placeholder="es-PE" />
                            <InputError :message="form.errors.formato_locale" />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="moneda_codigo">Código ISO de moneda</Label>
                            <Input id="moneda_codigo" v-model="form.moneda_codigo" maxlength="3" placeholder="PEN" />
                            <InputError :message="form.errors.moneda_codigo" />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="moneda_simbolo">Símbolo de moneda</Label>
                            <Input id="moneda_simbolo" v-model="form.moneda_simbolo" maxlength="10" placeholder="S/" />
                            <InputError :message="form.errors.moneda_simbolo" />
                        </div>
                    </div>
                </section>

                <!-- Identificación fiscal e impuestos -->
                <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 text-sm shadow-sm lg:p-8 dark:border-slate-800/80 dark:bg-slate-950" data-testid="sezione-tributaria">
                    <div>
                        <h2 class="flex items-center gap-2 text-base font-semibold text-slate-900 dark:text-white">
                            <FileSpreadsheet class="h-4 w-4 text-blue-600 dark:text-blue-400" />
                            Identificación fiscal e impuestos
                        </h2>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Personaliza las etiquetas de documentos tributarios y personales, así como el impuesto aplicado por defecto.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div class="space-y-1.5">
                            <Label for="etiqueta_id_fiscal">Etiqueta de ID fiscal</Label>
                            <Input id="etiqueta_id_fiscal" v-model="form.etiqueta_id_fiscal" maxlength="40" placeholder="RUC" />
                            <InputError :message="form.errors.etiqueta_id_fiscal" />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="longitud_id_fiscal">Longitud del ID fiscal</Label>
                            <Input id="longitud_id_fiscal" v-model.number="form.longitud_id_fiscal" type="number" min="4" max="32" />
                            <InputError :message="form.errors.longitud_id_fiscal" />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="etiqueta_doc_identidad">Documento de identidad</Label>
                            <Input id="etiqueta_doc_identidad" v-model="form.etiqueta_doc_identidad" maxlength="40" placeholder="DNI / CE" />
                            <InputError :message="form.errors.etiqueta_doc_identidad" />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="nombre_impuesto">Nombre del impuesto</Label>
                            <Input id="nombre_impuesto" v-model="form.nombre_impuesto" maxlength="30" placeholder="IGV" />
                            <InputError :message="form.errors.nombre_impuesto" />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="tasa_impuesto_defecto">Tasa por defecto (%)</Label>
                            <Input id="tasa_impuesto_defecto" v-model.number="form.tasa_impuesto_defecto" type="number" step="0.01" min="0" max="100" />
                            <InputError :message="form.errors.tasa_impuesto_defecto" />
                        </div>
                    </div>
                </section>

                <!-- Módulos fiscales opcionales (Italia) -->
                <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 text-sm shadow-sm lg:p-8 dark:border-slate-800/80 dark:bg-slate-950" data-testid="sezione-moduli-italia">
                    <div>
                        <h2 class="flex items-center gap-2 text-base font-semibold text-slate-900 dark:text-white">
                            <SlidersHorizontal class="h-4 w-4 text-amber-600 dark:text-amber-400" />
                            Módulos específicos de Italia
                        </h2>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Activa estos módulos únicamente si administras condominios bajo la normativa tributaria italiana.
                        </p>
                    </div>

                    <div :class="filaSwitch">
                        <div class="flex-1">
                            <label for="mostrar_f24" class="text-sm font-medium text-slate-900 dark:text-white">
                                Mostrar módulo F24
                            </label>
                            <p class="text-sm text-muted-foreground">
                                Muestra los formularios y vencimientos del modelo tributario F24 (Agenzia delle Entrate).
                            </p>
                        </div>
                        <Switch id="mostrar_f24" v-model="form.mostrar_f24" data-testid="switch-f24" />
                    </div>

                    <div :class="filaSwitch">
                        <div class="flex-1">
                            <label for="mostrar_pec" class="text-sm font-medium text-slate-900 dark:text-white">
                                Mostrar correo certificado PEC
                            </label>
                            <p class="text-sm text-muted-foreground">
                                Habilita los campos y opciones de Posta Elettronica Certificata (PEC) en fichas y envíos.
                            </p>
                        </div>
                        <Switch id="mostrar_pec" v-model="form.mostrar_pec" data-testid="switch-pec" />
                    </div>

                    <div :class="filaSwitch">
                        <div class="flex-1">
                            <label for="mostrar_ateco" class="text-sm font-medium text-slate-900 dark:text-white">
                                Mostrar códigos ATECO
                            </label>
                            <p class="text-sm text-muted-foreground">
                                Muestra la clasificación de actividad económica ATECO en proveedores y datos fiscales.
                            </p>
                        </div>
                        <Switch id="mostrar_ateco" v-model="form.mostrar_ateco" data-testid="switch-ateco" />
                    </div>

                    <div class="flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Los cambios se aplican de inmediato a toda la administración y quedan registrados en el historial.
                        </p>
                        <Button type="submit" size="sm" class="h-9 w-full sm:w-auto" :disabled="form.processing" data-testid="guardar-regional">
                            <Loader2 v-if="form.processing" class="mr-1.5 h-4 w-4 animate-spin" />
                            Guardar configuración
                        </Button>
                    </div>
                </section>
            </form>
        </div>
    </AppLayout>
</template>
