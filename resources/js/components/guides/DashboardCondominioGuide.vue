<!--
SPDX-License-Identifier: AGPL-3.0-or-later
Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
-->
<script setup lang="ts">
/**
 * La guida della dashboard del condominio, nel cassetto che si apre da «Guida» nell'intestazione: che cosa raccoglie la pagina e, riquadro per
 * riquadro, che cosa fa davvero: «Sei mesi per agire», la tesoreria a 30 giorni, il saldo previsto con i tre scenari, le azioni consigliate con la simulazione,
 * la copertura del bilancio, l'Inbox operativa, gli altri riquadri. Accanto a ogni frase, nel sorgente, la riga di codice che la prova
 * (`prova: file:riga «testo»`): la prova della guida controlla che ci sia.
 */
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { ChartLine, ChevronRight, Hourglass, Inbox, LayoutDashboard, LayoutGrid, Scale, Sparkles, Wallet } from 'lucide-vue-next';
import { euroSegno } from '@/lib/gestionale/tesoreria/saldoPrevisto';

defineProps<{ open: boolean }>();
defineEmits(['update:open']);
</script>

<template>
    <Sheet :open="open" @update:open="$emit('update:open', $event)">
        <SheetContent class="sm:max-w-2xl overflow-y-auto w-full sm:w-[600px] p-0" data-testid="guida-dashboard-condominio">
            <div class="px-6 py-8">
                <SheetHeader class="mb-8">
                    <div class="flex items-center gap-3 mb-2">
                        <div class="p-2 bg-indigo-100 text-indigo-700 rounded-lg dark:bg-indigo-900 dark:text-indigo-300">
                            <LayoutDashboard class="w-6 h-6" />
                        </div>
                        <SheetTitle class="text-2xl font-extrabold tracking-tight">Guía: panel de gestión del condominio</SheetTitle>
                    </div>
                    <SheetDescription class="text-base text-slate-600 dark:text-slate-400">
                        El estado del condominio en una sola página: los plazos legales, la liquidez de los próximos 30 días, la cobertura del presupuesto y las tareas abiertas, con la próxima acción de cada una.
                    </SheetDescription>
                </SheetHeader>

                <div class="space-y-8 text-sm text-slate-700 dark:text-slate-300">
                    <section>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-3 flex items-center gap-2"><LayoutDashboard class="w-4 h-4" /> Para qué sirve</h3>
                        <div class="bg-slate-50 dark:bg-slate-800/50 p-4 rounded-xl border border-slate-200 dark:border-slate-800">
                            <ul class="space-y-2">
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>La página muestra el condominio elegido arriba y el ejercicio seleccionado al lado: al cambiar de condominio se actualiza toda la vista.</span></li>
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>Las fechas y cifras se calculan en cada apertura. Nada se ejecuta automáticamente: cada botón abre una página o ventana donde revisas y decides tú.</span></li>
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>Las tres tarjetas superiores resumen la página; aquí abajo se explica cada bloque en detalle.</span></li>
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>Arriba, junto a «Guía», el menú «Acciones» agrupa las acciones rápidas del condominio, como «Llevar a asamblea» para registrar puntos para la próxima reunión.</span></li>
                            </ul>
                        </div>
                    </section>

                    <section>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-3 flex items-center gap-2"><Hourglass class="w-4 h-4" /> Seis meses para actuar</h3>
                        <div class="bg-slate-50 dark:bg-slate-800/50 p-4 rounded-xl border border-slate-200 dark:border-slate-800">
                            <ul class="space-y-2">
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>Muestra una fila por cada ejercicio con cuotas vencidas impagas, ordenadas por fecha límite: la fecha, los días restantes, las personas y el importe de ese ejercicio.</span></li>
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>El color indica la urgencia: rojo si la fecha ya pasó, ámbar si faltan 60 días o menos, gris si está más lejana.</span></li>
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>Al desplegar una fila verás las personas con su deuda, situación actual, próxima acción y «Registrar acción realizada». Hasta 8 personas se muestran todas; si hay más, las 5 con mayor importe y cuántas faltan.</span></li>
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>«Rendición en asamblea» controla el plazo de 180 días desde el cierre del ejercicio para convocar la asamblea que aprueba la rendición.</span></li>
                            </ul>
                        </div>
                    </section>

                    <section>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-3 flex items-center gap-2"><Wallet class="w-4 h-4" /> Tesorería a 30 días</h3>
                        <div class="bg-slate-50 dark:bg-slate-800/50 p-4 rounded-xl border border-slate-200 dark:border-slate-800">
                            <ul class="space-y-2">
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>«Disponible hoy» es el dinero que se puede usar hoy: cajas y cuentas de liquidez del condominio menos los fondos restringidos.</span></li>
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>«De dónde viene», junto al título, muestra el detalle de cada caja y cuenta con su saldo, «Todo el dinero», los fondos restringidos descontados y «Ver movimientos».</span></li>
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>«Ingresos esperados» son las cuotas ya vencidas y las que vencen en 30 días, descontando el crédito de cada propietario en la misma gestión.</span></li>
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>«Egresos previstos» son las facturas por pagar que vencen en los próximos 30 días, incluidas las ya vencidas.</span></li>
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>«En 30 días» muestra el saldo del último día según el escenario elegido en el gráfico contiguo.</span></li>
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>El semáforo junto al título indica si el disponible cubre los egresos día por día (verde), si solo los cubre con ingresos esperados (ámbar) o si no alcanza ni con ellos (rojo).</span></li>
                            </ul>
                        </div>
                    </section>

                    <section>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-3 flex items-center gap-2"><ChartLine class="w-4 h-4" /> Saldo proyectado: los tres escenarios</h3>
                        <div class="bg-slate-50 dark:bg-slate-800/50 p-4 rounded-xl border border-slate-200 dark:border-slate-800">
                            <ul class="space-y-2">
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>El gráfico muestra el saldo al cierre de cada día durante los próximos 30 días: la zona bajo cero aparece en rojo y un punto marca el primer día bajo cero.</span></li>
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>Arriba puedes elegir el escenario: «Sin cuotas» (más prudente), «Con cuotas por vencer» y «Si pagan todos».</span></li>
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>Ejemplo: hoy tienes {{ euroSegno(146203) }}; el 20/11 vencen facturas por {{ euroSegno(383080) }}; el 30/11 vencen {{ euroSegno(240000) }} en cuotas; las cuotas ya vencidas suman {{ euroSegno(659297) }}. Sin cuotas el saldo cae bajo cero el 20/11; con cuotas por vencer vuelve sobre cero el 30/11; si pagan todos nunca cae bajo cero.</span></li>
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>«Ver los días» abre la tabla detallada de los días con movimientos en el escenario elegido.</span></li>
                            </ul>
                        </div>
                    </section>

                    <section>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-3 flex items-center gap-2"><Sparkles class="w-4 h-4" /> Acciones recomendadas</h3>
                        <div class="bg-slate-50 dark:bg-slate-800/50 p-4 rounded-xl border border-slate-200 dark:border-slate-800">
                            <ul class="space-y-2">
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>Debajo del gráfico, el botón de acciones recomendadas abre el panel «Tesorería: qué puedes hacer», con simulación interactiva y acciones concretas ordenadas por prioridad.</span></li>
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>Con el deslizador puedes simular cuánto recuperas de las cuotas ya vencidas y ver al instante el impacto en el punto más bajo, los días bajo cero y el saldo en 30 días.</span></li>
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>La marca «lo necesario» indica el importe mínimo para mantener el saldo sobre cero durante los 30 días (por ejemplo {{ euroSegno(236877) }}).</span></li>
                            </ul>
                        </div>
                    </section>

                    <section>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-3 flex items-center gap-2"><Scale class="w-4 h-4" /> Cobertura del presupuesto</h3>
                        <div class="bg-slate-50 dark:bg-slate-800/50 p-4 rounded-xl border border-slate-200 dark:border-slate-800">
                            <ul class="space-y-2">
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>Compara el requerimiento del condominio (presupuesto y excesos autorizados, neto de ingresos y sin gastos individuales) con las coberturas activas (cuotas emitidas y fondos o ajustes aprobados).</span></li>
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>El estado junto al título puede ser: «Alineado», «Déficit descubierto», «Desalineado», «Déficit documentado», «Excedente» o «Integrado».</span></li>
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>Al pie, si hay partidas descubiertas, «Analizar partidas» abre el detalle de gastos descubiertos y facturas pendientes; de lo contrario, el botón lleva a los planes de cuotas.</span></li>
                            </ul>
                        </div>
                    </section>

                    <section>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-3 flex items-center gap-2"><Inbox class="w-4 h-4" /> Bandeja operativa</h3>
                        <div class="bg-slate-50 dark:bg-slate-800/50 p-4 rounded-xl border border-slate-200 dark:border-slate-800">
                            <ul class="space-y-2">
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>Agrupa las tareas abiertas de este condominio: cuotas por emitir y cobrar, facturas por pagar, transferencias reportadas desde el portal, incidencias y vencimientos.</span></li>
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>Las pestañas «Todas», «Vencidas» y «Próximas» filtran la lista sin recargar el resto de la página.</span></li>
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>Desde el menú «⋯» puedes marcar «Hecho, con nota», «No aplica, con motivo» o «Recuérdamelo el…».</span></li>
                            </ul>
                        </div>
                    </section>

                    <section>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-3 flex items-center gap-2"><LayoutGrid class="w-4 h-4" /> Otros bloques</h3>
                        <div class="bg-slate-50 dark:bg-slate-800/50 p-4 rounded-xl border border-slate-200 dark:border-slate-800">
                            <ul class="space-y-2">
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>«Créditos por compensar», debajo del saldo proyectado: muestra a quienes tienen saldo a favor con acceso directo a «Compensar» o «Reembolsar».</span></li>
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>«Por revisar después de la importación», en la parte superior cuando el condominio proviene de una migración.</span></li>
                                <li class="flex gap-2"><ChevronRight class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" /><span>«Para la próxima asamblea»: puntos pendientes escritos por ti o propuestos por el sistema, con acceso directo a «Preparar asamblea» y «Agregar un punto».</span></li>
                            </ul>
                        </div>
                    </section>
                </div>
            </div>
        </SheetContent>
    </Sheet>
</template>
