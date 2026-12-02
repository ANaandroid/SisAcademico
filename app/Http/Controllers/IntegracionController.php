<?php

namespace App\Http\Controllers;

use App\Exceptions\ReglaNegocioException;
use App\Models\Sincronizacion;
use App\Services\Integracion\MatriculaApiClient;
use App\Services\Integracion\SincronizacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** RF-A03: estado de la conexión con el Sistema de Matrículas y sincronización manual. */
class IntegracionController extends Controller
{
    public function index(MatriculaApiClient $api): View
    {
        return view('integracion.index', [
            'configurado' => $api->configurado(),
            'url' => config('academico.matricula.url'),
            'historial' => Sincronizacion::with('user')->latest('iniciada_en')->limit(15)->get(),
        ]);
    }

    public function sincronizar(Request $request, SincronizacionService $servicio): RedirectResponse
    {
        try {
            $registro = $servicio->sincronizar($request->user());
        } catch (ReglaNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Sincronización terminada. '.$servicio->texto($registro->resumen));
    }
}
