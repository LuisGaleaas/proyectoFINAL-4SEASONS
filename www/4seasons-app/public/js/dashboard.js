document.addEventListener("DOMContentLoaded", function () {
            // Control de modales nativos <dialog>
            document.querySelectorAll("[data-modal-open]").forEach((btn) => {
                btn.addEventListener("click", () => {
                    const dialog = document.getElementById(btn.getAttribute("data-modal-open"));
                    if (dialog) dialog.showModal();
                });
            });

            document.querySelectorAll("[data-modal-close]").forEach((btn) => {
                btn.addEventListener("click", () => {
                    const dialog = document.getElementById(btn.getAttribute("data-modal-close"));
                    if (dialog) dialog.close();
                });
            });

            document.querySelectorAll("dialog").forEach((dialog) => {
                dialog.addEventListener("click", (e) => {
                    if (e.target === dialog) dialog.close();
                });
            });

            // Motor matemático sincronizado al 100% con CalculoFinancieroService.php (Ecuaciones 9.1 a 9.6)
            const simVarianzasState = {};
            const memoriasCalculadas = {};

            function redondear2(val) {
                if (Math.abs(val) < 1e-9) return 0;
                return Math.round((val + Number.EPSILON) * 100) / 100;
            }

            function calcularFactores(i, n) {
                const pfPorAnio = [1.0];
                for (let t = 1; t <= n; t++) {
                    pfPorAnio.push(1.0 / Math.pow(1.0 + i, t));
                }
                if (i === 0) {
                    return { ap: 1.0 / n, af: 1.0 / n, pa: n, pfN: 1.0, pfPorAnio };
                }
                const potencia = Math.pow(1.0 + i, n);
                const denom = potencia - 1.0;
                return {
                    ap: denom > 0 ? (i * potencia) / denom : 0,
                    af: denom > 0 ? i / denom : 0,
                    pa: i * potencia > 0 ? denom / (i * potencia) : 0,
                    pfN: 1.0 / potencia,
                    pfPorAnio,
                };
            }

            function calcularTablasDepreciacion(P, VS, n) {
                if (P <= 0 || n <= 0) {
                    return { lr: [], sda: [] };
                }
                const base = Math.max(P - VS, 0);
                const cuotaLrExacta = base / n;
                const sumaDigitos = (n * (n + 1)) / 2.0;

                const lr = [];
                const sda = [];
                let acumSdaExacta = 0;

                for (let t = 1; t <= n; t++) {
                    const acumLrExacta = cuotaLrExacta * t;
                    const saldoLrExacto = Math.max(P - acumLrExacta, VS);
                    lr.push({
                        anio: t,
                        cuotaExacta: cuotaLrExacta,
                        acumExacta: acumLrExacta,
                        saldoExacto: saldoLrExacto,
                    });

                    const factorSda = (n - t + 1) / sumaDigitos;
                    const cuotaSdaExacta = base * factorSda;
                    acumSdaExacta += cuotaSdaExacta;
                    const saldoSdaExacto = Math.max(P - acumSdaExacta, VS);
                    sda.push({
                        anio: t,
                        cuotaExacta: cuotaSdaExacta,
                        acumExacta: acumSdaExacta,
                        saldoExacto: saldoSdaExacto,
                    });
                }

                return { lr, sda };
            }

            // Ecuaciones (9.2) y (9.3): bajo = 0.0, precisión = 1e-7
            function calcularTirJs(flujos, precision = 1e-7, maxIter = 1000) {
                if (!Array.isArray(flujos) || flujos.length < 2 || flujos[0] >= 0) return null;

                const evaluarVpn = (tasa) => {
                    let suma = 0;
                    for (let t = 0; t < flujos.length; t++) {
                        suma += flujos[t] / Math.pow(1.0 + tasa, t);
                    }
                    return suma;
                };

                let bajo = 0.0;
                let vpnBajo = evaluarVpn(bajo);
                if (!Number.isFinite(vpnBajo) || vpnBajo <= 0.0) return null;

                let alto = 5.0;
                let vpnAlto = evaluarVpn(alto);
                while (Number.isFinite(vpnAlto) && vpnAlto > 0.0 && alto < 100.0) {
                    alto *= 2.0;
                    vpnAlto = evaluarVpn(alto);
                }

                if (!Number.isFinite(vpnAlto) || vpnBajo * vpnAlto > 0.0) return null;

                let medio = (bajo + alto) / 2.0;
                for (let iter = 0; iter < maxIter; iter++) {
                    medio = (bajo + alto) / 2.0;
                    const vpnMedio = evaluarVpn(medio);

                    if ((alto - bajo) / 2.0 < precision || vpnMedio === 0.0) {
                        return redondear2(medio * 100.0);
                    }

                    if (vpnBajo * vpnMedio < 0.0) {
                        alto = medio;
                    } else {
                        bajo = medio;
                        vpnBajo = vpnMedio;
                    }
                }

                return redondear2(medio * 100.0);
            }

            // Evalúa un escenario completo sin redondeos intermedios
            function evaluarEscenarioCompleto(pEsc, ingEsc, costoEsc, VS, i, n, tasaISR, varianzasLista, metodoDep = "LR", tablaDepOverride = null) {
                const factores = calcularFactores(i, n);
                const tablasDep = calcularTablasDepreciacion(pEsc, VS, n);
                const depActiva = tablaDepOverride || (metodoDep === "SDA" ? tablasDep.sda : tablasDep.lr);

                const proformaFilas = [
                    {
                        anio: 0,
                        ingreso: 0,
                        costo: 0,
                        dep: 0,
                        uai: 0,
                        isr: 0,
                        utilidadNeta: 0,
                        invSalv: -pEsc,
                        fneExacto: -pEsc,
                        factorPf: 1.0,
                        vpExacto: -pEsc,
                    },
                ];

                const flujosFneExactos = [-pEsc];
                let vpnExacto = -pEsc;
                let vpIngresos = 0;
                let vpEgresosConIsr = 0;
                let vpCostosSinIsr = 0;
                let sumaCostosSinDesc = 0;

                for (let t = 1; t <= n; t++) {
                    const v = varianzasLista[t - 1] || { vIng: 0, vCost: 0 };
                    const ingT = ingEsc * (1.0 + v.vIng / 100.0);
                    const costT = costoEsc * (1.0 + v.vCost / 100.0);
                    const depExacta = depActiva[t - 1] ? depActiva[t - 1].cuotaExacta : 0.0;

                    const uai = ingT - costT - depExacta;
                    const isrT = Math.max(0.0, uai * tasaISR);
                    const utilidadNeta = uai - isrT;
                    const rescateAnio = t === n ? VS : 0.0;
                    const fneExacto = utilidadNeta + depExacta + rescateAnio;

                    const factorPf = factores.pfPorAnio[t];
                    const vpExacto = fneExacto * factorPf;

                    vpnExacto += vpExacto;
                    flujosFneExactos.push(fneExacto);

                    vpIngresos += ingT * factorPf;
                    vpEgresosConIsr += (costT + isrT) * factorPf;
                    vpCostosSinIsr += costT * factorPf;
                    sumaCostosSinDesc += costT;

                    proformaFilas.push({
                        anio: t,
                        ingreso: ingT,
                        costo: costT,
                        dep: depExacta,
                        uai,
                        isr: isrT,
                        utilidadNeta,
                        invSalv: rescateAnio,
                        fneExacto,
                        factorPf,
                        vpExacto,
                    });
                }

                // Ecuación (9.4): Modo Flujos Netos (BAUE) vs Modo Solo Costos (CAUE)
                const esFlujosNetos = ingEsc > 0.0;
                let caueExacto = 0.0;
                if (esFlujosNetos) {
                    caueExacto = i > 0.0 ? vpnExacto * factores.ap : vpnExacto / n;
                } else {
                    caueExacto = i > 0.0
                        ? pEsc * factores.ap + vpCostosSinIsr * factores.ap - VS * factores.af
                        : (pEsc + sumaCostosSinDesc - VS) / n;
                }

                const baueNetoExacto = i > 0.0 ? vpnExacto * factores.ap : vpnExacto / n;

                // Ecuación (9.5) después de impuestos: RCB = [VP(Y) + VP(VS)] / [I_0 + VP(C + ISR)]
                let bcExacto = 0.0;
                if (i > 0.0) {
                    const vpBeneficios = vpIngresos + VS * factores.pfN;
                    const vpCostosTot = pEsc + vpEgresosConIsr;
                    bcExacto = vpCostosTot > 0.0 ? vpBeneficios / vpCostosTot : 0.0;
                }

                const tir = calcularTirJs(flujosFneExactos);

                return {
                    esFlujosNetos,
                    caue: redondear2(caueExacto),
                    baueNeto: redondear2(baueNetoExacto),
                    vpnExacto,
                    vpn: redondear2(vpnExacto),
                    tir,
                    bc: redondear2(bcExacto),
                    factores,
                    tablasDep,
                    proformaFilas,
                };
            }

            function inicializarEstadoVarianzas(id) {
                if (simVarianzasState[id]) return;
                simVarianzasState[id] = {};
                const tbody = document.getElementById(`varianzas-sim-body-${id}`);
                if (!tbody) return;

                tbody.querySelectorAll("tr[data-anio]").forEach((tr) => {
                    const anio = parseInt(tr.getAttribute("data-anio"), 10);
                    const ingEl = tr.querySelector('input[data-tipo="ingreso"]');
                    const costEl = tr.querySelector('input[data-tipo="costo"]');
                    simVarianzasState[id][anio] = {
                        ingreso: ingEl ? ingEl.value : "0.00",
                        costo: costEl ? costEl.value : "0.00",
                    };
                });
            }

            function renderizarFilasVarianzasSimulador(id, n) {
                inicializarEstadoVarianzas(id);
                const tbody = document.getElementById(`varianzas-sim-body-${id}`);
                if (!tbody) return;

                tbody.innerHTML = "";
                for (let anio = 1; anio <= n; anio++) {
                    if (!simVarianzasState[id][anio]) {
                        simVarianzasState[id][anio] = { ingreso: "0.00", costo: "0.00" };
                    }
                    const { ingreso, costo } = simVarianzasState[id][anio];
                    const tr = document.createElement("tr");
                    tr.setAttribute("data-anio", String(anio));
                    tr.innerHTML = `
                        <th scope="row" class="px-3 py-2 pl-4 font-semibold text-azul tabular-nums">Año ${anio}</th>
                        <td class="px-3 py-2">
                            <div class="campo-unidad">
                                <input type="number" step="0.01" min="-100" max="1000" value="${ingreso}" data-id="${id}" data-anio="${anio}" data-tipo="ingreso" aria-label="Varianza de ingreso año ${anio}" class="sim-var-input campo campo-compacto tabular-nums" />
                                <span>%</span>
                            </div>
                        </td>
                        <td class="px-3 py-2">
                            <div class="campo-unidad">
                                <input type="number" step="0.01" min="-100" max="1000" value="${costo}" data-id="${id}" data-anio="${anio}" data-tipo="costo" aria-label="Varianza de costo año ${anio}" class="sim-var-input campo campo-compacto tabular-nums" />
                                <span>%</span>
                            </div>
                        </td>
                        <td class="px-3 py-2 text-right tabular-nums sim-ing-anio" data-anio="${anio}">$0.00</td>
                        <td class="px-3 py-2 text-right tabular-nums sim-cost-anio" data-anio="${anio}">$0.00</td>
                        <td class="px-3 py-2 pr-4 text-right font-semibold tabular-nums sim-flujo-anio text-tinta-suave" data-anio="${anio}">$0.00</td>
                    `;
                    tbody.appendChild(tr);
                }
            }

            function leerParametrosAlternativa(id) {
                inicializarEstadoVarianzas(id);
                const card = document.getElementById(`card-alt-${id}`);
                const nombre = card ? card.getAttribute("data-alt-nombre") : `Alternativa ${id}`;

                const invInput = document.getElementById(`inv-${id}`);
                const ingInput = document.getElementById(`ing-${id}`);
                const costoInput = document.getElementById(`costo-${id}`);
                const vidaInput = document.getElementById(`vida-${id}`);
                const depSelect = document.getElementById(`dep-metodo-${id}`);

                let P = parseFloat(invInput.value);
                if (isNaN(P) || P < 0) {
                    P = 0;
                    if (invInput.value !== "") invInput.value = 0;
                }

                let Ing = parseFloat(ingInput.value);
                if (isNaN(Ing) || Ing < 0) {
                    Ing = 0;
                    if (ingInput.value !== "") ingInput.value = 0;
                }

                let A = parseFloat(costoInput.value);
                if (isNaN(A) || A < 0) {
                    A = 0;
                    if (costoInput.value !== "") costoInput.value = 0;
                }

                let n = parseInt(vidaInput.value, 10);
                if (isNaN(n) || n < 1) {
                    n = 1;
                    if (vidaInput.value !== "") vidaInput.value = 1;
                }
                if (n > 50) {
                    n = 50;
                    vidaInput.value = 50;
                }

                const salvVal = parseFloat(document.getElementById(`salv-${id}`).value);
                const VS = isNaN(salvVal) ? 0 : Math.max(0, salvVal);

                const tmarVal = parseFloat(document.getElementById(`tmar-${id}`).value);
                const i_pct = isNaN(tmarVal) ? 12 : Math.max(0, tmarVal);
                const i = i_pct / 100.0;

                const isrVal = parseFloat(document.getElementById(`isr-${id}`).value);
                const isr_pct = isNaN(isrVal) ? 30 : Math.max(0, isrVal);
                const tasaISR = isr_pct / 100.0;

                const metodoDep = depSelect ? depSelect.value : "LR";

                const varianzasLista = [];
                for (let t = 1; t <= n; t++) {
                    const varAnio = simVarianzasState[id][t] || { ingreso: "0", costo: "0" };
                    let vIng = parseFloat(varAnio.ingreso);
                    if (isNaN(vIng)) vIng = 0;
                    vIng = Math.max(-100, Math.min(1000, vIng));

                    let vCost = parseFloat(varAnio.costo);
                    if (isNaN(vCost)) vCost = 0;
                    vCost = Math.max(-100, Math.min(1000, vCost));

                    varianzasLista.push({ vIng, vCost });
                }

                return { id, nombre, P, Ing, A, VS, i_pct, i, isr_pct, tasaISR, n, metodoDep, varianzasLista };
            }

            function actualizarTablaSensibilidad(id, params) {
                const { P, Ing, A, VS, i, n, tasaISR, metodoDep, varianzasLista } = params;
                const sensInput = document.getElementById(`sens-pct-${id}`);
                const sensTbody = document.getElementById(`sens-tbody-${id}`);
                if (!sensTbody) return [];

                let pct = sensInput ? parseFloat(sensInput.value) : 10;
                if (isNaN(pct) || pct < 0) pct = 0;
                if (pct > 100) {
                    pct = 100;
                    if (sensInput) sensInput.value = "100";
                }
                const delta = pct / 100.0;
                const pctTxt = pct.toFixed(2);

                const sensThCaue = document.getElementById(`sens-th-caue-${id}`);
                if (sensThCaue) sensThCaue.textContent = Ing > 0 ? "BAUE" : "CAUE";

                const definiciones = [
                    { clave: "BASE", etiqueta: "Escenario Base (0%)", detalle: "Valores actuales", p: P, ing: Ing, costo: A, esBase: true },
                    { clave: "ING_MAS", etiqueta: `Ingresos +${pctTxt}%`, detalle: "Optimista en ingresos", p: P, ing: Ing * (1 + delta), costo: A, esBase: false },
                    { clave: "ING_MENOS", etiqueta: `Ingresos -${pctTxt}%`, detalle: "Pesimista en ingresos", p: P, ing: Math.max(0, Ing * (1 - delta)), costo: A, esBase: false },
                    { clave: "COSTO_MAS", etiqueta: `Costos Operativos +${pctTxt}%`, detalle: "Pesimista en costos", p: P, ing: Ing, costo: A * (1 + delta), esBase: false },
                    { clave: "COSTO_MENOS", etiqueta: `Costos Operativos -${pctTxt}%`, detalle: "Optimista en costos", p: P, ing: Ing, costo: Math.max(0, A * (1 - delta)), esBase: false },
                    { clave: "INV_MAS", etiqueta: `Inversión Inicial +${pctTxt}%`, detalle: "Mayor inversión", p: P * (1 + delta), ing: Ing, costo: A, esBase: false },
                    { clave: "INV_MENOS", etiqueta: `Inversión Inicial -${pctTxt}%`, detalle: "Menor inversión", p: Math.max(0, P * (1 - delta)), ing: Ing, costo: A, esBase: false },
                ];

                const svgCheck = '<svg class="pointer-events-none size-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
                const svgAlerta = '<svg class="pointer-events-none size-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9L2.4 17.5A2 2 0 0 0 4.1 20.5h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>';

                const evaluados = [];
                const porClave = {};
                sensTbody.innerHTML = "";

                for (const def of definiciones) {
                    const res = evaluarEscenarioCompleto(def.p, def.ing, def.costo, VS, i, n, tasaISR, varianzasLista, metodoDep);
                    const viable = res.vpn >= 0;
                    const decision = viable ? "Viable / Aceptar" : "No viable / Rechazar";
                    const fila = { ...def, caue: res.caue, vpn: res.vpn, tir: res.tir, bc: res.bc, viable, decision };
                    evaluados.push(fila);
                    porClave[def.clave] = fila;

                    const vpnTexto = res.vpn < 0 ? `-$${Math.abs(res.vpn).toFixed(2)}` : `$${res.vpn.toFixed(2)}`;
                    const tirTexto = res.tir !== null ? `${res.tir.toFixed(2)}%` : "N/A";
                    const badgeHtml = viable
                        ? `<span class="inline-flex items-center gap-1 rounded-full bg-exito-100 px-2.5 py-1 text-xs font-semibold text-exito">${svgCheck}${decision}</span>`
                        : `<span class="inline-flex items-center gap-1 rounded-full bg-peligro-100 px-2.5 py-1 text-xs font-semibold text-peligro">${svgAlerta}${decision}</span>`;

                    const tr = document.createElement("tr");
                    if (def.esBase) tr.className = "bg-neutro/55 font-medium";
                    tr.innerHTML = `
                        <th scope="row" class="px-4 py-3 text-left">
                            <span class="block font-semibold text-azul">${def.etiqueta}</span>
                            <span class="block text-xs font-normal text-tinta-suave">${def.detalle}</span>
                        </th>
                        <td class="px-4 py-3 text-azul">$${res.caue.toFixed(2)}</td>
                        <td class="px-4 py-3 font-semibold ${viable ? "text-exito" : "text-peligro"}">${vpnTexto}</td>
                        <td class="px-4 py-3 text-azul">${tirTexto}</td>
                        <td class="px-4 py-3 font-medium text-aqua-600">${res.bc.toFixed(2)}</td>
                        <td class="px-4 py-3 text-right">${badgeHtml}</td>
                    `;
                    sensTbody.appendChild(tr);
                }

                const baseVpn = porClave.BASE.vpn;
                const baseCaue = porClave.BASE.caue;
                const baseViable = porClave.BASE.viable;

                const impactos = [
                    {
                        variable: "Ingresos",
                        deltaVpn: redondear2(Math.max(Math.abs(porClave.ING_MAS.vpn - baseVpn), Math.abs(porClave.ING_MENOS.vpn - baseVpn))),
                        deltaCaue: redondear2(Math.max(Math.abs(porClave.ING_MAS.caue - baseCaue), Math.abs(porClave.ING_MENOS.caue - baseCaue))),
                    },
                    {
                        variable: "Costos operativos",
                        deltaVpn: redondear2(Math.max(Math.abs(porClave.COSTO_MAS.vpn - baseVpn), Math.abs(porClave.COSTO_MENOS.vpn - baseVpn))),
                        deltaCaue: redondear2(Math.max(Math.abs(porClave.COSTO_MAS.caue - baseCaue), Math.abs(porClave.COSTO_MENOS.caue - baseCaue))),
                    },
                    {
                        variable: "Inversión inicial",
                        deltaVpn: redondear2(Math.max(Math.abs(porClave.INV_MAS.vpn - baseVpn), Math.abs(porClave.INV_MENOS.vpn - baseVpn))),
                        deltaCaue: redondear2(Math.max(Math.abs(porClave.INV_MAS.caue - baseCaue), Math.abs(porClave.INV_MENOS.caue - baseCaue))),
                    },
                ];

                impactos.sort((a, b) => (b.deltaVpn !== a.deltaVpn ? b.deltaVpn - a.deltaVpn : b.deltaCaue - a.deltaCaue));
                const critica = impactos[0];

                const escenariosCambio = evaluados
                    .filter((esc) => !esc.esBase && esc.viable !== baseViable)
                    .map((esc) => esc.etiqueta);

                const esRobusta = escenariosCambio.length === 0;
                const etiquetaAnual = Ing > 0 ? "BAUE" : "CAUE";
                const estadoBaseTxt = baseViable ? "Viable / Aceptar" : "No viable / Rechazar";
                const detalleImpacto = critica.deltaCaue > 0
                    ? `variación máxima de $${critica.deltaVpn.toFixed(2)} en VPN y $${critica.deltaCaue.toFixed(2)} en ${etiquetaAnual}`
                    : `variación máxima de $${critica.deltaVpn.toFixed(2)} en VPN`;

                const resumenBox = document.getElementById(`sens-resumen-${id}`);
                const resumenVar = document.getElementById(`sens-resumen-var-${id}`);
                const resumenDec = document.getElementById(`sens-resumen-dec-${id}`);

                if (resumenBox) {
                    resumenBox.className = "mt-4 rounded-marca-sm border px-4 py-3.5 text-sm text-azul ";
                    if (!esRobusta) {
                        resumenBox.className += "border-aviso/30 bg-aviso-100";
                    } else if (baseViable) {
                        resumenBox.className += "border-exito/25 bg-exito-100/60";
                    } else {
                        resumenBox.className += "border-linea bg-neutro";
                    }
                }

                if (resumenVar) {
                    resumenVar.innerHTML = `Variable más crítica: <span class="text-aqua-600">${critica.variable}</span> — El proyecto es más sensible a ${critica.variable} (${detalleImpacto}).`;
                }

                if (resumenDec) {
                    if (esRobusta) {
                        resumenDec.textContent = `Decisión robusta: el dictamen (${estadoBaseTxt}) se mantiene sin cambios en todos los escenarios ante variaciones de ±${pctTxt}%.`;
                    } else {
                        const destinoTxt = baseViable ? "No viable / Rechazar" : "Viable / Aceptar";
                        resumenDec.textContent = `Decisión sensible: el proyecto cambia de ${estadoBaseTxt} a ${destinoTxt} en: ${escenariosCambio.join(", ")}.`;
                    }
                }

                return evaluados;
            }

            function actualizarComparativaGlobal() {
                const cards = Array.from(document.querySelectorAll("article[data-alt-id]"));
                if (cards.length === 0) return;

                const listaParams = cards.map((c) => leerParametrosAlternativa(c.getAttribute("data-alt-id")));
                const vidas = listaParams.map((p) => p.n);
                const horizonteT = Math.min(...vidas);
                const vidasDiferentes = listaParams.length >= 2 && Math.min(...vidas) !== Math.max(...vidas);
                const modoFlujosNetosGlobal = listaParams.some((p) => p.Ing > 0);

                // Mostrar/ocultar aviso de Ecuación (9.6)
                const avisoHorizonte = document.getElementById("aviso-horizonte-comun");
                const horizonteVal = document.getElementById("horizonte-comun-val");
                if (horizonteVal) horizonteVal.textContent = String(horizonteT);
                if (avisoHorizonte) {
                    avisoHorizonte.classList.toggle("hidden", !vidasDiferentes);
                    avisoHorizonte.classList.toggle("flex", vidasDiferentes);
                }

                const subtituloComp = document.getElementById("subtitulo-comparativa");
                if (subtituloComp) {
                    subtituloComp.textContent = modoFlujosNetosGlobal
                        ? "Modo Flujos Netos (Ecuación 9.4): se selecciona la alternativa con mayor BAUE positivo y VPN > 0."
                        : "Modo Solo Costos (Ecuación 9.4): se selecciona la alternativa con menor desembolso anual equivalente (CAUE).";
                }
                const thCompCaue = document.getElementById("th-comp-caue");
                if (thCompCaue) thCompCaue.textContent = modoFlujosNetosGlobal ? "BAUE comp." : "CAUE comp.";

                let mejorId = null;
                let mejorNombre = null;
                let mejorPuntaje = modoFlujosNetosGlobal ? -Infinity : Infinity;

                const comparativas = listaParams.map((p) => {
                    const truncado = vidasDiferentes && p.n > horizonteT;
                    const tEval = truncado ? horizonteT : p.n;
                    // Ecuación (9.6): VS_T = I_0 - [(I_0 - VS_n) / n] * T
                    const vsAplicadoExacto = truncado
                        ? Math.max(0.0, p.P - (((p.P - p.VS) / p.n) * tEval))
                        : p.VS;

                    const tablasOrig = calcularTablasDepreciacion(p.P, p.VS, p.n);
                    const depOrigActiva = p.metodoDep === "SDA" ? tablasOrig.sda : tablasOrig.lr;
                    const depSlice = depOrigActiva.slice(0, tEval);
                    const varSlice = p.varianzasLista.slice(0, tEval);

                    const resComp = evaluarEscenarioCompleto(
                        p.P,
                        p.Ing,
                        p.A,
                        vsAplicadoExacto,
                        p.i,
                        tEval,
                        p.tasaISR,
                        varSlice,
                        p.metodoDep,
                        depSlice
                    );

                    const indicadorAnualComp = modoFlujosNetosGlobal ? resComp.baueNeto : resComp.caue;

                    if (modoFlujosNetosGlobal) {
                        if (resComp.baueNeto > 0 && resComp.vpn > 0 && resComp.baueNeto > mejorPuntaje) {
                            mejorPuntaje = resComp.baueNeto;
                            mejorId = p.id;
                            mejorNombre = p.nombre;
                        }
                    } else {
                        if (resComp.caue > 0 && resComp.caue < mejorPuntaje) {
                            mejorPuntaje = resComp.caue;
                            mejorId = p.id;
                            mejorNombre = p.nombre;
                        }
                    }

                    return {
                        ...p,
                        truncado,
                        tEval,
                        vsAplicado: redondear2(vsAplicadoExacto),
                        caueComp: indicadorAnualComp,
                        vpnComp: resComp.vpn,
                        tirComp: resComp.tir,
                        bcComp: resComp.bc,
                    };
                });

                // Actualizar banner superior y tarjetas individuales
                const recNombre = document.getElementById("recomendacion-nombre");
                const recCriterio = document.getElementById("recomendacion-criterio");
                let criterioTxt = modoFlujosNetosGlobal
                    ? "mayor Beneficio Anual Uniforme Equivalente (BAUE) con VPN positivo"
                    : "menor Costo Anual Uniforme Equivalente (CAUE)";
                if (vidasDiferentes) {
                    criterioTxt += ` bajo horizonte común T = ${horizonteT} años (Ec. 9.6)`;
                }

                if (recNombre) {
                    recNombre.textContent = mejorNombre || "Sin alternativa viable (VPN ≤ 0)";
                }
                if (recCriterio) {
                    recCriterio.innerHTML = mejorNombre
                        ? `Según el criterio de <strong class="font-semibold text-blanco">${criterioTxt}</strong>, la opción más viable económicamente es:`
                        : `Bajo los parámetros actuales (${criterioTxt}), ninguna alternativa alcanza viabilidad económica positiva:`;
                }

                cards.forEach((card) => {
                    const altId = card.getAttribute("data-alt-id");
                    const esGanadora = mejorId !== null && String(altId) === String(mejorId);
                    card.classList.toggle("border-2", esGanadora);
                    card.classList.toggle("border-aqua", esGanadora);
                    card.classList.toggle("border", !esGanadora);
                    card.classList.toggle("border-linea", !esGanadora);

                    const badge = document.getElementById(`badge-recomendada-${altId}`);
                    if (badge) {
                        badge.classList.toggle("inline-flex", esGanadora);
                        badge.classList.toggle("hidden", !esGanadora);
                    }
                });

                // Actualizar Tabla Comparativa Resumen
                const compTbody = document.getElementById("comparativa-global-tbody");
                if (compTbody) {
                    const svgCheck = '<svg class="pointer-events-none size-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
                    compTbody.innerHTML = "";

                    for (const item of comparativas) {
                        const esGanadora = mejorId !== null && String(item.id) === String(mejorId);
                        const tr = document.createElement("tr");
                        if (esGanadora) tr.className = "bg-aqua-100/45 font-medium";

                        const plazoHtml = item.truncado
                            ? `${item.n} → <strong class="font-semibold text-azul">${item.tEval} años</strong>`
                            : `${item.tEval} años`;
                        const vsHtml = `$${item.vsAplicado.toFixed(2)}${item.truncado ? '<span class="block text-[11px] font-medium text-aviso">VS_T (Ec. 9.6)</span>' : ""}`;
                        const tirHtml = item.tirComp !== null ? `${item.tirComp.toFixed(2)}%` : "N/A";

                        let dictamenHtml = '<span class="inline-flex items-center gap-1 rounded-full bg-neutro px-2.5 py-1 text-xs font-medium text-tinta-suave">Alternativa secundaria</span>';
                        if (esGanadora) {
                            dictamenHtml = `<span class="inline-flex items-center gap-1 rounded-full bg-aqua px-2.5 py-1 text-xs font-semibold text-azul-900">${svgCheck}Recomendada</span>`;
                        } else if (modoFlujosNetosGlobal && item.vpnComp <= 0) {
                            dictamenHtml = '<span class="inline-flex items-center gap-1 rounded-full bg-peligro-100 px-2.5 py-1 text-xs font-semibold text-peligro">No viable</span>';
                        }

                        tr.innerHTML = `
                            <th scope="row" class="px-4 py-3 text-left font-semibold text-azul">${item.nombre}</th>
                            <td class="px-4 py-3 text-tinta-suave">${plazoHtml}</td>
                            <td class="px-4 py-3">${vsHtml}</td>
                            <td class="px-4 py-3 font-semibold text-azul">$${item.caueComp.toFixed(2)}</td>
                            <td class="px-4 py-3 font-semibold ${item.vpnComp >= 0 ? "text-exito" : "text-peligro"}">$${item.vpnComp.toFixed(2)}</td>
                            <td class="px-4 py-3">${tirHtml}</td>
                            <td class="px-4 py-3 font-medium text-aqua-600">${item.bcComp.toFixed(2)}</td>
                            <td class="px-4 py-3 text-right">${dictamenHtml}</td>
                        `;
                        compTbody.appendChild(tr);
                    }
                }
            }

            function recalcularAlternativa(id) {
                const params = leerParametrosAlternativa(id);
                const { P, Ing, A, VS, i, n, tasaISR, metodoDep, varianzasLista } = params;

                const evalBase = evaluarEscenarioCompleto(P, Ing, A, VS, i, n, tasaISR, varianzasLista, metodoDep);
                const { esFlujosNetos, caue, vpn, tir, bc, factores, tablasDep, proformaFilas } = evalBase;

                // 1. Actualizar tarjetas de indicadores principales
                const caueLabel = document.getElementById(`caue-label-${id}`);
                if (caueLabel) caueLabel.textContent = esFlujosNetos ? "BAUE (CAUE neto)" : "CAUE (solo costos)";
                document.getElementById(`caue-val-${id}`).innerText = caue.toFixed(2);
                document.getElementById(`vpn-val-${id}`).innerText = vpn.toFixed(2);
                const tirEl = document.getElementById(`tir-val-${id}`);
                if (tirEl) tirEl.innerText = tir !== null ? `${tir.toFixed(2)}%` : "N/A";
                document.getElementById(`bc-val-${id}`).innerText = bc.toFixed(2);

                // 2. Actualizar filas del simulador de varianzas con FNE exacto
                const tbodySim = document.getElementById(`varianzas-sim-body-${id}`);
                for (let t = 1; t <= n; t++) {
                    const pf = proformaFilas[t];
                    if (tbodySim && pf) {
                        const row = tbodySim.querySelector(`tr[data-anio="${t}"]`);
                        if (row) {
                            const ingCell = row.querySelector(".sim-ing-anio");
                            const costCell = row.querySelector(".sim-cost-anio");
                            const flujoCell = row.querySelector(".sim-flujo-anio");

                            if (ingCell) ingCell.textContent = `$${redondear2(pf.ingreso).toFixed(2)}`;
                            if (costCell) costCell.textContent = `$${redondear2(pf.costo + pf.isr).toFixed(2)}`;
                            if (flujoCell) {
                                const fneRed = redondear2(pf.fneExacto);
                                flujoCell.classList.remove("text-peligro", "text-exito", "text-tinta-suave");
                                let textoMonto = "$0.00";
                                if (fneRed < 0) {
                                    flujoCell.classList.add("text-peligro");
                                    textoMonto = `-$${Math.abs(fneRed).toFixed(2)}`;
                                } else if (fneRed > 0) {
                                    flujoCell.classList.add("text-exito");
                                    textoMonto = `+$${fneRed.toFixed(2)}`;
                                } else {
                                    flujoCell.classList.add("text-tinta-suave");
                                }
                                const rescateNota = t === n && VS > 0
                                    ? '<span class="block text-[11px] font-normal text-tinta-suave">incl. rescate</span>'
                                    : "";
                                flujoCell.innerHTML = `${textoMonto}${rescateNota}`;
                            }
                        }
                    }
                }

                // 3. Actualizar Diagrama de Flujo Neto de Efectivo Después de Impuestos (FNE)
                const timelineContainer = document.getElementById(`timeline-container-${id}`);
                timelineContainer.innerHTML = "";

                const svgFlecha = (trazo) =>
                    `<svg class="pointer-events-none size-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="${trazo}"/></svg>`;

                for (let anio = 0; anio <= n; anio++) {
                    const monto = redondear2(proformaFilas[anio].fneExacto);
                    const etiqueta = anio === 0 ? "Inversión inicial" : (anio === n ? "FNE + rescate" : "FNE anual");

                    let estado = "Neutro";
                    let icono = "";
                    let textClass = "text-tinta-suave";
                    let montoTexto = "$0.00";

                    if (monto < 0) {
                        estado = "Salida";
                        icono = svgFlecha("M12 5v14M18 13l-6 6-6-6");
                        textClass = "text-peligro";
                        montoTexto = `-$${Math.abs(monto).toFixed(2)}`;
                    } else if (monto > 0) {
                        estado = "Entrada";
                        icono = svgFlecha("M12 19V5M6 11l6-6 6 6");
                        textClass = "text-exito";
                        montoTexto = `+$${monto.toFixed(2)}`;
                    }

                    const itemDiv = document.createElement("div");
                    const lineaClase = (anio === 0 ? " left-1/2" : "") + (anio === n ? " right-1/2" : "");
                    itemDiv.className = "text-center";
                    itemDiv.innerHTML = `
                        <span class="inline-flex items-center gap-1 text-sm font-medium ${textClass}">${icono}${estado}</span>
                        <div class="mt-0.5 text-[15px] font-semibold whitespace-nowrap ${textClass} tabular-nums">${montoTexto}</div>
                        <div class="relative py-3">
                            <span aria-hidden="true" class="absolute inset-x-0 top-1/2 h-px bg-azul/25${lineaClase}"></span>
                            <span class="relative inline-flex size-8 items-center justify-center rounded-full bg-azul text-sm font-semibold text-blanco tabular-nums">${anio}</span>
                        </div>
                        <small class="block text-sm text-tinta-suave">${etiqueta}</small>
                    `;
                    timelineContainer.appendChild(itemDiv);
                }

                // 4. Actualizar Memoria de Cálculo (Factores 6 dec. + Tabla Proforma FNE)
                const facN = document.getElementById(`fac-n-${id}`);
                const facAp = document.getElementById(`fac-ap-${id}`);
                const facAf = document.getElementById(`fac-af-${id}`);
                const facPa = document.getElementById(`fac-pa-${id}`);
                const facPfn = document.getElementById(`fac-pfn-${id}`);
                const formulaSust = document.getElementById(`formula-sustituida-${id}`);

                if (facN) facN.textContent = String(n);
                if (facAp) facAp.textContent = factores.ap.toFixed(6);
                if (facAf) facAf.textContent = factores.af.toFixed(6);
                if (facPa) facPa.textContent = factores.pa.toFixed(6);
                if (facPfn) facPfn.textContent = factores.pfN.toFixed(6);
                if (formulaSust) {
                    formulaSust.textContent = esFlujosNetos
                        ? `Ecuación (9.4) Modo Flujos Netos: BAUE = VPN × (A/P, i, n) = $${vpn.toFixed(2)} × ${factores.ap.toFixed(6)} = $${caue.toFixed(2)}`
                        : `Ecuación (9.4) Modo Solo Costos: CAUE = I_0(A/P, i, n) + Σ[C_t(P/F, i, t)(A/P, i, n)] - VS(A/F, i, n) = $${caue.toFixed(2)}`;
                }

                const proformaTbody = document.getElementById(`proforma-tbody-${id}`);
                if (proformaTbody) {
                    proformaTbody.innerHTML = "";
                    for (const pf of proformaFilas) {
                        const fneRed = redondear2(pf.fneExacto);
                        const vpRed = redondear2(pf.vpExacto);
                        const tr = document.createElement("tr");
                        tr.innerHTML = `
                            <th scope="row" class="px-3 py-2 text-left font-semibold text-azul">${pf.anio}</th>
                            <td class="px-3 py-2">$${redondear2(pf.ingreso).toFixed(2)}</td>
                            <td class="px-3 py-2">$${redondear2(pf.costo).toFixed(2)}</td>
                            <td class="px-3 py-2">$${redondear2(pf.dep).toFixed(2)}</td>
                            <td class="px-3 py-2">$${redondear2(pf.uai).toFixed(2)}</td>
                            <td class="px-3 py-2">$${redondear2(pf.isr).toFixed(2)}</td>
                            <td class="px-3 py-2">$${redondear2(pf.utilidadNeta).toFixed(2)}</td>
                            <td class="px-3 py-2">$${redondear2(pf.dep).toFixed(2)}</td>
                            <td class="px-3 py-2">$${redondear2(pf.invSalv).toFixed(2)}</td>
                            <td class="px-3 py-2 font-semibold ${fneRed < 0 ? "text-peligro" : "text-exito"}">$${fneRed.toFixed(2)}</td>
                            <td class="px-3 py-2 text-tinta-suave">${pf.factorPf.toFixed(6)}</td>
                            <td class="px-3 py-2 font-semibold text-azul">$${vpRed.toFixed(2)}</td>
                        `;
                        proformaTbody.appendChild(tr);
                    }
                }
                const proformaVpn = document.getElementById(`proforma-vpn-${id}`);
                if (proformaVpn) proformaVpn.textContent = `$${vpn.toFixed(2)}`;

                // 5. Actualizar Plan de Depreciación dinámico (LR + SDA completos)
                const depBadge = document.getElementById(`dep-metodo-badge-${id}`);
                if (depBadge) {
                    depBadge.textContent = metodoDep === "SDA"
                        ? "Escudo fiscal activo: Suma de dígitos (SDA)"
                        : "Escudo fiscal activo: Línea recta (LR)";
                }

                const depWrap = document.getElementById(`dep-table-wrap-${id}`);
                const depEmpty = document.getElementById(`dep-empty-${id}`);
                const depTbody = document.getElementById(`dep-tbody-${id}`);

                if (P > 0 && tablasDep.lr.length > 0) {
                    if (depWrap) depWrap.classList.remove("hidden");
                    if (depEmpty) depEmpty.classList.add("hidden");
                    if (depTbody) {
                        depTbody.innerHTML = "";
                        for (let idx = 0; idx < tablasDep.lr.length; idx++) {
                            const fLr = tablasDep.lr[idx];
                            const fSda = tablasDep.sda[idx];
                            const tr = document.createElement("tr");
                            tr.innerHTML = `
                                <th scope="row" class="px-4 py-2.5 text-left font-medium text-azul">${fLr.anio}</th>
                                <td class="px-4 py-2.5">$${redondear2(fLr.cuotaExacta).toFixed(2)}</td>
                                <td class="px-4 py-2.5 text-tinta-suave">$${redondear2(fLr.acumExacta).toFixed(2)}</td>
                                <td class="px-4 py-2.5">$${redondear2(fLr.saldoExacto).toFixed(2)}</td>
                                <td class="px-4 py-2.5">$${redondear2(fSda.cuotaExacta).toFixed(2)}</td>
                                <td class="px-4 py-2.5 text-tinta-suave">$${redondear2(fSda.acumExacta).toFixed(2)}</td>
                                <td class="px-4 py-2.5">$${redondear2(fSda.saldoExacto).toFixed(2)}</td>
                            `;
                            depTbody.appendChild(tr);
                        }
                    }
                } else {
                    if (depWrap) depWrap.classList.add("hidden");
                    if (depEmpty) depEmpty.classList.remove("hidden");
                }

                // 6. Actualizar Matriz de Sensibilidad y guardar estado para exportación CSV / PDF
                const escenariosSens = actualizarTablaSensibilidad(id, params);
                memoriasCalculadas[id] = { params, evalBase, escenariosSens };

                // 7. Recalcular comparativa global y recomendación del sistema
                actualizarComparativaGlobal();
            }

            // Inicializar estado de todas las alternativas presentes al cargar la vista
            document.querySelectorAll("fieldset[id^='simulador-']").forEach((fs) => {
                const id = fs.id.replace("simulador-", "");
                inicializarEstadoVarianzas(id);
                const params = leerParametrosAlternativa(id);
                const evalBase = evaluarEscenarioCompleto(params.P, params.Ing, params.A, params.VS, params.i, params.n, params.tasaISR, params.varianzasLista, params.metodoDep);
                memoriasCalculadas[id] = { params, evalBase, escenariosSens: [] };
            });

            document.querySelectorAll(".calc-trigger").forEach((input) => {
                input.addEventListener("keydown", function (e) {
                    if (e.key === "-" || e.key === "e" || e.key === "E") {
                        e.preventDefault();
                    }
                });

                input.addEventListener("input", function () {
                    const id = this.getAttribute("data-id");
                    if (this.classList.contains("calc-vida")) {
                        const raw = this.value.trim();
                        if (raw === "") return;
                        let n = parseInt(raw, 10);
                        if (isNaN(n)) return;
                        if (n < 1) n = 1;
                        if (n > 50) {
                            n = 50;
                            this.value = "50";
                        }
                        renderizarFilasVarianzasSimulador(id, n);
                    }
                    recalcularAlternativa(id);
                });

                if (input.classList.contains("calc-vida")) {
                    input.addEventListener("change", function () {
                        const id = this.getAttribute("data-id");
                        let n = parseInt(this.value, 10);
                        if (isNaN(n) || n < 1) n = 1;
                        if (n > 50) n = 50;
                        this.value = String(n);
                        renderizarFilasVarianzasSimulador(id, n);
                        recalcularAlternativa(id);
                    });
                }
            });

            document.querySelectorAll(".calc-select").forEach((sel) => {
                sel.addEventListener("change", function () {
                    recalcularAlternativa(this.getAttribute("data-id"));
                });
            });

            document.querySelectorAll(".sens-pct-input").forEach((sensInput) => {
                sensInput.addEventListener("change", function () {
                    const id = this.getAttribute("data-id");
                    let pct = parseFloat(this.value);
                    if (isNaN(pct) || pct <= 0) pct = 10;
                    if (pct > 100) pct = 100;
                    this.value = pct.toFixed(2);
                    recalcularAlternativa(id);
                });
            });

            document.addEventListener("keydown", function (e) {
                if (e.target.classList && e.target.classList.contains("sim-var-input")) {
                    if (e.key === "e" || e.key === "E") {
                        e.preventDefault();
                    }
                }
            });

            document.addEventListener("input", function (e) {
                const varInput = e.target.closest(".sim-var-input");
                if (!varInput) return;

                const id = varInput.getAttribute("data-id");
                const anio = parseInt(varInput.getAttribute("data-anio"), 10);
                const tipo = varInput.getAttribute("data-tipo");

                inicializarEstadoVarianzas(id);
                if (!simVarianzasState[id][anio]) {
                    simVarianzasState[id][anio] = { ingreso: "0.00", costo: "0.00" };
                }

                let val = parseFloat(varInput.value);
                if (!isNaN(val)) {
                    if (val < -100) {
                        val = -100;
                        varInput.value = "-100";
                    } else if (val > 1000) {
                        val = 1000;
                        varInput.value = "1000";
                    }
                }

                simVarianzasState[id][anio][tipo] = varInput.value === "" ? "0.00" : varInput.value;
                recalcularAlternativa(id);
            });

            document.querySelectorAll(".btn-reset-simulador").forEach((btn) => {
                btn.addEventListener("click", function () {
                    const id = this.getAttribute("data-id");
                    const fieldset = document.getElementById(`simulador-${id}`);
                    if (!fieldset) return;

                    const defaults = JSON.parse(fieldset.getAttribute("data-defaults") || "{}");
                    document.getElementById(`inv-${id}`).value = defaults.inversion ?? "0.00";
                    document.getElementById(`ing-${id}`).value = defaults.ingreso ?? "0.00";
                    document.getElementById(`costo-${id}`).value = defaults.costo ?? "0.00";
                    document.getElementById(`vida-${id}`).value = defaults.vida ?? 5;

                    const depSel = document.getElementById(`dep-metodo-${id}`);
                    if (depSel) depSel.value = defaults.metodo_dep ?? "LR";

                    const sensInput = document.getElementById(`sens-pct-${id}`);
                    if (sensInput) sensInput.value = defaults.sensibilidad ?? "10.00";

                    simVarianzasState[id] = {};
                    const vars = defaults.varianzas || {};
                    Object.keys(vars).forEach((anioKey) => {
                        simVarianzasState[id][parseInt(anioKey, 10)] = {
                            ingreso: vars[anioKey].ingreso ?? "0.00",
                            costo: vars[anioKey].costo ?? "0.00",
                        };
                    });

                    renderizarFilasVarianzasSimulador(id, parseInt(defaults.vida ?? 5, 10));
                    recalcularAlternativa(id);
                });
            });

            // Exportación CSV (compatible con Excel en español con UTF-8 BOM)
            document.querySelectorAll(".btn-export-csv").forEach((btn) => {
                btn.addEventListener("click", function () {
                    const id = this.getAttribute("data-id");
                    recalcularAlternativa(id);
                    const data = memoriasCalculadas[id];
                    if (!data) return;

                    const { params, evalBase, escenariosSens } = data;
                    const escCsv = (v) => `"${String(v).replace(/"/g, '""')}"`;
                    const lineas = [];

                    lineas.push([escCsv("MEMORIA DE CÁLCULO - 4SEASONS"), escCsv(params.nombre)].join(","));
                    lineas.push(["Parámetro", "Valor"].map(escCsv).join(","));
                    lineas.push(["Inversión Inicial ($)", params.P.toFixed(2)].map(escCsv).join(","));
                    lineas.push(["Ingreso Base Anual ($)", params.Ing.toFixed(2)].map(escCsv).join(","));
                    lineas.push(["Costo Operativo Base Anual ($)", params.A.toFixed(2)].map(escCsv).join(","));
                    lineas.push(["Valor de Salvamento ($)", params.VS.toFixed(2)].map(escCsv).join(","));
                    lineas.push(["Vida Útil (años)", params.n].map(escCsv).join(","));
                    lineas.push(["TMAR (%)", params.i_pct.toFixed(2)].map(escCsv).join(","));
                    lineas.push(["Tasa ISR (%)", params.isr_pct.toFixed(2)].map(escCsv).join(","));
                    lineas.push(["Método de Depreciación", params.metodoDep].map(escCsv).join(","));
                    lineas.push([]);

                    lineas.push([escCsv("FACTORES DE EQUIVALENCIA (6 DECIMALES)")].join(","));
                    lineas.push(["(A/P, i, n)", evalBase.factores.ap.toFixed(6)].map(escCsv).join(","));
                    lineas.push(["(A/F, i, n)", evalBase.factores.af.toFixed(6)].map(escCsv).join(","));
                    lineas.push(["(P/A, i, n)", evalBase.factores.pa.toFixed(6)].map(escCsv).join(","));
                    lineas.push(["(P/F, i, n)", evalBase.factores.pfN.toFixed(6)].map(escCsv).join(","));
                    lineas.push([]);

                    lineas.push([escCsv("INDICADORES ECONÓMICOS RESULTANTES")].join(","));
                    lineas.push([evalBase.esFlujosNetos ? "BAUE ($)" : "CAUE ($)", evalBase.caue.toFixed(2)].map(escCsv).join(","));
                    lineas.push(["VPN / VAN ($)", evalBase.vpn.toFixed(2)].map(escCsv).join(","));
                    lineas.push(["TIR (%)", evalBase.tir !== null ? evalBase.tir.toFixed(2) + "%" : "N/A"].map(escCsv).join(","));
                    lineas.push(["Relación B/C (RCB)", evalBase.bc.toFixed(2)].map(escCsv).join(","));
                    lineas.push([]);

                    lineas.push([escCsv("ESTADO DE RESULTADOS PROFORMA Y FLUJO NETO DE EFECTIVO (FNE)")].join(","));
                    lineas.push(["Año", "Ingresos", "(-) Costos", "(-) Depreciación", "= UAI", "(-) ISR", "= Utilidad Neta", "(+) Depreciación", "Inv./Salvamento", "= FNE", "(P/F, i, t)", "VP Descontado"].map(escCsv).join(","));
                    for (const pf of evalBase.proformaFilas) {
                        lineas.push([
                            pf.anio,
                            redondear2(pf.ingreso).toFixed(2),
                            redondear2(pf.costo).toFixed(2),
                            redondear2(pf.dep).toFixed(2),
                            redondear2(pf.uai).toFixed(2),
                            redondear2(pf.isr).toFixed(2),
                            redondear2(pf.utilidadNeta).toFixed(2),
                            redondear2(pf.dep).toFixed(2),
                            redondear2(pf.invSalv).toFixed(2),
                            redondear2(pf.fneExacto).toFixed(2),
                            pf.factorPf.toFixed(6),
                            redondear2(pf.vpExacto).toFixed(2),
                        ].map(escCsv).join(","));
                    }
                    lineas.push([]);

                    if (escenariosSens && escenariosSens.length > 0) {
                        lineas.push([escCsv("MATRIZ DE ANÁLISIS DE SENSIBILIDAD")].join(","));
                        lineas.push(["Escenario", evalBase.esFlujosNetos ? "BAUE" : "CAUE", "VPN", "TIR", "RCB", "Decisión"].map(escCsv).join(","));
                        for (const s of escenariosSens) {
                            lineas.push([
                                s.etiqueta,
                                s.caue.toFixed(2),
                                s.vpn.toFixed(2),
                                s.tir !== null ? s.tir.toFixed(2) + "%" : "N/A",
                                s.bc.toFixed(2),
                                s.decision,
                            ].map(escCsv).join(","));
                        }
                    }

                    const blob = new Blob(["\uFEFF" + lineas.join("\r\n")], { type: "text/csv;charset=utf-8;" });
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement("a");
                    const slug = params.nombre.toLowerCase().replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "");
                    a.href = url;
                    a.download = `memoria-calculo-${slug || id}.csv`;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    URL.revokeObjectURL(url);
                });
            });

            // Vista limpia de Impresión / PDF de la Memoria de Cálculo
            document.querySelectorAll(".btn-print-memoria").forEach((btn) => {
                btn.addEventListener("click", function () {
                    const id = this.getAttribute("data-id");
                    recalcularAlternativa(id);
                    const data = memoriasCalculadas[id];
                    if (!data) return;

                    const { params, evalBase, escenariosSens } = data;
                    const etiquetaAnual = evalBase.esFlujosNetos ? "BAUE (CAUE neto)" : "CAUE (solo costos)";

                    const filasProformaHtml = evalBase.proformaFilas.map((pf) => `
                        <tr>
                            <td style="text-align:left;font-weight:600">${pf.anio}</td>
                            <td>$${redondear2(pf.ingreso).toFixed(2)}</td>
                            <td>$${redondear2(pf.costo).toFixed(2)}</td>
                            <td>$${redondear2(pf.dep).toFixed(2)}</td>
                            <td>$${redondear2(pf.uai).toFixed(2)}</td>
                            <td>$${redondear2(pf.isr).toFixed(2)}</td>
                            <td>$${redondear2(pf.utilidadNeta).toFixed(2)}</td>
                            <td>$${redondear2(pf.dep).toFixed(2)}</td>
                            <td>$${redondear2(pf.invSalv).toFixed(2)}</td>
                            <td style="font-weight:600">$${redondear2(pf.fneExacto).toFixed(2)}</td>
                            <td>${pf.factorPf.toFixed(6)}</td>
                            <td style="font-weight:600">$${redondear2(pf.vpExacto).toFixed(2)}</td>
                        </tr>
                    `).join("");

                    const filasDepHtml = evalBase.tablasDep.lr.map((fLr, idx) => {
                        const fSda = evalBase.tablasDep.sda[idx];
                        return `
                            <tr>
                                <td style="text-align:left;font-weight:600">${fLr.anio}</td>
                                <td>$${redondear2(fLr.cuotaExacta).toFixed(2)}</td>
                                <td>$${redondear2(fLr.acumExacta).toFixed(2)}</td>
                                <td>$${redondear2(fLr.saldoExacto).toFixed(2)}</td>
                                <td>$${redondear2(fSda.cuotaExacta).toFixed(2)}</td>
                                <td>$${redondear2(fSda.acumExacta).toFixed(2)}</td>
                                <td>$${redondear2(fSda.saldoExacto).toFixed(2)}</td>
                            </tr>
                        `;
                    }).join("");

                    const filasSensHtml = (escenariosSens || []).map((s) => `
                        <tr>
                            <td style="text-align:left;font-weight:${s.esBase ? "700" : "500"}">${s.etiqueta} (${s.detalle})</td>
                            <td>$${s.caue.toFixed(2)}</td>
                            <td>$${s.vpn.toFixed(2)}</td>
                            <td>${s.tir !== null ? s.tir.toFixed(2) + "%" : "N/A"}</td>
                            <td>${s.bc.toFixed(2)}</td>
                            <td>${s.decision}</td>
                        </tr>
                    `).join("");

                    const win = window.open("", "_blank", "width=1024,height=768");
                    if (!win) return;

                    win.document.write(`<!DOCTYPE html>
                        <html lang="es">
                        <head>
                            <meta charset="utf-8" />
                            <title>Memoria de Cálculo - ${params.nombre}</title>
                            <style>
                                body { font-family: system-ui, -apple-system, sans-serif; color: #1F2856; margin: 28px; font-size: 12px; }
                                h1 { font-size: 20px; margin: 0 0 4px; }
                                h2 { font-size: 14px; margin: 20px 0 8px; border-bottom: 1px solid #D7DBE2; padding-bottom: 4px; }
                                p.sub { color: #4A5275; margin: 0 0 16px; }
                                .grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-bottom: 12px; }
                                .box { border: 1px solid #D7DBE2; border-radius: 6px; padding: 8px 10px; }
                                .box small { display: block; color: #4A5275; font-size: 10px; }
                                .box strong { font-size: 14px; }
                                table { width: 100%; border-collapse: collapse; margin-top: 6px; font-variant-numeric: tabular-nums; }
                                th, td { border: 1px solid #D7DBE2; padding: 5px 6px; text-align: right; font-size: 11px; }
                                th { background: #F2F2F2; color: #4A5275; font-weight: 600; }
                                @media print { body { margin: 12px; } }
                            </style>
                        </head>
                        <body>
                            <h1>4Seasons — Memoria de Cálculo y Verificación Cruzada</h1>
                            <p class="sub">Alternativa: <strong>${params.nombre}</strong> | Escudo fiscal activo: <strong>${params.metodoDep}</strong> | TMAR: ${params.i_pct.toFixed(2)}% | ISR: ${params.isr_pct.toFixed(2)}% | Vida útil: ${params.n} años</p>

                            <h2>1. Parámetros e Indicadores Resultantes</h2>
                            <div class="grid">
                                <div class="box"><small>Inversión Inicial (I_0)</small><strong>$${params.P.toFixed(2)}</strong></div>
                                <div class="box"><small>Ingreso Base Anual</small><strong>$${params.Ing.toFixed(2)}</strong></div>
                                <div class="box"><small>Costo Base Anual</small><strong>$${params.A.toFixed(2)}</strong></div>
                                <div class="box"><small>Valor Salvamento (VS)</small><strong>$${params.VS.toFixed(2)}</strong></div>
                                <div class="box"><small>${etiquetaAnual}</small><strong>$${evalBase.caue.toFixed(2)}</strong></div>
                                <div class="box"><small>VPN / VAN (FEDI)</small><strong>$${evalBase.vpn.toFixed(2)}</strong></div>
                                <div class="box"><small>TIR</small><strong>${evalBase.tir !== null ? evalBase.tir.toFixed(2) + "%" : "N/A"}</strong></div>
                                <div class="box"><small>Relación B/C (RCB)</small><strong>${evalBase.bc.toFixed(2)}</strong></div>
                            </div>

                            <h2>2. Factores de Equivalencia Financiera (6 decimales)</h2>
                            <div class="grid">
                                <div class="box"><small>(A/P, i, n)</small><strong>${evalBase.factores.ap.toFixed(6)}</strong></div>
                                <div class="box"><small>(A/F, i, n)</small><strong>${evalBase.factores.af.toFixed(6)}</strong></div>
                                <div class="box"><small>(P/A, i, n)</small><strong>${evalBase.factores.pa.toFixed(6)}</strong></div>
                                <div class="box"><small>(P/F, i, n)</small><strong>${evalBase.factores.pfN.toFixed(6)}</strong></div>
                            </div>

                            <h2>3. Estado de Resultados Proforma y Flujo Neto de Efectivo (FNE)</h2>
                            <table>
                                <thead>
                                    <tr>
                                        <th style="text-align:left">Año</th><th>Ingresos</th><th>(-) Costos</th><th>(-) Deprec.</th><th>= UAI</th><th>(-) ISR</th><th>= Util. Neta</th><th>(+) Deprec.</th><th>Inv./VS</th><th>= FNE</th><th>(P/F, i, t)</th><th>VP Desc.</th>
                                    </tr>
                                </thead>
                                <tbody>${filasProformaHtml}</tbody>
                            </table>

                            ${filasDepHtml ? `
                                <h2>4. Plan Comparativo de Depreciación (Línea Recta y Suma de Dígitos)</h2>
                                <table>
                                    <thead>
                                        <tr><th style="text-align:left">Año</th><th>Cuota LR</th><th>Acum. LR</th><th>Saldo LR</th><th>Cuota SDA</th><th>Acum. SDA</th><th>Saldo SDA</th></tr>
                                    </thead>
                                    <tbody>${filasDepHtml}</tbody>
                                </table>
                            ` : ""}

                            ${filasSensHtml ? `
                                <h2>5. Matriz de Análisis de Sensibilidad (Ceteris Paribus)</h2>
                                <table>
                                    <thead>
                                        <tr><th style="text-align:left">Escenario</th><th>${evalBase.esFlujosNetos ? "BAUE" : "CAUE"}</th><th>VPN</th><th>TIR</th><th>RCB</th><th>Decisión</th></tr>
                                    </thead>
                                    <tbody>${filasSensHtml}</tbody>
                                </table>
                            ` : ""}
                        </body>
                        </html>`);
                    win.document.close();
                    win.focus();
                    win.print();
                });
            });
        });
