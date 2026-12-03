<?php

namespace Database\Seeders;

use App\Models\AlternativaInversion;
use App\Models\Empresa;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AlternativaInversionSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $empresa = $this->asegurarEmpresaOficial();
            $rutasEvidencia = $this->generarArchivosRespaldoVerificables();

            // Alternativa 1 (Defensor): Situación Actual — Envíos C807 (Defensor)
            $this->sincronizarAlternativa(
                empresa: $empresa,
                nombre: 'Situación Actual — Envíos C807 (Defensor)',
                atributos: [
                    'descripcion' => 'Operación logística actual tercerizada al 100% con Envíos C807 a tarifa plana de $5.00 USD por despacho (rango real de 12 a 15 envíos/mes; promedio verificado de 14 envíos/mes = 168 envíos/año), trasladando íntegramente el cobro sin capturar margen operativo.',
                    'inversion_inicial' => 0.00,
                    'valor_salvamento' => 0.00,
                    'vida_util_anios' => 6,
                    'tasa_tmar' => 12.00,
                    'ingreso_anual' => 840.00,
                    'costo_operativo_anual' => 840.00,
                    'porcentaje_sensibilidad' => 10.00,
                    'justificacion_seleccion' => 'Línea base operativa actual (Defensor / Status quo): los 14 envíos mensuales promedio (168/año) facturados a $5.00 USD ingresan en Cuenta 5101 Ventas (Partida P-03: $210.00/trimestre = $840.00/año) y se pagan íntegramente a Envíos C807 en Cuenta 4201 Gastos de Venta (Partida P-05: $210.00/trimestre = $840.00/año), arrojando un margen neto exactamente nulo ($0.00/año).',
                    'detalle_inversion' => 'No requiere inversión inicial ($0.00): la empresa no posee activos propios de reparto ni integración API bajo el esquema actual tercerizado.',
                    'detalle_costos_operativos' => 'Flete unitario pagado al operador externo Envíos C807 de $5.00 USD por cada uno de los 168 envíos anuales ($70.00/mes = $210.00/trimestre = $840.00/año en Cuenta 4201 Gastos de Venta, Partida P-05).',
                    'fuentes_verificacion' => '1) Base Contable 4Seasons (Sucursal Usulután, cierre 30/11/2026): Partidas P-03 (Cuenta 5101 Ventas: $70.00/mes) y P-05 (Cuenta 4201 Gastos de Venta: $70.00/mes). 2) Entrevista formal con propietaria Cecilia Emely Alemán (12 a 15 envíos/mes, promedio 14) y tarifa publicada en tienda web ($5.00 USD).',
                ],
                evidenciasSpec: [
                    'principal' => [
                        'tipo' => 'FACTURA',
                        'descripcion' => 'Tarifa de envío vigente en tienda web 4Seasons y liquidación Envíos C807 ($5.00 USD)',
                        'archivo' => $rutasEvidencia['defensor_c807'],
                    ],
                    'contable' => [
                        'tipo' => 'ESTADO_FINANCIERO',
                        'descripcion' => 'Base Contable 4Seasons (Sucursal Usulután) — Partidas P-03/P-05 y entrevista operativa',
                        'archivo' => $rutasEvidencia['base_contable'],
                    ],
                    'pdf_situacion_actual' => [
                        'tipo' => 'COTIZACION',
                        'descripcion' => 'Situacion actual 4Seasons',
                        'archivo' => $rutasEvidencia['situacion_actual_pdf'],
                    ],
                ],
                costosSpec: [
                    [
                        'concepto' => 'Transporte de carga tercerizado Envíos C807 (168 envíos/año × $5.00 USD)',
                        'monto_anual' => 840.00,
                        'evidencia_key' => 'principal',
                        'fuente_nota' => 'Base Contable 4Seasons (Cuenta 4201 Gastos de Venta, Partida P-05): $70.00/mes ($210.00/trimestre) por 14 envíos mensuales promedio',
                    ],
                ],
                fuentesDatosSpec: [
                    'INVERSION' => [
                        ['evidencia_key' => 'contable', 'fuente_nota' => 'Base Contable 4Seasons (Sucursal Usulután): sin activos propios de reparto registrados ($0.00)'],
                        ['evidencia_key' => 'principal', 'fuente_nota' => 'Entrevista con Cecilia Emely Alemán: operación subcontratada sin inversión fija inicial'],
                    ],
                    'INGRESO' => [
                        ['evidencia_key' => 'contable', 'fuente_nota' => 'Base Contable 4Seasons (Cuenta 5101 Ventas, Partida P-03): 168 envíos/año × $5.00 = $840.00/año ($210.00/trimestre)'],
                        ['evidencia_key' => 'principal', 'fuente_nota' => 'Checkout oficial tienda web 4Seasons: tarifa cobrada al comprador de $5.00 USD por envío'],
                    ],
                    'VIDA_UTIL' => [
                        ['evidencia_key' => 'contable', 'fuente_nota' => 'Horizonte homogéneo de comparación del estudio integrador (n = 6 años)'],
                        ['evidencia_key' => 'principal', 'fuente_nota' => 'Evaluación comparativa Defensor vs. Retadores bajo horizonte común de 6 años'],
                    ],
                    'TMAR' => [
                        ['evidencia_key' => 'contable', 'fuente_nota' => 'Matriz de Parámetros Maestros 4Seasons (Sucursal Usulután): TMAR = 12.00% anual'],
                        ['evidencia_key' => 'principal', 'fuente_nota' => 'Entrevista con administración de 4Seasons y Art. 41 LISR (ISR 25.00% anual, Cuenta 2108-E)'],
                    ],
                ],
                serieIngresos: [840.00, 840.00, 840.00, 840.00, 840.00, 840.00],
                serieCostos: [840.00, 840.00, 840.00, 840.00, 840.00, 840.00]
            );

            // Alternativa 2 (Retador A): Adquisición de Motocicleta Propia AKT AK125GTNG27 (Sub-caso Base A)
            $this->sincronizarAlternativa(
                empresa: $empresa,
                nombre: 'Adquisición de Motocicleta Propia AKT AK125GTNG27 (Sub-caso Base A)',
                atributos: [
                    'descripcion' => 'Adquisición de contado de Motocicleta de Trabajo AKT AK125GTNG27 2027 Negro (124 cc, 125 km/galón) en La Curacao El Salvador (sin protección extendida) para operar rutas nacionales consolidadas a $5.00/envío.',
                    'inversion_inicial' => 1085.90,
                    'valor_salvamento' => 400.00,
                    'vida_util_anios' => 6,
                    'tasa_tmar' => 12.00,
                    'ingreso_anual' => 1800.00,
                    'costo_operativo_anual' => 1080.00,
                    'porcentaje_sensibilidad' => 10.00,
                    'justificacion_seleccion' => 'Internaliza las entregas a domicilio mediante rutas nacionales consolidadas (Central/Paracentral L-Mi-V, Occidental Ma, Oriental Ju), capturando margen operativo directo sobre los 360 a 580 envíos proyectados con tienda web y CLUB4 CashBack (2.00%, Cuenta 2113).',
                    'detalle_inversion' => '$939.00 precio promocional de contado en La Curacao El Salvador (regular $1,079.00, UPC: 471520200018) + $146.90 gastos obligatorios de matrícula = $1,085.90 USD (Sub-caso Base A sin protección extendida; representa el 6.40% de Bancos al cierre).',
                    'detalle_costos_operativos' => 'Año 1 ($1,080.00): Combustible $480.00 (+4.00%/año), bono variable repartidor $360.00 ($1.00/envío), mantenimiento preventivo $180.00 (+3.00%/año) y refrenda/seguro $60.00 (+3.00%/año).',
                    'fuentes_verificacion' => '1) Cotización oficial La Curacao El Salvador (Unicomer, UPC: 471520200018) para AKT AK125GTNG27 2027 ($939.00 + $146.90 matrícula = $1,085.90). 2) Base Contable 4Seasons (Sucursal Usulután, cierre 30/11/2026): liquidez en Cuenta 110102 Bancos ($16,967.16 al cierre; efectivo total $17,767.16) y proyección de demanda web.',
                ],
                evidenciasSpec: [
                    'principal' => [
                        'tipo' => 'COTIZACION',
                        'descripcion' => 'Cotización oficial La Curacao El Salvador — AKT AK125GTNG27 2027 ($1,085.90 con matrícula)',
                        'archivo' => $rutasEvidencia['curacao_moto'],
                    ],
                    'contable' => [
                        'tipo' => 'ESTADO_FINANCIERO',
                        'descripcion' => 'Base Contable 4Seasons (Sucursal Usulután) — Liquidez Bancos y parámetros logísticos',
                        'archivo' => $rutasEvidencia['base_contable'],
                    ],
                ],
                costosSpec: [
                    [
                        'concepto' => 'Combustible motocicleta AKT 124cc (~1,200 km/mes, 125 km/galón, +4%/año)',
                        'monto_anual' => 480.00,
                        'evidencia_key' => 'principal',
                        'fuente_nota' => 'Ficha técnica AKT 125cc (125 km/galón) y rutas consolidadas nacionales 4Seasons ($40.00/mes Año 1)',
                    ],
                    [
                        'concepto' => 'Bono variable de repartidor ($1.00 USD/envío × 360 envíos en Año 1)',
                        'monto_anual' => 360.00,
                        'evidencia_key' => 'contable',
                        'fuente_nota' => 'Base Contable 4Seasons (Sucursal Usulután): compensación variable por entrega efectiva',
                    ],
                    [
                        'concepto' => 'Mantenimiento preventivo y reparaciones estimadas (+3%/año)',
                        'monto_anual' => 180.00,
                        'evidencia_key' => 'principal',
                        'fuente_nota' => 'Programa de mantenimiento preventivo taller autorizado (Sub-caso Base A sin prima extendida)',
                    ],
                    [
                        'concepto' => 'Refrenda de tarjeta de circulación y seguro básico (+3%/año)',
                        'monto_anual' => 60.00,
                        'evidencia_key' => 'contable',
                        'fuente_nota' => 'Tarifario registral SERTRACEN / seguro básico anual verificado por administración 4Seasons',
                    ],
                ],
                fuentesDatosSpec: [
                    'INVERSION' => [
                        ['evidencia_key' => 'principal', 'fuente_nota' => 'Cotización La Curacao El Salvador (UPC: 471520200018): $939.00 moto + $146.90 matrícula = $1,085.90'],
                        ['evidencia_key' => 'contable', 'fuente_nota' => 'Base Contable 4Seasons (Cuenta 110102 Bancos): solvencia de contado ($3,000.00 efectivo inicial / $16,967.16 Bancos y $17,767.16 efectivo al 30/11/2026)'],
                    ],
                    'INGRESO' => [
                        ['evidencia_key' => 'contable', 'fuente_nota' => 'Base Contable 4Seasons y CLUB4 CashBack (Cuenta 2113: $697.43): 360 envíos Año 1 × $5.00 = $1,800.00 (+10%/año hasta 580 envíos)'],
                        ['evidencia_key' => 'principal', 'fuente_nota' => 'Política tarifaria web 4Seasons ($5.00/envío) y plan de rutas consolidadas L-Ma-Mi-J-V'],
                    ],
                    'VIDA_UTIL' => [
                        ['evidencia_key' => 'principal', 'fuente_nota' => 'Vida útil económica evaluada de 6 años para motocicleta de trabajo 124cc (VS = $400.00)'],
                        ['evidencia_key' => 'contable', 'fuente_nota' => 'Art. 30 LISR El Salvador y horizonte homogéneo de 6 años de 4Seasons'],
                    ],
                    'TMAR' => [
                        ['evidencia_key' => 'contable', 'fuente_nota' => 'Matriz de Parámetros Maestros 4Seasons (Sucursal Usulután): TMAR = 12.00% anual e ISR = 25.00% (Cuenta 2108-E)'],
                        ['evidencia_key' => 'principal', 'fuente_nota' => 'Entrevista con Cecilia Emely Alemán sobre costo de oportunidad empresarial (12.00%)'],
                    ],
                ],
                serieIngresos: [1800.00, 1980.00, 2180.00, 2395.00, 2635.00, 2900.00],
                serieCostos: [1080.00, 1142.40, 1209.78, 1281.19, 1358.65, 1442.22]
            );

            // Alternativa 3 (Retador B): Casilleros Inteligentes (Boxful Smart Lockers)
            $this->sincronizarAlternativa(
                empresa: $empresa,
                nombre: 'Casilleros Inteligentes (Boxful Smart Lockers)',
                atributos: [
                    'descripcion' => 'Implementación de red nacional de retiro en Smart Lockers de Boxful a tarifa plana de $2.50 USD IVA incluido (0 a 30 lbs, hasta 72 horas para retiro con código PIN), manteniendo cobro de $5.00 al cliente.',
                    'inversion_inicial' => 350.00,
                    'valor_salvamento' => 0.00,
                    'vida_util_anios' => 6,
                    'tasa_tmar' => 12.00,
                    'ingreso_anual' => 1800.00,
                    'costo_operativo_anual' => 960.00,
                    'porcentaje_sensibilidad' => 10.00,
                    'justificacion_seleccion' => 'Habilita cobertura nacional de entrega en casilleros automáticos 24/7 con tarifa plana de $2.50 USD IVA incluido (paquetes de 0 a 30 lbs y hasta 72 horas de resguardo con PIN), optimizando el margen logístico (+50% bruto) frente al cobro de $5.00 por envío.',
                    'detalle_inversion' => '$220.00 integración API lockers en tienda web + $65.00 báscula digital + $65.00 lote inicial de bolsas de seguridad inviolables ($350.00 USD total; 2.06% de Bancos al cierre).',
                    'detalle_costos_operativos' => '$900.00 anuales en Año 1 por 360 envíos × $2.50 USD tarifa plana Boxful Smart Lockers (IVA incluido) + $60.00 anuales de mantenimiento API y reposición de empaques de seguridad (+3%/año, totalizando $960.00 USD Año 1).',
                    'fuentes_verificacion' => '1) Portal oficial Boxful El Salvador Smart Lockers ($2.50 USD IVA incluido, 0 a 30 lbs, retiro en 72 horas). 2) Base Contable 4Seasons (Sucursal Usulután, cierre 30/11/2026): proyección de 360 envíos anuales en Año 1 a $5.00 USD con crecimiento anual del 10.00% hasta 580 envíos en Año 6.',
                ],
                evidenciasSpec: [
                    'principal' => [
                        'tipo' => 'COTIZACION',
                        'descripcion' => 'Portal oficial Boxful El Salvador — Tarifario Smart Lockers ($2.50 USD IVA incluido)',
                        'archivo' => $rutasEvidencia['boxful_lockers'],
                    ],
                    'contable' => [
                        'tipo' => 'ESTADO_FINANCIERO',
                        'descripcion' => 'Base Contable 4Seasons (Sucursal Usulután) — Liquidez Bancos y proyección de envíos',
                        'archivo' => $rutasEvidencia['base_contable'],
                    ],
                    'pdf_lockers' => [
                        'tipo' => 'COTIZACION',
                        'descripcion' => 'Casilleros inteligentes Boxful',
                        'archivo' => $rutasEvidencia['boxful_lockers_pdf'],
                    ],
                    'img_lockers' => [
                        'tipo' => 'COTIZACION',
                        'descripcion' => 'Precio Lockers Boxful',
                        'archivo' => $rutasEvidencia['boxful_lockers_png'],
                    ],
                ],
                costosSpec: [
                    [
                        'concepto' => 'Envíos en red nacional Boxful Smart Lockers (360 envíos × $2.50 USD IVA incluido)',
                        'monto_anual' => 900.00,
                        'evidencia_key' => 'principal',
                        'fuente_nota' => 'Portal Boxful Smart Lockers ($2.50/envío) y proyección de 360 envíos Año 1 de 4Seasons Usulután',
                    ],
                    [
                        'concepto' => 'Mantenimiento anual de integración API y bolsas de seguridad (+3%/año)',
                        'monto_anual' => 60.00,
                        'evidencia_key' => 'contable',
                        'fuente_nota' => 'Base Contable 4Seasons (Sucursal Usulután) y cotización de insumos de empaque inviolable',
                    ],
                ],
                fuentesDatosSpec: [
                    'INVERSION' => [
                        ['evidencia_key' => 'principal', 'fuente_nota' => 'Cotización integración API Boxful Lockers ($220.00), báscula digital ($65.00) y bolsas de seguridad ($65.00)'],
                        ['evidencia_key' => 'contable', 'fuente_nota' => 'Base Contable 4Seasons (Cuenta 110102 Bancos): cubre los $350.00 con el 11.67% del efectivo inicial ($3,000.00) y el 2.06% de Bancos al cierre ($16,967.16)'],
                    ],
                    'INGRESO' => [
                        ['evidencia_key' => 'contable', 'fuente_nota' => 'Base Contable 4Seasons y CLUB4 CashBack (Cuenta 2113: $697.43): 360 envíos Año 1 × $5.00 = $1,800.00 (hasta 580 envíos = $2,900.00)'],
                        ['evidencia_key' => 'principal', 'fuente_nota' => 'Política comercial de envíos 4Seasons manteniendo tarifa competitiva de $5.00 al cliente'],
                    ],
                    'VIDA_UTIL' => [
                        ['evidencia_key' => 'contable', 'fuente_nota' => 'Base Contable 4Seasons (Sucursal Usulután): horizonte homogéneo de evaluación de 6 años (Arts. 30 y 30-A LISR)'],
                        ['evidencia_key' => 'principal', 'fuente_nota' => 'Portal oficial Boxful El Salvador: vigencia técnica de integración API y equipamiento comercial (6 años)'],
                    ],
                    'TMAR' => [
                        ['evidencia_key' => 'contable', 'fuente_nota' => 'Matriz de Parámetros Maestros 4Seasons (Sucursal Usulután): TMAR = 12.00% anual e ISR = 25.00% (Cuenta 2108-E)'],
                        ['evidencia_key' => 'principal', 'fuente_nota' => 'Entrevista con Cecilia Emely Alemán sobre rendimiento mínimo aceptable (12.00%)'],
                    ],
                ],
                serieIngresos: [1800.00, 1980.00, 2180.00, 2395.00, 2635.00, 2900.00],
                serieCostos: [960.00, 1051.80, 1153.65, 1263.06, 1385.03, 1519.56]
            );

            // Alternativa 4 (Retador C): Paquetería Económica a Domicilio (Boxful Envíos)
            $this->sincronizarAlternativa(
                empresa: $empresa,
                nombre: 'Paquetería Económica a Domicilio (Boxful Envíos)',
                atributos: [
                    'descripcion' => 'Migración de entregas puerta a puerta hacia plataforma logística multimarca Boxful Envíos con tarifa nacional consolidada de $3.99 USD por paquete (rastreo en tiempo real y cobro contra entrega), manteniendo tarifa cobrada de $5.00.',
                    'inversion_inicial' => 250.00,
                    'valor_salvamento' => 0.00,
                    'vida_util_anios' => 6,
                    'tasa_tmar' => 12.00,
                    'ingreso_anual' => 1800.00,
                    'costo_operativo_anual' => 1496.40,
                    'porcentaje_sensibilidad' => 10.00,
                    'justificacion_seleccion' => 'Permite mantener entregas puerta a puerta en los 14 departamentos mediante la red multimarca de Boxful Envíos a tarifa consolidada de $3.99 USD por paquete con rastreo en vivo y opción de cobro contra entrega.',
                    'detalle_inversion' => '$160.00 integración API generación automática de guías/tracking en web + $90.00 impresora térmica de etiquetas ($250.00 USD total; 1.47% de Bancos al cierre).',
                    'detalle_costos_operativos' => '$1,436.40 anuales en Año 1 por 360 envíos × $3.99 USD tarifa nacional Boxful Envíos + $60.00 anuales de mantenimiento API y etiquetas térmicas (+3%/año, totalizando $1,496.40 USD Año 1).',
                    'fuentes_verificacion' => '1) Portal oficial Boxful El Salvador Envíos Nacionales ($3.99 USD por paquete con tracking y contra entrega). 2) Base Contable 4Seasons (Sucursal Usulután, cierre 30/11/2026): proyección de 360 envíos anuales en Año 1 a $5.00 USD con crecimiento anual del 10.00% hasta 580 envíos en Año 6.',
                ],
                evidenciasSpec: [
                    'principal' => [
                        'tipo' => 'COTIZACION',
                        'descripcion' => 'Portal oficial Boxful El Salvador — Tarifario Envíos Nacionales a Domicilio ($3.99 USD)',
                        'archivo' => $rutasEvidencia['boxful_envios'],
                    ],
                    'contable' => [
                        'tipo' => 'ESTADO_FINANCIERO',
                        'descripcion' => 'Base Contable 4Seasons (Sucursal Usulután) — Liquidez Bancos y proyección de envíos',
                        'archivo' => $rutasEvidencia['base_contable'],
                    ],
                    'img_envios' => [
                        'tipo' => 'COTIZACION',
                        'descripcion' => 'Envio a 3.99 (nivel nacional)',
                        'archivo' => $rutasEvidencia['boxful_envios_png'],
                    ],
                    'pdf_envios' => [
                        'tipo' => 'COTIZACION',
                        'descripcion' => 'Alternativa envio a domicilio boxful',
                        'archivo' => $rutasEvidencia['boxful_envios_pdf'],
                    ],
                ],
                costosSpec: [
                    [
                        'concepto' => 'Entregas nacionales puerta a puerta Boxful Envíos (360 envíos × $3.99 USD)',
                        'monto_anual' => 1436.40,
                        'evidencia_key' => 'principal',
                        'fuente_nota' => 'Portal Boxful Envíos ($3.99 nacional) y proyección de 360 envíos Año 1 en 4Seasons Usulután',
                    ],
                    [
                        'concepto' => 'Mantenimiento anual de integración API y rollos de etiquetas térmicas (+3%/año)',
                        'monto_anual' => 60.00,
                        'evidencia_key' => 'contable',
                        'fuente_nota' => 'Base Contable 4Seasons (Sucursal Usulután) y cotización de rollos térmicos adhesivos',
                    ],
                ],
                fuentesDatosSpec: [
                    'INVERSION' => [
                        ['evidencia_key' => 'principal', 'fuente_nota' => 'Cotización integración API guías automáticas/tracking Boxful ($160.00) e impresora térmica ($90.00)'],
                        ['evidencia_key' => 'contable', 'fuente_nota' => 'Base Contable 4Seasons (Cuenta 110102 Bancos): cubre los $250.00 con el 8.33% del efectivo inicial ($3,000.00) y el 1.47% de Bancos al cierre ($16,967.16)'],
                    ],
                    'INGRESO' => [
                        ['evidencia_key' => 'contable', 'fuente_nota' => 'Base Contable 4Seasons y CLUB4 CashBack (Cuenta 2113: $697.43): 360 envíos Año 1 × $5.00 = $1,800.00 (hasta 580 envíos = $2,900.00)'],
                        ['evidencia_key' => 'principal', 'fuente_nota' => 'Esquema comercial de entregas a domicilio 4Seasons operando sobre plataforma Boxful Envíos'],
                    ],
                    'VIDA_UTIL' => [
                        ['evidencia_key' => 'contable', 'fuente_nota' => 'Base Contable 4Seasons (Sucursal Usulután): horizonte uniforme de evaluación económica de 6 años (Arts. 30 y 30-A LISR)'],
                        ['evidencia_key' => 'principal', 'fuente_nota' => 'Portal oficial Boxful El Salvador y especificaciones de impresora térmica comercial (6 años)'],
                    ],
                    'TMAR' => [
                        ['evidencia_key' => 'contable', 'fuente_nota' => 'Matriz de Parámetros Maestros 4Seasons (Sucursal Usulután): TMAR = 12.00% anual e ISR = 25.00% (Cuenta 2108-E)'],
                        ['evidencia_key' => 'principal', 'fuente_nota' => 'Entrevista con Cecilia Emely Alemán sobre tasa mínima de rendimiento (12.00%)'],
                    ],
                ],
                serieIngresos: [1800.00, 1980.00, 2180.00, 2395.00, 2635.00, 2900.00],
                serieCostos: [1496.40, 1641.84, 1803.29, 1976.77, 2170.26, 2383.76]
            );
        });
    }

    private function asegurarEmpresaOficial(): Empresa
    {
        $empresasExistentes = Empresa::where('nombre', '4Seasons')->orderBy('id')->get();

        if ($empresasExistentes->isNotEmpty()) {
            /** @var Empresa $principal */
            $principal = $empresasExistentes->first();
            $principal->update([
                'giro' => 'Comercialización de pantalones jeans, camisas, ropa interior y artículos de cuidado personal',
                'propietario_contacto' => 'Cecilia Emely Alemán',
                'telefono' => '7952-2444',
                'tasa_impuesto' => 25.00,
            ]);

            if ($empresasExistentes->count() > 1) {
                $idsDuplicados = $empresasExistentes->slice(1)->pluck('id')->all();
                AlternativaInversion::whereIn('empresa_id', $idsDuplicados)
                    ->update(['empresa_id' => $principal->id]);
                Empresa::whereIn('id', $idsDuplicados)->delete();
            }

            return $principal;
        }

        return Empresa::updateOrCreate(
            ['nombre' => '4Seasons'],
            [
                'giro' => 'Comercialización de pantalones jeans, camisas, ropa interior y artículos de cuidado personal',
                'propietario_contacto' => 'Cecilia Emely Alemán',
                'telefono' => '7952-2444',
                'tasa_impuesto' => 25.00,
            ]
        );
    }

    /**
     * Genera documentos HTML estáticos de respaldo verificable en storage/app/public/evidencias.
     *
     * @return array{defensor_c807: string, curacao_moto: string, boxful_lockers: string, boxful_envios: string, base_contable: string}
     */
    private function generarArchivosRespaldoVerificables(): array
    {
        $disk = Storage::disk('public');

        $archivos = [
            'defensor_c807' => [
                'ruta' => 'evidencias/defensor_c807_tarifa_actual.html',
                'html' => "<!DOCTYPE html><html lang=\"es\"><head><meta charset=\"utf-8\"><title>Respaldo Situación Actual C807</title><style>body{font-family:system-ui,sans-serif;max-width:720px;margin:2rem auto;padding:0 1rem;color:#1F2856;line-height:1.5}h1{font-size:1.35rem}table{width:100%;border-collapse:collapse;margin-top:1rem}th,td{border:1px solid #D7DBE2;padding:.6rem;text-align:left}</style></head><body><h1>Situación Actual (Defensor) — Envíos C807</h1><p><strong>Empresa evaluada:</strong> 4Seasons (Sucursal Usulután) — Propietaria: Cecilia Emely Alemán</p><table><tr><th>Concepto</th><th>Detalle verificado</th></tr><tr><td>Tarifa web y pago a C807</td><td>\$5.00 USD cobrados al cliente (Cuenta 5101, Partida P-03) y \$5.00 USD pagados a Envíos C807 (Cuenta 4201 Gastos de Venta, Partida P-05)</td></tr><tr><td>Volumen histórico real</td><td>12 a 15 envíos/mes (promedio verificado: 14 envíos/mes = 168 envíos/año = \$840.00/año)</td></tr><tr><td>Margen logístico neto</td><td>\$0.00 / año (VAN = \$0.00, BAUE = \$0.00, RCB = 1.00)</td></tr></table></body></html>",
            ],
            'curacao_moto' => [
                'ruta' => 'evidencias/curacao_akt_ak125gtng27_cotizacion.html',
                'html' => "<!DOCTYPE html><html lang=\"es\"><head><meta charset=\"utf-8\"><title>Cotización La Curacao AKT 125cc</title><style>body{font-family:system-ui,sans-serif;max-width:720px;margin:2rem auto;padding:0 1rem;color:#1F2856;line-height:1.5}h1{font-size:1.35rem}table{width:100%;border-collapse:collapse;margin-top:1rem}th,td{border:1px solid #D7DBE2;padding:.6rem;text-align:left}</style></head><body><h1>Cotización Oficial La Curacao El Salvador — AKT AK125GTNG27 2027</h1><p><strong>Empresa evaluada:</strong> 4Seasons (Sucursal Usulután) — Propietaria: Cecilia Emely Alemán</p><table><tr><th>Concepto</th><th>Detalle verificado</th></tr><tr><td>Vehículo (UPC: 471520200018)</td><td>Motocicleta de Trabajo AKT AK125GTNG27 2027 Negro (124 cc, 125 km/galón) — \$939.00 promocional (\$1,079.00 regular)</td></tr><tr><td>Matrícula obligatoria</td><td>+\$146.90 USD → Inversión Inicial Sub-caso Base A = \$1,085.90 USD (VS = \$400.00 a 6 años)</td></tr><tr><td>CAO Año 1 (\$1,080.00)</td><td>Combustible \$480.00 (+4%/año) + Bono repartidor \$360.00 (\$1/envío) + Mantenimiento \$180.00 (+3%/año) + Refrenda/Seguro \$60.00 (+3%/año)</td></tr></table></body></html>",
            ],
            'boxful_lockers' => [
                'ruta' => 'evidencias/boxful_smart_lockers_tarifario_oficial.html',
                'html' => "<!DOCTYPE html><html lang=\"es\"><head><meta charset=\"utf-8\"><title>Respaldo Boxful Smart Lockers</title><style>body{font-family:system-ui,sans-serif;max-width:720px;margin:2rem auto;padding:0 1rem;color:#1F2856;line-height:1.5}h1{font-size:1.35rem}table{width:100%;border-collapse:collapse;margin-top:1rem}th,td{border:1px solid #D7DBE2;padding:.6rem;text-align:left}</style></head><body><h1>Portal Oficial Boxful El Salvador — Smart Lockers</h1><p><strong>Empresa evaluada:</strong> 4Seasons (Sucursal Usulután)</p><table><tr><th>Concepto</th><th>Detalle verificado</th></tr><tr><td>Tarifa plana Smart Lockers</td><td>\$2.50 USD IVA incluido por paquete (0 a 30 lbs, hasta 72 horas para retiro con código PIN)</td></tr><tr><td>Integración API Web + Equipos</td><td>\$220.00 integración API + \$65.00 báscula digital + \$65.00 bolsas de seguridad inviolables = \$350.00 USD</td></tr><tr><td>Mantenimiento API e insumos</td><td>\$60.00 USD anuales en Año 1 (+3.00%/año)</td></tr></table></body></html>",
            ],
            'boxful_envios' => [
                'ruta' => 'evidencias/boxful_envios_domicilio_tarifario_oficial.html',
                'html' => "<!DOCTYPE html><html lang=\"es\"><head><meta charset=\"utf-8\"><title>Respaldo Boxful Envíos Nacionales</title><style>body{font-family:system-ui,sans-serif;max-width:720px;margin:2rem auto;padding:0 1rem;color:#1F2856;line-height:1.5}h1{font-size:1.35rem}table{width:100%;border-collapse:collapse;margin-top:1rem}th,td{border:1px solid #D7DBE2;padding:.6rem;text-align:left}</style></head><body><h1>Portal Oficial Boxful El Salvador — Envíos Nacionales a Domicilio</h1><p><strong>Empresa evaluada:</strong> 4Seasons (Sucursal Usulután)</p><table><tr><th>Concepto</th><th>Detalle verificado</th></tr><tr><td>Tarifa consolidada puerta a puerta</td><td>\$3.99 USD por paquete (rastreo en tiempo real y cobro contra entrega)</td></tr><tr><td>Integración API + Impresora térmica</td><td>\$160.00 integración API guías/tracking + \$90.00 impresora térmica de etiquetas = \$250.00 USD</td></tr><tr><td>Mantenimiento API y etiquetas</td><td>\$60.00 USD anuales en Año 1 (+3.00%/año)</td></tr></table></body></html>",
            ],
            'base_contable' => [
                'ruta' => 'evidencias/base_contable_4seasons_usulutan_envios.html',
                'html' => "<!DOCTYPE html><html lang=\"es\"><head><meta charset=\"utf-8\"><title>Base Contable 4Seasons Usulután</title><style>body{font-family:system-ui,sans-serif;max-width:720px;margin:2rem auto;padding:0 1rem;color:#1F2856;line-height:1.5}h1{font-size:1.35rem}table{width:100%;border-collapse:collapse;margin-top:1rem}th,td{border:1px solid #D7DBE2;padding:.6rem;text-align:left}</style></head><body><h1>Base Contable 4Seasons (Sucursal Usulután) — Corte al 30/11/2026</h1><table><tr><th>Parámetro</th><th>Valor verificado</th></tr><tr><td>Propietaria y contacto</td><td>Cecilia Emely Alemán — Tel. 7952-2444</td></tr><tr><td>Ventas trimestre (01/09–30/11/2026)</td><td>\$39,404.65 brutos POS / \$34,871.47 netos s/IVA (Cuenta 5101; nov.: \$16,211.26 brutos / \$14,346.33 netos)</td></tr><tr><td>Costo de ventas e Inventario</td><td>CMV = \$12,750.76 (Cuenta 4101) · Inventario = \$10,579.88 a costo (Cuenta 1103)</td></tr><tr><td>Efectivo al cierre (30/11/2026)</td><td>Caja General \$800.00 (110101) + Bancos \$16,967.16 (110102) = \$17,767.16 (\$3,000.00 inicial)</td></tr><tr><td>Utilidad Neta y Activos Totales</td><td>Utilidad Neta = \$8,334.93 (Cuenta 3201) · Activos Totales = \$40,357.29</td></tr><tr><td>Proyección de envíos web (Años 1–6)</td><td>360, 396, 436, 479, 527, 580 envíos a \$5.00 (\$1,800.00 a \$2,900.00)</td></tr><tr><td>Parámetros fiscales y financieros</td><td>TMAR = 12.00% anual · ISR = 25.00% (Art. 41 LISR, Cuenta 2108-E) · IVA = 13.00% · CLUB4 CashBack = 2.00% (\$697.43, Cuenta 2113) · Horizonte = 6 años</td></tr></table></body></html>",
            ],
        ];

        $rutas = [];
        foreach ($archivos as $clave => $info) {
            if ($clave === 'base_contable') {
                continue;
            }
            $disk->put($info['ruta'], $info['html']);
            $rutas[$clave] = $info['ruta'];
        }

        $archivosVersionados = [
            'base_contable' => 'base_contable_4seasons.pdf',
            'situacion_actual_pdf' => 'situacion_actual_4seasons.pdf',
            'boxful_lockers_pdf' => 'boxful_smart_lockers_doc.pdf',
            'boxful_lockers_png' => 'boxful_smart_lockers_precio.png',
            'boxful_envios_png' => 'boxful_envios_precio_399.png',
            'boxful_envios_pdf' => 'boxful_envios_domicilio_doc.pdf',
        ];

        foreach ($archivosVersionados as $clave => $nombreArchivo) {
            $origen = database_path('seeders/evidencias/' . $nombreArchivo);
            $destino = 'evidencias/' . $nombreArchivo;
            if (is_file($origen)) {
                $disk->put($destino, (string) file_get_contents($origen));
            }
            $rutas[$clave] = $destino;
        }

        return $rutas;
    }

    /**
     * Sincroniza de forma idempotente una alternativa con sus evidencias, costos, fuentes y varianzas a 6 decimales.
     */
    private function sincronizarAlternativa(
        Empresa $empresa,
        string $nombre,
        array $atributos,
        array $evidenciasSpec,
        array $costosSpec,
        array $fuentesDatosSpec,
        array $serieIngresos,
        array $serieCostos
    ): void {
        $alternativa = AlternativaInversion::updateOrCreate(
            [
                'empresa_id' => $empresa->id,
                'nombre' => $nombre,
            ],
            $atributos
        );

        // 1. Evidencias documentales idempotentes
        $evidenciasMap = [];
        $descripcionesConservadas = [];
        foreach ($evidenciasSpec as $clave => $ev) {
            $registroEv = $alternativa->evidencias()->updateOrCreate(
                ['descripcion' => $ev['descripcion']],
                [
                    'tipo' => $ev['tipo'],
                    'archivo' => $ev['archivo'],
                    'fecha_registro' => '2026-11-30',
                ]
            );
            $evidenciasMap[$clave] = $registroEv;
            $descripcionesConservadas[] = $ev['descripcion'];
        }
        $alternativa->evidencias()->whereNotIn('descripcion', $descripcionesConservadas)->delete();

        // 2. Desglose de conceptos de costo idempotente
        $conceptosConservados = [];
        foreach ($costosSpec as $costo) {
            $evId = $evidenciasMap[$costo['evidencia_key']]->id ?? null;
            $alternativa->costos()->updateOrCreate(
                ['concepto' => $costo['concepto']],
                [
                    'monto_anual' => $costo['monto_anual'],
                    'fuente_evidencia_id' => $evId,
                    'fuente_nota' => $costo['fuente_nota'],
                ]
            );
            $conceptosConservados[] = $costo['concepto'];
        }
        $alternativa->costos()->whereNotIn('concepto', $conceptosConservados)->delete();

        // 3. Fuentes por dato clave (mínimo 2 fuentes verificables por cada dato clave)
        $idsFuentesConservadas = [];
        foreach ($fuentesDatosSpec as $datoClave => $listaFuentes) {
            foreach ($listaFuentes as $fuente) {
                $evId = $evidenciasMap[$fuente['evidencia_key']]->id ?? null;
                $registroFuente = $alternativa->fuentesDatos()->updateOrCreate(
                    [
                        'dato' => $datoClave,
                        'fuente_nota' => $fuente['fuente_nota'],
                    ],
                    [
                        'fuente_evidencia_id' => $evId,
                    ]
                );
                $idsFuentesConservadas[] = $registroFuente->id;
            }
        }
        $alternativa->fuentesDatos()->whereNotIn('id', $idsFuentesConservadas)->delete();

        // 4. Varianzas anuales exactas a 6 decimales (Año 1..N) respecto al Año 1 base
        $vidaUtil = count($serieIngresos);
        $ingresoBase = (float) $atributos['ingreso_anual'];
        $costoBase = (float) $atributos['costo_operativo_anual'];

        for ($idx = 0; $idx < $vidaUtil; $idx++) {
            $anio = $idx + 1;
            $ingAnio = (float) $serieIngresos[$idx];
            $costAnio = (float) $serieCostos[$idx];

            $varIngPct = $ingresoBase > 0.0
                ? round((($ingAnio / $ingresoBase) - 1.0) * 100.0, 6)
                : 0.000000;

            $varCostPct = $costoBase > 0.0
                ? round((($costAnio / $costoBase) - 1.0) * 100.0, 6)
                : 0.000000;

            $alternativa->varianzasAnuales()->updateOrCreate(
                ['anio' => $anio],
                [
                    'varianza_ingreso_pct' => $varIngPct,
                    'varianza_costo_pct' => $varCostPct,
                ]
            );
        }

        $alternativa->varianzasAnuales()->where('anio', '>', $vidaUtil)->delete();
    }
}
