<!--
SPDX-License-Identifier: AGPL-3.0-or-later
Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
-->
<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Eye } from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage();
const user = computed(() => (page.props.auth as { user?: Record<string, unknown> } | undefined)?.user);
const isReadOnlyDemo = computed(() => Boolean(user.value?.is_read_only_demo));
const condominioName = computed(() => (user.value?.restricted_condominio_name as string | null) ?? null);
</script>

<template>
    <div
        v-if="isReadOnlyDemo"
        class="border-b border-amber-300/80 bg-amber-50/95 px-4 py-2 text-xs text-amber-950 dark:border-amber-800/70 dark:bg-amber-950/60 dark:text-amber-100"
        role="status"
    >
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-center gap-2 text-center">
            <span class="inline-flex items-center gap-1.5 font-semibold">
                <Eye class="h-3.5 w-3.5 shrink-0" />
                Modo Demostración (Solo lectura)
            </span>
            <span class="hidden sm:inline">·</span>
            <span>
                <template v-if="condominioName">
                    Vista restringida a <strong>{{ condominioName }}</strong>.
                </template>
                Puedes explorar todos los módulos libremente; las acciones de guardado y eliminación están deshabilitadas.
            </span>
        </div>
    </div>
</template>
