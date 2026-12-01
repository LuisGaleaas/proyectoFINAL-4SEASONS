<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ImportacionContableService;
use App\Services\ImportacionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ImportacionContableController extends Controller
{
    public function __construct(
        private readonly ImportacionContableService $importador
    ) {}

    public function index(): View
    {
        return view('admin.importacion.index');
    }

    public function importarCuentas(Request $request): RedirectResponse
    {
        $request->validate([
            'archivo_cuentas' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:5120'],
        ]);

        try {
            $resultado = $this->importador->importarCuentas($request->file('archivo_cuentas'));

            return back()->with('status', "Se crearon {$resultado['creadas']} y se actualizaron {$resultado['actualizadas']} cuentas en el catálogo contable.");
        } catch (ImportacionException $e) {
            return back()->withErrors(['archivo_cuentas' => $e->errores()]);
        } catch (Throwable $e) {
            return back()->withErrors(['archivo_cuentas' => $e->getMessage()]);
        }
    }

    public function importarPartidas(Request $request): RedirectResponse
    {
        $request->validate([
            'archivo_partidas' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:5120'],
        ]);

        try {
            $usuarioId = Auth::id() ?? 1;
            $total = $this->importador->importarPartidas($request->file('archivo_partidas'), $usuarioId);

            return back()->with('status', "Se importaron y cuadraron {$total} partidas contables correctamente.");
        } catch (Throwable $e) {
            return back()->withErrors(['archivo_partidas' => $e->getMessage()]);
        }
    }

    public function descargarPlantilla(string $tipo): StreamedResponse
    {
        if ($tipo === 'cuentas') {
            return response()->streamDownload(function () {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['codigo', 'cuenta', 'saldo', 'tipocuenta', 'tiposaldo']);
                fputcsv($out, ['1101', 'Efectivo y Equivalentes (Caja y Bancos)', '3000.00', 'Activo Corriente', 'Deudor']);
                fputcsv($out, ['4101', 'Ingresos por Ventas de Prendas', '0.00', 'Ingresos', 'Acreedor']);
                fclose($out);
            }, 'plantilla_cuentas_4seasons.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['asiento', 'fecha', 'concepto', 'tipodocumento', 'numerodocumento', 'codigo_cuenta', 'cargo', 'abono']);
            fputcsv($out, ['5', '2026-12-05', 'Venta de prendas al contado', 'Factura', 'P-05', '1101', '1500.00', '0.00']);
            fputcsv($out, ['5', '2026-12-05', 'Venta de prendas al contado', 'Factura', 'P-05', '4101', '0.00', '1500.00']);
            fclose($out);
        }, 'plantilla_partidas_4seasons.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}