<?php

namespace Tests\Feature;

use App\Models\AlternativaInversion;
use App\Models\Empresa;
use App\Services\CalculoFinancieroService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ReemplazoVidaEconomicaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_detecta_anio_optimo_de_vida_economica_y_caue_minimo_exacto(): void
    {
        $service = new CalculoFinancieroService();

        // Activo P_0 = $10,000, TMAR = 10%
        // k=1: VS_1 = 7000, CAO_1 = 1000 -> CR(1) = 10000(1.1) - 7000(1.0) = 4000.00; CAO_eq(1) = 1000.00 -> CAUE_1 = 5000.00
        // k=2: VS_2 = 5000, CAO_2 = 1500 -> (A/P,10%,2)=0.576190, (A/F,10%,2)=0.476190
        //      CR(2) = 5761.9048 - 2380.9524 = 3380.9524
        //      VP_CAO(2) = 1000/1.1 + 1500/1.21 = 2148.7603 -> CAO_eq(2) = 1238.0952 -> CAUE_2 = 4619.05
        // k=3: VS_3 = 3500, CAO_3 = 2200 -> (A/P,10%,3)=0.4021148, (A/F,10%,3)=0.3021148
        //      CR(3) = 4021.1480 - 1057.4018 = 2963.7462
        //      VP_CAO(3) = 2148.7603 + 2200/1.331 = 3801.6529 -> CAO_eq(3) = 1528.7009 -> CAUE_3 = 4492.45 (MÍNIMO k*=3)
        // k=4: VS_4 = 2000, CAO_4 = 3800 -> CAUE_4 sube por salto en mantenimiento (> 4492.45)
        $proyeccion = [
            1 => ['anio' => 1, 'vs' => 7000, 'cao' => 1000],
            2 => ['anio' => 2, 'vs' => 5000, 'cao' => 1500],
            3 => ['anio' => 3, 'vs' => 3500, 'cao' => 2200],
            4 => ['anio' => 4, 'vs' => 2000, 'cao' => 3800],
        ];

        $resultado = $service->calcularVidaEconomica(10000, 10, $proyeccion);

        $this->assertSame(3, $resultado['anio_optimo']);
        $this->assertSame(4492.45, $resultado['caue_minimo']);
        $this->assertCount(4, $resultado['filas']);

        $this->assertSame(5000.00, $resultado['filas'][0]['caue']);
        $this->assertSame(4619.05, $resultado['filas'][1]['caue']);
        $this->assertSame(4492.45, $resultado['filas'][2]['caue']);
        $this->assertTrue($resultado['filas'][2]['es_optimo']);
        $this->assertGreaterThan(4492.45, $resultado['filas'][3]['caue']);
        $this->assertFalse($resultado['filas'][3]['es_optimo']);
    }

    public function test_evalua_reemplazo_defensor_vs_retador_en_ambas_reglas_de_decision(): void
    {
        $service = new CalculoFinancieroService();

        // Caso 1: VAR > VAD -> REEMPLAZAR AHORA
        // Defensor (tercerización): P=0, VS=0, n=5, CAO=2640 -> VAD = -2640.00
        // Retador (moto propia): I=2200, VS=500, n=5, CAO=1380, TMAR=12%
        // (A/P, 12%, 5) = 0.27740973, (A/F, 12%, 5) = 0.15740973
        // VAR = -2200(0.27740973) + 500(0.15740973) - 1380 = -610.3014 + 78.7049 - 1380 = -1911.60
        // Diferencia = -1911.5965 - (-2640) = 728.40
        $casoReemplazar = $service->evaluarReemplazoDefensorRetador(
            ['p' => 0, 'vs' => 0, 'n' => 5, 'cao' => 2640, 'ingresos' => 0],
            ['p' => 2200, 'vs' => 500, 'n' => 5, 'cao' => 1380, 'ingresos' => 0],
            12
        );

        $this->assertTrue($casoReemplazar['reemplazar']);
        $this->assertSame(-2640.00, $casoReemplazar['vad']);
        $this->assertSame(-1911.60, $casoReemplazar['var']);
        $this->assertSame(728.40, $casoReemplazar['diferencia_anual']);
        $this->assertStringContainsString('REEMPLAZAR AHORA', $casoReemplazar['dictamen']);
        $this->assertStringContainsString('$728.40', $casoReemplazar['dictamen']);

        // Caso 2: VAD >= VAR -> CONSERVAR DEFENSOR
        $casoConservar = $service->evaluarReemplazoDefensorRetador(
            ['p' => 0, 'vs' => 0, 'n' => 5, 'cao' => 1500, 'ingresos' => 0],
            ['p' => 3500, 'vs' => 300, 'n' => 5, 'cao' => 1400, 'ingresos' => 0],
            12
        );

        $this->assertFalse($casoConservar['reemplazar']);
        $this->assertStringContainsString('CONSERVAR DEFENSOR', $casoConservar['dictamen']);
    }

    public function test_vista_reemplazo_y_vida_economica_carga_y_precarga_alternativas(): void
    {
        $empresa = Empresa::create([
            'nombre' => '4Seasons Reemplazo',
            'giro' => 'Comercio',
            'propietario_contacto' => 'Propietario',
            'telefono' => '7333-3333',
            'tasa_impuesto' => 30.00,
        ]);

        AlternativaInversion::create([
            'empresa_id' => $empresa->id,
            'nombre' => 'Envíos C807 Actual',
            'descripcion' => 'Servicio actual',
            'inversion_inicial' => 0,
            'costo_operativo_anual' => 2500,
            'ingreso_anual' => 0,
            'valor_salvamento' => 0,
            'vida_util_anios' => 5,
            'tasa_tmar' => 12,
        ]);

        AlternativaInversion::create([
            'empresa_id' => $empresa->id,
            'nombre' => 'Moto Honda Navi Propia',
            'descripcion' => 'Retador propuesto',
            'inversion_inicial' => 2100,
            'costo_operativo_anual' => 1200,
            'ingreso_anual' => 0,
            'valor_salvamento' => 450,
            'vida_util_anios' => 5,
            'tasa_tmar' => 12,
        ]);

        $response = $this->get(route('reemplazo'));
        $response->assertStatus(200);
        $response->assertSee('Comparador Defensor vs. Retador (VAD vs. VAR)');
        $response->assertSee('Calculadora de vida económica óptima del activo (k*)');
        $response->assertSee('Envíos C807 Actual');
        $response->assertSee('Moto Honda Navi Propia (Inversión: $2,100.00)');
        $response->assertSee('VAD = -P(A/P, i, n) + VS(A/F, i, n) - CAO + Ingresos');
        $response->assertSee('VAR = -I₀(A/P, i, n) + VS(A/F, i, n) - CAO + Ingresos');
        $response->assertDontSee('P_def');
        $response->assertDontSee('VS_def');
        $response->assertDontSee('CAO_def');
        $response->assertDontSee('I_ret');
        $response->assertDontSee('VS_ret');
        $response->assertDontSee('CAO_ret');
        $response->assertDontSee('I_0:');
        $response->assertDontSee('CAUE_k');
        $response->assertDontSee('VS_k');
        $response->assertDontSee('CAO_k');
        $response->assertSee('REEMPLAZAR AHORA');
        $response->assertSee('vida-svg-chart');
    }

    public function test_seeder_oficial_cuadra_con_cinco_pdfs_y_defensor_solo_lectura(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $empresa = Empresa::where('nombre', '4Seasons')->firstOrFail();
        $this->assertSame('Cecilia Emely Alemán', $empresa->propietario_contacto);
        $this->assertSame('7952-2444', $empresa->telefono);
        $this->assertSame('25.00', (string) $empresa->tasa_impuesto);

        $nombres = [
            'Situación Actual — Envíos C807 (Defensor)',
            'Adquisición de Motocicleta Propia AKT AK125GTNG27 (Sub-caso Base A)',
            'Casilleros Inteligentes (Boxful Smart Lockers)',
            'Paquetería Económica a Domicilio (Boxful Envíos)',
        ];
        $this->assertSame(4, AlternativaInversion::whereIn('nombre', $nombres)->count());

        $service = new CalculoFinancieroService();

        $esperados = [
            'Situación Actual — Envíos C807 (Defensor)' => ['vpn' => 0.00, 'tir' => null, 'baue' => 0.00, 'rcb' => 1.00],
            'Adquisición de Motocicleta Propia AKT AK125GTNG27 (Sub-caso Base A)' => ['vpn' => 2363.11, 'tir' => 61.50, 'baue' => 574.77, 'rcb' => 1.33],
            'Casilleros Inteligentes (Boxful Smart Lockers)' => ['vpn' => 2971.33, 'tir' => 193.92, 'baue' => 722.70, 'rcb' => 1.48],
            'Paquetería Económica a Domicilio (Boxful Envíos)' => ['vpn' => 992.70, 'tir' => 103.62, 'baue' => 241.45, 'rcb' => 1.12],
        ];

        foreach ($esperados as $nombre => $meta) {
            $alt = AlternativaInversion::with(['costos', 'fuentesDatos', 'varianzasAnuales'])
                ->where('nombre', $nombre)
                ->firstOrFail();

            $this->assertTrue($alt->costos_cuadran, "Los costos de {$nombre} deben cuadrar.");
            $this->assertCount(6, $alt->varianzasAnuales);
            foreach ($alt->fuentes_por_dato as $fuenteDato) {
                $this->assertTrue($fuenteDato['completo'], "El dato {$fuenteDato['clave']} de {$nombre} debe tener 2 fuentes.");
            }

            $vars = $service->normalizarVarianzas($alt->varianzasAnuales, $alt->vida_util_anios);
            $depLr = (float) $alt->inversion_inicial > 0
                ? $service->depreciacionLineaRecta($alt->inversion_inicial, $alt->valor_salvamento, $alt->vida_util_anios)
                : [];
            $flujos = $service->flujoDespuesDeImpuestos(
                $alt->ingreso_anual,
                $alt->costo_operativo_anual,
                $alt->inversion_inicial,
                $alt->valor_salvamento,
                $alt->vida_util_anios,
                (float) $empresa->tasa_impuesto,
                $vars,
                $depLr,
                'LR'
            );

            $this->assertSame($meta['vpn'], $service->calcularVpn($flujos, $alt->tasa_tmar), "VAN de {$nombre}");
            $this->assertSame($meta['tir'], $service->calcularTir($flujos), "TIR de {$nombre}");
            $this->assertSame(
                $meta['baue'],
                $service->calcularCaue(
                    $alt->inversion_inicial,
                    $alt->costo_operativo_anual,
                    $alt->valor_salvamento,
                    $alt->tasa_tmar,
                    $alt->vida_util_anios,
                    $vars,
                    $alt->ingreso_anual,
                    (float) $empresa->tasa_impuesto,
                    'LR',
                    $depLr
                ),
                "BAUE de {$nombre}"
            );
            $this->assertSame(
                $meta['rcb'],
                $service->calcularBeneficioCosto(
                    $alt->inversion_inicial,
                    $alt->ingreso_anual,
                    $alt->costo_operativo_anual,
                    $alt->valor_salvamento,
                    $alt->tasa_tmar,
                    $alt->vida_util_anios,
                    $vars,
                    (float) $empresa->tasa_impuesto,
                    'LR',
                    $depLr
                ),
                "RCB de {$nombre}"
            );
        }

        // Verificar Estados Financieros sincronizados con PDF 1 (noviembre 2026)
        $ef = (new \App\Services\EstadosFinancierosService())->generar('2026-11-01', '2026-11-30', 25.0);
        $this->assertSame(9, $ef['total_partidas']);
        $this->assertSame(12570.00, $ef['resultados']['total_ventas']);
        $this->assertSame(7500.00, $ef['resultados']['total_costos']);
        $this->assertSame(3472.00, $ef['resultados']['total_gastos']);
        $this->assertSame(1598.00, $ef['resultados']['utilidad_antes_impuestos']);
        $this->assertSame(111.86, $ef['resultados']['reserva_legal']);
        $this->assertSame(1486.14, $ef['resultados']['utilidad_antes_isr']);
        $this->assertSame(371.54, $ef['resultados']['impuesto_renta']);
        $this->assertSame(1114.60, $ef['resultados']['resultado_periodo']);
        $this->assertSame(66848.00, $ef['balance']['total_activo']);
        $this->assertSame(66848.00, $ef['balance']['total_pasivo_patrimonio']);
        $this->assertTrue($ef['balance']['cuadra']);
        $this->assertSame(12548.00, $ef['flujos']['efectivo_final']);

        // Verificar que la vista reemplazo carga Defensor solo lectura (VAD = $0.00) y las 4 opciones en combobox
        $response = $this->get(route('reemplazo'));
        $response->assertStatus(200);
        $response->assertSee('Solo lectura · Línea base verificada');
        $response->assertSee('Situación Actual — Envíos C807 (Defensor)');
        $response->assertSee('Adquisición de Motocicleta Propia AKT AK125GTNG27 (Sub-caso Base A) (Inversión: $1,085.90)');
        $response->assertSee('Casilleros Inteligentes (Boxful Smart Lockers) (Inversión: $350.00)');
        $response->assertSee('Paquetería Económica a Domicilio (Boxful Envíos) (Inversión: $250.00)');
    }
}
