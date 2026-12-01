<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Services\EstadosFinancierosService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class EstadoFinancieroController extends Controller
{
    private const ESTADOS_VALIDOS = ['todos', 'resultados', 'patrimonio', 'balance', 'flujos'];

    public function __construct(
        private readonly EstadosFinancierosService $estadosService
    ) {}

    public function index(Request $request): View
    {
        $empresa = Empresa::first();
        $tasaIsr = $empresa ? (float) $empresa->tasa_impuesto : 30.0;

        $estados = $this->estadosService->generar(
            $request->query('fecha_inicio'),
            $request->query('fecha_corte'),
            $tasaIsr
        );

        return view('admin.contables.estados-financieros.index', [
            'empresa' => $empresa,
            'estados' => $estados,
        ]);
    }

    public function exportarCsv(Request $request): StreamedResponse
    {
        $empresa = Empresa::first();
        $tasaIsr = $empresa ? (float) $empresa->tasa_impuesto : 30.0;

        $estados = $this->estadosService->generar(
            $request->query('fecha_inicio'),
            $request->query('fecha_corte'),
            $tasaIsr
        );

        $estadoFiltro = $this->normalizarEstado($request->query('estado'));
        $fechaIni = Carbon::parse($estados['fecha_inicio'])->format('Y-m-d');
        $fechaFin = Carbon::parse($estados['fecha_corte'])->format('Y-m-d');
        $nombreEmpresa = $empresa->nombre ?? '4Seasons';
        $sufijo = $estadoFiltro === 'todos' ? 'estados_financieros' : "estado_{$estadoFiltro}";

        $hojas = $this->construirHojasDatos($estados, $estadoFiltro);

        return response()->streamDownload(function () use ($estados, $nombreEmpresa, $hojas) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8 para Excel

            fputcsv($out, [
                "{$nombreEmpresa} - REPORTES CONTABLES (USD) - DEL {$estados['fecha_inicio']} AL {$estados['fecha_corte']}",
            ]);
            fputcsv($out, []);

            foreach ($hojas as $tituloHoja => $filas) {
                fputcsv($out, ["=== {$tituloHoja} ==="]);
                foreach ($filas as $fila) {
                    fputcsv($out, $fila);
                }
                fputcsv($out, []);
            }

            fclose($out);
        }, "{$sufijo}_{$fechaIni}_a_{$fechaFin}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportarExcel(Request $request): Response
    {
        $empresa = Empresa::first();
        $tasaIsr = $empresa ? (float) $empresa->tasa_impuesto : 30.0;

        $estados = $this->estadosService->generar(
            $request->query('fecha_inicio'),
            $request->query('fecha_corte'),
            $tasaIsr
        );

        $estadoFiltro = $this->normalizarEstado($request->query('estado'));
        $fechaIni = Carbon::parse($estados['fecha_inicio'])->format('Y-m-d');
        $fechaFin = Carbon::parse($estados['fecha_corte'])->format('Y-m-d');
        $sufijo = $estadoFiltro === 'todos' ? 'estados_financieros' : "estado_{$estadoFiltro}";

        $hojas = $this->construirHojasDatos($estados, $estadoFiltro);
        $tmpFile = tempnam(sys_get_temp_dir(), 'ef_xlsx_');

        if ($tmpFile === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal para la exportación Excel.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo generar el paquete Excel (.xlsx).');
        }

        $nombresHojas = array_keys($hojas);

        // [Content_Types].xml
        $overrides = '';
        foreach ($nombresHojas as $idx => $_) {
            $num = $idx + 1;
            $overrides .= "<Override PartName=\"/xl/worksheets/sheet{$num}.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";
        }
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $overrides
            . '</Types>');

        // _rels/.rels
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');

        // xl/_rels/workbook.xml.rels y hojas en xl/workbook.xml
        $wbRels = '';
        $wbSheets = '';
        foreach ($nombresHojas as $idx => $titulo) {
            $num = $idx + 1;
            $tituloSeguro = htmlspecialchars(mb_substr($titulo, 0, 31), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $wbRels .= "<Relationship Id=\"rId{$num}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet{$num}.xml\"/>";
            $wbSheets .= "<sheet name=\"{$tituloSeguro}\" sheetId=\"{$num}\" r:id=\"rId{$num}\"/>";
        }
        $styleRelId = count($nombresHojas) + 1;
        $wbRels .= "<Relationship Id=\"rId{$styleRelId}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles\" Target=\"styles.xml\"/>";

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $wbRels
            . '</Relationships>');

        // xl/workbook.xml
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . "<sheets>{$wbSheets}</sheets>"
            . '</workbook>');

        // xl/styles.xml (Estilo 1 = Encabezado Azul 4Seasons con texto blanco negrita, Estilo 2 = Moneda USD)
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="$#,##0.00;($#,##0.00);&quot;-&quot;"/></numFmts>'
            . '<fonts count="2">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1F2856"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="3">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '</cellXfs>'
            . '</styleSheet>');

        // Hojas individuales (xl/worksheets/sheet1..N.xml)
        $sheetNum = 1;
        foreach ($hojas as $filas) {
            $rowsXml = '';
            foreach ($filas as $rIdx => $fila) {
                $rowNum = $rIdx + 1;
                $cellsXml = '';
                $esHeader = ($rIdx === 0);

                foreach ($fila as $cIdx => $valor) {
                    $colLetras = $this->indiceAColumna($cIdx);
                    $ref = "{$colLetras}{$rowNum}";

                    if (is_int($valor) || is_float($valor)) {
                        $style = $esHeader ? ' s="1"' : ' s="2"';
                        $cellsXml .= "<c r=\"{$ref}\"{$style}><v>{$valor}</v></c>";
                    } else {
                        $style = $esHeader ? ' s="1"' : '';
                        $texto = htmlspecialchars((string) $valor, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                        $cellsXml .= "<c r=\"{$ref}\" t=\"inlineStr\"{$style}><is><t>{$texto}</t></is></c>";
                    }
                }
                $rowsXml .= "<row r=\"{$rowNum}\">{$cellsXml}</row>";
            }

            $zip->addFromString("xl/worksheets/sheet{$sheetNum}.xml", '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                . '<cols>'
                . '<col min="1" max="1" width="16" customWidth="1"/>'
                . '<col min="2" max="2" width="52" customWidth="1"/>'
                . '<col min="3" max="4" width="20" customWidth="1"/>'
                . '</cols>'
                . "<sheetData>{$rowsXml}</sheetData>"
                . '</worksheet>');
            $sheetNum++;
        }

        $zip->close();

        return response()
            ->download($tmpFile, "{$sufijo}_{$fechaIni}_a_{$fechaFin}.xlsx", [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    private function normalizarEstado(?string $estado): string
    {
        return in_array($estado, self::ESTADOS_VALIDOS, true) ? $estado : 'todos';
    }

    private function construirHojasDatos(array $estados, string $filtro = 'todos'): array
    {
        $res = $estados['resultados'];
        $pat = $estados['patrimonio'];
        $bal = $estados['balance'];
        $flu = $estados['flujos'];
        $todas = [];

        if ($filtro === 'todos' || $filtro === 'resultados') {
            $hojaResultados = [
                ['Código', 'Cuenta / Concepto', 'Monto del Período (USD)'],
                ['', "DEL {$estados['fecha_inicio']} AL {$estados['fecha_corte']}", ''],
                ['', 'VENTAS DE ACTIVIDADES ORDINARIAS', ''],
            ];
            foreach ($res['ventas'] as $c) {
                $hojaResultados[] = [$c['codigo'], $c['cuenta'], (float) $c['movimiento_periodo']];
            }
            $hojaResultados[] = ['', 'Total Ventas Ordinarios', (float) $res['total_ventas']];
            $hojaResultados[] = ['', '(-) COSTO DE VENTAS', ''];
            foreach ($res['costos'] as $c) {
                $hojaResultados[] = [$c['codigo'], $c['cuenta'], -(float) $c['movimiento_periodo']];
            }
            $hojaResultados[] = ['', 'UTILIDAD BRUTA EN VENTAS', (float) $res['utilidad_bruta']];
            $hojaResultados[] = ['', '(-) GASTOS DE OPERACIÓN', ''];
            foreach ($res['gastos'] as $c) {
                $hojaResultados[] = [$c['codigo'], $c['cuenta'], -(float) $c['movimiento_periodo']];
            }
            $hojaResultados[] = ['', 'Total Gastos de Operación', -(float) $res['total_gastos']];
            $hojaResultados[] = ['', 'Utilidad (Pérdida) Antes de Reserva e Impuestos', (float) $res['utilidad_antes_impuestos']];
            $hojaResultados[] = ['3102', '(-) Reserva Legal Societaria (' . number_format($estados['tasa_reserva_legal'] ?? 7.0, 2) . '%, Art. 123 C. Com.)', -(float) ($res['reserva_legal'] ?? 0)];
            $hojaResultados[] = ['', 'Utilidad Antes de ISR (Renta Imponible)', (float) ($res['utilidad_antes_isr'] ?? $res['utilidad_antes_impuestos'])];
            $hojaResultados[] = ['2108', '(-) Impuesto Sobre la Renta (' . number_format($estados['tasa_isr'], 2) . '%, Art. 41 LISR)', -(float) $res['impuesto_renta']];
            $hojaResultados[] = ['3103', 'UTILIDAD NETA DEL EJERCICIO', (float) $res['resultado_periodo']];

            $todas['1. Estado de Resultados'] = $hojaResultados;
        }

        if ($filtro === 'todos' || $filtro === 'patrimonio') {
            $reservaPat = (float) ($pat['reserva_legal'] ?? 0);
            $todas['2. Cambios Patrimonio'] = [
                ['Concepto', 'Capital Social (3101)', 'Reserva Legal (3102)', 'Resultados Acum. y Período', 'Total Patrimonio (USD)'],
                ['Saldo de apertura del período', (float) $pat['capital_inicial'], 0.00, (float) ($pat['resultados_anteriores'] ?? 0), (float) ($pat['capital_inicial'] + ($pat['resultados_anteriores'] ?? 0))],
                ['Aportes / movimientos directos de capital', (float) $pat['aportes_adicionales'], 0.00, 0.00, (float) $pat['aportes_adicionales']],
                ['Reserva Legal del período (7.00% Art. 123 C. Com.)', 0.00, $reservaPat, 0.00, $reservaPat],
                ['Resultado neto del período', 0.00, 0.00, (float) $pat['resultado_periodo'], (float) $pat['resultado_periodo']],
                [
                    'SALDO FINAL DEL PATRIMONIO NETO',
                    (float) ($pat['capital_inicial'] + $pat['aportes_adicionales']),
                    $reservaPat,
                    (float) (($pat['resultados_anteriores'] ?? 0) + $pat['resultado_periodo']),
                    (float) $pat['patrimonio_final'],
                ],
            ];
        }

        if ($filtro === 'todos' || $filtro === 'balance') {
            $hojaBalance = [
                ['Código', 'Cuenta / Rubro', "Saldo al {$estados['fecha_corte']} (USD)"],
                ['', 'ACTIVO CORRIENTE', ''],
            ];
            foreach ($bal['activos_corrientes'] as $c) {
                $hojaBalance[] = [$c['codigo'], $c['cuenta'], (float) $c['monto_balance']];
            }
            $hojaBalance[] = ['', 'Total Activo Corriente', (float) $bal['total_activo_corriente']];
            $hojaBalance[] = ['', 'ACTIVO NO CORRIENTE', ''];
            foreach ($bal['activos_no_corrientes'] as $c) {
                $hojaBalance[] = [$c['codigo'], $c['cuenta'], (float) $c['monto_balance']];
            }
            $hojaBalance[] = ['', 'Total Activo No Corriente', (float) $bal['total_activo_no_corriente']];
            $hojaBalance[] = ['', 'TOTAL ACTIVOS', (float) $bal['total_activo']];
            $hojaBalance[] = ['', 'PASIVO CORRIENTE', ''];
            foreach ($bal['pasivos_corrientes'] as $c) {
                $hojaBalance[] = [$c['codigo'], $c['cuenta'], (float) $c['monto_balance']];
            }
            $hojaBalance[] = ['', 'Total Pasivo Corriente', (float) $bal['total_pasivo_corriente']];
            if ($bal['pasivos_no_corrientes']->isNotEmpty()) {
                $hojaBalance[] = ['', 'PASIVO NO CORRIENTE', ''];
                foreach ($bal['pasivos_no_corrientes'] as $c) {
                    $hojaBalance[] = [$c['codigo'], $c['cuenta'], (float) $c['monto_balance']];
                }
                $hojaBalance[] = ['', 'Total Pasivo No Corriente', (float) $bal['total_pasivo_no_corriente']];
            }
            $hojaBalance[] = ['', 'TOTAL PASIVOS', (float) $bal['total_pasivo']];
            $hojaBalance[] = ['', 'PATRIMONIO NETO', ''];
            foreach ($pat['cuentas'] as $c) {
                $hojaBalance[] = [$c['codigo'], $c['cuenta'], (float) $c['saldo_final']];
            }
            if (abs($bal['reserva_legal'] ?? 0) >= 0.01) {
                $hojaBalance[] = ['3102', 'Reserva Legal (7%)', (float) $bal['reserva_legal']];
            }
            if (abs($bal['resultados_anteriores'] ?? 0) >= 0.01) {
                $hojaBalance[] = ['3200', 'Resultados Acumulados Anteriores', (float) $bal['resultados_anteriores']];
            }
            $hojaBalance[] = ['3103', 'Utilidad del Presente Ejercicio', (float) $pat['resultado_periodo']];
            $hojaBalance[] = ['', 'Total Patrimonio Neto', (float) $bal['patrimonio_final']];
            $hojaBalance[] = ['', 'TOTAL PASIVO Y PATRIMONIO', (float) $bal['total_pasivo_patrimonio']];

            $todas['3. Situación Financiera'] = $hojaBalance;
        }

        if ($filtro === 'todos' || $filtro === 'flujos') {
            $todas['4. Flujos de Efectivo'] = [
                ['Método / Actividad', 'Concepto', 'Monto (USD)'],
                ['Método Directo', 'Cobros recibidos de clientes (ventas y envíos)', (float) $flu['cobros_clientes']],
                ['Método Directo', 'Pagos en efectivo de gastos operativos y proveedores', (float) $flu['pagos_operativos']],
                ['Método Directo', 'Flujo neto procedente de actividades de operación', (float) $flu['flujo_operacion']],
                ['Método Directo', 'Flujo neto de actividades de inversión', (float) $flu['flujo_inversion']],
                ['Método Directo', 'Flujo neto de actividades de financiamiento', (float) $flu['flujo_financiamiento']],
                ['Método Directo', 'Aumento (disminución) neto de efectivo', (float) $flu['variacion_neta']],
                ['Método Directo', '(+) Efectivo y equivalentes al inicio del período', (float) $flu['efectivo_inicial']],
                ['Método Directo', 'EFECTIVO Y EQUIVALENTES AL FINAL DEL PERÍODO', (float) $flu['efectivo_final']],
                ['Método Indirecto', 'Resultado neto del período', (float) $flu['indirecto']['resultado_periodo']],
                ['Método Indirecto', '(+) Depreciación del período', (float) $flu['indirecto']['depreciacion']],
                ['Método Indirecto', 'Disminución (aumento) en inventarios (1103)', (float) $flu['indirecto']['variacion_inventario']],
                ['Método Indirecto', 'Disminución (aumento) en otros activos corrientes', (float) $flu['indirecto']['variacion_otros_activos']],
                ['Método Indirecto', 'Aumento (disminución) en pasivos operativos', (float) $flu['indirecto']['variacion_pasivo_corriente']],
                ['Método Indirecto', 'Flujo neto de operación conciliado', (float) $flu['flujo_operacion']],
            ];
        }

        return $todas;
    }

    private function indiceAColumna(int $indice): string
    {
        $letras = '';
        $num = $indice + 1;
        while ($num > 0) {
            $modulo = ($num - 1) % 26;
            $letras = chr(65 + $modulo) . $letras;
            $num = intdiv($num - $modulo, 26);
        }

        return $letras;
    }
}