<?php

namespace Database\Seeders;

use App\Models\Cuenta;
use App\Models\Partida;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Partidas contables oficiales del período base (noviembre de 2026: P-01 a P-09)
 * de 4Seasons (Sucursal Usulután) — Sumas iguales del Libro Diario: $113,682.00.
 */
class PartidaSeeder extends Seeder
{
    public function run(): void
    {
        $usuario = User::where('email', 'contador@4seasons.com')->first()
            ?? User::query()->first()
            ?? User::factory()->create([
                'name' => 'Contador 4Seasons',
                'email' => 'contador@4seasons.com',
                'password' => bcrypt('contable123'),
            ]);

        $cuentas = Cuenta::pluck('id', 'codigo');

        $partidas = [
            // P-01: Asiento de apertura ($65,000.00)
            [
                'fecha' => '2026-11-01',
                'concepto' => 'ASIENTO DE APERTURA DEL PERIODO — Registro de saldos iniciales reales de Sucursal Usulután',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'P-01',
                'detalles' => [
                    ['110102', 3000.00, 0],
                    ['1103', 50000.00, 0],
                    ['120105', 12000.00, 0],
                    ['2101', 0, 12000.00],
                    ['3101', 0, 53000.00],
                ],
            ],
            // P-02: Ingresos operativos del mes ($12,570.00)
            [
                'fecha' => '2026-11-15',
                'concepto' => 'INGRESOS OPERATIVOS DEL MES — Netos de IVA ($12,500.00 prendas + 14 envíos × $5.00 = $70.00)',
                'tipodocumento' => 'Factura',
                'numerodocumento' => 'P-02',
                'detalles' => [
                    ['110102', 12570.00, 0],
                    ['5101', 0, 12570.00],
                ],
            ],
            // P-03: Costo de mercadería vendida 60% ($7,500.00)
            [
                'fecha' => '2026-11-15',
                'concepto' => 'COSTO DE MERCADERÍA VENDIDA (60%) — Descarga de inventario vendido sobre $12,500.00',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'P-03',
                'detalles' => [
                    ['4101', 7500.00, 0],
                    ['1103', 0, 7500.00],
                ],
            ],
            // P-04: Pago de gastos operativos del mes ($3,022.00)
            [
                'fecha' => '2026-11-28',
                'concepto' => 'PAGO DE GASTOS OPERATIVOS DEL MES — Planilla, 14 envíos C807, publicidad web, alquiler y servicios básicos',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'P-04',
                'detalles' => [
                    ['420101', 1600.00, 0],
                    ['420113', 70.00, 0],
                    ['420114', 500.00, 0],
                    ['420212', 602.00, 0],
                    ['420208', 250.00, 0],
                    ['110102', 0, 3022.00],
                ],
            ],
            // P-05: Ajuste provisión CLUB4 CashBack 2% ($250.00)
            [
                'fecha' => '2026-11-30',
                'concepto' => 'AJUSTE PROVISIÓN CLUB4 CASHBACK (2%) — Provisión mensual de fidelización sobre $12,500.00',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'P-05',
                'detalles' => [
                    ['420115', 250.00, 0],
                    ['2110', 0, 250.00],
                ],
            ],
            // P-06: Ajuste depreciación mensual de mobiliario ($200.00)
            [
                'fecha' => '2026-11-30',
                'concepto' => 'AJUSTE DEPRECIACIÓN MENSUAL DE MOBILIARIO — Cuota mensual Línea Recta ($12,000.00 / 60 meses)',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'P-06',
                'detalles' => [
                    ['420223', 200.00, 0],
                    ['1202', 0, 200.00],
                ],
            ],
            // P-07: Cierre de cuentas de resultado acreedoras ($12,570.00)
            [
                'fecha' => '2026-11-30',
                'concepto' => 'CIERRE DE CUENTAS DE RESULTADO ACREEDORAS — Liquidación de ingresos operativos contra Pérdidas o Ganancias',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'P-07',
                'detalles' => [
                    ['5101', 12570.00, 0],
                    ['6101', 0, 12570.00],
                ],
            ],
            // P-08: Cierre de cuentas de resultado deudoras ($10,972.00)
            [
                'fecha' => '2026-11-30',
                'concepto' => 'CIERRE DE CUENTAS DE RESULTADO DEUDORAS — Liquidación de costos y gastos operativos del período',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'P-08',
                'detalles' => [
                    ['6101', 10972.00, 0],
                    ['4101', 0, 7500.00],
                    ['420101', 0, 1600.00],
                    ['420113', 0, 70.00],
                    ['420114', 0, 500.00],
                    ['420115', 0, 250.00],
                    ['420212', 0, 602.00],
                    ['420208', 0, 250.00],
                    ['420223', 0, 200.00],
                ],
            ],
            // P-09: Reserva Legal 7%, ISR 25% y Utilidad del Ejercicio ($1,598.00)
            [
                'fecha' => '2026-11-30',
                'concepto' => 'RESERVA LEGAL, ISR Y UTILIDAD DEL EJERCICIO — Reserva Legal 7% ($111.86), ISR 25% ($371.54) y Utilidad Neta ($1,114.60)',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'P-09',
                'detalles' => [
                    ['6101', 1598.00, 0],
                    ['3102', 0, 111.86],
                    ['2108', 0, 371.54],
                    ['3103', 0, 1114.60],
                ],
            ],
        ];

        foreach ($partidas as $indice => $datos) {
            $asiento = $indice + 1;

            $partida = Partida::updateOrCreate(
                ['asiento' => $asiento],
                [
                    'fecha' => $datos['fecha'],
                    'concepto' => $datos['concepto'],
                    'tipodocumento' => $datos['tipodocumento'],
                    'numerodocumento' => $datos['numerodocumento'],
                    'usuario_id' => $usuario->id,
                ]
            );

            $partida->detalles()->delete();

            $totalCargo = 0;
            $totalAbono = 0;

            foreach ($datos['detalles'] as [$codigo, $cargo, $abono]) {
                if (! isset($cuentas[$codigo])) {
                    throw new RuntimeException("La cuenta {$codigo} no existe. Ejecuta CuentaSeeder primero.");
                }

                $partida->detalles()->create([
                    'cuenta_id' => $cuentas[$codigo],
                    'cargo' => $cargo,
                    'abono' => $abono,
                ]);

                $totalCargo += $cargo;
                $totalAbono += $abono;
            }

            if (abs($totalCargo - $totalAbono) > 0.004) {
                throw new RuntimeException("La partida {$asiento} no cuadra (cargos {$totalCargo} / abonos {$totalAbono}).");
            }
        }

        // Eliminar cualquier partida excedente de versiones anteriores
        Partida::where('asiento', '>', count($partidas))->get()->each(function (Partida $sobrante) {
            $sobrante->detalles()->delete();
            $sobrante->delete();
        });
    }
}
