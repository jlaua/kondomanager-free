<!--
SPDX-License-Identifier: AGPL-3.0-or-later
Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
-->
<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { Alert, AlertDescription } from '@/components/ui/alert';
import InputError from '@/components/InputError.vue';
import { computed, ref } from 'vue';
import { ArrowLeft, Languages, Pencil, Plus, Search, Trash2, X } from 'lucide-vue-next';
import type { BreadcrumbItem } from '@/types';

interface TraduccionItem {
    id: number;
    locale: string;
    texto_original: string;
    texto_traducido: string;
    modulo: string | null;
    activo: boolean;
}

interface PaginatedTraducciones {
    data: TraduccionItem[];
    current_page: number;
    last_page: number;
    total: number;
    links: Array<{ url: string | null; label: string; active: boolean }>;
}

const props = defineProps<{
    traducciones: PaginatedTraducciones;
    filtros: {
        locale: string;
        buscar: string;
    };
    idiomas: string[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Configuración', href: '/impostazioni' },
    { title: 'Traducciones de interfaz', href: '/impostazioni/traducciones' },
];

const page = usePage();
const flashMessage = computed(() => (page.props.flash as any)?.message as string | null);

const filtroLocale = ref(props.filtros.locale || 'es');
const filtroBuscar = ref(props.filtros.buscar || '');

const aplicarFiltros = () => {
    router.get(
        '/impostazioni/traducciones',
        { locale: filtroLocale.value, buscar: filtroBuscar.value },
        { preserveState: true, replace: true },
    );
};

const editandoId = ref<number | null>(null);
const mostrarFormulario = ref(false);

const form = useForm({
    locale: props.filtros.locale || 'es',
    texto_original: '',
    texto_traducido: '',
    modulo: 'general',
    activo: true,
});

const abrirNuevo = () => {
    editandoId.value = null;
    form.reset();
    form.locale = filtroLocale.value;
    form.modulo = 'general';
    form.activo = true;
    mostrarFormulario.value = true;
};

const abrirEditar = (item: TraduccionItem) => {
    editandoId.value = item.id;
    form.locale = item.locale;
    form.texto_original = item.texto_original;
    form.texto_traducido = item.texto_traducido;
    form.modulo = item.modulo ?? 'general';
    form.activo = item.activo;
    mostrarFormulario.value = true;
};

const cancelarFormulario = () => {
    mostrarFormulario.value = false;
    editandoId.value = null;
    form.clearErrors();
};

const guardar = () => {
    if (editandoId.value !== null) {
        form.put(`/impostazioni/traducciones/${editandoId.value}`, {
            preserveScroll: true,
            onSuccess: () => cancelarFormulario(),
        });
    } else {
        form.post('/impostazioni/traducciones', {
            preserveScroll: true,
            onSuccess: () => cancelarFormulario(),
        });
    }
};

const eliminar = (item: TraduccionItem) => {
    if (!confirm(`¿Eliminar la traducción de "${item.texto_original}"?`)) return;
    router.delete(`/impostazioni/traducciones/${item.id}`, { preserveScroll: true });
};
</script>

<template>
    <Head title="Traducciones de interfaz" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="flex items-center gap-2 text-2xl font-bold tracking-tight">
                        <Languages class="h-6 w-6 text-primary" />
                        Traducciones de interfaz (Base de datos)
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Personaliza y traduce cualquier texto de las pantallas del sistema según el idioma regional activo sin modificar código.
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <Button variant="outline" as-child>
                        <Link href="/impostazioni">
                            <ArrowLeft class="mr-2 h-4 w-4" />
                            Configuración
                        </Link>
                    </Button>
                    <Button @click="abrirNuevo">
                        <Plus class="mr-2 h-4 w-4" />
                        Nueva traducción
                    </Button>
                </div>
            </div>

            <Alert v-if="flashMessage" class="border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200">
                <AlertDescription>{{ flashMessage }}</AlertDescription>
            </Alert>

            <!-- Formulario crear/editar -->
            <div v-if="mostrarFormulario" class="rounded-xl border bg-card p-5 shadow-sm">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-base font-semibold">
                        {{ editandoId ? 'Editar traducción' : 'Agregar traducción' }}
                    </h2>
                    <Button variant="ghost" size="icon" @click="cancelarFormulario">
                        <X class="h-4 w-4" />
                    </Button>
                </div>

                <form class="grid grid-cols-1 gap-4 md:grid-cols-2" @submit.prevent="guardar">
                    <div class="space-y-1.5">
                        <Label for="locale">Idioma destino</Label>
                        <select
                            id="locale"
                            v-model="form.locale"
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs"
                        >
                            <option v-for="lang in idiomas" :key="lang" :value="lang">{{ lang.toUpperCase() }}</option>
                        </select>
                        <InputError :message="form.errors.locale" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="modulo">Módulo / sección</Label>
                        <Input id="modulo" v-model="form.modulo" placeholder="ej. inmuebles, gestion, asambleas" />
                        <InputError :message="form.errors.modulo" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="texto_original">Texto original (como aparece en pantalla)</Label>
                        <Input id="texto_original" v-model="form.texto_original" placeholder="ej. Dettaglio unità immobiliare" required />
                        <InputError :message="form.errors.texto_original" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="texto_traducido">Texto traducido</Label>
                        <Input id="texto_traducido" v-model="form.texto_traducido" placeholder="ej. Detalle de unidad inmobiliaria" required />
                        <InputError :message="form.errors.texto_traducido" />
                    </div>

                    <div class="flex items-center gap-3 md:col-span-2">
                        <Switch :model-value="form.activo" @update:model-value="(v: boolean) => (form.activo = v)" />
                        <Label>Traducción activa</Label>
                    </div>

                    <div class="flex justify-end gap-2 md:col-span-2">
                        <Button type="button" variant="outline" @click="cancelarFormulario">Cancelar</Button>
                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Guardando...' : 'Guardar traducción' }}
                        </Button>
                    </div>
                </form>
            </div>

            <!-- Filtros -->
            <div class="flex flex-wrap items-end gap-3 rounded-xl border bg-card p-4">
                <div class="w-32 space-y-1">
                    <Label>Idioma</Label>
                    <select
                        v-model="filtroLocale"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm"
                        @change="aplicarFiltros"
                    >
                        <option v-for="lang in idiomas" :key="lang" :value="lang">{{ lang.toUpperCase() }}</option>
                    </select>
                </div>

                <div class="min-w-[240px] flex-1 space-y-1">
                    <Label>Buscar texto original o traducido</Label>
                    <div class="relative">
                        <Search class="pointer-events-none absolute top-2.5 left-2.5 h-4 w-4 text-muted-foreground" />
                        <Input
                            v-model="filtroBuscar"
                            class="pl-8"
                            placeholder="Buscar..."
                            @keyup.enter="aplicarFiltros"
                        />
                    </div>
                </div>

                <Button variant="secondary" @click="aplicarFiltros">Filtrar</Button>
                <div class="ml-auto text-xs text-muted-foreground">
                    Total: <strong>{{ traducciones.total }}</strong> entradas
                </div>
            </div>

            <!-- Tabla -->
            <div class="overflow-x-auto rounded-xl border bg-card">
                <table class="w-full text-left text-sm">
                    <thead class="border-b bg-muted/40 text-xs uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">Módulo</th>
                            <th class="px-4 py-3">Texto original</th>
                            <th class="px-4 py-3">Texto traducido</th>
                            <th class="px-4 py-3">Estado</th>
                            <th class="px-4 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="item in traducciones.data" :key="item.id" class="hover:bg-muted/20">
                            <td class="px-4 py-2.5">
                                <span class="rounded bg-muted px-2 py-0.5 text-xs font-medium">
                                    {{ item.modulo || 'general' }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 font-mono text-xs text-muted-foreground">{{ item.texto_original }}</td>
                            <td class="px-4 py-2.5 font-medium">{{ item.texto_traducido }}</td>
                            <td class="px-4 py-2.5">
                                <span
                                    class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium"
                                    :class="item.activo ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-zinc-100 text-zinc-600'"
                                >
                                    {{ item.activo ? 'Activa' : 'Inactiva' }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <Button variant="ghost" size="icon" title="Editar" @click="abrirEditar(item)">
                                        <Pencil class="h-4 w-4" />
                                    </Button>
                                    <Button variant="ghost" size="icon" title="Eliminar" @click="eliminar(item)">
                                        <Trash2 class="h-4 w-4 text-destructive" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="traducciones.data.length === 0">
                            <td colspan="5" class="px-4 py-8 text-center text-muted-foreground">
                                No se encontraron traducciones con los filtros aplicados.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Paginación -->
            <div v-if="traducciones.last_page > 1" class="flex flex-wrap items-center justify-center gap-1">
                <template v-for="(link, idx) in traducciones.links" :key="idx">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        class="rounded-md border px-3 py-1.5 text-xs"
                        :class="link.active ? 'bg-primary text-primary-foreground' : 'bg-card hover:bg-muted'"
                        v-html="link.label"
                    />
                    <span v-else class="px-2 py-1.5 text-xs text-muted-foreground" v-html="link.label" />
                </template>
            </div>
        </div>
    </AppLayout>
</template>
