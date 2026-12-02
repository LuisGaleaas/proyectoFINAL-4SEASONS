<?php

namespace Tests\Feature;

use App\Enums\TipoCuenta;
use App\Enums\TipoDocumento;
use App\Models\Cuenta;
use App\Models\Partida;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LibroMayorVistaTest extends TestCase
{
    use DatabaseTransactions;

    private User $contador;
    private Cuenta $caja;
    private Partida $partida;

    protected function setUp(): void
    {
        parent::setUp();

        $this->contador = User::create([
            'name' => 'Contador Mayor',
            'email' => 'libro.mayor@4seasons.test',
            'password' => Hash::make('Contabilidad123!'),
            'role' => 'contador',
        ]);

        $this->caja = Cuenta::create(['codigo' => 'LM-1101', 'cuenta' => 'Caja Mayor Prueba', 'saldo' => 100, 'tipocuenta' => TipoCuenta::ActivoCorriente->value, 'tiposaldo' => 'Deudor']);
        $ventas = Cuenta::create(['codigo' => 'LM-5101', 'cuenta' => 'Ventas Mayor Prueba', 'saldo' => 0, 'tipocuenta' => TipoCuenta::Ventas->value, 'tiposaldo' => 'Acreedor']);

        $this->partida = Partida::create([
            'asiento' => 880001,
            'fecha' => '2030-01-15',
            'concepto' => 'Venta de contado mayor',
            'tipodocumento' => TipoDocumento::valores()[0],
            'numerodocumento' => 'LM-01',
            'usuario_id' => $this->contador->id,
        ]);
        $this->partida->detalles()->create(['cuenta_id' => $this->caja->id, 'cargo' => 250, 'abono' => 0]);
        $this->partida->detalles()->create(['cuenta_id' => $ventas->id, 'cargo' => 0, 'abono' => 250]);
    }

    public function test_muestra_folio_con_saldo_corrido_y_enlace_a_la_partida(): void
    {
        $this->actingAs($this->contador)
            ->get(route('public.libro-mayor.index', ['cuenta_id' => $this->caja->id, 'fecha_inicio' => '2030-01-01', 'fecha_corte' => '2030-01-31']))
            ->assertOk()
            ->assertSee('Libro mayor')
            ->assertSee('Caja Mayor Prueba')
            ->assertSee('Venta de contado mayor')
            ->assertSee('$100.00')   // saldo al inicio del período
            ->assertSee('$350.00')   // saldo corrido y final
            ->assertSee('No aplica a una sola cuenta')
            ->assertSee(route('admin.partidas.show', $this->partida), false)
            ->assertSee('js/admin/libro-mayor.js', false)
            ->assertDontSee('css/admin/libro-mayor.css', false)
            ->assertSee('print:[page:libro-mayor]', false)
            ->assertDontSee('emerald-', false);
    }

    public function test_por_defecto_muestra_el_mes_actual_en_hora_de_el_salvador(): void
    {
        $servicio = new \App\Services\LibroMayorService();

        // 15/01/2030: sin fechas toma todo enero
        \Illuminate\Support\Carbon::setTestNow('2030-01-15 18:00:00');
        $mayor = $servicio->generar();
        $this->assertSame(['2030-01-01', '2030-01-31', true], [$mayor['fecha_inicio'], $mayor['fecha_corte'], $mayor['es_mes_actual']]);

        // 31/01/2030 a las 11:30 p. m. en El Salvador ya es 01/02 en UTC: debe seguir siendo enero
        \Illuminate\Support\Carbon::setTestNow(\Illuminate\Support\Carbon::parse('2030-02-01 05:30:00', 'UTC'));
        $mayor = $servicio->generar();
        $this->assertSame(['2030-01-01', '2030-01-31'], [$mayor['fecha_inicio'], $mayor['fecha_corte']]);

        // Solo «hasta»: desde el 1 de ese mes. Solo «desde»: hasta el fin del mes actual
        $this->assertSame('2029-11-01', $servicio->generar(null, null, '2029-11-20')['fecha_inicio']);
        $this->assertSame('2030-01-31', $servicio->generar(null, '2029-12-10')['fecha_corte']);
        $this->assertFalse($servicio->generar(null, '2029-12-10')['es_mes_actual']);

        // La vista y las exportaciones sin parámetros usan el mes actual
        \Illuminate\Support\Carbon::setTestNow('2030-01-20 12:00:00');
        $this->actingAs($this->contador)
            ->get(route('public.libro-mayor.index'))
            ->assertOk()
            ->assertSee('Mes actual:')
            ->assertSee('del 01/01/2030 al 31/01/2030')
            ->assertSee('Venta de contado mayor');
        $this->get(route('public.libro-mayor.csv'))->assertOk();

        \Illuminate\Support\Carbon::setTestNow();
    }

    public function test_sin_filtro_verifica_sumas_iguales_y_exporta(): void
    {
        $this->actingAs($this->contador)
            ->get(route('public.libro-mayor.index', ['fecha_inicio' => '2030-01-01', 'fecha_corte' => '2030-01-31', 'solo_actividad' => 1]))
            ->assertOk()
            ->assertSee('Cuadra')
            ->assertSee('Ventas Mayor Prueba');

        $parametros = ['fecha_inicio' => '2030-01-01', 'fecha_corte' => '2030-01-31'];
        $this->get(route('public.libro-mayor.csv', $parametros))->assertOk();
        $this->get(route('public.libro-mayor.excel', $parametros))->assertOk();
    }
}
