// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

/**
 * Le tre card della guida in testa alle due pagine del registro delle modifiche, come nelle altre schede della struttura e delle impostazioni: che cosa
 * tiene, la «Storia» con «Ripristina», e perché nessuno la può cambiare. La prima card dice di chi sono le righe: di un condominio, o di tutto lo studio.
 */
import { History, RotateCcw, ShieldCheck } from 'lucide-vue-next';
import type { GuideItem } from '@/components/PageHeaderGuide.vue';

export function cardDelRegistro(delloStudio: boolean): GuideItem[] {
    return [
        {
            title: 'Qué registra',
            description: delloStudio
                ? 'Cada modificación de datos, en todos los condominios y en la administración (usuarios, roles, configuración), genera una fila: quién la hizo, cuándo, el valor anterior y el nuevo. También las acciones automáticas del sistema.'
                : 'Cada modificación de datos de este condominio genera una fila: quién la hizo, cuándo, el valor anterior y el nuevo. También las acciones automáticas del sistema, como una publicación programada.',
            icon: History,
            colorVariant: 'blue',
        },
        {
            title: '«Historial» y «Restaurar»',
            description: '«Historial» muestra las modificaciones de una ficha, con la más reciente arriba. «Restaurar» repone el valor anterior pasando por las mismas validaciones de la página y queda registrado a tu nombre.',
            icon: RotateCcw,
            colorVariant: 'emerald',
        },
        {
            title: 'Registro inmutable',
            description: 'Las filas no se modifican ni se eliminan, ni siquiera por el administrador: se depuran automáticamente según el plazo de conservación elegido. «Verificar integridad» detecta cualquier alteración externa.',
            icon: ShieldCheck,
            colorVariant: 'amber',
        },
    ];
}
