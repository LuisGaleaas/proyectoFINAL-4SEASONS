<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EvidenciaDocumentalRequest;
use App\Models\AlternativaInversion;
use App\Models\EvidenciaDocumental;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EvidenciaDocumentalController extends Controller
{
    public function mostrar(string $archivo): StreamedResponse
    {
        $ruta = 'evidencias/' . basename($archivo);
        $disco = Storage::disk('public');

        abort_unless($disco->exists($ruta), 404);

        return $disco->response($ruta);
    }

    public function store(EvidenciaDocumentalRequest $request, AlternativaInversion $alternativa): RedirectResponse
    {
        $rutaArchivo = $request->file('archivo')->store('evidencias', 'public');

        if (! $rutaArchivo) {
            return redirect()
                ->route('admin.alternativas.edit', $alternativa)
                ->withErrors(['archivo' => 'No se pudo guardar el archivo en el servidor. Verifica los permisos de escritura en storage/app/public/evidencias.'])
                ->withInput();
        }

        $alternativa->evidencias()->create([
            'tipo' => $request->validated('tipo'),
            'descripcion' => $request->validated('descripcion'),
            'archivo' => $rutaArchivo,
            'fecha_registro' => now()->toDateString(),
        ]);

        return redirect()
            ->route('admin.alternativas.edit', $alternativa)
            ->with('status', 'Evidencia documental subida y disponible para vincular.');
    }

    public function destroy(EvidenciaDocumental $evidencia): RedirectResponse
    {
        $alternativaId = $evidencia->alternativa_id;

        if ($evidencia->archivo) {
            Storage::disk('public')->delete($evidencia->archivo);
        }

        $evidencia->delete();

        return redirect()
            ->route('admin.alternativas.edit', $alternativaId)
            ->with('status', 'Evidencia documental eliminada.');
    }
}