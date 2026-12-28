<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Building2, Calendar, CheckCircle2, ExternalLink, MailCheck, Upload, Video } from 'lucide-vue-next';

interface SesionPublica {
    id: number;
    codigo_publico: string;
    condominio_nombre: string;
    titulo: string;
    descripcion: string | null;
    fecha_hora_legible: string | null;
    estado: 'abierta' | 'en_curso' | 'cerrada';
    tiene_videollamada: boolean;
}

interface Confirmacion {
    codigo_confirmacion: string;
    nombre_asistente: string;
    unidad_texto: string;
    email: string;
    modalidad_asistencia?: 'presencial' | 'virtual';
    estado_validacion: string;
    alicuota_porcentaje: number;
    enlace_videollamada: string | null;
    fecha_hora_legible: string | null;
    correo_enviado: boolean;
}

const props = defineProps<{
    sesion: SesionPublica;
    unidades_sugeridas: string[];
    confirmacion?: Confirmacion | null;
}>();

const form = useForm<{
    unidad_texto: string;
    nombre_asistente: string;
    dni: string;
    email: string;
    telefono: string;
    tipo_participacion: 'propietario' | 'copropietario' | 'carta_poder' | 'inquilino' | 'invitado';
    modalidad_asistencia: 'presencial' | 'virtual';
    propietario_representado: string;
    carta_poder: File | null;
    observaciones: string;
}>({
    unidad_texto: '',
    nombre_asistente: '',
    dni: '',
    email: '',
    telefono: '',
    tipo_participacion: 'propietario',
    modalidad_asistencia: 'presencial',
    propietario_representado: '',
    carta_poder: null,
    observaciones: '',
});

const onFileChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    form.carta_poder = input.files?.[0] ?? null;
};

const enviar = () => {
    form.post(`/asamblea/${props.sesion.codigo_publico}/asistencia`, {
        forceFormData: true,
        preserveScroll: true,
    });
};
</script>

<template>
    <Head :title="`Registro de asistencia — ${sesion.titulo}`" />

    <div class="min-h-screen bg-slate-100 py-8 px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl space-y-6">
            <!-- Cabecera -->
            <div class="rounded-2xl bg-slate-900 p-6 text-white shadow-lg">
                <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-slate-200">
                    <Building2 class="h-3.5 w-3.5" />
                    {{ sesion.condominio_nombre }}
                </div>
                <h1 class="mt-3 text-2xl font-bold tracking-tight">{{ sesion.titulo }}</h1>
                <p v-if="sesion.descripcion" class="mt-2 text-sm text-slate-300 leading-relaxed">
                    {{ sesion.descripcion }}
                </p>
                <div class="mt-4 flex flex-wrap items-center gap-4 text-xs text-slate-200">
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-3 py-1.5 font-medium">
                        <Calendar class="h-4 w-4 text-emerald-400" />
                        Fecha y hora: {{ sesion.fecha_hora_legible }}
                    </span>
                    <span v-if="sesion.tiene_videollamada" class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-500/20 px-3 py-1.5 font-medium text-indigo-200">
                        <Video class="h-4 w-4" />
                        Reunión virtual por Microsoft Teams
                    </span>
                </div>
            </div>

            <!-- Pantalla de confirmación con enlace a Teams -->
            <div v-if="confirmacion" class="rounded-2xl border border-emerald-200 bg-white p-6 shadow-sm space-y-5">
                <div class="flex items-start gap-3">
                    <CheckCircle2 class="h-8 w-8 text-emerald-600 shrink-0 mt-0.5" />
                    <div>
                        <h2 class="text-xl font-bold text-slate-900">¡Asistencia registrada con éxito!</h2>
                        <p class="mt-1 text-sm text-slate-600">
                            Gracias, <strong>{{ confirmacion.nombre_asistente }}</strong> (Unidad <strong>{{ confirmacion.unidad_texto }}</strong>). Tu código de registro es
                            <span class="font-mono font-bold text-slate-900">{{ confirmacion.codigo_confirmacion }}</span>.
                        </p>
                    </div>
                </div>

                <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 text-sm text-slate-700 space-y-1.5">
                    <div><strong>Fecha y hora:</strong> {{ confirmacion.fecha_hora_legible }}</div>
                    <div v-if="confirmacion.modalidad_asistencia">
                        <strong>Modalidad:</strong>
                        {{ confirmacion.modalidad_asistencia === 'presencial' ? 'Presencial (SUM – Torre C)' : 'Virtual (Microsoft Teams)' }}
                    </div>
                    <div>
                        <strong>Estado:</strong>
                        {{ confirmacion.estado_validacion === 'confirmado' ? 'Confirmado para quórum' : 'Pendiente de validación de Carta Poder por administración' }}
                    </div>
                    <div v-if="confirmacion.correo_enviado" class="inline-flex items-center gap-1.5 text-emerald-700 font-medium pt-1">
                        <MailCheck class="h-4 w-4" />
                        Te enviamos una copia con el enlace de acceso a {{ confirmacion.email }}
                    </div>
                </div>

                <div v-if="confirmacion.enlace_videollamada" class="pt-1">
                    <a
                        :href="confirmacion.enlace_videollamada"
                        target="_blank"
                        rel="noopener"
                        class="flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3.5 text-base font-semibold text-white shadow-sm hover:bg-indigo-700 transition"
                    >
                        <Video class="h-5 w-5" />
                        Unirse a la reunión en Microsoft Teams
                        <ExternalLink class="h-4 w-4" />
                    </a>
                </div>
            </div>

            <!-- Sesión cerrada -->
            <div v-else-if="sesion.estado === 'cerrada'" class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
                <h2 class="text-lg font-bold text-slate-900">Registro cerrado</h2>
                <p class="mt-2 text-sm text-slate-600">El formulario de asistencia para esta asamblea ha sido cerrado por la administración.</p>
            </div>

            <!-- Formulario público de check-in -->
            <form v-else @submit.prevent="enviar" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Registra tu asistencia</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Al completar el formulario recibirás inmediatamente el botón de acceso a Microsoft Teams y una confirmación en tu correo.</p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Departamento / Unidad *</label>
                        <input
                            v-model="form.unidad_texto"
                            list="unidades-condominio"
                            type="text"
                            required
                            placeholder="Ej. 309C"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                        />
                        <datalist id="unidades-condominio">
                            <option v-for="u in unidades_sugeridas" :key="u" :value="u" />
                        </datalist>
                        <p v-if="form.errors.unidad_texto" class="mt-1 text-xs text-rose-600">{{ form.errors.unidad_texto }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">DNI / Carné de Extranjería *</label>
                        <input
                            v-model="form.dni"
                            type="text"
                            required
                            placeholder="Ej. 42819034"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                        />
                        <p v-if="form.errors.dni" class="mt-1 text-xs text-rose-600">{{ form.errors.dni }}</p>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre completo *</label>
                    <input
                        v-model="form.nombre_asistente"
                        type="text"
                        required
                        placeholder="Nombres y apellidos"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                    />
                    <p v-if="form.errors.nombre_asistente" class="mt-1 text-xs text-rose-600">{{ form.errors.nombre_asistente }}</p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Correo electrónico *</label>
                        <input
                            v-model="form.email"
                            type="email"
                            required
                            placeholder="nombre@correo.com"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                        />
                        <p v-if="form.errors.email" class="mt-1 text-xs text-rose-600">{{ form.errors.email }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Celular / WhatsApp (opcional)</label>
                        <input
                            v-model="form.telefono"
                            type="tel"
                            placeholder="Ej. 999 888 777"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                        />
                        <p v-if="form.errors.telefono" class="mt-1 text-xs text-rose-600">{{ form.errors.telefono }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Condición de participación *</label>
                        <select
                            v-model="form.tipo_participacion"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                        >
                            <option value="propietario">Propietario titular</option>
                            <option value="copropietario">Copropietario</option>
                            <option value="carta_poder">Apoderado / Representante (con Carta Poder simple)</option>
                            <option value="inquilino">Inquilino / Residente (solo oyente)</option>
                            <option value="invitado">Invitado</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Modalidad de asistencia *</label>
                        <select
                            v-model="form.modalidad_asistencia"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                        >
                            <option value="presencial">Presencial (SUM – Torre C)</option>
                            <option value="virtual">Virtual (Microsoft Teams)</option>
                        </select>
                        <p v-if="form.errors.modalidad_asistencia" class="mt-1 text-xs text-rose-600">{{ form.errors.modalidad_asistencia }}</p>
                    </div>
                </div>

                <div v-if="form.tipo_participacion === 'carta_poder'" class="rounded-xl border border-amber-200 bg-amber-50 p-4 space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-amber-900 mb-1">
                            Nombre completo del propietario titular representado
                        </label>
                        <input
                            v-model="form.propietario_representado"
                            type="text"
                            placeholder="Nombres y apellidos del propietario titular"
                            class="w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-sm focus:border-amber-700 focus:outline-none"
                        />
                        <p v-if="form.errors.propietario_representado" class="mt-1 text-xs text-rose-600">{{ form.errors.propietario_representado }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="flex items-center gap-2 text-xs font-semibold text-amber-900">
                            <Upload class="h-4 w-4" />
                            Adjuntar Carta Poder simple (PDF o foto, máx. 5 MB — opcional)
                        </label>
                        <input
                            type="file"
                            accept=".pdf,.jpg,.jpeg,.png,.webp"
                            @change="onFileChange"
                            class="block w-full text-xs text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-amber-200 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-amber-950 hover:file:bg-amber-300"
                        />
                        <p v-if="form.errors.carta_poder" class="text-xs text-rose-600">{{ form.errors.carta_poder }}</p>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Preguntas o consultas anticipadas para las empresas administradoras / agenda (opcional)</label>
                    <textarea
                        v-model="form.observaciones"
                        rows="3"
                        placeholder="Escribe aquí tus preguntas o consultas..."
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                    />
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50 transition"
                >
                    {{ form.processing ? 'Registrando asistencia...' : 'Confirmar asistencia y obtener enlace de Teams' }}
                </button>
            </form>

            <p class="text-center text-xs text-slate-500">
                KondoManager · Registro oficial de asistencia y quórum
            </p>
        </div>
    </div>
</template>
