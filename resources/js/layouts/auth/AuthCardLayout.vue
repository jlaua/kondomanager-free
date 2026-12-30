<!--
SPDX-License-Identifier: AGPL-3.0-or-later
Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
-->
<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import NotaDiLicenza from '@/components/NotaDiLicenza.vue';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Link } from '@inertiajs/vue3';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 md:p-10">
        <div class="flex w-full max-w-md flex-col gap-5">
            <Link :href="route('home')" class="block w-full overflow-hidden rounded-xl border border-border bg-white px-6 py-4 shadow-xs transition hover:opacity-95">
                <img
                    src="/images/la-quinta-de-kuro-login.png"
                    alt="La Quinta de Kuro"
                    class="mx-auto h-36 w-full object-contain"
                />
            </Link>

            <div class="flex flex-col gap-6">
                <Card class="rounded-xl">
                    <CardHeader class="px-10 pb-0 pt-8 text-center">
                        <CardTitle class="text-xl">{{ title }}</CardTitle>
                        <CardDescription>
                            {{ description }}
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="px-10 py-8">
                        <slot />
                        <hr class="my-6 border-border" />
                        <NotaDiLicenza />
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>
