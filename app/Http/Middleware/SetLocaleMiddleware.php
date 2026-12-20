<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\App;
use App\Settings\GeneralSettings;
use App\Settings\RegionalTaxSettings;

class SetLocaleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            // Laravel Settings carica automaticamente i dati dal DB
            $settings = app(GeneralSettings::class);
            $locale = $settings->language ?? 'it';
        } catch (\Throwable $e) {
            // Se il DB non risponde o la tabella non esiste, fallback sicuro
            $locale = 'it';
        }

        App::setLocale($locale);

        try {
            $regional = app(RegionalTaxSettings::class);
            $currencyCode = $regional->moneda_codigo ?: 'PEN';
            $moneyLocale = str_replace('-', '_', $regional->formato_locale ?: 'es-PE');
        } catch (\Throwable $e) {
            $currencyCode = 'PEN';
            $moneyLocale = 'es_PE';
        }

        config([
            'app.currency' => $currencyCode,
            'money.defaultCurrency' => $currencyCode,
            'money.locale' => $moneyLocale,
        ]);

        return $next($request);
    }
}
