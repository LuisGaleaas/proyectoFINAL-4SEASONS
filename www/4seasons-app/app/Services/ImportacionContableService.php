<?php

namespace App\Services;

use App\Enums\TipoCuenta;
use App\Enums\TipoDocumento;
use App\Models\Cuenta;
use App\Models\Partida;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class ImportacionContableService
{
    /**
     * Importa el catálogo de cuentas desde CSV o XLSX.
     */
    public function importarCuentas(UploadedFile $archivo): int
    {
        $filas = $this->leerArchivoTabular($archivo);
        $importadas = 0;

        DB::transaction(function () use ($filas, &$importadas) {
            foreach ($filas as $numFila => $fila) {
                $linea = $numFila + 2;
                $codigo = trim((string) ($fila['codigo'] ?? ''));
                $nombre = trim((string) ($fila['cuenta'] ?? ''));
                $saldo = (float) str_replace([',', '$'], '', (string) ($fila['saldo'] ?? 0));
                $tipoCuenta = trim((string) ($fila['tipocuenta'] ?? ''));
                $tipoSaldo = ucfirst(strtolower(trim((string) ($fila['tiposaldo'] ?? ''))));

                if ($codigo === '' && $nombre === '') {
                    continue;
                }

                if ($codigo === '' || $nombre === '') {
                    throw new RuntimeException("Fila {$linea}: 'codigo' y 'cuenta' son obligatorios.");
                }

                if (!in_array($tipoCuenta, TipoCuenta::valores(), true)) {
                    throw new RuntimeException("Fila {$linea}: tipocuenta '{$tipoCuenta}' no es válido.");
                }

                if (!in_array($tipoSaldo, ['Deudor', 'Acreedor'], true)) {
                    throw new RuntimeException("Fila {$linea}: tiposaldo debe ser 'Deudor' o 'Acreedor'.");
                }

                Cuenta::updateOrCreate(
                    ['codigo' => $codigo],
                    [
                        'cuenta' => $nombre,
                        'saldo' => round($saldo, 2),
                        'tipocuenta' => $tipoCuenta,
                        'tiposaldo' => $tipoSaldo,
                    ]
                );

                $importadas++;
            }
        });

        return $importadas;
    }

    /**
     * Importa partidas contables y sus detalles desde CSV o XLSX.
     * Valida partida doble (Debe = Haber) por cada asiento antes de guardar.
     */
    public function importarPartidas(UploadedFile $archivo, int $usuarioId): int
    {
        $filas = $this->leerArchivoTabular($archivo);
        $cuentasPorCodigo = Cuenta::pluck('id', 'codigo');
        $gruposAsientos = [];

        foreach ($filas as $numFila => $fila) {
            $linea = $numFila + 2;
            $asiento = trim((string) ($fila['asiento'] ?? ''));
            $codigoCuenta = trim((string) ($fila['codigo_cuenta'] ?? ''));

            if ($asiento === '' && $codigoCuenta === '') {
                continue;
            }

            if ($asiento === '' || !is_numeric($asiento)) {
                throw new RuntimeException("Fila {$linea}: el número de 'asiento' es obligatorio.");
            }

            if (!isset($cuentasPorCodigo[$codigoCuenta])) {
                throw new RuntimeException("Fila {$linea}: la cuenta '{$codigoCuenta}' no existe en el catálogo.");
            }

            $cargo = round((float) str_replace([',', '$'], '', (string) ($fila['cargo'] ?? 0)), 2);
            $abono = round((float) str_replace([',', '$'], '', (string) ($fila['abono'] ?? 0)), 2);

            if ($cargo < 0 || $abono < 0 || ($cargo == 0.0 && $abono == 0.0)) {
                throw new RuntimeException("Fila {$linea}: debe indicar un monto positivo en 'cargo' o 'abono'.");
            }

            $tipoDoc = trim((string) ($fila['tipodocumento'] ?? 'Otro'));
            if (!in_array($tipoDoc, TipoDocumento::valores(), true)) {
                $tipoDoc = 'Otro';
            }

            $numAsiento = (int) $asiento;

            if (!isset($gruposAsientos[$numAsiento])) {
                $gruposAsientos[$numAsiento] = [
                    'asiento' => $numAsiento,
                    'fecha' => trim((string) ($fila['fecha'] ?? now()->toDateString())),
                    'concepto' => trim((string) ($fila['concepto'] ?? "Asiento #{$numAsiento}")),
                    'tipodocumento' => $tipoDoc,
                    'numerodocumento' => trim((string) ($fila['numerodocumento'] ?? "P-{$numAsiento}")),
                    'detalles' => [],
                ];
            }

            $gruposAsientos[$numAsiento]['detalles'][] = [
                'cuenta_id' => $cuentasPorCodigo[$codigoCuenta],
                'cargo' => $cargo,
                'abono' => $abono,
            ];
        }

        if (empty($gruposAsientos)) {
            throw new RuntimeException('El archivo no contiene filas válidas para importar.');
        }

        DB::transaction(function () use ($gruposAsientos, $usuarioId) {
            foreach ($gruposAsientos as $numAsiento => $datos) {
                $totalCargos = round(array_sum(array_column($datos['detalles'], 'cargo')), 2);
                $totalAbonos = round(array_sum(array_column($datos['detalles'], 'abono')), 2);

                if (abs($totalCargos - $totalAbonos) >= 0.01) {
                    throw new RuntimeException(
                        "El asiento #{$numAsiento} no cuadra: Cargos (\${$totalCargos}) ≠ Abonos (\${$totalAbonos})."
                    );
                }

                $partida = Partida::updateOrCreate(
                    ['asiento' => $numAsiento],
                    [
                        'fecha' => $datos['fecha'],
                        'concepto' => $datos['concepto'],
                        'tipodocumento' => $datos['tipodocumento'],
                        'numerodocumento' => $datos['numerodocumento'],
                        'usuario_id' => $usuarioId,
                    ]
                );

                $partida->detalles()->delete();
                foreach ($datos['detalles'] as $detalle) {
                    $partida->detalles()->create($detalle);
                }
            }
        });

        return count($gruposAsientos);
    }

    /**
     * Lee CSV (delimitado por coma o punto y coma) o Excel (.xlsx) nativamente sin dependencias externas.
     */
    private function leerArchivoTabular(UploadedFile $archivo): array
    {
        $ext = strtolower($archivo->getClientOriginalExtension());
        $ruta = $archivo->getRealPath();

        $matriz = match ($ext) {
            'csv', 'txt' => $this->leerCsv($ruta),
            'xlsx' => $this->leerXlsx($ruta),
            default => throw new RuntimeException('Formato no soportado. Usa archivos .csv o .xlsx.'),
        };

        if (count($matriz) < 2) {
            throw new RuntimeException('El archivo debe incluir una fila de encabezados y al menos una fila de datos.');
        }

        $encabezados = array_map(function ($col) {
            $limpio = preg_replace('/^\xEF\xBB\xBF/', '', (string) $col); // Quitar BOM UTF-8
            return strtolower(trim($limpio));
        }, array_shift($matriz));

        $resultado = [];
        foreach ($matriz as $fila) {
            $asociativa = [];
            foreach ($encabezados as $idx => $clave) {
                if ($clave !== '') {
                    $asociativa[$clave] = $fila[$idx] ?? '';
                }
            }
            $resultado[] = $asociativa;
        }

        return $resultado;
    }

    private function leerCsv(string $ruta): array
    {
        $contenido = file_get_contents($ruta);
        $primeraLinea = strtok($contenido, "\r\n") ?: '';
        $delimitador = substr_count($primeraLinea, ';') > substr_count($primeraLinea, ',') ? ';' : ',';

        $filas = [];
        if (($handle = fopen($ruta, 'r')) !== false) {
            while (($data = fgetcsv($handle, 0, $delimitador)) !== false) {
                $filas[] = $data;
            }
            fclose($handle);
        }

        return $filas;
    }

    private function leerXlsx(string $ruta): array
    {
        $zip = new ZipArchive();
        if ($zip->open($ruta) !== true) {
            throw new RuntimeException('No se pudo abrir el archivo Excel (.xlsx).');
        }

        $sharedStrings = [];
        if (($xmlStrings = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $sst = new SimpleXMLElement($xmlStrings);
            foreach ($sst->si as $si) {
                if (isset($si->t)) {
                    $sharedStrings[] = (string) $si->t;
                } else {
                    $texto = '';
                    foreach ($si->r as $r) {
                        $texto .= (string) $r->t;
                    }
                    $sharedStrings[] = $texto;
                }
            }
        }

        $xmlSheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($xmlSheet === false) {
            throw new RuntimeException('El libro Excel no contiene una hoja válida (sheet1.xml).');
        }

        $sheet = new SimpleXMLElement($xmlSheet);
        $filas = [];

        foreach ($sheet->sheetData->row as $row) {
            $filaActual = [];
            foreach ($row->c as $c) {
                $ref = (string) $c['r'];
                $letrasCol = preg_replace('/[0-9]/', '', $ref);
                $indiceCol = $this->columnaAIndice($letrasCol);

                $tipo = (string) $c['t'];
                $valor = isset($c->v) ? (string) $c->v : '';

                if ($tipo === 's' && isset($sharedStrings[(int) $valor])) {
                    $valor = $sharedStrings[(int) $valor];
                } elseif ($tipo === 'inlineStr' && isset($c->is->t)) {
                    $valor = (string) $c->is->t;
                }

                $filaActual[$indiceCol] = $valor;
            }

            if (!empty($filaActual)) {
                $maxCol = max(array_keys($filaActual));
                $filaNormalizada = [];
                for ($i = 0; $i <= $maxCol; $i++) {
                    $filaNormalizada[] = $filaActual[$i] ?? '';
                }
                $filas[] = $filaNormalizada;
            }
        }

        return $filas;
    }

    private function columnaAIndice(string $letras): int
    {
        $indice = 0;
        $len = strlen($letras);
        for ($i = 0; $i < $len; $i++) {
            $indice = $indice * 26 + (ord(strtoupper($letras[$i])) - 64);
        }
        return max(0, $indice - 1);
    }
}