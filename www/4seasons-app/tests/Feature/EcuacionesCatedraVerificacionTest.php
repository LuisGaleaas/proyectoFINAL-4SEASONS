<?php

namespace Tests\Feature;

use App\Models\AlternativaInversion;
use App\Models\Empresa;
use App\Services\CalculoFinancieroService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class EcuacionesCatedraVerificacionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_baue_coincide_con_vpn_por_factor_ap_y_diagrama_coincide_con_proforma(): void
    {
        $service = new CalculoFinancieroService();

        $p = 12000.0;
        $ing = 6800.0;
        $costo = 2100.0;
        $vs = 1500.0;
        $tmar = 12.0;
        $isr = 30.0;
        $n = 5;
        $varianzas = [
            1 => ['varianza_ingreso_pct' => 0, 'varianza_costo_pct' => 0],
            2 => ['varianza_ingreso_pct' => 5, 'varianza_costo_pct' => 3],
            3 => ['varianza_ingreso_pct' => 8, 'varianza_costo_pct' => 6],
            4 => ['varianza_ingreso_pct' => 10, 'varianza_costo_pct' => 10],
            5 => ['varianza_ingreso_pct' => 12, 'varianza_costo_pct' => 12],
        ];

        $factores = $service->factoresEquivalencia($tmar, $n);
        $proforma = $service->construirTablaProforma($ing, $costo, $p, $vs, $n, $tmar, $isr, $varianzas, 'LR');
        $fne = $service->flujoDespuesDeImpuestos($ing, $costo, $p, $vs, $n, $isr, $varianzas, null, 'LR');
        $vpn = $service->calcularVpn($fne, $tmar);
        $baue = $service->calcularCaue($p, $costo, $vs, $tmar, $n, $varianzas, $ing, $isr, 'LR');
        $timeline = $service->flujosNetosTimeline($ing, $costo, $p, $vs, $n, $varianzas, $isr, 'LR');

        // 1. Verificar BAUE == round(VPN_exacto * (A/P, i, n), 2)
        $this->assertSame(round($proforma['vpn_exacto'] * $factores['ap'], 2), $baue);
        $this->assertEqualsWithDelta(round($vpn * $factores['ap'], 2), $baue, 0.01);

        // 2. Verificar que el diagrama de flujos coincide año con año con la tabla proforma FNE
        $this->assertCount($n + 1, $timeline);
        foreach ($proforma['filas'] as $idx => $filaProforma) {
            $this->assertSame($filaProforma['fne'], $timeline[$idx]['monto']);
        }

        // 3. Verificar que TIR devuelve null cuando VAN(0%) <= 0
        $flujosPerdedores = [-10000.0, 2000.0, 2000.0, 2000.0]; // Suma = -4000 <= 0
        $this->assertNull($service->calcularTir($flujosPerdedores));
    }

    public function test_homogenizacion_vidas_utiles_ecuacion_9_6_y_seleccion_mejor_alternativa(): void
    {
        $empresa = Empresa::create([
            'nombre' => '4Seasons Catedra',
            'giro' => 'Comercio',
            'propietario_contacto' => 'Propietario',
            'telefono' => '7222-2222',
            'tasa_impuesto' => 30.00,
        ]);

        // Alternativa A: Vida útil 5 años, I_0 = 10000, VS_5 = 2000 -> en T=3: VS_3 = 10000 - [(10000-2000)/5]*3 = 5200
        AlternativaInversion::create([
            'empresa_id' => $empresa->id,
            'nombre' => 'Proyecto Horizonte 5 Años',
            'descripcion' => 'Mayor rentabilidad',
            'inversion_inicial' => 10000,
            'costo_operativo_anual' => 1500,
            'ingreso_anual' => 7500,
            'valor_salvamento' => 2000,
            'vida_util_anios' => 5,
            'tasa_tmar' => 12,
        ]);

        // Alternativa B: Vida útil 3 años, menor ingreso neto
        AlternativaInversion::create([
            'empresa_id' => $empresa->id,
            'nombre' => 'Proyecto Horizonte 3 Años',
            'descripcion' => 'Menor rentabilidad',
            'inversion_inicial' => 8000,
            'costo_operativo_anual' => 2000,
            'ingreso_anual' => 4800,
            'valor_salvamento' => 1000,
            'vida_util_anios' => 3,
            'tasa_tmar' => 12,
        ]);

        $service = new CalculoFinancieroService();
        $this->assertSame(5200.0, $service->valorSalvamentoTruncado(10000, 2000, 5, 3));

        $response = $this->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Homogenización de vidas útiles aplicada (Ecuación 9.6)');
        $response->assertSee('5200.00'); // VS_T recalculado para la alternativa de 5 años truncada a T=3
        $response->assertSee('Proyecto Horizonte 5 Años');
        $response->assertSee('Verificación cruzada y memoria de cálculo paso a paso');
    }
}
