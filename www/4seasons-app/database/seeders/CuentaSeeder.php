<?php

namespace Database\Seeders;

use App\Enums\TipoCuenta;
use App\Models\Cuenta;
use Illuminate\Database\Seeder;

/**
 * Catálogo oficial de cuentas de 4Seasons (Sucursal Usulután).
 * Los saldos iniciales reales del período base se registran mediante el Asiento de Apertura (P-01).
 */
class CuentaSeeder extends Seeder
{
    public function run(): void
    {
        $cuentas = [
            // ACTIVO CORRIENTE
            ['110101', 'Caja General', 0.00, TipoCuenta::ActivoCorriente, 'Deudor'],
            ['110102', 'Bancos', 0.00, TipoCuenta::ActivoCorriente, 'Deudor'],
            ['110201', 'Clientes', 0.00, TipoCuenta::ActivoCorriente, 'Deudor'],
            ['1103', 'Inventario de Mercadería', 0.00, TipoCuenta::ActivoCorriente, 'Deudor'],
            ['1104', 'Crédito Fiscal IVA', 0.00, TipoCuenta::ActivoCorriente, 'Deudor'],
            ['1105', 'Remanente de IVA', 0.00, TipoCuenta::ActivoCorriente, 'Deudor'],
            ['1106', 'Retención IVA 1% (a favor)', 0.00, TipoCuenta::ActivoCorriente, 'Deudor'],
            ['1107', 'Percepción IVA 1% (a favor)', 0.00, TipoCuenta::ActivoCorriente, 'Deudor'],
            ['1108', 'Anticipo a Cuenta', 0.00, TipoCuenta::ActivoCorriente, 'Deudor'],
            ['110901', 'Pagos por Anticipado - Papelería y Útiles', 0.00, TipoCuenta::ActivoCorriente, 'Deudor'],
            ['110902', 'Pagos por Anticipado - Alquiler', 0.00, TipoCuenta::ActivoCorriente, 'Deudor'],
            ['110903', 'Pagos por Anticipado - Seguros', 0.00, TipoCuenta::ActivoCorriente, 'Deudor'],
            ['110904', 'Pagos por Anticipado - Publicidad', 0.00, TipoCuenta::ActivoCorriente, 'Deudor'],

            // ACTIVO NO CORRIENTE
            ['120101', 'Terrenos', 0.00, TipoCuenta::ActivoNoCorriente, 'Deudor'],
            ['120102', 'Edificaciones', 0.00, TipoCuenta::ActivoNoCorriente, 'Deudor'],
            ['120103', 'Maquinaria', 0.00, TipoCuenta::ActivoNoCorriente, 'Deudor'],
            ['120104', 'Equipo de Transporte', 0.00, TipoCuenta::ActivoNoCorriente, 'Deudor'],
            ['120105', 'Mobiliario y Equipo', 0.00, TipoCuenta::ActivoNoCorriente, 'Deudor'],
            ['1202', 'Depreciación Acumulada', 0.00, TipoCuenta::ActivoNoCorriente, 'Acreedor'],
            ['120301', 'Software', 0.00, TipoCuenta::ActivoNoCorriente, 'Deudor'],
            ['1204', 'Amortización Acumulada', 0.00, TipoCuenta::ActivoNoCorriente, 'Acreedor'],

            // PASIVO CORRIENTE
            ['2101', 'Proveedores', 0.00, TipoCuenta::PasivoCorriente, 'Acreedor'],
            ['2102', 'Acreedores', 0.00, TipoCuenta::PasivoCorriente, 'Acreedor'],
            ['2103', 'Débito Fiscal IVA', 0.00, TipoCuenta::PasivoCorriente, 'Acreedor'],
            ['2104', 'IVA por Pagar', 0.00, TipoCuenta::PasivoCorriente, 'Acreedor'],
            ['2105', 'Retención IVA 1% (por pagar)', 0.00, TipoCuenta::PasivoCorriente, 'Acreedor'],
            ['2106', 'Percepción IVA 1% (por pagar)', 0.00, TipoCuenta::PasivoCorriente, 'Acreedor'],
            ['2107', 'Pago a Cuenta por Pagar', 0.00, TipoCuenta::PasivoCorriente, 'Acreedor'],
            ['2108', 'Impuesto sobre la Renta por Pagar', 0.00, TipoCuenta::PasivoCorriente, 'Acreedor'],
            ['210901', 'Retenciones y Descuentos - ISSS 3%', 0.00, TipoCuenta::PasivoCorriente, 'Acreedor'],
            ['210902', 'Retenciones y Descuentos - AFP 7.25%', 0.00, TipoCuenta::PasivoCorriente, 'Acreedor'],
            ['210903', 'Retenciones y Descuentos - ISR', 0.00, TipoCuenta::PasivoCorriente, 'Acreedor'],
            ['2110', 'Beneficios a empleados/clientes por pagar (CLUB4 CashBack)', 0.00, TipoCuenta::PasivoCorriente, 'Acreedor'],
            ['211001', 'Beneficios a Empleados - Aporte ISSS 7.5%', 0.00, TipoCuenta::PasivoCorriente, 'Acreedor'],
            ['211002', 'Beneficios a Empleados - Aporte AFP 8.75%', 0.00, TipoCuenta::PasivoCorriente, 'Acreedor'],
            ['211101', 'Retenciones Legales - ISR 10%', 0.00, TipoCuenta::PasivoCorriente, 'Acreedor'],
            ['211102', 'Retenciones Legales - IVA 13%', 0.00, TipoCuenta::PasivoCorriente, 'Acreedor'],
            ['2112', 'Préstamo Bancario Corto Plazo', 0.00, TipoCuenta::PasivoCorriente, 'Acreedor'],

            // PASIVO NO CORRIENTE
            ['2201', 'Préstamo Bancario Largo Plazo', 0.00, TipoCuenta::PasivoNoCorriente, 'Acreedor'],

            // PATRIMONIO Y CIERRE
            ['3101', 'Capital Social', 0.00, TipoCuenta::Patrimonio, 'Acreedor'],
            ['3102', 'Reserva Legal', 0.00, TipoCuenta::Patrimonio, 'Acreedor'],
            ['3103', 'Utilidad del Presente Ejercicio', 0.00, TipoCuenta::Patrimonio, 'Acreedor'],
            ['3104', 'Utilidades Acumuladas', 0.00, TipoCuenta::Patrimonio, 'Acreedor'],
            ['6101', 'Pérdidas o Ganancias', 0.00, TipoCuenta::Patrimonio, 'Acreedor'],

            // COSTOS
            ['4101', 'Costo de Ventas', 0.00, TipoCuenta::Costos, 'Deudor'],
            ['4102', 'Compras', 0.00, TipoCuenta::Costos, 'Deudor'],
            ['4103', 'Gastos sobre Compras', 0.00, TipoCuenta::Costos, 'Deudor'],
            ['4104', 'Rebajas sobre Compras', 0.00, TipoCuenta::Costos, 'Acreedor'],
            ['4105', 'Devoluciones sobre Compras', 0.00, TipoCuenta::Costos, 'Acreedor'],
            ['4106', 'Descuentos sobre Compras', 0.00, TipoCuenta::Costos, 'Acreedor'],

            // GASTOS DE VENTA Y ADMINISTRACIÓN
            ['4201', 'Gastos de Venta', 0.00, TipoCuenta::Gastos, 'Deudor'],
            ['420101', 'Sueldos y salarios', 0.00, TipoCuenta::Gastos, 'Deudor'],
            ['420113', 'Transporte de carga Envíos C807', 0.00, TipoCuenta::Gastos, 'Deudor'],
            ['420114', 'Papelería y publicidad web', 0.00, TipoCuenta::Gastos, 'Deudor'],
            ['420115', 'Promociones CLUB4 CashBack', 0.00, TipoCuenta::Gastos, 'Deudor'],
            ['4202', 'Gastos de Administración', 0.00, TipoCuenta::Gastos, 'Deudor'],
            ['420208', 'Energía eléctrica y servicios básicos', 0.00, TipoCuenta::Gastos, 'Deudor'],
            ['420212', 'Alquiler', 0.00, TipoCuenta::Gastos, 'Deudor'],
            ['420223', 'Depreciación', 0.00, TipoCuenta::Gastos, 'Deudor'],
            ['4301', 'Gastos Financieros', 0.00, TipoCuenta::Gastos, 'Deudor'],

            // VENTAS
            ['5101', 'Ventas', 0.00, TipoCuenta::Ventas, 'Acreedor'],
            ['510102', 'Rebajas sobre Ventas', 0.00, TipoCuenta::Ventas, 'Deudor'],
            ['510103', 'Devoluciones sobre Ventas', 0.00, TipoCuenta::Ventas, 'Deudor'],
            ['510104', 'Descuentos sobre Ventas', 0.00, TipoCuenta::Ventas, 'Deudor'],
        ];

        foreach ($cuentas as [$codigo, $nombre, $saldo, $tipoCuenta, $tipoSaldo]) {
            Cuenta::updateOrCreate(
                ['codigo' => $codigo],
                [
                    'cuenta' => $nombre,
                    'saldo' => $saldo,
                    'tipocuenta' => $tipoCuenta,
                    'tiposaldo' => $tipoSaldo,
                ]
            );
        }
    }
}
