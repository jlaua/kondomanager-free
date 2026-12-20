// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.
// composables/useFormat.ts
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { formatBytes, formatNumber } from '@/utils/formatBytes';

const DEFAULT_REGIONAL_TAX = {
  moneda_codigo: 'PEN',
  moneda_simbolo: 'S/',
  formato_locale: 'es-PE',
};

function readRegionalTax() {
  try {
    const rt = (usePage().props as any)?.regional_tax;
    if (rt) {
      return {
        moneda_codigo: rt.moneda_codigo || DEFAULT_REGIONAL_TAX.moneda_codigo,
        moneda_simbolo: rt.moneda_simbolo || DEFAULT_REGIONAL_TAX.moneda_simbolo,
        formato_locale: rt.formato_locale || DEFAULT_REGIONAL_TAX.formato_locale,
      };
    }
  } catch {
    // Fallback when invoked outside Vue/Inertia setup (e.g. unit tests)
  }
  return DEFAULT_REGIONAL_TAX;
}

export function getCurrencySymbol(): string {
  return readRegionalTax().moneda_simbolo ?? 'S/';
}

export function useFormat() {
  const currencySymbol = computed(() => readRegionalTax().moneda_simbolo ?? 'S/');

  const formatStorage = (bytes: number, precision?: number) => 
    formatBytes(bytes, precision, false); // Usa unità binarie per storage
  
  const formatFileSize = (bytes: number, precision?: number) => 
    formatBytes(bytes, precision, true); // Usa unità SI per dimensioni file
  
  const formatCount = (num: number) => 
    formatNumber(num);
  
  const formatDate = (date: Date | string, locale?: string) => {
    const d = typeof date === 'string' ? new Date(date) : date;
    const resolvedLocale = locale ?? readRegionalTax().formato_locale;
    return d.toLocaleDateString(resolvedLocale, {
      year: 'numeric',
      month: 'long',
      day: 'numeric'
    });
  };

  const formatCurrency = (amount: number) => {
    // Gestisce undefined/null
    if (amount === undefined || amount === null) return '-';

    const { formato_locale, moneda_codigo } = readRegionalTax();

    return new Intl.NumberFormat(formato_locale, {
      style: 'currency',
      currency: moneda_codigo,
      minimumFractionDigits: 2
    }).format(amount);
  };
  
  return {
    currencySymbol,
    getCurrencySymbol,
    formatStorage,
    formatFileSize,
    formatCount,
    formatDate,
    formatCurrency,
    formatBytes, 
    formatNumber,
  };
}