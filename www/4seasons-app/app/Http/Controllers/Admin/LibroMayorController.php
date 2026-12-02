<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Services\LibroMayorService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class LibroMayorController extends Controller
{
    public function __construct(
        private readonly LibroMayorService $mayorService
    ) {
    }

    public function index(Request $request): View
    {
        $empresa = Empresa::first();
        $cuentaId = $request->filled('cuenta_id') ? (int) $request->query('cuenta_id') : null;
        $soloActividad = $request->boolean('solo_actividad');

        $mayor = $this->mayorService->generar(
            $cuentaId,
            $request->query('fecha_inicio'),
            $request->query('fecha_corte'),
            $soloActividad
        );

        return view('admin.contables.libromayor.index', [
            'empresa' => $empresa,
            'mayor' => $mayor,
        ]);
    }

    public function exportarCsv(Request $request): StreamedResponse
    {
        $empresa = Empresa::first();
        $cuentaId = $request->filled('cuenta_id') ? (int) $request->query('cuenta_id') : null;
        $soloActividad = $request->boolean('solo_actividad');

        $mayor = $this->mayorService->generar(
            $cuentaId,
            $request->query('fecha_inicio'),
            $request->query('fecha_corte'),
            $soloActividad
        );

        $fechaIni = Carbon::parse($mayor['fecha_inicio'])->format('Y-m-d');
        $fechaFin = Carbon::parse($mayor['fecha_corte'])->format('Y-m-d');
        $nombreEmpresa = $empresa->nombre ?? '4Seasons';

        return response()->streamDownload(function () use ($mayor, $nombreEmpresa) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                "{$nombreEmpresa} - LIBRO MAYOR GENERAL (USD) - DEL {$mayor['fecha_inicio']} AL {$mayor['fecha_corte']}",
            ]);
            fputcsv($out, []);

            foreach ($mayor['folios'] as $folio) {
                fputcsv($out, [
                    "CUENTA: {$folio['codigo']} - {$folio['cuenta']}",
                    "Clasificación: {$folio['tipocuenta']}",
                    "Naturaleza: {$folio['tiposaldo']}",
                ]);
                fputcsv($out, ['Fecha', 'Asiento', 'Documento', 'Concepto', 'Debe / Cargo (USD)', 'Haber / Abono (USD)', 'Saldo Corrido (USD)']);
                fputcsv($out, ['', '', '', 'Saldo inicial del período', '', '', (float) $folio['saldo_apertura']]);

                foreach ($folio['movimientos'] as $mov) {
                    fputcsv($out, [
                        $mov['fecha'],
                        'P-' . str_pad((string) $mov['asiento'], 2, '0', STR_PAD_LEFT),
                        "{$mov['tipodocumento']} {$mov['numerodocumento']}",
                        $mov['concepto'],
                        (float) $mov['cargo'],
                        (float) $mov['abono'],
                        (float) $mov['saldo_corrido'],
                    ]);
                }

                fputcsv($out, ['', '', '', 'TOTALES DEL FOLIO', (float) $folio['total_cargos'], (float) $folio['total_abonos'], (float) $folio['saldo_final']]);
                fputcsv($out, []);
            }

            fclose($out);
        }, "libro_mayor_{$fechaIni}_a_{$fechaFin}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportarExcel(Request $request): Response
    {
        $empresa = Empresa::first();
        $cuentaId = $request->filled('cuenta_id') ? (int) $request->query('cuenta_id') : null;
        $soloActividad = $request->boolean('solo_actividad');

        $mayor = $this->mayorService->generar(
            $cuentaId,
            $request->query('fecha_inicio'),
            $request->query('fecha_corte'),
            $soloActividad
        );

        $fechaIni = Carbon::parse($mayor['fecha_inicio'])->format('Y-m-d');
        $fechaFin = Carbon::parse($mayor['fecha_corte'])->format('Y-m-d');

        $filas = [
            ['Código', 'Cuenta', 'Fecha', 'Asiento', 'Documento', 'Concepto / Referencia', 'Debe / Cargo', 'Haber / Abono', 'Saldo'],
        ];

        foreach ($mayor['folios'] as $folio) {
            $filas[] = [
                $folio['codigo'],
                $folio['cuenta'] . " ({$folio['tipocuenta']} · {$folio['tiposaldo']})",
                '',
                '',
                '',
                'SALDO INICIAL DEL PERÍODO',
                0.00,
                0.00,
                (float) $folio['saldo_apertura'],
            ];

            foreach ($folio['movimientos'] as $mov) {
                $filas[] = [
                    $folio['codigo'],
                    $folio['cuenta'],
                    $mov['fecha'],
                    '#' . $mov['asiento'],
                    "{$mov['tipodocumento']} {$mov['numerodocumento']}",
                    $mov['concepto'],
                    (float) $mov['cargo'],
                    (float) $mov['abono'],
                    (float) $mov['saldo_corrido'],
                ];
            }

            $filas[] = [
                $folio['codigo'],
                'SUBTOTAL FOLIO ' . $folio['codigo'],
                '',
                '',
                '',
                'Movimientos y saldo al cierre',
                (float) $folio['total_cargos'],
                (float) $folio['total_abonos'],
                (float) $folio['saldo_final'],
            ];
        }

        $filas[] = [
            '',
            'SUMAS IGUALES LIBRO MAYOR',
            '',
            '',
            '',
            "Período del {$fechaIni} al {$fechaFin}",
            (float) $mayor['total_cargos'],
            (float) $mayor['total_abonos'],
            0.00,
        ];

        $tmpFile = tempnam(sys_get_temp_dir(), 'lm_xlsx_');
        if ($tmpFile === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal para Excel.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo generar el archivo Excel (.xlsx).');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Libro Mayor" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>');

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

        $rowsXml = '';
        foreach ($filas as $rIdx => $fila) {
            $rowNum = $rIdx + 1;
            $cellsXml = '';
            $esHeader = ($rIdx === 0);

            foreach ($fila as $cIdx => $valor) {
                $colLetras = chr(65 + $cIdx);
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

        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<cols>'
            . '<col min="1" max="1" width="12" customWidth="1"/>'
            . '<col min="2" max="2" width="36" customWidth="1"/>'
            . '<col min="3" max="5" width="16" customWidth="1"/>'
            . '<col min="6" max="6" width="46" customWidth="1"/>'
            . '<col min="7" max="9" width="18" customWidth="1"/>'
            . '</cols>'
            . "<sheetData>{$rowsXml}</sheetData>"
            . '</worksheet>');

        $zip->close();

        return response()
            ->download($tmpFile, "libro_mayor_{$fechaIni}_a_{$fechaFin}.xlsx", [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }
}