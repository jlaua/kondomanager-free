<!--
SPDX-License-Identifier: AGPL-3.0-or-later
Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
-->
<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ShieldCheck, ArrowLeft, Globe, Lock, Mail, Clock, FileCheck2 } from 'lucide-vue-next';

const props = defineProps<{
    privacy_version: string;
    contact_email: string;
    app_name: string;
    accepted_at?: string | null;
    accepted_version?: string | null;
}>();

const formatDate = (iso?: string | null) => {
    if (!iso) return null;
    try {
        return new Intl.DateTimeFormat('es-PE', {
            dateStyle: 'long',
            timeStyle: 'short',
        }).format(new Date(iso));
    } catch {
        return iso;
    }
};
</script>

<template>
    <Head title="Política de Privacidad — Ley N.º 29733 (Perú)" />

    <div class="min-h-screen bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 py-10 px-4 sm:px-6">
        <div class="max-w-4xl mx-auto space-y-6">
            <div class="flex items-center justify-between gap-4">
                <Link
                    href="/"
                    class="inline-flex items-center gap-2 text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100"
                >
                    <ArrowLeft class="w-4 h-4" />
                    Volver a la plataforma
                </Link>
                <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-800">
                    Versión {{ props.privacy_version }} · Perú
                </span>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm p-6 sm:p-10 space-y-8">
                <header class="border-b border-slate-200 dark:border-slate-800 pb-6 space-y-3">
                    <div class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">
                        <ShieldCheck class="w-4 h-4" />
                        Protección de Datos Personales · Perú
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                        Política de Privacidad y Tratamiento de Datos Personales
                    </h1>
                    <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                        En cumplimiento de la <strong>Ley N.º 29733</strong> (Ley de Protección de Datos Personales del Perú) y su Reglamento aprobado por
                        <strong>Decreto Supremo N.º 016-2024-JUS</strong>, informamos a propietarios, inquilinos, administradores, visitantes y proveedores cómo se recopilan,
                        almacenan y protegen sus datos personales dentro de <strong>{{ props.app_name }}</strong>.
                    </p>
                    <div
                        v-if="props.accepted_at"
                        class="inline-flex items-center gap-2 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 px-3 py-2 text-xs text-emerald-800 dark:text-emerald-300"
                    >
                        <FileCheck2 class="w-4 h-4 shrink-0" />
                        <span>
                            Aceptaste esta política (versión <strong>{{ props.accepted_version }}</strong>) el {{ formatDate(props.accepted_at) }}.
                        </span>
                    </div>
                </header>

                <section class="space-y-2.5">
                    <h2 class="text-lg font-bold">1. Titular del Banco de Datos y Encargado del Tratamiento</h2>
                    <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                        Cada <strong>Junta de Propietarios o empresa administradora</strong> que gestiona un condominio en la plataforma actúa como
                        <strong>Titular del Banco de Datos Personales</strong> y determina las finalidades de los datos de sus residentes, proveedores y visitas.
                        El operador tecnológico de la plataforma actúa como <strong>Encargado del Tratamiento</strong>, procesando la información únicamente para prestar el servicio de gestión condominial bajo medidas de seguridad técnicas y organizativas.
                    </p>
                </section>

                <section class="space-y-2.5">
                    <h2 class="text-lg font-bold">2. Datos personales recopilados y finalidad</h2>
                    <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                        La plataforma trata únicamente los datos estrictamente necesarios para la administración del condominio conforme a la Ley N.º 27157, el D.L. N.º 1568 y el Reglamento Interno:
                    </p>
                    <ul class="list-disc pl-5 text-sm text-slate-600 dark:text-slate-300 space-y-1.5">
                        <li><strong>Identificación y contacto:</strong> nombres y apellidos, DNI o Carnet de Extranjería, correo electrónico formal declarado y teléfono.</li>
                        <li><strong>Relación inmobiliaria y contable:</strong> unidad inmobiliaria, alícuotas de participación, cuotas de mantenimiento, pagos, comprobantes y seguimiento de cobranza.</li>
                        <li><strong>Operación diaria y seguridad:</strong> registro de incidencias, reservas de áreas comunes, lecturas de medidores, registro de visitas, paquetería y placas vehiculares.</li>
                        <li><strong>Proveedores:</strong> razón social, RUC, representantes y comprobantes de pago.</li>
                        <li><strong>Auditoría y seguridad informática:</strong> dirección IP, fecha y hora de acceso, aceptación de privacidad y registro de modificaciones.</li>
                    </ul>
                </section>

                <section class="space-y-2.5">
                    <h2 class="text-lg font-bold flex items-center gap-2">
                        <Globe class="w-4 h-4 text-blue-600 dark:text-blue-400" />
                        3. Flujo transfronterizo de datos
                    </h2>
                    <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                        Para garantizar disponibilidad, continuidad operativa y protección contra ataques, la plataforma utiliza infraestructura en la nube y servicios de red ubicados fuera del territorio peruano (servidores administrados en Hostinger y protección perimetral/CDN de Cloudflare). Dicho alojamiento constituye un <strong>flujo transfronterizo de datos personales</strong> realizado bajo cifrado en tránsito (TLS 1.2/1.3) y estándares de seguridad equivalentes.
                    </p>
                </section>

                <section class="space-y-2.5">
                    <h2 class="text-lg font-bold flex items-center gap-2">
                        <Lock class="w-4 h-4 text-blue-600 dark:text-blue-400" />
                        4. Medidas de seguridad y notificación de incidentes
                    </h2>
                    <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                        Aplicamos control de acceso basado en roles y segregación estricta por condominio, cifrado HTTPS obligatorio, autenticación de dos factores (2FA), registro de auditoría de modificaciones y copias de seguridad controladas. Ante cualquier incidente de seguridad que comprometa datos personales, se activará el protocolo de contención y notificación conforme al plazo de <strong>48 horas</strong> previsto en el D.S. N.º 016-2024-JUS.
                    </p>
                </section>

                <section class="space-y-2.5">
                    <h2 class="text-lg font-bold flex items-center gap-2">
                        <Clock class="w-4 h-4 text-blue-600 dark:text-blue-400" />
                        5. Plazo de conservación
                    </h2>
                    <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                        Los datos personales se conservan mientras se mantenga la relación del titular con el condominio y, posteriormente, durante los plazos exigidos por obligaciones legales, contables o tributarias aplicables en el Perú. Los registros operativos de portería (visitas y encomiendas) podrán depurarse periódicamente según la política de cada Junta de Propietarios.
                    </p>
                </section>

                <section class="space-y-2.5">
                    <h2 class="text-lg font-bold flex items-center gap-2">
                        <Mail class="w-4 h-4 text-blue-600 dark:text-blue-400" />
                        6. Ejercicio de Derechos ARCO
                    </h2>
                    <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                        Como titular de tus datos personales, puedes ejercer en cualquier momento tus derechos de <strong>Acceso, Rectificación, Cancelación y Oposición (ARCO)</strong>, así como revocar tu consentimiento cuando corresponda, enviando una solicitud a la administración de tu condominio o al correo de privacidad:
                    </p>
                    <div class="rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 p-4 text-sm">
                        <p class="font-semibold text-slate-900 dark:text-slate-100">
                            Canal de Derechos ARCO: <a :href="`mailto:${props.contact_email}`" class="text-blue-600 dark:text-blue-400 underline">{{ props.contact_email }}</a>
                        </p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            Indica tu nombre completo, DNI/CE, condominio, unidad y el derecho que deseas ejercer. Las solicitudes se atienden dentro de los plazos legales establecidos por la Ley N.º 29733 y el D.S. N.º 016-2024-JUS. Si consideras que tu solicitud no ha sido atendida adecuadamente, puedes acudir ante la Autoridad Nacional de Protección de Datos Personales (ANPD – MINJUSDH).
                        </p>
                    </div>
                </section>
            </div>
        </div>
    </div>
</template>
