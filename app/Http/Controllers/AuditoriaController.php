<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use Illuminate\View\View;

/** RNF-08: consulta del registro de auditoría. */
class AuditoriaController extends Controller
{
    public function index(): View
    {
        return view('auditoria.index', ['registros' => Auditoria::with('user')->latest('created_at')->paginate(25)]);
    }
}
