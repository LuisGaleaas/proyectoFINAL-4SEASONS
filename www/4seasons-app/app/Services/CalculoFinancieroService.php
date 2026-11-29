<?php

namespace App\Services;

class CalculoFinancieroService
{
    /**
     * Calcula los Factores de Equivalencia Financiera con precisión completa:
     * (A/P, i, n), (A/F, i, n), (P/A, i, n), (P/F, i, n) y (P/F, i, t) para t = 0..n.
     *
     * @return array{ap: float, af: float, pa: float, pf_n: float, pf_por_anio: array<int, float>}
     */
    public function factoresEquivalencia(float|string $tasaInteres, int|string $vidaUtil): array
    {
        $i = max(0.0, (float) $tasaInteres) / 100.0;
        $n = max(1, (int) $vidaUtil);

        $pfPorAnio = [0 => 1.0];
        for ($t = 1; $t <= $n; $t++) {
            $pfPorAnio[$t] = 1.0 / ((1.0 + $i) ** $t);
        }

        if ($i === 0.0) {
            return [
                'ap' => 1.0 / $n,
                'af' => 1.0 / $n,
                'pa' => (float) $n,
                'pf_n' => 1.0,
                'pf_por_anio' => $pfPorAnio,
            ];
        }

        $potencia = (1.0 + $i) ** $n;
        $denominador = $potencia - 1.0;

        $ap = $denominador > 0.0 ? ($i * $potencia) / $denominador : 0.0;
        $af = $denominador > 0.0 ? $i / $denominador : 0.0;
        $pa = ($i * $potencia) > 0.0 ? $denominador / ($i * $potencia) : 0.0;
        $pfN = 1.0 / $potencia;

        return [
            'ap' => $ap,
            'af' => $af,
            'pa' => $pa,
            'pf_n' => $pfN,
            'pf_por_anio' => $pfPorAnio,
        ];
    }

    /**
     * Método 1: Depreciación en Línea Recta (LR)
     * Cuota constante: D = (I_0 - VS) / n
     * Conserva precisión exacta para cálculos fiscales y redondea solo en campos de presentación.
     *
     * @return array<int, array{anio: int, cuota: float, acumulada: float, saldo: float, cuota_exacta: float, acumulada_exacta: float, saldo_exacto: float}>
     */
    public function depreciacionLineaRecta(float|string $costo, float|string $valorSalvamento, int|string $vidaUtil): array
    {
        if (!is_numeric($costo) || !is_numeric($valorSalvamento) || !is_numeric($vidaUtil)) {
            return [];
        }

        $costo = (float) $costo;
        $salvamento = (float) $valorSalvamento;
        $n = (int) $vidaUtil;

        if ($n <= 0 || $costo <= 0) {
            return [];
        }

        $base = max($costo - $salvamento, 0.0);
        $cuotaExacta = $base / $n;
        $tabla = [];

        for ($anio = 1; $anio <= $n; $anio++) {
            $depAcumExacta = $cuotaExacta * $anio;
            $saldoExacto = max($costo - $depAcumExacta, $salvamento);

            $tabla[] = [
                'anio' => $anio,
                'cuota' => round($cuotaExacta, 2),
                'acumulada' => round($depAcumExacta, 2),
                'saldo' => round($saldoExacto, 2),
                'cuota_exacta' => $cuotaExacta,
                'acumulada_exacta' => $depAcumExacta,
                'saldo_exacto' => $saldoExacto,
            ];
        }

        return $tabla;
    }

    /**
     * Método 2: Depreciación Acelerada por Suma de los Dígitos de los Años (SDA)
     * S = n(n + 1) / 2
     * Cuota_t = (I_0 - VS) * ((n - t + 1) / S)
     *
     * @return array<int, array{anio: int, cuota: float, acumulada: float, saldo: float, cuota_exacta: float, acumulada_exacta: float, saldo_exacto: float}>
     */
    public function depreciacionSumaDigitos(float|string $costo, float|string $valorSalvamento, int|string $vidaUtil): array
    {
        if (!is_numeric($costo) || !is_numeric($valorSalvamento) || !is_numeric($vidaUtil)) {
            return [];
        }

        $costo = (float) $costo;
        $salvamento = (float) $valorSalvamento;
        $n = (int) $vidaUtil;

        if ($n <= 0 || $costo <= 0) {
            return [];
        }

        $base = max($costo - $salvamento, 0.0);
        $sumaDigitos = ($n * ($n + 1)) / 2.0;

        if ($sumaDigitos <= 0.0) {
            return [];
        }

        $tabla = [];
        $depAcumExacta = 0.0;

        for ($anio = 1; $anio <= $n; $anio++) {
            $factor = ($n - $anio + 1) / $sumaDigitos;
            $cuotaExacta = $base * $factor;
            $depAcumExacta += $cuotaExacta;
            $saldoExacto = max($costo - $depAcumExacta, $salvamento);

            $tabla[] = [
                'anio' => $anio,
                'cuota' => round($cuotaExacta, 2),
                'acumulada' => round($depAcumExacta, 2),
                'saldo' => round($saldoExacto, 2),
                'cuota_exacta' => $cuotaExacta,
                'acumulada_exacta' => $depAcumExacta,
                'saldo_exacto' => $saldoExacto,
            ];
        }

        return $tabla;
    }

    /**
     * Ecuación (9.6) — Valor de Salvamento recalculado al horizonte común de planeación T:
     * VS_T = I_0 - [ (I_0 - VS_n) / n ] * T
     */
    public function valorSalvamentoTruncado(
        float|string $inversionInicial,
        float|string $salvamentoOriginal,
        int|string $vidaUtilOriginal,
        int|string $horizonteComunT
    ): float {
        $i0 = max(0.0, (float) $inversionInicial);
        $vsN = max(0.0, (float) $salvamentoOriginal);
        $n = max(1, (int) $vidaUtilOriginal);
        $t = max(1, min($n, (int) $horizonteComunT));

        if ($t === $n) {
            return $vsN;
        }

        $vsT = $i0 - ((($i0 - $vsN) / $n) * $t);

        return max(0.0, $vsT);
    }

    /**
     * Normaliza una colección/arreglo de varianzas anuales indexándolas por año (1..$vidaUtil).
     * Los años faltantes se inicializan en 0.0 ("Sin varianza").
     *
     * @return array<int, array{varianza_ingreso_pct: float, varianza_costo_pct: float}>
     */
    public function normalizarVarianzas(iterable $varianzas, int $vidaUtil): array
    {
        if (
            is_array($varianzas)
            && count($varianzas) === $vidaUtil
            && isset($varianzas[1]['varianza_ingreso_pct'], $varianzas[$vidaUtil]['varianza_costo_pct'])
        ) {
            return $varianzas;
        }

        $mapa = [];
        for ($anio = 1; $anio <= $vidaUtil; $anio++) {
            $mapa[$anio] = [
                'varianza_ingreso_pct' => 0.0,
                'varianza_costo_pct' => 0.0,
            ];
        }

        foreach ($varianzas as $clave => $item) {
            if (is_object($item)) {
                $anio = isset($item->anio) ? (int) $item->anio : (int) $clave;
                $varIng = (float) ($item->varianza_ingreso_pct ?? 0.0);
                $varCost = (float) ($item->varianza_costo_pct ?? 0.0);
            } elseif (is_array($item)) {
                $anio = isset($item['anio']) ? (int) $item['anio'] : (int) $clave;
                $varIng = (float) ($item['varianza_ingreso_pct'] ?? 0.0);
                $varCost = (float) ($item['varianza_costo_pct'] ?? 0.0);
            } else {
                continue;
            }

            if ($anio >= 1 && $anio <= $vidaUtil) {
                $mapa[$anio] = [
                    'varianza_ingreso_pct' => max(-100.0, $varIng),
                    'varianza_costo_pct' => max(-100.0, $varCost),
                ];
            }
        }

        return $mapa;
    }

    /**
     * Resuelve la tabla de depreciación activa ('LR' o 'SDA') con precisión exacta.
     */
    private function obtenerTablaDepreciacion(
        float $inversionInicial,
        float $salvamento,
        int $vidaUtil,
        string $metodoDepreciacion = 'LR',
        ?array $tablaPrecalculada = null
    ): array {
        if ($tablaPrecalculada !== null) {
            return $tablaPrecalculada;
        }

        if ($inversionInicial <= 0.0 || $vidaUtil <= 0) {
            return [];
        }

        return strtoupper($metodoDepreciacion) === 'SDA'
            ? $this->depreciacionSumaDigitos($inversionInicial, $salvamento, $vidaUtil)
            : $this->depreciacionLineaRecta($inversionInicial, $salvamento, $vidaUtil);
    }

    /**
     * Construye la Tabla Proforma paso a paso del Flujo Neto de Efectivo Después de Impuestos (FNE / FEDI)
     * desde el Año 0 hasta el Año n sin redondeo intermedio en el cálculo de descuento.
     */
    public function construirTablaProforma(
        float|string $ingresoAnual,
        float|string $costoAnual,
        float|string $inversionInicial,
        float|string $salvamento,
        int|string $vidaUtil,
        float|string $tasaTmar,
        float|string $tasaImpuesto = 30.0,
        iterable $varianzas = [],
        string $metodoDepreciacion = 'LR',
        ?array $tablaDepPrecalculada = null
    ): array {
        $ingBase = (float) $ingresoAnual;
        $costBase = (float) $costoAnual;
        $p = (float) $inversionInicial;
        $f = (float) $salvamento;
        $n = max(1, (int) $vidaUtil);
        $i = max(0.0, (float) $tasaTmar) / 100.0;
        $tIsr = max(0.0, (float) $tasaImpuesto) / 100.0;

        $varianzasMap = $this->normalizarVarianzas($varianzas, $n);
        $tablaDep = $this->obtenerTablaDepreciacion($p, $f, $n, $metodoDepreciacion, $tablaDepPrecalculada);

        $filas = [
            [
                'anio' => 0,
                'ingreso' => 0.0,
                'costo' => 0.0,
                'depreciacion' => 0.0,
                'uai' => 0.0,
                'isr' => 0.0,
                'utilidad_neta' => 0.0,
                'inversion_salvamento' => round(-$p, 2),
                'fne_exacto' => -$p,
                'fne' => round(-$p, 2),
                'factor_pf' => 1.0,
                'vp_exacto' => -$p,
                'vp' => round(-$p, 2),
            ],
        ];

        $vpnExacto = -$p;

        for ($anio = 1; $anio <= $n; $anio++) {
            $varIng = $varianzasMap[$anio]['varianza_ingreso_pct'];
            $varCost = $varianzasMap[$anio]['varianza_costo_pct'];

            $ingresoT = $ingBase * (1.0 + ($varIng / 100.0));
            $costoT = $costBase * (1.0 + ($varCost / 100.0));
            $depExacta = isset($tablaDep[$anio - 1])
                ? (float) ($tablaDep[$anio - 1]['cuota_exacta'] ?? $tablaDep[$anio - 1]['cuota'] ?? 0.0)
                : 0.0;

            $uai = $ingresoT - $costoT - $depExacta;
            $isr = max(0.0, $uai * $tIsr);
            $utilidadNeta = $uai - $isr;
            $rescateAnio = $anio === $n ? $f : 0.0;

            // FNE = UAI - ISR + Depreciación (+ VS en año n) === (Ingreso - Costo) - ISR (+ VS)
            $fneExacto = $utilidadNeta + $depExacta + $rescateAnio;
            $factorPf = 1.0 / ((1.0 + $i) ** $anio);
            $vpExacto = $fneExacto * $factorPf;
            $vpnExacto += $vpExacto;

            $filas[] = [
                'anio' => $anio,
                'ingreso' => round($ingresoT, 2),
                'costo' => round($costoT, 2),
                'depreciacion' => round($depExacta, 2),
                'uai' => round($uai, 2),
                'isr' => round($isr, 2),
                'utilidad_neta' => round($utilidadNeta, 2),
                'inversion_salvamento' => round($rescateAnio, 2),
                'fne_exacto' => $fneExacto,
                'fne' => round($fneExacto, 2),
                'factor_pf' => round($factorPf, 6),
                'vp_exacto' => $vpExacto,
                'vp' => round($vpExacto, 2),
            ];
        }

        return [
            'filas' => $filas,
            'vpn_exacto' => $vpnExacto,
            'vpn' => round($vpnExacto, 2),
        ];
    }

    /**
     * Construye los flujos para el diagrama de línea de tiempo (Año 0..n) mostrando exactamente
     * los Flujos Netos de Efectivo Después de Impuestos (FNE_t) empleados en el VPN.
     *
     * @return array<int, array{anio: int, ingreso: float, costo: float, isr: float, monto: float, varianza_ingreso_pct: float, varianza_costo_pct: float}>
     */
    public function flujosNetosTimeline(
        float|string $ingresoAnual,
        float|string $costoAnual,
        float|string $inversionInicial,
        float|string $salvamento,
        int|string $vidaUtil,
        iterable $varianzas = [],
        float|string $tasaImpuesto = 30.0,
        string $metodoDepreciacion = 'LR',
        ?array $tablaDepPrecalculada = null
    ): array {
        if (
            !is_numeric($ingresoAnual) ||
            !is_numeric($costoAnual) ||
            !is_numeric($inversionInicial) ||
            !is_numeric($salvamento) ||
            !is_numeric($vidaUtil) ||
            !is_numeric($tasaImpuesto)
        ) {
            return [];
        }

        $ingresoBase = (float) $ingresoAnual;
        $costoBase = (float) $costoAnual;
        $p = (float) $inversionInicial;
        $f = (float) $salvamento;
        $n = (int) $vidaUtil;
        $tIsr = max(0.0, (float) $tasaImpuesto) / 100.0;

        if ($n < 1) {
            return [];
        }

        $varianzasMap = $this->normalizarVarianzas($varianzas, $n);
        $tablaDep = $this->obtenerTablaDepreciacion($p, $f, $n, $metodoDepreciacion, $tablaDepPrecalculada);

        $timeline = [
            [
                'anio' => 0,
                'ingreso' => 0.0,
                'costo' => round($p, 2),
                'isr' => 0.0,
                'monto' => round(-$p, 2),
                'varianza_ingreso_pct' => 0.0,
                'varianza_costo_pct' => 0.0,
            ],
        ];

        for ($anio = 1; $anio <= $n; $anio++) {
            $varIng = $varianzasMap[$anio]['varianza_ingreso_pct'];
            $varCost = $varianzasMap[$anio]['varianza_costo_pct'];

            $ingresoT = $ingresoBase * (1.0 + ($varIng / 100.0));
            $costoT = $costoBase * (1.0 + ($varCost / 100.0));
            $depExacta = isset($tablaDep[$anio - 1])
                ? (float) ($tablaDep[$anio - 1]['cuota_exacta'] ?? $tablaDep[$anio - 1]['cuota'] ?? 0.0)
                : 0.0;

            $uai = $ingresoT - $costoT - $depExacta;
            $isr = max(0.0, $uai * $tIsr);
            $fneExacto = ($ingresoT - $costoT) - $isr + ($anio === $n ? $f : 0.0);

            $timeline[] = [
                'anio' => $anio,
                'ingreso' => round($ingresoT, 2),
                'costo' => round($costoT, 2),
                'isr' => round($isr, 2),
                'monto' => round($fneExacto, 2),
                'varianza_ingreso_pct' => round($varIng, 2),
                'varianza_costo_pct' => round($varCost, 2),
            ];
        }

        return $timeline;
    }

    /**
     * Construye los Flujos Netos de Efectivo Después de Impuestos (FNE / FEDI) año con año
     * conservando precisión completa (float) sin redondeo intermedio antes de descontar.
     *
     * @return array<int, float>
     */
    public function flujoDespuesDeImpuestos(
        float|string $ingresoAnual,
        float|string $costoAnual,
        float|string $inversionInicial,
        float|string $salvamento,
        int|string $vidaUtil,
        float|string $tasaImpuesto = 30.0,
        iterable $varianzas = [],
        ?array $tablaDepPrecalculada = null,
        string $metodoDepreciacion = 'LR'
    ): array {
        if (
            !is_numeric($ingresoAnual) ||
            !is_numeric($costoAnual) ||
            !is_numeric($inversionInicial) ||
            !is_numeric($salvamento) ||
            !is_numeric($vidaUtil) ||
            !is_numeric($tasaImpuesto)
        ) {
            return [];
        }

        $ingreso = (float) $ingresoAnual;
        $costo = (float) $costoAnual;
        $p = (float) $inversionInicial;
        $f = (float) $salvamento;
        $n = (int) $vidaUtil;
        $t = max(0.0, (float) $tasaImpuesto) / 100.0;

        if ($n < 1) {
            return [];
        }

        $varianzasMap = $this->normalizarVarianzas($varianzas, $n);
        $flujos = [-$p];
        $tablaDep = $this->obtenerTablaDepreciacion($p, $f, $n, $metodoDepreciacion, $tablaDepPrecalculada);

        for ($anio = 1; $anio <= $n; $anio++) {
            $ingresoT = $ingreso * (1.0 + ($varianzasMap[$anio]['varianza_ingreso_pct'] / 100.0));
            $costoT = $costo * (1.0 + ($varianzasMap[$anio]['varianza_costo_pct'] / 100.0));

            $depExacta = isset($tablaDep[$anio - 1])
                ? (float) ($tablaDep[$anio - 1]['cuota_exacta'] ?? $tablaDep[$anio - 1]['cuota'] ?? 0.0)
                : 0.0;

            $uai = $ingresoT - $costoT - $depExacta;
            $impuesto = max(0.0, $uai * $t);
            $fne = ($ingresoT - $costoT) - $impuesto;

            if ($anio === $n) {
                $fne += $f;
            }

            $flujos[] = $fne;
        }

        return $flujos;
    }

    /**
     * Calcula el Valor Presente Neto (VPN / VAN) en precisión completa sin redondeo intermedio.
     *
     * @param array<int, float|int> $flujos
     */
    public function calcularVpnSinRedondear(array $flujos, float|string $tasaInteres): float
    {
        if (!is_numeric($tasaInteres) || empty($flujos)) {
            return 0.0;
        }

        $i = (float) $tasaInteres / 100.0;
        if ($i <= -1.0) {
            return 0.0;
        }

        $vpn = 0.0;
        foreach (array_values($flujos) as $t => $fne) {
            $divisor = (1.0 + $i) ** $t;
            if (!is_finite($divisor) || $divisor === 0.0) {
                return 0.0;
            }
            $vpn += (float) $fne / $divisor;
        }

        return is_finite($vpn) ? $vpn : 0.0;
    }

    /**
     * Valor Presente Neto (VPN / VAN) — Ecuación (9.1):
     * VPN = Sumatoria_{t=0..n} [ FNE_t / (1 + i)^t ]
     *
     * @param array<int, float|int> $flujos
     */
    public function calcularVpn(array $flujos, float|string $tasaInteres): float
    {
        return round($this->calcularVpnSinRedondear($flujos, $tasaInteres), 2);
    }

    /**
     * Ecuación (9.4) — CAUE / BAUE dual:
     * - Modo Flujos Netos ($ingresoAnual > 0): BAUE = VPN * (A/P, i, n) usando los mismos FNE después de impuestos.
     * - Modo Solo Costos ($ingresoAnual <= 0): CAUE = I_0*(A/P, i, n) + Sum[C_t*(P/F, i, t)*(A/P, i, n)] - VS*(A/F, i, n).
     */
    public function calcularCaue(
        float|string $inversionInicial,
        float|string $costoAnual,
        float|string $valorSalvamento,
        float|string $tasaInteres,
        int|string $vidaUtil,
        iterable $varianzas = [],
        float|string $ingresoAnual = 0.0,
        float|string $tasaImpuesto = 30.0,
        string $metodoDepreciacion = 'LR',
        ?array $tablaDepPrecalculada = null
    ): float {
        if (
            !is_numeric($inversionInicial) ||
            !is_numeric($costoAnual) ||
            !is_numeric($valorSalvamento) ||
            !is_numeric($tasaInteres) ||
            !is_numeric($vidaUtil) ||
            !is_numeric($ingresoAnual) ||
            !is_numeric($tasaImpuesto)
        ) {
            return 0.0;
        }

        $p = (float) $inversionInicial;
        $a = (float) $costoAnual;
        $f = (float) $valorSalvamento;
        $ing = (float) $ingresoAnual;
        $i = (float) $tasaInteres / 100.0;
        $n = (int) $vidaUtil;

        if ($n < 1 || $n > 50 || $i < 0.0 || $i > 1.0) {
            return 0.0;
        }

        $varianzasMap = $this->normalizarVarianzas($varianzas, $n);

        // Modo Flujos Netos (con ingresos > 0): BAUE = VPN * (A/P, i, n)
        if ($ing > 0.0) {
            $flujosFne = $this->flujoDespuesDeImpuestos(
                $ing,
                $a,
                $p,
                $f,
                $n,
                $tasaImpuesto,
                $varianzasMap,
                $tablaDepPrecalculada,
                $metodoDepreciacion
            );
            $vpnExacto = $this->calcularVpnSinRedondear($flujosFne, $tasaInteres);

            if ($i === 0.0) {
                return round($vpnExacto / $n, 2);
            }

            $potencia = (1.0 + $i) ** $n;
            $denominador = $potencia - 1.0;
            if (!is_finite($potencia) || $denominador === 0.0) {
                return 0.0;
            }

            $factorAP = ($i * $potencia) / $denominador;
            $baue = $vpnExacto * $factorAP;

            return is_finite($baue) ? round($baue, 2) : 0.0;
        }

        // Modo Solo Costos (ingresos == 0): CAUE puro de desembolso anual equivalente
        if ($i === 0.0) {
            $sumaCostos = 0.0;
            for ($t = 1; $t <= $n; $t++) {
                $sumaCostos += $a * (1.0 + ($varianzasMap[$t]['varianza_costo_pct'] / 100.0));
            }

            return round(($p + $sumaCostos - $f) / $n, 2);
        }

        $potencia = (1.0 + $i) ** $n;
        if (!is_finite($potencia)) {
            return 0.0;
        }

        $denominador = $potencia - 1.0;
        if ($denominador === 0.0) {
            return round($a, 2);
        }

        $vpCostosAnuales = 0.0;
        for ($t = 1; $t <= $n; $t++) {
            $costoT = $a * (1.0 + ($varianzasMap[$t]['varianza_costo_pct'] / 100.0));
            $vpCostosAnuales += $costoT / ((1.0 + $i) ** $t);
        }

        $factorAP = ($i * $potencia) / $denominador;
        $factorAF = $i / $denominador;
        $caue = ($p * $factorAP) + ($vpCostosAnuales * $factorAP) - ($f * $factorAF);

        return is_finite($caue) ? round($caue, 2) : 0.0;
    }

    /**
     * Tasa Interna de Rendimiento (TIR) — Ecuaciones (9.2) y (9.3):
     * Límite inferior bajo = 0.0 (devuelve null cuando VAN(0%) <= 0 o no existe TIR real positiva).
     * Precisión de convergencia de bisección: 1e-7.
     *
     * @param array<int, float|int> $flujos
     */
    public function calcularTir(array $flujos, float $precision = 1e-7, int $maxIter = 1000): ?float
    {
        $flujos = array_values($flujos);

        if (count($flujos) < 2 || (float) $flujos[0] >= 0.0) {
            return null;
        }

        $evaluarVpn = function (float $tasa) use ($flujos): float {
            $suma = 0.0;
            foreach ($flujos as $t => $cf) {
                $suma += (float) $cf / ((1.0 + $tasa) ** $t);
            }
            return $suma;
        };

        $bajo = 0.0;
        $vpnBajo = $evaluarVpn($bajo);

        if (!is_finite($vpnBajo) || $vpnBajo <= 0.0) {
            return null;
        }

        $alto = 5.0;
        $vpnAlto = $evaluarVpn($alto);
        while (is_finite($vpnAlto) && $vpnAlto > 0.0 && $alto < 100.0) {
            $alto *= 2.0;
            $vpnAlto = $evaluarVpn($alto);
        }

        if (!is_finite($vpnAlto) || $vpnBajo * $vpnAlto > 0.0) {
            return null;
        }

        $medio = ($bajo + $alto) / 2.0;

        for ($iter = 0; $iter < $maxIter; $iter++) {
            $medio = ($bajo + $alto) / 2.0;
            $vpnMedio = $evaluarVpn($medio);

            if (($alto - $bajo) / 2.0 < $precision || $vpnMedio === 0.0) {
                return round($medio * 100.0, 2);
            }

            if ($vpnBajo * $vpnMedio < 0.0) {
                $alto = $medio;
            } else {
                $bajo = $medio;
                $vpnBajo = $vpnMedio;
            }
        }

        return round($medio * 100.0, 2);
    }

    /**
     * Relación Beneficio / Costo (RCB) — Ecuación (9.5) consistente después de impuestos:
     * RCB = [ Sum(Y_t / (1 + i)^t) + VS / (1 + i)^n ] / [ I_0 + Sum((C_t + ISR_t) / (1 + i)^t) ]
     */
    public function calcularBeneficioCosto(
        float|string $inversionInicial,
        float|string $ingresosAnuales,
        float|string $costosAnuales,
        float|string $salvamento,
        float|string $tasaInteres,
        int|string $vidaUtil,
        iterable $varianzas = [],
        float|string $tasaImpuesto = 30.0,
        string $metodoDepreciacion = 'LR',
        ?array $tablaDepPrecalculada = null
    ): float {
        if (
            !is_numeric($inversionInicial) ||
            !is_numeric($ingresosAnuales) ||
            !is_numeric($costosAnuales) ||
            !is_numeric($salvamento) ||
            !is_numeric($tasaInteres) ||
            !is_numeric($vidaUtil) ||
            !is_numeric($tasaImpuesto)
        ) {
            return 0.0;
        }

        $p = (float) $inversionInicial;
        $b = (float) $ingresosAnuales;
        $c = (float) $costosAnuales;
        $f = (float) $salvamento;
        $i = (float) $tasaInteres / 100.0;
        $n = (int) $vidaUtil;
        $tIsr = max(0.0, (float) $tasaImpuesto) / 100.0;

        if ($n < 1 || $i <= 0.0) {
            return 0.0;
        }

        $potencia = (1.0 + $i) ** $n;
        if (!is_finite($potencia) || $potencia === 0.0) {
            return 0.0;
        }

        $varianzasMap = $this->normalizarVarianzas($varianzas, $n);
        $tablaDep = $this->obtenerTablaDepreciacion($p, $f, $n, $metodoDepreciacion, $tablaDepPrecalculada);

        $vpIngresos = 0.0;
        $vpEgresosConIsr = 0.0;

        for ($t = 1; $t <= $n; $t++) {
            $divisor = (1.0 + $i) ** $t;
            if (!is_finite($divisor) || $divisor === 0.0) {
                return 0.0;
            }

            $ingresoT = $b * (1.0 + ($varianzasMap[$t]['varianza_ingreso_pct'] / 100.0));
            $costoT = $c * (1.0 + ($varianzasMap[$t]['varianza_costo_pct'] / 100.0));
            $depExacta = isset($tablaDep[$t - 1])
                ? (float) ($tablaDep[$t - 1]['cuota_exacta'] ?? $tablaDep[$t - 1]['cuota'] ?? 0.0)
                : 0.0;

            $uai = $ingresoT - $costoT - $depExacta;
            $isrT = max(0.0, $uai * $tIsr);

            $vpIngresos += $ingresoT / $divisor;
            $vpEgresosConIsr += ($costoT + $isrT) / $divisor;
        }

        $vpBeneficios = $vpIngresos + ($f / $potencia);
        $vpCostos = $p + $vpEgresosConIsr;

        if ($vpCostos <= 0.0) {
            return 0.0;
        }

        $rcb = $vpBeneficios / $vpCostos;

        return is_finite($rcb) ? round($rcb, 2) : 0.0;
    }

    /**
     * Evalúa los 7 escenarios de Análisis de Sensibilidad (ceteris paribus)
     * con las ecuaciones oficiales (9.1 a 9.5) después de impuestos.
     */
    public function analizarSensibilidad(
        float|string $inversionInicial,
        float|string $ingresoAnual,
        float|string $costoAnual,
        float|string $salvamento,
        float|string $tasaTmar,
        int|string $vidaUtil,
        float|string $tasaImpuesto = 30.0,
        float|string $porcentajeSensibilidad = 10.0,
        iterable $varianzas = [],
        string $metodoDepreciacion = 'LR'
    ): array {
        $p = max(0.0, (float) $inversionInicial);
        $ing = max(0.0, (float) $ingresoAnual);
        $costo = max(0.0, (float) $costoAnual);
        $f = max(0.0, (float) $salvamento);
        $tmar = max(0.0, (float) $tasaTmar);
        $n = max(1, min(50, (int) $vidaUtil));
        $isr = max(0.0, (float) $tasaImpuesto);
        $pct = max(0.0, min(100.0, (float) $porcentajeSensibilidad));
        $delta = $pct / 100.0;
        $pctTxt = number_format($pct, 2, '.', '');

        $varianzasMap = $this->normalizarVarianzas($varianzas, $n);

        $definiciones = [
            ['clave' => 'BASE', 'etiqueta' => 'Escenario Base (0%)', 'detalle' => 'Valores actuales', 'p' => $p, 'ing' => $ing, 'costo' => $costo, 'es_base' => true],
            ['clave' => 'ING_MAS', 'etiqueta' => "Ingresos +{$pctTxt}%", 'detalle' => 'Optimista en ingresos', 'p' => $p, 'ing' => $ing * (1.0 + $delta), 'costo' => $costo, 'es_base' => false],
            ['clave' => 'ING_MENOS', 'etiqueta' => "Ingresos -{$pctTxt}%", 'detalle' => 'Pesimista en ingresos', 'p' => $p, 'ing' => max(0.0, $ing * (1.0 - $delta)), 'costo' => $costo, 'es_base' => false],
            ['clave' => 'COSTO_MAS', 'etiqueta' => "Costos Operativos +{$pctTxt}%", 'detalle' => 'Pesimista en costos', 'p' => $p, 'ing' => $ing, 'costo' => $costo * (1.0 + $delta), 'es_base' => false],
            ['clave' => 'COSTO_MENOS', 'etiqueta' => "Costos Operativos -{$pctTxt}%", 'detalle' => 'Optimista en costos', 'p' => $p, 'ing' => $ing, 'costo' => max(0.0, $costo * (1.0 - $delta)), 'es_base' => false],
            ['clave' => 'INV_MAS', 'etiqueta' => "Inversión Inicial +{$pctTxt}%", 'detalle' => 'Mayor inversión', 'p' => $p * (1.0 + $delta), 'ing' => $ing, 'costo' => $costo, 'es_base' => false],
            ['clave' => 'INV_MENOS', 'etiqueta' => "Inversión Inicial -{$pctTxt}%", 'detalle' => 'Menor inversión', 'p' => max(0.0, $p * (1.0 - $delta)), 'ing' => $ing, 'costo' => $costo, 'es_base' => false],
        ];

        $escenarios = [];
        $porClave = [];

        foreach ($definiciones as $def) {
            $tablaDepEsc = $this->obtenerTablaDepreciacion($def['p'], $f, $n, $metodoDepreciacion);
            $caue = $this->calcularCaue(
                $def['p'],
                $def['costo'],
                $f,
                $tmar,
                $n,
                $varianzasMap,
                $def['ing'],
                $isr,
                $metodoDepreciacion,
                $tablaDepEsc
            );
            $fne = $this->flujoDespuesDeImpuestos(
                $def['ing'],
                $def['costo'],
                $def['p'],
                $f,
                $n,
                $isr,
                $varianzasMap,
                $tablaDepEsc,
                $metodoDepreciacion
            );
            $vpn = $this->calcularVpn($fne, $tmar);
            $tir = $this->calcularTir($fne);
            $bc = $this->calcularBeneficioCosto(
                $def['p'],
                $def['ing'],
                $def['costo'],
                $f,
                $tmar,
                $n,
                $varianzasMap,
                $isr,
                $metodoDepreciacion,
                $tablaDepEsc
            );
            $viable = $vpn >= 0.0;

            $fila = [
                'clave' => $def['clave'],
                'etiqueta' => $def['etiqueta'],
                'detalle' => $def['detalle'],
                'es_base' => $def['es_base'],
                'caue' => $caue,
                'vpn' => $vpn,
                'tir' => $tir !== null ? $tir : 'N/A',
                'bc' => $bc,
                'viable' => $viable,
                'decision' => $viable ? 'Viable / Aceptar' : 'No viable / Rechazar',
            ];

            $escenarios[] = $fila;
            $porClave[$def['clave']] = $fila;
        }

        $baseVpn = $porClave['BASE']['vpn'];
        $baseCaue = $porClave['BASE']['caue'];
        $baseViable = $porClave['BASE']['viable'];

        $impactos = [
            [
                'variable' => 'Ingresos',
                'delta_vpn' => round(max(abs($porClave['ING_MAS']['vpn'] - $baseVpn), abs($porClave['ING_MENOS']['vpn'] - $baseVpn)), 2),
                'delta_caue' => round(max(abs($porClave['ING_MAS']['caue'] - $baseCaue), abs($porClave['ING_MENOS']['caue'] - $baseCaue)), 2),
            ],
            [
                'variable' => 'Costos operativos',
                'delta_vpn' => round(max(abs($porClave['COSTO_MAS']['vpn'] - $baseVpn), abs($porClave['COSTO_MENOS']['vpn'] - $baseVpn)), 2),
                'delta_caue' => round(max(abs($porClave['COSTO_MAS']['caue'] - $baseCaue), abs($porClave['COSTO_MENOS']['caue'] - $baseCaue)), 2),
            ],
            [
                'variable' => 'Inversión inicial',
                'delta_vpn' => round(max(abs($porClave['INV_MAS']['vpn'] - $baseVpn), abs($porClave['INV_MENOS']['vpn'] - $baseVpn)), 2),
                'delta_caue' => round(max(abs($porClave['INV_MAS']['caue'] - $baseCaue), abs($porClave['INV_MENOS']['caue'] - $baseCaue)), 2),
            ],
        ];

        usort($impactos, function (array $a, array $b): int {
            if ($b['delta_vpn'] !== $a['delta_vpn']) {
                return $b['delta_vpn'] <=> $a['delta_vpn'];
            }

            return $b['delta_caue'] <=> $a['delta_caue'];
        });

        $critica = $impactos[0];
        $escenariosCambio = [];
        foreach ($escenarios as $esc) {
            if (!$esc['es_base'] && $esc['viable'] !== $baseViable) {
                $escenariosCambio[] = $esc['etiqueta'];
            }
        }

        $esRobusta = empty($escenariosCambio);
        $deltaVpnFmt = number_format($critica['delta_vpn'], 2, '.', '');
        $deltaCaueFmt = number_format($critica['delta_caue'], 2, '.', '');
        $etiquetaAnual = $ing > 0.0 ? 'BAUE' : 'CAUE';
        $estadoBaseTxt = $baseViable ? 'Viable / Aceptar' : 'No viable / Rechazar';

        if ($esRobusta) {
            $mensajeDecision = "Decisión robusta: el dictamen ({$estadoBaseTxt}) se mantiene sin cambios en todos los escenarios ante variaciones de ±{$pctTxt}%.";
        } else {
            $destinoTxt = $baseViable ? 'No viable / Rechazar' : 'Viable / Aceptar';
            $listaCambios = implode(', ', $escenariosCambio);
            $mensajeDecision = "Decisión sensible: el proyecto cambia de {$estadoBaseTxt} a {$destinoTxt} en: {$listaCambios}.";
        }

        $detalleImpacto = $critica['delta_caue'] > 0
            ? "variación máxima de \${$deltaVpnFmt} en VPN y \${$deltaCaueFmt} en {$etiquetaAnual}"
            : "variación máxima de \${$deltaVpnFmt} en VPN";

        return [
            'porcentaje' => $pct,
            'escenarios' => $escenarios,
            'variable_critica' => $critica['variable'],
            'delta_vpn_max' => $critica['delta_vpn'],
            'delta_caue_max' => $critica['delta_caue'],
            'es_robusta' => $esRobusta,
            'base_viable' => $baseViable,
            'escenarios_cambio' => $escenariosCambio,
            'resumen_variable' => "El proyecto es más sensible a {$critica['variable']} ({$detalleImpacto}).",
            'resumen_decision' => $mensajeDecision,
        ];
    }

    /**
     * A) Cálculo de Vida Económica del Activo (Año óptimo de retiro k*):
     * Para cada horizonte k = 1..N:
     *   CR(k) = P_0 * (A/P, i, k) - VS_k * (A/F, i, k)
     *   CAO_eq(k) = [ Sum_{t=1..k} CAO_t * (P/F, i, t) ] * (A/P, i, k)
     *   CAUE_k = CR(k) + CAO_eq(k)
     * Identifica k* donde CAUE_k es mínimo.
     *
     * @param array<int, array{anio?: int, vs?: float|string, cao?: float|string}> $proyeccionAnual
     */
    public function calcularVidaEconomica(
        float|string $costoInicial,
        float|string $tasaTmar,
        array $proyeccionAnual
    ): array {
        $p0 = max(0.0, (float) $costoInicial);
        $iPct = max(0.0, (float) $tasaTmar);
        $i = $iPct / 100.0;

        if (empty($proyeccionAnual)) {
            return [
                'costo_inicial' => round($p0, 2),
                'tasa_tmar' => round($iPct, 2),
                'anio_optimo' => null,
                'caue_minimo' => 0.0,
                'filas' => [],
            ];
        }

        // Ordenar secuencialmente k = 1..N
        $ordenada = [];
        $idx = 1;
        foreach ($proyeccionAnual as $clave => $item) {
            $k = isset($item['anio']) ? (int) $item['anio'] : (is_int($clave) && $clave >= 1 ? $clave : $idx);
            $ordenada[$k] = [
                'vs' => max(0.0, (float) ($item['vs'] ?? 0.0)),
                'cao' => max(0.0, (float) ($item['cao'] ?? 0.0)),
            ];
            $idx++;
        }
        ksort($ordenada);

        $filas = [];
        $vpCaoAcumulado = 0.0;
        $sumaCaoSinDescuento = 0.0;
        $caueMinExacto = INF;
        $anioOptimo = null;
        $kCont = 0;

        foreach ($ordenada as $item) {
            $kCont++;
            $k = $kCont;
            $vsK = $item['vs'];
            $caoK = $item['cao'];

            if ($i === 0.0) {
                $factorAP = 1.0 / $k;
                $factorAF = 1.0 / $k;
                $sumaCaoSinDescuento += $caoK;
                $crExacto = ($p0 - $vsK) / $k;
                $caoEqExacto = $sumaCaoSinDescuento / $k;
            } else {
                $potencia = (1.0 + $i) ** $k;
                $denominador = $potencia - 1.0;
                $factorAP = $denominador > 0.0 ? ($i * $potencia) / $denominador : 0.0;
                $factorAF = $denominador > 0.0 ? $i / $denominador : 0.0;

                $vpCaoAcumulado += $caoK / $potencia;
                $crExacto = ($p0 * $factorAP) - ($vsK * $factorAF);
                $caoEqExacto = $vpCaoAcumulado * $factorAP;
            }

            $caueExacto = $crExacto + $caoEqExacto;

            if ($caueExacto < ($caueMinExacto - 1e-9)) {
                $caueMinExacto = $caueExacto;
                $anioOptimo = $k;
            }

            $filas[] = [
                'anio' => $k,
                'vs' => round($vsK, 2),
                'cao' => round($caoK, 2),
                'factor_ap' => round($factorAP, 6),
                'factor_af' => round($factorAF, 6),
                'recuperacion_capital' => round($crExacto, 2),
                'cao_equivalente' => round($caoEqExacto, 2),
                'caue_exacto' => $caueExacto,
                'caue' => round($caueExacto, 2),
                'es_optimo' => false,
            ];
        }

        foreach ($filas as &$f) {
            $f['es_optimo'] = ($anioOptimo !== null && $f['anio'] === $anioOptimo);
        }
        unset($f);

        return [
            'costo_inicial' => round($p0, 2),
            'tasa_tmar' => round($iPct, 2),
            'anio_optimo' => $anioOptimo,
            'caue_minimo' => is_finite($caueMinExacto) ? round($caueMinExacto, 2) : 0.0,
            'filas' => $filas,
        ];
    }

    /**
     * B) Análisis de Reemplazo: Defensor vs. Retador (Convención VAD vs. VAR):
     *   VAD = -P_def * (A/P, i, n_def) + VS_def * (A/F, i, n_def) - CAO_def + Ingresos_def
     *   VAR = -I_ret * (A/P, i, n_ret) + VS_ret * (A/F, i, n_ret) - CAO_ret + Ingresos_ret
     * Regla de decisión:
     *   - Si VAR > VAD: REEMPLAZAR AHORA (ahorro/beneficio = VAR - VAD)
     *   - Si VAD >= VAR: CONSERVAR DEFENSOR (ventaja = VAD - VAR)
     *
     * @param array{nombre?: string, p?: float|string, vs?: float|string, n?: int|string, cao?: float|string, ingresos?: float|string} $defensor
     * @param array{nombre?: string, p?: float|string, vs?: float|string, n?: int|string, cao?: float|string, ingresos?: float|string} $retador
     */
    public function evaluarReemplazoDefensorRetador(
        array $defensor,
        array $retador,
        float|string $tasaTmar
    ): array {
        $iPct = max(0.0, (float) $tasaTmar);

        $pDef = max(0.0, (float) ($defensor['p'] ?? 0.0));
        $vsDef = max(0.0, (float) ($defensor['vs'] ?? 0.0));
        $nDef = max(1, min(50, (int) ($defensor['n'] ?? 5)));
        $caoDef = max(0.0, (float) ($defensor['cao'] ?? 0.0));
        $ingDef = max(0.0, (float) ($defensor['ingresos'] ?? 0.0));

        $pRet = max(0.0, (float) ($retador['p'] ?? 0.0));
        $vsRet = max(0.0, (float) ($retador['vs'] ?? 0.0));
        $nRet = max(1, min(50, (int) ($retador['n'] ?? 5)));
        $caoRet = max(0.0, (float) ($retador['cao'] ?? 0.0));
        $ingRet = max(0.0, (float) ($retador['ingresos'] ?? 0.0));

        $facDef = $this->factoresEquivalencia($iPct, $nDef);
        $facRet = $this->factoresEquivalencia($iPct, $nRet);

        $vadExacto = (-$pDef * $facDef['ap']) + ($vsDef * $facDef['af']) - $caoDef + $ingDef;
        $varExacto = (-$pRet * $facRet['ap']) + ($vsRet * $facRet['af']) - $caoRet + $ingRet;

        $reemplazar = $varExacto > ($vadExacto + 1e-9);
        $diferenciaExacta = $reemplazar ? ($varExacto - $vadExacto) : ($vadExacto - $varExacto);
        $diferenciaFmt = number_format(round($diferenciaExacta, 2), 2, '.', '');

        if ($reemplazar) {
            $accion = 'REEMPLAZAR AHORA';
            $dictamen = "REEMPLAZAR AHORA: El Retador genera un ahorro/beneficio anual equivalente de \${$diferenciaFmt} frente al Defensor.";
        } else {
            $accion = 'CONSERVAR DEFENSOR';
            $dictamen = "CONSERVAR DEFENSOR: Mantener la opción actual resulta más económico por \${$diferenciaFmt} anuales.";
        }

        return [
            'tasa_tmar' => round($iPct, 2),
            'vad_exacto' => $vadExacto,
            'vad' => round($vadExacto, 2),
            'var_exacto' => $varExacto,
            'var' => round($varExacto, 2),
            'diferencia_anual' => round($diferenciaExacta, 2),
            'reemplazar' => $reemplazar,
            'accion' => $accion,
            'dictamen' => $dictamen,
            'factores_defensor' => [
                'n' => $nDef,
                'ap' => round($facDef['ap'], 6),
                'af' => round($facDef['af'], 6),
            ],
            'factores_retador' => [
                'n' => $nRet,
                'ap' => round($facRet['ap'], 6),
                'af' => round($facRet['af'], 6),
            ],
        ];
    }
}
