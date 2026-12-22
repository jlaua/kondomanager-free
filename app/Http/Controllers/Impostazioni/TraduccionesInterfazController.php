<?php

namespace App\Http\Controllers\Impostazioni;

use App\Http\Controllers\Controller;
use App\Models\TraduccionInterfaz;
use App\Services\RegistroModifiche\AccessoAlRegistro;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TraduccionesInterfazController extends Controller
{
    private function autorizar(Request $request): void
    {
        Gate::allowIf($request->user() !== null && AccessoAlRegistro::eAmministratore($request->user()), __('errors.403_message'));
    }

    public function index(Request $request): Response
    {
        $this->autorizar($request);

        $locale = $request->string('locale')->toString() ?: app()->getLocale();
        $buscar = $request->string('buscar')->toString();

        $traducciones = TraduccionInterfaz::query()
            ->where('locale', $locale)
            ->when($buscar !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('texto_original', 'like', "%{$buscar}%")
                ->orWhere('texto_traducido', 'like', "%{$buscar}%")))
            ->orderBy('modulo')->orderBy('texto_original')
            ->paginate(50)->withQueryString();

        return Inertia::render('impostazioni/traduccionesInterfaz', [
            'traducciones' => $traducciones,
            'filtros' => ['locale' => $locale, 'buscar' => $buscar],
            'idiomas' => ['es', 'en', 'it', 'pt'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->autorizar($request);
        $data = $this->validar($request);

        TraduccionInterfaz::updateOrCreate(
            ['locale' => $data['locale'], 'texto_original' => $data['texto_original']],
            $data
        );

        return back()->with('message', 'Traducción guardada correctamente.');
    }

    public function update(Request $request, TraduccionInterfaz $traduccion): RedirectResponse
    {
        $this->autorizar($request);
        $traduccion->update($this->validar($request));

        return back()->with('message', 'Traducción actualizada correctamente.');
    }

    public function destroy(Request $request, TraduccionInterfaz $traduccion): RedirectResponse
    {
        $this->autorizar($request);
        $traduccion->delete();

        return back()->with('message', 'Traducción eliminada.');
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'locale' => ['required', 'string', 'max:10'],
            'texto_original' => ['required', 'string', 'max:500'],
            'texto_traducido' => ['required', 'string', 'max:500'],
            'modulo' => ['nullable', 'string', 'max:60'],
            'activo' => ['boolean'],
        ]);
    }
}
