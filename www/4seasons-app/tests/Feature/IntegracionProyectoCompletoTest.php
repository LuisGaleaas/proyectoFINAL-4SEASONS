<?php

namespace Tests\Feature;

use App\Enums\TipoCuenta;
use App\Enums\TipoDocumento;
use App\Models\AlternativaInversion;
use App\Models\Cuenta;
use App\Models\Empresa;
use App\Models\EvidenciaDocumental;
use App\Models\Partida;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IntegracionProyectoCompletoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_rutas_publicas_y_proteccion_de_panel_administrativo_funcionan(): void
    {
        $this->get(route('inicio'))->assertOk()->assertSee('4Seasons');
        $this->get(route('dashboard'))->assertOk();
        $this->get(route('reemplazo'))->assertOk();
        $this->get(route('login'))->assertOk();
        $this->get('/up')->assertOk();

        // Rutas protegidas redirigen a login para visitantes no autenticados
        $this->get(route('admin.index'))->assertRedirect(route('login'));
        $this->get(route('admin.cuentas.index'))->assertRedirect(route('login'));
        $this->get(route('admin.partidas.index'))->assertRedirect(route('login'));
    }

    public function test_autenticacion_login_invalido_valido_y_logout(): void
    {
        $user = User::create([
            'name' => 'Auditor 4Seasons',
            'email' => 'auditor.e2e@4seasons.test',
            'password' => Hash::make('SecretoSeguro123!'),
        ]);

        // Intento inválido
        $this->from(route('login'))
            ->post(route('login.post'), [
                'email' => $user->email,
                'password' => 'clave-incorrecta',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();

        // Login válido
        $this->post(route('login.post'), [
            'email' => $user->email,
            'password' => 'SecretoSeguro123!',
        ])->assertRedirect(route('admin.index'));

        $this->assertAuthenticatedAs($user);

        // Logout
        $this->post(route('logout'))->assertRedirect(route('inicio'));
        $this->assertGuest();
    }

    public function test_flujo_completo_empresa_alternativa_evidencias_y_vistas_evaluacion(): void
    {
        Storage::fake('public');

        $user = User::create([
            'name' => 'Admin Ingeniería Económica',
            'email' => 'admin.iec@4seasons.test',
            'password' => Hash::make('Password123!'),
        ]);

        $this->actingAs($user);

        $empresa = Empresa::first() ?? Empresa::create([
            'nombre' => '4Seasons E2E',
            'giro' => 'Comercio de calzado y moda',
            'propietario_contacto' => 'Gerencia General',
            'telefono' => '7000-0000',
            'tasa_impuesto' => 25.00,
        ]);

        // Actualizar empresa
        $this->get(route('admin.empresas.edit', $empresa))->assertOk();
        $this->put(route('admin.empresas.update', $empresa), [
            'nombre' => $empresa->nombre,
            'giro' => $empresa->giro,
            'propietario_contacto' => $empresa->propietario_contacto,
            'telefono' => '7777-8888',
            'tasa_impuesto' => 25.00,
        ])->assertRedirect(route('admin.index'));

        $this->assertDatabaseHas('empresas', [
            'id' => $empresa->id,
            'telefono' => '7777-8888',
        ]);

        // Crear alternativa completa con costos, fuentes, varianzas y sensibilidad
        $this->get(route('admin.alternativas.create'))->assertOk();

        $storeResponse = $this->post(route('admin.alternativas.store'), [
            'empresa_id' => $empresa->id,
            'nombre' => 'Motocicleta de reparto E2E',
            'descripcion' => 'Evaluación integral de flota propia',
            'inversion_inicial' => 2600.00,
            'ingreso_anual' => 1950.00,
            'costo_operativo_anual' => 620.00,
            'valor_salvamento' => 450.00,
            'vida_util_anios' => 4,
            'tasa_tmar' => 12.00,
            'porcentaje_sensibilidad' => 15.00,
            'costos' => [
                ['concepto' => 'Combustible anual', 'monto_anual' => 420.00, 'fuente_nota' => 'Bitácora de rutas'],
                ['concepto' => 'Mantenimiento preventivo', 'monto_anual' => 200.00, 'fuente_nota' => 'Taller autorizado'],
            ],
            'fuentes' => [
                ['dato' => 'INVERSION', 'fuente_nota' => 'Proforma agencia local'],
            ],
            'varianzas' => [
                1 => ['varianza_ingreso_pct' => 0, 'varianza_costo_pct' => 0],
                2 => ['varianza_ingreso_pct' => 5, 'varianza_costo_pct' => 3],
                3 => ['varianza_ingreso_pct' => 8, 'varianza_costo_pct' => 4],
                4 => ['varianza_ingreso_pct' => 10, 'varianza_costo_pct' => 5],
            ],
        ]);

        $alternativa = AlternativaInversion::where('nombre', 'Motocicleta de reparto E2E')->firstOrFail();
        $storeResponse->assertRedirect(route('admin.alternativas.edit', $alternativa));

        $this->assertEquals(2, $alternativa->costos()->count());
        $this->assertEquals(1, $alternativa->fuentesDatos()->count());
        $this->assertEquals(4, $alternativa->varianzasAnuales()->count());
        $this->assertEquals(15.00, (float) $alternativa->porcentaje_sensibilidad);

        // Subir evidencia documental
        $archivo = UploadedFile::fake()->create('cotizacion_moto.pdf', 150, 'application/pdf');
        $this->post(route('admin.evidencias.store', $alternativa), [
            'tipo' => 'COTIZACION',
            'descripcion' => 'Cotización formal agencia',
            'archivo' => $archivo,
        ])->assertRedirect(route('admin.alternativas.edit', $alternativa));

        $evidencia = EvidenciaDocumental::where('alternativa_id', $alternativa->id)->firstOrFail();
        Storage::disk('public')->assertExists($evidencia->archivo);

        // Verificar que panel admin, dashboard y reemplazo renderizan con estos datos sin errores
        $this->get(route('admin.index'))->assertOk()->assertSee('Motocicleta de reparto E2E');
        $this->get(route('admin.alternativas.edit', $alternativa))->assertOk();
        $this->get(route('dashboard'))->assertOk()->assertSee('Motocicleta de reparto E2E');
        $this->get(route('reemplazo'))->assertOk()->assertSee('Motocicleta de reparto E2E');

        // Eliminar evidencia y alternativa
        $this->delete(route('admin.evidencias.destroy', $evidencia))
            ->assertRedirect(route('admin.alternativas.edit', $alternativa));
        $this->assertDatabaseMissing('evidencias_documentales', ['id' => $evidencia->id]);

        $this->delete(route('admin.alternativas.destroy', $alternativa))
            ->assertRedirect(route('admin.index'));
        $this->assertDatabaseMissing('alternativas_inversion', ['id' => $alternativa->id]);
    }

    public function test_modulo_contable_cuentas_y_partidas_doble_partida_funciona(): void
    {
        $user = User::create([
            'name' => 'Contador 4Seasons',
            'email' => 'contador.sic@4seasons.test',
            'password' => Hash::make('Contabilidad123!'),
        ]);

        $this->actingAs($user);

        // Crear dos cuentas contables
        $this->get(route('admin.cuentas.create'))->assertOk();

        $this->post(route('admin.cuentas.store'), [
            'codigo' => '1101-E2E',
            'cuenta' => 'Efectivo y Equivalentes E2E',
            'tipocuenta' => TipoCuenta::ActivoCorriente->value,
            'tiposaldo' => 'Deudor',
            'saldo' => 5000.00,
        ])->assertRedirect(route('admin.cuentas.index'));

        $this->post(route('admin.cuentas.store'), [
            'codigo' => '4101-E2E',
            'cuenta' => 'Ingresos por Ventas E2E',
            'tipocuenta' => TipoCuenta::Ingresos->value,
            'tiposaldo' => 'Acreedor',
            'saldo' => 0.00,
        ])->assertRedirect(route('admin.cuentas.index'));

        $cuentaCaja = Cuenta::where('codigo', '1101-E2E')->firstOrFail();
        $cuentaVentas = Cuenta::where('codigo', '4101-E2E')->firstOrFail();

        $this->get(route('admin.cuentas.index'))
            ->assertOk()
            ->assertSee('1101-E2E')
            ->assertSee('4101-E2E');

        // Rechazar partida descuadrada
        $siguienteAsiento = ((int) Partida::max('asiento')) + 500;
        $this->from(route('admin.partidas.create'))
            ->post(route('admin.partidas.store'), [
                'fecha' => '2026-11-29',
                'asiento' => $siguienteAsiento,
                'concepto' => 'Partida descuadrada de prueba',
                'tipodocumento' => TipoDocumento::Factura->value,
                'numerodocumento' => 'FAC-0099',
                'detalles' => [
                    ['cuenta_id' => $cuentaCaja->id, 'cargo' => 250.00, 'abono' => null],
                    ['cuenta_id' => $cuentaVentas->id, 'cargo' => null, 'abono' => 200.00],
                ],
            ])
            ->assertRedirect(route('admin.partidas.create'))
            ->assertSessionHasErrors('detalles');

        // Registrar partida cuadrada (principio de partida doble)
        $this->get(route('admin.partidas.create'))->assertOk();
        $this->post(route('admin.partidas.store'), [
            'fecha' => '2026-11-29',
            'asiento' => $siguienteAsiento,
            'concepto' => 'Venta al contado de calzado de temporada',
            'tipodocumento' => TipoDocumento::Factura->value,
            'numerodocumento' => 'FAC-0100',
            'detalles' => [
                ['cuenta_id' => $cuentaCaja->id, 'cargo' => 350.50, 'abono' => null],
                ['cuenta_id' => $cuentaVentas->id, 'cargo' => null, 'abono' => 350.50],
            ],
        ])->assertRedirect(route('admin.partidas.index'));

        $partida = Partida::where('asiento', $siguienteAsiento)->firstOrFail();
        $this->assertEquals(2, $partida->detalles()->count());

        $this->get(route('admin.partidas.index'))
            ->assertOk()
            ->assertSee('FAC-0100');

        // No debe permitir eliminar cuenta con movimientos asociados
        $this->delete(route('admin.cuentas.destroy', $cuentaCaja))
            ->assertRedirect(route('admin.cuentas.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('cuentas', ['id' => $cuentaCaja->id]);

        // Al eliminar la partida, luego sí permite eliminar la cuenta
        $this->delete(route('admin.partidas.destroy', $partida))
            ->assertRedirect(route('admin.partidas.index'));
        $this->assertDatabaseMissing('partidas', ['id' => $partida->id]);

        $this->delete(route('admin.cuentas.destroy', $cuentaCaja))
            ->assertRedirect(route('admin.cuentas.index'));
        $this->assertDatabaseMissing('cuentas', ['id' => $cuentaCaja->id]);
    }
}
