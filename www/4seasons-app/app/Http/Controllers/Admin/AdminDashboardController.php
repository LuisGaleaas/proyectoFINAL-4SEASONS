<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AlternativaInversion;
use App\Models\Empresa;
use App\Models\EvidenciaDocumental;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $empresa = Empresa::select(['id', 'nombre', 'tasa_impuesto', 'propietario_contacto', 'telefono'])->first();
        $alternativas = AlternativaInversion::select([
            'id',
            'nombre',
            'inversion_inicial',
            'ingreso_anual',
            'costo_operativo_anual',
            'vida_util_anios',
            'tasa_tmar',
        ])
            ->withCount(['costos', 'fuentesDatos', 'evidencias'])
            ->orderBy('id')
            ->get();

        $totalEvidencias = EvidenciaDocumental::count();

        return view('admin.index', [
            'empresa' => $empresa,
            'alternativas' => $alternativas,
            'totalEvidencias' => $totalEvidencias,
        ]);
    }
}