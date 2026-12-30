<!--
SPDX-License-Identifier: AGPL-3.0-or-later
Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
-->
<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';

interface Props {
    class?: string;
}

defineProps<Props>();
</script>

<template>
    <div class="flex items-center gap-2">
        <div class="flex aspect-square size-9 items-center justify-center rounded-lg border border-border bg-white p-0.5 shadow-xs">
            <AppLogoIcon className="size-8" />
        </div>
        <div class="hidden sm:grid text-left leading-tight">
            <span class="truncate text-sm font-bold text-primary">La Quinta de Kuro</span>
        </div>
    </div>
</template>
