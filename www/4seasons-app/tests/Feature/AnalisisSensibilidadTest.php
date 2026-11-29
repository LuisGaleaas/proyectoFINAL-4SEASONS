<?php

namespace Tests\Feature;

use App\Models\AlternativaInversion;
use App\Models\Empresa;
use App\Models\User;
use App\Services\CalculoFinancieroService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AnalisisSensibilidadTest extends TestCase
{
    use DatabaseTransactions;

    public function test_evalua_siete_escenarios_ceteris_paribus_y_detecta_variable_critica(): void
    {
        $service = new CalculoFinancieroService();

        $resultado = $service->analizarSensibilidad(
            inversionInicial: 10000,
            ingresoAnual: 5500,
            costoAnual: 1500,
            salvamento: 1000,
            tasaTmar: 12,
            vidaUtil: 5,
            tasaImpuesto: 30,
            porcentajeSensibilidad: 15
        );

        $this->assertSame(15.0, $resultado['porcentaje']);
        $this->assertCount(7, $resultado['escenarios']);

        $claves = array_column($resultado['escenarios'], 'clave');
        $this->assertSame(
            ['BASE', 'ING_MAS', 'ING_MENOS', 'COSTO_MAS', 'COSTO_MENOS', 'INV_MAS', 'INV_MENOS'],
            $claves
        );

        // Como Ingresos ($5,500) > Inversión/Costos en impacto descontado, Ingresos debe ser la variable más crítica
        $this->assertSame('Ingresos', $resultado['variable_critica']);
        $this->assertGreaterThan(0, $resultado['delta_vpn_max']);

        // Verificar Ecuación (9.4) en Modo Flujos Netos (BAUE = VPN * A/P):
        // Subir ingresos incrementa BAUE y VPN; subir costos reduce BAUE y VPN
        $base = $resultado['escenarios'][0];
        $ingMas = $resultado['escenarios'][1];
        $costoMas = $resultado['escenarios'][3];
        $this->assertGreaterThan($base['caue'], $ingMas['caue']);
        $this->assertLessThan($base['caue'], $costoMas['caue']);
        $this->assertGreaterThan($base['vpn'], $ingMas['vpn']);
    }

    public function test_registra_porcentaje_sensibilidad_y_renderiza_panel_en_dashboard(): void
    {
        $user = User::factory()->create();
        $empresa = Empresa::create([
            'nombre' => '4Seasons Sensibilidad',
            'giro' => 'Comercio',
            'propietario_contacto' => 'Contacto',
            'telefono' => '7111-1111',
            'tasa_impuesto' => 30.00,
        ]);

        // 1. Crear con porcentaje personalizado 15%
        $this->actingAs($user)->post(route('admin.alternativas.store'), [
            'empresa_id' => $empresa->id,
            'nombre' => 'Alternativa Sensibilidad 15',
            'descripcion' => 'Prueba de sensibilidad',
            'inversion_inicial' => 10000,
            'costo_operativo_anual' => 2000,
            'ingreso_anual' => 5200,
            'valor_salvamento' => 1000,
            'vida_util_anios' => 4,
            'tasa_tmar' => 12,
            'porcentaje_sensibilidad' => 15,
        ])->assertRedirect();

        $alt = AlternativaInversion::where('nombre', 'Alternativa Sensibilidad 15')->firstOrFail();
        $this->assertSame('15.00', (string) $alt->porcentaje_sensibilidad);

        // 2. Verificar renderizado de los 7 escenarios en el dashboard
        $response = $this->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Análisis de sensibilidad (escenarios ceteris paribus)');
        $response->assertSee('Escenario Base (0%)');
        $response->assertSee('Ingresos +15.00%');
        $response->assertSee('Ingresos -15.00%');
        $response->assertSee('Costos Operativos +15.00%');
        $response->assertSee('Costos Operativos -15.00%');
        $response->assertSee('Inversión Inicial +15.00%');
        $response->assertSee('Inversión Inicial -15.00%');
        $response->assertSee('sens-pct-' . $alt->id);
    }
}
