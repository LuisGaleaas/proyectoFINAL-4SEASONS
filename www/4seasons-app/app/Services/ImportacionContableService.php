<?php

namespace App\Services;

use App\Enums\TipoCuenta;
use App\Enums\TipoDocumento;
use App\Models\Cuenta;
use App\Models\Partida;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class ImportacionContableService
{
    private const ALIAS_COLUMNAS_CUENTAS = [
        'codigo' => 'codigo',
        'codigo de cuenta' => 'codigo',
        'codigo de la cuenta' => 'codigo',
        'cuenta' => 'cuenta',
        'nombre' => 'cuenta',
        'nombre de cuenta' => 'cuenta',
        'nombre de la cuenta' => 'cuenta',
        'tipocuenta' => 'tipocuenta',
        'tipo cuenta' => 'tipocuenta',
        'tipo de cuenta' => 'tipocuenta',
        'tiposaldo' => 'tiposaldo',
        'tipo saldo' => 'tiposaldo',
        'tipo de saldo' => 'tiposaldo',
        'naturaleza' => 'tiposaldo',
        'naturaleza de cuenta' => 'tiposaldo',
        'naturaleza de la cuenta' => 'tiposaldo',
        'naturaleza del saldo' => 'tiposaldo',
        'saldo' => 'saldo',
        'saldo inicial' => 'saldo',
    ];

    public const ENCABEZADOS_FORMATO_CUENTAS = [
        'Código',
        'Nombre de cuenta',
        'Tipo de cuenta',
        'Naturaleza de cuenta',
        'Saldo Inicial',
    ];

    //Importa el catálogo de cuentas desde CSV o XLSX.

    public function importarCuentas(UploadedFile $archivo): array
    {
        $filas = $this->leerArchivoTabular($archivo);

        $columnas = $this->mapearColumnasCuentas(array_keys($filas[0] ?? []));
        $faltantes = array_diff(['codigo', 'cuenta', 'tipocuenta', 'tiposaldo'], array_values($columnas));
        if ($faltantes !== []) {
            $nombres = ['codigo' => 'Código', 'cuenta' => 'Nombre de cuenta', 'tipocuenta' => 'Tipo de cuenta', 'tiposaldo' => 'Naturaleza de cuenta'];
            throw new ImportacionException([
                'Faltan columnas en el archivo: ' . implode(', ', array_map(fn ($c) => $nombres[$c], $faltantes))
                . '. Usa el formato: ' . implode(', ', self::ENCABEZADOS_FORMATO_CUENTAS) . '.',
            ]);
        }

        $tiposCuenta = [];
        foreach (TipoCuenta::valores() as $valor) {
            $tiposCuenta[$this->normalizarTexto($valor)] = $valor;
        }
        $tiposSaldo = [];
        foreach (Cuenta::TIPOS_SALDO as $valor) {
            $tiposSaldo[$this->normalizarTexto($valor)] = $valor;
        }

        $errores = [];
        $validas = [];
        $lineaPorCodigo = [];

        foreach ($filas as $numFila => $filaOriginal) {
            $linea = $numFila + 2;

            $fila = [];
            foreach ($columnas as $encabezado => $campo) {
                $fila[$campo] = trim((string) ($filaOriginal[$encabezado] ?? ''));
            }

            $codigo = $fila['codigo'] ?? '';
            $nombre = $fila['cuenta'] ?? '';
            $tipoCuenta = $fila['tipocuenta'] ?? '';
            $tipoSaldo = $fila['tiposaldo'] ?? '';
            $saldoTexto = $fila['saldo'] ?? '';

            //Se ignoran las filas vacías
            if ($codigo === '' && $nombre === '' && $tipoCuenta === '' && $tipoSaldo === '' && $saldoTexto === '') {
                continue;
            }

            $erroresFila = [];

            if ($codigo === '') {
                $erroresFila[] = 'el código es obligatorio';
            } elseif (mb_strlen($codigo) > 50) {
                $erroresFila[] = 'el código no puede tener más de 50 caracteres';
            } elseif (isset($lineaPorCodigo[$codigo])) {
                $erroresFila[] = "el código {$codigo} ya aparece en la fila {$lineaPorCodigo[$codigo]}";
            }

            if ($nombre === '') {
                $erroresFila[] = 'el nombre de la cuenta es obligatorio';
            } elseif (mb_strlen($nombre) > 150) {
                $erroresFila[] = 'el nombre de la cuenta no puede tener más de 150 caracteres';
            }

            $tipoCuentaValido = $tiposCuenta[$this->normalizarTexto($tipoCuenta)] ?? null;
            if ($tipoCuentaValido === null) {
                $erroresFila[] = $tipoCuenta === ''
                    ? 'el tipo de cuenta es obligatorio'
                    : "el tipo de cuenta «{$tipoCuenta}» no es válido (usa: " . implode(', ', TipoCuenta::valores()) . ')';
            }

            $tipoSaldoValido = $tiposSaldo[$this->normalizarTexto($tipoSaldo)] ?? null;
            if ($tipoSaldoValido === null) {
                $erroresFila[] = $tipoSaldo === ''
                    ? 'la naturaleza de la cuenta es obligatoria'
                    : "la naturaleza «{$tipoSaldo}» no es válida (usa: Deudor o Acreedor)";
            }

            $saldo = $this->convertirMonto($saldoTexto);
            if ($saldo === null) {
                $erroresFila[] = "el saldo inicial «{$saldoTexto}» no es un número válido";
            } elseif ($saldo < 0) {
                $erroresFila[] = 'el saldo inicial no puede ser negativo';
            } elseif ($saldo > 999999999999.99) {
                $erroresFila[] = 'el saldo inicial es demasiado grande';
            }

            if ($codigo !== '' && !isset($lineaPorCodigo[$codigo])) {
                $lineaPorCodigo[$codigo] = $linea;
            }

            if ($erroresFila !== []) {
                $errores[] = "Fila {$linea}: " . implode('; ', $erroresFila) . '.';
                continue;
            }

            $validas[] = [
                'codigo' => $codigo,
                'cuenta' => $nombre,
                'saldo' => round($saldo, 2),
                'tipocuenta' => $tipoCuentaValido,
                'tiposaldo' => $tipoSaldoValido,
            ];
        }

        if ($errores !== []) {
            throw new ImportacionException($errores);
        }

        if ($validas === []) {
            throw new ImportacionException(['El archivo no contiene cuentas para importar.']);
        }

        $resultado = ['creadas' => 0, 'actualizadas' => 0];

        DB::transaction(function () use ($validas, &$resultado) {
            foreach ($validas as $datos) {
                $cuenta = Cuenta::updateOrCreate(
                    ['codigo' => $datos['codigo']],
                    [
                        'cuenta' => $datos['cuenta'],
                        'saldo' => $datos['saldo'],
                        'tipocuenta' => $datos['tipocuenta'],
                        'tiposaldo' => $datos['tiposaldo'],
                    ]
                );

                $cuenta->wasRecentlyCreated ? $resultado['creadas']++ : $resultado['actualizadas']++;
            }
        });

        return $resultado;
    }

    private function mapearColumnasCuentas(array $encabezados): array
    {
        $columnas = [];
        foreach ($encabezados as $encabezado) {
            $clave = $this->normalizarTexto(str_replace('_', ' ', (string) $encabezado));
            $campo = self::ALIAS_COLUMNAS_CUENTAS[$clave] ?? null;

            if ($campo !== null && !in_array($campo, $columnas, true)) {
                $columnas[$encabezado] = $campo;
            }
        }

        return $columnas;
    }


    private function normalizarTexto(string $texto): string
    {
        $texto = Str::lower(Str::ascii(trim($texto)));

        return trim((string) preg_replace('/\s+/', ' ', $texto));
    }

 
    private function convertirMonto(string $valor): ?float
    {
        $limpio = str_replace(['$', ' ', "\u{00A0}"], '', trim($valor));
        if ($limpio === '' || $limpio === '-') {
            return 0.0;
        }

        $negativo = false;
        if (preg_match('/^\((.*)\)$/', $limpio, $coincidencia)) {
            $limpio = $coincidencia[1];
            $negativo = true;
        }

        $ultimaComa = strrpos($limpio, ',');
        $ultimoPunto = strrpos($limpio, '.');

        if ($ultimaComa !== false && $ultimoPunto !== false) {

            $limpio = $ultimaComa > $ultimoPunto
                ? str_replace(['.', ','], ['', '.'], $limpio)
                : str_replace(',', '', $limpio);
        } elseif ($ultimaComa !== false) {

            $limpio = substr_count($limpio, ',') === 1 && preg_match('/,\d{1,2}$/', $limpio)
                ? str_replace(',', '.', $limpio)
                : str_replace(',', '', $limpio);
        }

        if (!is_numeric($limpio)) {
            return null;
        }

        return $negativo ? -(float) $limpio : (float) $limpio;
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
     * Lee CSV (delimitado por coma o punto y coma) o Excel (.xlsx)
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
        $contenido = (string) file_get_contents($ruta);
        $contenido = preg_replace('/^\xEF\xBB\xBF/', '', $contenido);

        // Excel en Windows guarda «CSV (delimitado por comas)» en ANSI (Windows-1252).
        if (!mb_check_encoding($contenido, 'UTF-8')) {
            $contenido = mb_convert_encoding($contenido, 'UTF-8', 'Windows-1252');
        }

        $primeraLinea = strtok($contenido, "\r\n") ?: '';
        $conteos = [
            ',' => substr_count($primeraLinea, ','),
            ';' => substr_count($primeraLinea, ';'),
            "\t" => substr_count($primeraLinea, "\t"),
        ];
        arsort($conteos);
        $delimitador = (string) array_key_first($conteos);

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $contenido);
        rewind($handle);

        $filas = [];
        while (($data = fgetcsv($handle, 0, $delimitador, '"', '')) !== false) {
            if ($data === [null]) {
                continue; // línea en blanco
            }
            $filas[] = $data;
        }
        fclose($handle);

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

        $xmlSheet = $zip->getFromName($this->rutaPrimeraHoja($zip));
        $zip->close();

        if ($xmlSheet === false) {
            throw new RuntimeException('El libro Excel no contiene una hoja válida.');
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

 
    private function rutaPrimeraHoja(ZipArchive $zip): string
    {
        $predeterminada = 'xl/worksheets/sheet1.xml';

        $xmlLibro = $zip->getFromName('xl/workbook.xml');
        $xmlRelaciones = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($xmlLibro === false || $xmlRelaciones === false) {
            return $predeterminada;
        }

        $libro = new SimpleXMLElement($xmlLibro);
        $primeraHoja = $libro->sheets->sheet[0] ?? null;
        if ($primeraHoja === null) {
            return $predeterminada;
        }

        $idRelacion = (string) $primeraHoja->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];

        foreach ((new SimpleXMLElement($xmlRelaciones))->Relationship as $relacion) {
            if ((string) $relacion['Id'] === $idRelacion) {
                $destino = (string) $relacion['Target'];

                return str_starts_with($destino, '/') ? ltrim($destino, '/') : 'xl/' . $destino;
            }
        }

        return $predeterminada;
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