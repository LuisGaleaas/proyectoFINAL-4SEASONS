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

class LibroDiarioTest extends TestCase
{
    use DatabaseTransactions;

    private User $contador;
    private Partida $enero;
    private Partida $marzo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->contador = User::create([
            'name' => 'Contador Diario',
            'email' => 'libro.diario@4seasons.test',
            'password' => Hash::make('Contabilidad123!'),
            'role' => 'contador',
        ]);

        $caja = Cuenta::create(['codigo' => 'LD-1101', 'cuenta' => 'Caja Diario Prueba', 'saldo' => 0, 'tipocuenta' => TipoCuenta::ActivoCorriente->value, 'tiposaldo' => 'Deudor']);
        $ventas = Cuenta::create(['codigo' => 'LD-5101', 'cuenta' => 'Ventas Diario Prueba', 'saldo' => 0, 'tipocuenta' => TipoCuenta::Ventas->value, 'tiposaldo' => 'Acreedor']);

        $this->enero = Partida::create([
            'asiento' => 990001, 'fecha' => '2031-01-10', 'concepto' => 'Venta de enero diario',
            'tipodocumento' => TipoDocumento::valores()[0], 'numerodocumento' => 'LD-01',
            'usuario_id' => $this->contador->id,
        ]);
        $this->enero->detalles()->create(['cuenta_id' => $caja->id, 'cargo' => 300, 'abono' => 0]);
        $this->enero->detalles()->create(['cuenta_id' => $ventas->id, 'cargo' => 0, 'abono' => 300]);

        $this->marzo = Partida::create([
            'asiento' => 990002, 'fecha' => '2031-03-05', 'concepto' => 'Venta de marzo diario',
            'tipodocumento' => TipoDocumento::valores()[0], 'numerodocumento' => 'LD-02',
            'usuario_id' => $this->contador->id,
        ]);
        $this->marzo->detalles()->create(['cuenta_id' => $caja->id, 'cargo' => 125.50, 'abono' => 0]);
        $this->marzo->detalles()->create(['cuenta_id' => $ventas->id, 'cargo' => 0, 'abono' => 125.50]);
    }

    private function diario(array $filtros = [])
    {
        return $this->actingAs($this->contador)->get(route('admin.partidas.libro-diario', $filtros));
    }

    public function test_respeta_el_filtro_de_fechas(): void
    {
        $this->diario(['fecha_inicio' => '2031-01-01', 'fecha_fin' => '2031-01-31'])
            ->assertOk()
            ->assertSee('Libro diario')
            ->assertSee('Venta de enero diario')
            ->assertDontSee('Venta de marzo diario')
            ->assertSee('del 01/01/2031 al 31/01/2031');
    }

    public function test_respeta_el_filtro_de_asiento(): void
    {
        $this->diario(['asiento' => 990002])
            ->assertOk()
            ->assertSee('Venta de marzo diario')
            ->assertDontSee('Venta de enero diario')
            ->assertSee('asiento #990002');
    }

    public function test_sin_filtro_muestra_todas_las_partidas_y_las_suma(): void
    {
        $this->diario()
            ->assertOk()
            ->assertSee('Venta de enero diario')
            ->assertSee('Venta de marzo diario')
            ->assertSee('Todas las partidas registradas')
            ->assertSee('Sumas iguales del libro diario')
            ->assertSee('Los cargos y los abonos cuadran.');
    }

    public function test_las_partidas_salen_en_orden_cronologico(): void
    {
        $html = $this->diario()->assertOk()->getContent();

        $this->assertLessThan(
            strpos($html, 'Venta de marzo diario'),
            strpos($html, 'Venta de enero diario'),
            'El libro diario debe ir de la fecha más antigua a la más reciente.'
        );
    }

    public function test_cada_partida_lleva_su_fila_de_totales(): void
    {
        $this->diario(['asiento' => 990001])
            ->assertOk()
            ->assertSee('Totales de la partida #990001')
            ->assertSee('$300.00');
    }

    public function test_un_filtro_invalido_no_rompe_la_vista(): void
    {
        // Igual que el listado: un filtro inválido se ignora y se muestran todas.
        $this->diario(['fecha_inicio' => 'no-es-fecha'])
            ->assertOk()
            ->assertSee('Venta de enero diario')
            ->assertSee('Venta de marzo diario');
    }

    public function test_un_filtro_sin_resultados_avisa_en_lugar_de_fallar(): void
    {
        $this->diario(['asiento' => 123456])
            ->assertOk()
            ->assertSee('No hay partidas que coincidan con el filtro aplicado.');
    }

    public function test_carga_los_estilos_y_el_script_de_impresion(): void
    {
        $this->diario()
            ->assertOk()
            ->assertSee('print:[page:libro-diario]', false)
            ->assertSee('js/admin/contables/partidas/libro-diario.js', false);
    }

    public function test_el_registro_muestra_el_boton_con_el_filtro_puesto(): void
    {
        $this->actingAs($this->contador)
            ->get(route('admin.partidas.index', ['fecha_inicio' => '2031-01-01', 'fecha_fin' => '2031-01-31']))
            ->assertOk()
            ->assertSee('Libro diario (PDF)')
            ->assertSee(route('admin.partidas.libro-diario', ['fecha_inicio' => '2031-01-01', 'fecha_fin' => '2031-01-31', 'imprimir' => 1]));
    }

    public function test_un_visitante_sin_sesion_no_puede_verlo(): void
    {
        $this->get(route('admin.partidas.libro-diario'))->assertRedirect(route('login'));
    }
}
