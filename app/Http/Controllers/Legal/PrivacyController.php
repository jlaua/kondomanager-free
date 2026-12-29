<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Http\Controllers\Legal;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PrivacyController extends Controller
{
    public const CURRENT_VERSION = '2026.1-PE';

    public function show(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('legal/PoliticaPrivacidad', [
            'privacy_version' => self::CURRENT_VERSION,
            'contact_email' => config('mail.from.address') ?: 'privacidad@imaginart.io',
            'app_name' => config('app.name', 'KondoManager'),
            'accepted_at' => $user?->privacy_accepted_at?->toIso8601String(),
            'accepted_version' => $user?->privacy_version,
        ]);
    }

    public function accept(Request $request): RedirectResponse
    {
        $request->validate([
            'accepted' => ['required', 'accepted'],
        ], [
            'accepted.accepted' => 'Debes marcar la casilla para aceptar la Política de Privacidad.',
        ]);

        $user = $request->user();
        if ($user) {
            $user->forceFill([
                'privacy_accepted_at' => now(),
                'privacy_version' => self::CURRENT_VERSION,
                'privacy_accepted_ip' => $request->ip(),
            ])->save();
        }

        return back()->with('message', [
            'type' => 'success',
            'message' => 'Aceptación de la Política de Privacidad registrada correctamente.',
        ]);
    }
}
