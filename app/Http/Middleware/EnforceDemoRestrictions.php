<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

namespace App\Http\Middleware;

use App\Models\Condominio;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protege la plataforma cuando navega un usuario en modo demostración:
 *
 * 1. Modo solo lectura (`isReadOnlyDemo()`): permite únicamente solicitudes GET/HEAD/OPTIONS
 *    y el cierre de sesión (`POST /logout`), bloqueando toda creación, edición o eliminación.
 * 2. Segregación por condominio (`restrictedCondominioId()`): bloquea cualquier intento
 *    de acceder por URL o query string a un condominio distinto del asignado.
 */
class EnforceDemoRestrictions
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        // 1. Validar que no se solicite explícitamente un condominio ajeno
        $restrictedCondominioId = $user->restrictedCondominioId();
        if ($restrictedCondominioId !== null) {
            $routeCondominio = $request->route('condominio');
            $routeCondominioId = $routeCondominio instanceof Condominio
                ? (int) $routeCondominio->getKey()
                : (is_numeric($routeCondominio) ? (int) $routeCondominio : null);

            if ($routeCondominioId !== null && $routeCondominioId !== $restrictedCondominioId) {
                return $this->deny(
                    $request,
                    'Acceso restringido: esta cuenta solo tiene visibilidad sobre su condominio asignado.'
                );
            }

            $queryCondominioId = $request->query('condominio_id');
            if (is_numeric($queryCondominioId) && (int) $queryCondominioId !== $restrictedCondominioId) {
                return $this->deny(
                    $request,
                    'Acceso restringido: esta cuenta solo puede consultar información de su condominio asignado.'
                );
            }
        }

        // 2. Bloquear cualquier mutación si el usuario está en modo demo solo lectura
        if ($user->isReadOnlyDemo()) {
            $method = strtoupper($request->method());
            $isReadMethod = in_array($method, ['GET', 'HEAD', 'OPTIONS'], true);
            $isLogout = $request->routeIs('logout') || $request->is('logout');

            if (! $isReadMethod && ! $isLogout) {
                return $this->deny(
                    $request,
                    'Modo demostración (solo lectura): puedes navegar y consultar todos los módulos, pero no crear, modificar ni eliminar registros.'
                );
            }
        }

        return $next($request);
    }

    private function deny(Request $request, string $message): Response
    {
        if ($request->header('X-Inertia')) {
            return redirect()->back(303)->with([
                'message' => [
                    'type' => 'warning',
                    'message' => $message,
                ],
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
            ], 403);
        }

        return redirect()->back()->with([
            'message' => [
                'type' => 'warning',
                'message' => $message,
            ],
        ]);
    }
}
