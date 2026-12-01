<?php

namespace Database\Seeders;

use App\Models\Cuenta;
use App\Models\Partida;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Partidas contables de 4Seasons (Sucursal Usulután) de septiembre a noviembre de 2026.
*/
class PartidaSeeder extends Seeder
{
    public function run(): void
    {
        $usuario = User::query()->first()
            ?? User::factory()->create([
                'name' => 'Administrador 4Seasons',
                'email' => 'admin@4seasons.com.sv',
                'password' => bcrypt('password'),
            ]);

        $cuentas = Cuenta::pluck('id', 'codigo');

        $partidas = [
            [
                'fecha' => '2026-09-04',
                'concepto' => 'Compra de mercadería (prendas) a crédito 30 días, proveedor nacional',
                'tipodocumento' => 'Comprobante de Crédito Fiscal',
                'numerodocumento' => 'CCF-202609-01',
                'detalles' => [
                    ['1103', 2600.00, 0],
                    ['1104', 338.00, 0],
                    ['2101', 0, 2938.00],
                ],
            ],
            [
                'fecha' => '2026-09-07',
                'concepto' => 'Ventas al contado del 01 al 07 de septiembre (efectivo y tarjeta/transferencia) con IVA incluido',
                'tipodocumento' => 'Factura',
                'numerodocumento' => 'VTA-202609-S1',
                'detalles' => [
                    ['110101', 1816.04, 0],
                    ['110102', 1210.70, 0],
                    ['5101', 0, 2678.53],
                    ['2103', 0, 348.21],
                ],
            ],
            [
                'fecha' => '2026-09-07',
                'concepto' => 'Remesa de efectivo de las ventas del 01 al 07 de septiembre a la cuenta bancaria',
                'tipodocumento' => 'Recibo',
                'numerodocumento' => 'REM-202609-S1',
                'detalles' => [
                    ['110102', 1816.04, 0],
                    ['110101', 0, 1816.04],
                ],
            ],
            [
                'fecha' => '2026-09-10',
                'concepto' => 'Pago a proveedores del saldo inicial de cuentas por pagar',
                'tipodocumento' => 'Cheque',
                'numerodocumento' => 'CHQ-202609-01',
                'detalles' => [
                    ['2101', 3200.00, 0],
                    ['110102', 0, 3200.00],
                ],
            ],
            [
                'fecha' => '2026-09-14',
                'concepto' => 'Ventas al contado del 08 al 14 de septiembre (efectivo y tarjeta/transferencia) con IVA incluido',
                'tipodocumento' => 'Factura',
                'numerodocumento' => 'VTA-202609-S2',
                'detalles' => [
                    ['110101', 1828.59, 0],
                    ['110102', 1219.06, 0],
                    ['5101', 0, 2697.04],
                    ['2103', 0, 350.61],
                ],
            ],
            [
                'fecha' => '2026-09-14',
                'concepto' => 'Remesa de efectivo de las ventas del 08 al 14 de septiembre a la cuenta bancaria',
                'tipodocumento' => 'Recibo',
                'numerodocumento' => 'REM-202609-S2',
                'detalles' => [
                    ['110102', 1828.59, 0],
                    ['110101', 0, 1828.59],
                ],
            ],
            [
                'fecha' => '2026-09-18',
                'concepto' => 'Compra de mercadería (prendas) a crédito 30 días, proveedor nacional',
                'tipodocumento' => 'Comprobante de Crédito Fiscal',
                'numerodocumento' => 'CCF-202609-02',
                'detalles' => [
                    ['1103', 1600.00, 0],
                    ['1104', 208.00, 0],
                    ['2101', 0, 1808.00],
                ],
            ],
            [
                'fecha' => '2026-09-21',
                'concepto' => 'Ventas al contado del 15 al 21 de septiembre (efectivo y tarjeta/transferencia) con IVA incluido',
                'tipodocumento' => 'Factura',
                'numerodocumento' => 'VTA-202609-S3',
                'detalles' => [
                    ['110101', 1467.05, 0],
                    ['110102', 978.03, 0],
                    ['5101', 0, 2163.79],
                    ['2103', 0, 281.29],
                ],
            ],
            [
                'fecha' => '2026-09-21',
                'concepto' => 'Remesa de efectivo de las ventas del 15 al 21 de septiembre a la cuenta bancaria',
                'tipodocumento' => 'Recibo',
                'numerodocumento' => 'REM-202609-S3',
                'detalles' => [
                    ['110102', 1467.05, 0],
                    ['110101', 0, 1467.05],
                ],
            ],
            [
                'fecha' => '2026-09-30',
                'concepto' => 'Ventas al contado del 22 al 30 de septiembre (efectivo y tarjeta/transferencia) con IVA incluido',
                'tipodocumento' => 'Factura',
                'numerodocumento' => 'VTA-202609-S4',
                'detalles' => [
                    ['110101', 1682.29, 0],
                    ['110102', 1121.52, 0],
                    ['5101', 0, 2481.25],
                    ['2103', 0, 322.56],
                ],
            ],
            [
                'fecha' => '2026-09-30',
                'concepto' => 'Remesa de efectivo de las ventas del 22 al 30 de septiembre a la cuenta bancaria',
                'tipodocumento' => 'Recibo',
                'numerodocumento' => 'REM-202609-S4',
                'detalles' => [
                    ['110102', 1682.29, 0],
                    ['110101', 0, 1682.29],
                ],
            ],
            [
                'fecha' => '2026-09-30',
                'concepto' => 'Pago de gastos de operación de septiembre (sin desglose: planillas, publicidad, alquiler, servicios, papelería)',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'GST-202609',
                'detalles' => [
                    ['4201', 2170.00, 0],
                    ['4202', 852.00, 0],
                    ['110102', 0, 3022.00],
                ],
            ],
            [
                'fecha' => '2026-09-30',
                'concepto' => 'Comisiones por cobros con tarjeta y servicios bancarios de septiembre',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'COM-202609',
                'detalles' => [
                    ['4301', 113.23, 0],
                    ['110102', 0, 113.23],
                ],
            ],
            [
                'fecha' => '2026-09-30',
                'concepto' => 'Depreciación mensual del mobiliario y equipo (septiembre)',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'DEP-202609',
                'detalles' => [
                    ['4202', 200.00, 0],
                    ['1202', 0, 200.00],
                ],
            ],
            [
                'fecha' => '2026-09-30',
                'concepto' => 'Provisión CLUB4 CashBack (2% de las ventas netas de septiembre)',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'CBK-202609',
                'detalles' => [
                    ['4201', 200.41, 0],
                    ['2113', 0, 200.41],
                ],
            ],
            [
                'fecha' => '2026-09-30',
                'concepto' => 'Costo de ventas de septiembre (costo de la mercadería vendida según reporte de utilidades)',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'CVT-202609',
                'detalles' => [
                    ['4101', 4120.89, 0],
                    ['1103', 0, 4120.89],
                ],
            ],
            [
                'fecha' => '2026-09-30',
                'concepto' => 'Pago a cuenta de ISR de septiembre (1.75% de los ingresos del mes)',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'PAC-202609',
                'detalles' => [
                    ['1108', 175.36, 0],
                    ['2107', 0, 175.36],
                ],
            ],
            [
                'fecha' => '2026-09-30',
                'concepto' => 'Liquidación de IVA de septiembre: débito fiscal contra crédito fiscal',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'IVA-202609',
                'detalles' => [
                    ['2103', 1302.67, 0],
                    ['1104', 0, 546.00],
                    ['2104', 0, 756.67],
                ],
            ],
            [
                'fecha' => '2026-10-05',
                'concepto' => 'Pago a proveedor de la compra CCF-202609-01 (crédito 30 días)',
                'tipodocumento' => 'Cheque',
                'numerodocumento' => 'CHQ-202610-02',
                'detalles' => [
                    ['2101', 2938.00, 0],
                    ['110102', 0, 2938.00],
                ],
            ],
            [
                'fecha' => '2026-10-06',
                'concepto' => 'Compra de mercadería (prendas) a crédito 30 días, proveedor nacional',
                'tipodocumento' => 'Comprobante de Crédito Fiscal',
                'numerodocumento' => 'CCF-202610-01',
                'detalles' => [
                    ['1103', 2700.00, 0],
                    ['1104', 351.00, 0],
                    ['2101', 0, 3051.00],
                ],
            ],
            [
                'fecha' => '2026-10-07',
                'concepto' => 'Ventas al contado del 01 al 07 de octubre (efectivo y tarjeta/transferencia) con IVA incluido',
                'tipodocumento' => 'Factura',
                'numerodocumento' => 'VTA-202610-S1',
                'detalles' => [
                    ['110101', 1561.08, 0],
                    ['110102', 1040.72, 0],
                    ['5101', 0, 2302.48],
                    ['2103', 0, 299.32],
                ],
            ],
            [
                'fecha' => '2026-10-07',
                'concepto' => 'Remesa de efectivo de las ventas del 01 al 07 de octubre a la cuenta bancaria',
                'tipodocumento' => 'Recibo',
                'numerodocumento' => 'REM-202610-S1',
                'detalles' => [
                    ['110102', 1561.08, 0],
                    ['110101', 0, 1561.08],
                ],
            ],
            [
                'fecha' => '2026-10-09',
                'concepto' => 'Pago del pago a cuenta de ISR de septiembre',
                'tipodocumento' => 'Recibo',
                'numerodocumento' => 'PAC-202609-P',
                'detalles' => [
                    ['2107', 175.36, 0],
                    ['110102', 0, 175.36],
                ],
            ],
            [
                'fecha' => '2026-10-14',
                'concepto' => 'Ventas al contado del 08 al 14 de octubre (efectivo y tarjeta/transferencia) con IVA incluido',
                'tipodocumento' => 'Factura',
                'numerodocumento' => 'VTA-202610-S2',
                'detalles' => [
                    ['110101', 1431.52, 0],
                    ['110102', 954.34, 0],
                    ['5101', 0, 2111.38],
                    ['2103', 0, 274.48],
                ],
            ],
            [
                'fecha' => '2026-10-14',
                'concepto' => 'Remesa de efectivo de las ventas del 08 al 14 de octubre a la cuenta bancaria',
                'tipodocumento' => 'Recibo',
                'numerodocumento' => 'REM-202610-S2',
                'detalles' => [
                    ['110102', 1431.52, 0],
                    ['110101', 0, 1431.52],
                ],
            ],
            [
                'fecha' => '2026-10-14',
                'concepto' => 'Pago de IVA de septiembre (declaración F07)',
                'tipodocumento' => 'Recibo',
                'numerodocumento' => 'IVA-202609-P',
                'detalles' => [
                    ['2104', 756.67, 0],
                    ['110102', 0, 756.67],
                ],
            ],
            [
                'fecha' => '2026-10-19',
                'concepto' => 'Pago a proveedor de la compra CCF-202609-02 (crédito 30 días)',
                'tipodocumento' => 'Cheque',
                'numerodocumento' => 'CHQ-202610-03',
                'detalles' => [
                    ['2101', 1808.00, 0],
                    ['110102', 0, 1808.00],
                ],
            ],
            [
                'fecha' => '2026-10-20',
                'concepto' => 'Compra de mercadería (prendas) a crédito 30 días, proveedor nacional',
                'tipodocumento' => 'Comprobante de Crédito Fiscal',
                'numerodocumento' => 'CCF-202610-02',
                'detalles' => [
                    ['1103', 1800.00, 0],
                    ['1104', 234.00, 0],
                    ['2101', 0, 2034.00],
                ],
            ],
            [
                'fecha' => '2026-10-21',
                'concepto' => 'Ventas al contado del 15 al 21 de octubre (efectivo y tarjeta/transferencia) con IVA incluido',
                'tipodocumento' => 'Factura',
                'numerodocumento' => 'VTA-202610-S3',
                'detalles' => [
                    ['110101', 1542.28, 0],
                    ['110102', 1028.19, 0],
                    ['5101', 0, 2274.75],
                    ['2103', 0, 295.72],
                ],
            ],
            [
                'fecha' => '2026-10-21',
                'concepto' => 'Remesa de efectivo de las ventas del 15 al 21 de octubre a la cuenta bancaria',
                'tipodocumento' => 'Recibo',
                'numerodocumento' => 'REM-202610-S3',
                'detalles' => [
                    ['110102', 1542.28, 0],
                    ['110101', 0, 1542.28],
                ],
            ],
            [
                'fecha' => '2026-10-31',
                'concepto' => 'Ventas al contado del 22 al 31 de octubre (efectivo y tarjeta/transferencia) con IVA incluido',
                'tipodocumento' => 'Factura',
                'numerodocumento' => 'VTA-202610-S4',
                'detalles' => [
                    ['110101', 2587.19, 0],
                    ['110102', 1724.79, 0],
                    ['5101', 0, 3815.91],
                    ['2103', 0, 496.07],
                ],
            ],
            [
                'fecha' => '2026-10-31',
                'concepto' => 'Remesa de efectivo de las ventas del 22 al 31 de octubre a la cuenta bancaria',
                'tipodocumento' => 'Recibo',
                'numerodocumento' => 'REM-202610-S4',
                'detalles' => [
                    ['110102', 2587.19, 0],
                    ['110101', 0, 2587.19],
                ],
            ],
            [
                'fecha' => '2026-10-31',
                'concepto' => 'Pago de gastos de operación de octubre (sin desglose: planillas, publicidad, alquiler, servicios, papelería)',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'GST-202610',
                'detalles' => [
                    ['4201', 2170.00, 0],
                    ['4202', 852.00, 0],
                    ['110102', 0, 3022.00],
                ],
            ],
            [
                'fecha' => '2026-10-31',
                'concepto' => 'Comisiones por cobros con tarjeta y servicios bancarios de octubre',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'COM-202610',
                'detalles' => [
                    ['4301', 118.70, 0],
                    ['110102', 0, 118.70],
                ],
            ],
            [
                'fecha' => '2026-10-31',
                'concepto' => 'Depreciación mensual del mobiliario y equipo (octubre)',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'DEP-202610',
                'detalles' => [
                    ['4202', 200.00, 0],
                    ['1202', 0, 200.00],
                ],
            ],
            [
                'fecha' => '2026-10-31',
                'concepto' => 'Provisión CLUB4 CashBack (2% de las ventas netas de octubre)',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'CBK-202610',
                'detalles' => [
                    ['4201', 210.09, 0],
                    ['2113', 0, 210.09],
                ],
            ],
            [
                'fecha' => '2026-10-31',
                'concepto' => 'Costo de ventas de octubre (costo de la mercadería vendida según reporte de utilidades)',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'CVT-202610',
                'detalles' => [
                    ['4101', 3930.37, 0],
                    ['1103', 0, 3930.37],
                ],
            ],
            [
                'fecha' => '2026-10-31',
                'concepto' => 'Pago a cuenta de ISR de octubre (1.75% de los ingresos del mes)',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'PAC-202610',
                'detalles' => [
                    ['1108', 183.83, 0],
                    ['2107', 0, 183.83],
                ],
            ],
            [
                'fecha' => '2026-10-31',
                'concepto' => 'Liquidación de IVA de octubre: débito fiscal contra crédito fiscal',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'IVA-202610',
                'detalles' => [
                    ['2103', 1365.59, 0],
                    ['1104', 0, 585.00],
                    ['2104', 0, 780.59],
                ],
            ],
            [
                'fecha' => '2026-11-04',
                'concepto' => 'Compra de mercadería (prendas) a crédito 30 días, proveedor nacional',
                'tipodocumento' => 'Comprobante de Crédito Fiscal',
                'numerodocumento' => 'CCF-202611-01',
                'detalles' => [
                    ['1103', 2900.00, 0],
                    ['1104', 377.00, 0],
                    ['2101', 0, 3277.00],
                ],
            ],
            [
                'fecha' => '2026-11-06',
                'concepto' => 'Pago a proveedor de la compra CCF-202610-01 (crédito 30 días)',
                'tipodocumento' => 'Cheque',
                'numerodocumento' => 'CHQ-202611-02',
                'detalles' => [
                    ['2101', 3051.00, 0],
                    ['110102', 0, 3051.00],
                ],
            ],
            [
                'fecha' => '2026-11-07',
                'concepto' => 'Ventas al contado del 01 al 07 de noviembre (efectivo y tarjeta/transferencia) con IVA incluido',
                'tipodocumento' => 'Factura',
                'numerodocumento' => 'VTA-202611-S1',
                'detalles' => [
                    ['110101', 1344.00, 0],
                    ['110102', 896.00, 0],
                    ['5101', 0, 1982.30],
                    ['2103', 0, 257.70],
                ],
            ],
            [
                'fecha' => '2026-11-07',
                'concepto' => 'Remesa de efectivo de las ventas del 01 al 07 de noviembre a la cuenta bancaria',
                'tipodocumento' => 'Recibo',
                'numerodocumento' => 'REM-202611-S1',
                'detalles' => [
                    ['110102', 1344.00, 0],
                    ['110101', 0, 1344.00],
                ],
            ],
            [
                'fecha' => '2026-11-09',
                'concepto' => 'Pago del pago a cuenta de ISR de octubre',
                'tipodocumento' => 'Recibo',
                'numerodocumento' => 'PAC-202610-P',
                'detalles' => [
                    ['2107', 183.83, 0],
                    ['110102', 0, 183.83],
                ],
            ],
            [
                'fecha' => '2026-11-14',
                'concepto' => 'Ventas al contado del 08 al 14 de noviembre (efectivo y tarjeta/transferencia) con IVA incluido',
                'tipodocumento' => 'Factura',
                'numerodocumento' => 'VTA-202611-S2',
                'detalles' => [
                    ['110101', 1162.20, 0],
                    ['110102', 774.80, 0],
                    ['5101', 0, 1714.16],
                    ['2103', 0, 222.84],
                ],
            ],
            [
                'fecha' => '2026-11-14',
                'concepto' => 'Remesa de efectivo de las ventas del 08 al 14 de noviembre a la cuenta bancaria',
                'tipodocumento' => 'Recibo',
                'numerodocumento' => 'REM-202611-S2',
                'detalles' => [
                    ['110102', 1162.20, 0],
                    ['110101', 0, 1162.20],
                ],
            ],
            [
                'fecha' => '2026-11-14',
                'concepto' => 'Pago de IVA de octubre (declaración F07)',
                'tipodocumento' => 'Recibo',
                'numerodocumento' => 'IVA-202610-P',
                'detalles' => [
                    ['2104', 780.59, 0],
                    ['110102', 0, 780.59],
                ],
            ],
            [
                'fecha' => '2026-11-16',
                'concepto' => 'Compra de mercadería (prendas) a crédito 30 días, proveedor nacional',
                'tipodocumento' => 'Comprobante de Crédito Fiscal',
                'numerodocumento' => 'CCF-202611-02',
                'detalles' => [
                    ['1103', 2000.00, 0],
                    ['1104', 260.00, 0],
                    ['2101', 0, 2260.00],
                ],
            ],
            [
                'fecha' => '2026-11-20',
                'concepto' => 'Pago a proveedor de la compra CCF-202610-02 (crédito 30 días)',
                'tipodocumento' => 'Cheque',
                'numerodocumento' => 'CHQ-202611-03',
                'detalles' => [
                    ['2101', 2034.00, 0],
                    ['110102', 0, 2034.00],
                ],
            ],
            [
                'fecha' => '2026-11-21',
                'concepto' => 'Ventas al contado del 15 al 21 de noviembre (efectivo y tarjeta/transferencia) con IVA incluido',
                'tipodocumento' => 'Factura',
                'numerodocumento' => 'VTA-202611-S3',
                'detalles' => [
                    ['110101', 2449.12, 0],
                    ['110102', 1632.75, 0],
                    ['5101', 0, 3612.27],
                    ['2103', 0, 469.60],
                ],
            ],
            [
                'fecha' => '2026-11-21',
                'concepto' => 'Remesa de efectivo de las ventas del 15 al 21 de noviembre a la cuenta bancaria',
                'tipodocumento' => 'Recibo',
                'numerodocumento' => 'REM-202611-S3',
                'detalles' => [
                    ['110102', 2449.12, 0],
                    ['110101', 0, 2449.12],
                ],
            ],
            [
                'fecha' => '2026-11-23',
                'concepto' => 'Compra de mercadería (prendas) a crédito 30 días, proveedor nacional',
                'tipodocumento' => 'Comprobante de Crédito Fiscal',
                'numerodocumento' => 'CCF-202611-03',
                'detalles' => [
                    ['1103', 530.64, 0],
                    ['1104', 68.98, 0],
                    ['2101', 0, 599.62],
                ],
            ],
            [
                'fecha' => '2026-11-30',
                'concepto' => 'Ventas al contado del 22 al 30 de noviembre (efectivo y tarjeta/transferencia) con IVA incluido',
                'tipodocumento' => 'Factura',
                'numerodocumento' => 'VTA-202611-S4',
                'detalles' => [
                    ['110101', 4771.43, 0],
                    ['110102', 3180.96, 0],
                    ['5101', 0, 7037.61],
                    ['2103', 0, 914.78],
                ],
            ],
            [
                'fecha' => '2026-11-30',
                'concepto' => 'Remesa de efectivo de las ventas del 22 al 30 de noviembre a la cuenta bancaria',
                'tipodocumento' => 'Recibo',
                'numerodocumento' => 'REM-202611-S4',
                'detalles' => [
                    ['110102', 4771.43, 0],
                    ['110101', 0, 4771.43],
                ],
            ],
            [
                'fecha' => '2026-11-30',
                'concepto' => 'Pago de gastos de operación de noviembre (sin desglose: planillas, publicidad, alquiler, servicios, papelería)',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'GST-202611',
                'detalles' => [
                    ['4201', 2420.00, 0],
                    ['4202', 852.00, 0],
                    ['110102', 0, 3272.00],
                ],
            ],
            [
                'fecha' => '2026-11-30',
                'concepto' => 'Comisiones por cobros con tarjeta y servicios bancarios de noviembre',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'COM-202611',
                'detalles' => [
                    ['4301', 162.11, 0],
                    ['110102', 0, 162.11],
                ],
            ],
            [
                'fecha' => '2026-11-30',
                'concepto' => 'Depreciación mensual del mobiliario y equipo (noviembre)',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'DEP-202611',
                'detalles' => [
                    ['4202', 200.00, 0],
                    ['1202', 0, 200.00],
                ],
            ],
            [
                'fecha' => '2026-11-30',
                'concepto' => 'Provisión CLUB4 CashBack (2% de las ventas netas de noviembre)',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'CBK-202611',
                'detalles' => [
                    ['4201', 286.93, 0],
                    ['2113', 0, 286.93],
                ],
            ],
            [
                'fecha' => '2026-11-30',
                'concepto' => 'Costo de ventas de noviembre (costo de la mercadería vendida según reporte de utilidades)',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'CVT-202611',
                'detalles' => [
                    ['4101', 4699.50, 0],
                    ['1103', 0, 4699.50],
                ],
            ],
            [
                'fecha' => '2026-11-30',
                'concepto' => 'Pago a cuenta de ISR de noviembre (1.75% de los ingresos del mes)',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'PAC-202611',
                'detalles' => [
                    ['1108', 251.06, 0],
                    ['2107', 0, 251.06],
                ],
            ],
            [
                'fecha' => '2026-11-30',
                'concepto' => 'Liquidación de IVA de noviembre: débito fiscal contra crédito fiscal',
                'tipodocumento' => 'Otro',
                'numerodocumento' => 'IVA-202611',
                'detalles' => [
                    ['2103', 1864.92, 0],
                    ['1104', 0, 705.98],
                    ['2104', 0, 1158.94],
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

        // Si la base ya tenía las partidas de prueba anteriores, se borran las que sobren
        Partida::where('asiento', '>', count($partidas))->get()->each(function (Partida $sobrante) {
            $sobrante->detalles()->delete();
            $sobrante->delete();
        });
    }
}