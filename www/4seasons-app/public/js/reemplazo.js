document.addEventListener("DOMContentLoaded", function () {
            const root = document.getElementById("reemplazo-root");
            const alternativasBD = JSON.parse(root?.getAttribute("data-alternativas") || "{}");

            function r2(val) {
                if (Math.abs(val) < 1e-9) return 0;
                return Math.round((val + Number.EPSILON) * 100) / 100;
            }

            function factoresEq(iPct, n) {
                const i = Math.max(0, iPct) / 100.0;
                const k = Math.max(1, n);
                if (i === 0) {
                    return { ap: 1.0 / k, af: 1.0 / k };
                }
                const pot = Math.pow(1.0 + i, k);
                const den = pot - 1.0;
                return {
                    ap: den > 0 ? (i * pot) / den : 0,
                    af: den > 0 ? i / den : 0,
                };
            }

            // =================================================================
            // PANEL 1: DEFENSOR VS. RETADOR
            // =================================================================
            const reempTmar = document.getElementById("reemp-tmar");
            const defModo = document.getElementById("def-modo");
            const defCargarAlt = document.getElementById("def-cargar-alt");
            const retCargarAlt = document.getElementById("ret-cargar-alt");

            const defInputs = {
                nombre: document.getElementById("def-nombre"),
                p: document.getElementById("def-p"),
                vs: document.getElementById("def-vs"),
                n: document.getElementById("def-n"),
                cao: document.getElementById("def-cao"),
                ing: document.getElementById("def-ing"),
            };

            const retInputs = {
                nombre: document.getElementById("ret-nombre"),
                p: document.getElementById("ret-p"),
                vs: document.getElementById("ret-vs"),
                n: document.getElementById("ret-n"),
                cao: document.getElementById("ret-cao"),
                ing: document.getElementById("ret-ing"),
            };

            function sincronizarModoDefensor() {
                const esDirecto = defModo.value === "DIRECTO";
                if (esDirecto) {
                    defInputs.p.value = "0.00";
                    defInputs.vs.value = "0.00";
                }
                defInputs.p.disabled = esDirecto;
                defInputs.vs.disabled = esDirecto;
                recalcularReemplazo();
            }

            defModo.addEventListener("change", sincronizarModoDefensor);

            defCargarAlt.addEventListener("change", function () {
                const alt = alternativasBD[this.value];
                if (!alt) return;
                const pVal = parseFloat(alt.p) || 0;
                defModo.value = pVal > 0 ? "ACTIVO" : "DIRECTO";
                defInputs.p.disabled = pVal <= 0;
                defInputs.vs.disabled = pVal <= 0;
                defInputs.nombre.value = alt.nombre;
                defInputs.p.value = alt.p;
                defInputs.vs.value = alt.vs;
                defInputs.n.value = alt.n;
                defInputs.cao.value = alt.cao;
                defInputs.ing.value = alt.ingresos;
                recalcularReemplazo();
            });

            retCargarAlt.addEventListener("change", function () {
                const alt = alternativasBD[this.value];
                if (!alt) return;
                retInputs.nombre.value = alt.nombre;
                retInputs.p.value = alt.p;
                retInputs.vs.value = alt.vs;
                retInputs.n.value = alt.n;
                retInputs.cao.value = alt.cao;
                retInputs.ing.value = alt.ingresos;
                reempTmar.value = alt.tmar;
                recalcularReemplazo();
            });

            function formatearVaConSigno(val) {
                const red = r2(val);
                if (red < 0) return `-$${Math.abs(red).toFixed(2)}`;
                return `+$${red.toFixed(2)}`;
            }

            function recalcularReemplazo() {
                const iPct = Math.max(0, parseFloat(reempTmar.value) || 0);

                const pDef = Math.max(0, parseFloat(defInputs.p.value) || 0);
                const vsDef = Math.max(0, parseFloat(defInputs.vs.value) || 0);
                const nDef = Math.max(1, Math.min(50, parseInt(defInputs.n.value, 10) || 1));
                const caoDef = Math.max(0, parseFloat(defInputs.cao.value) || 0);
                const ingDef = Math.max(0, parseFloat(defInputs.ing.value) || 0);

                const pRet = Math.max(0, parseFloat(retInputs.p.value) || 0);
                const vsRet = Math.max(0, parseFloat(retInputs.vs.value) || 0);
                const nRet = Math.max(1, Math.min(50, parseInt(retInputs.n.value, 10) || 1));
                const caoRet = Math.max(0, parseFloat(retInputs.cao.value) || 0);
                const ingRet = Math.max(0, parseFloat(retInputs.ing.value) || 0);

                const fDef = factoresEq(iPct, nDef);
                const fRet = factoresEq(iPct, nRet);

                const vadExacto = -pDef * fDef.ap + vsDef * fDef.af - caoDef + ingDef;
                const varExacto = -pRet * fRet.ap + vsRet * fRet.af - caoRet + ingRet;

                const reemplazar = varExacto > vadExacto + 1e-9;
                const dif = r2(reemplazar ? varExacto - vadExacto : vadExacto - varExacto);

                const vadEl = document.getElementById("reemp-vad-val");
                const varEl = document.getElementById("reemp-var-val");
                const difEl = document.getElementById("reemp-dif-val");
                const difSub = document.getElementById("reemp-dif-sub");
                const facDefEl = document.getElementById("reemp-fac-def");
                const facRetEl = document.getElementById("reemp-fac-ret");
                const badgeAccion = document.getElementById("reemp-badge-accion");
                const dictamenTexto = document.getElementById("reemp-dictamen-texto");

                vadEl.textContent = formatearVaConSigno(vadExacto);
                vadEl.className = `mt-1 text-2xl font-semibold tabular-nums sm:text-3xl ${r2(vadExacto) < 0 ? "text-peligro" : "text-exito"}`;

                varEl.textContent = formatearVaConSigno(varExacto);
                varEl.className = `mt-1 text-2xl font-semibold tabular-nums sm:text-3xl ${r2(varExacto) < 0 ? "text-peligro" : "text-exito"}`;

                difEl.textContent = `$${dif.toFixed(2)} / año`;
                difSub.textContent = reemplazar
                    ? "Ahorro o beneficio adicional a favor del Retador"
                    : "Ahorro o ventaja anual a favor del Defensor";

                facDefEl.textContent = `(A/P, i, ${nDef}) = ${fDef.ap.toFixed(6)} · (A/F) = ${fDef.af.toFixed(6)}`;
                facRetEl.textContent = `(A/P, i, ${nRet}) = ${fRet.ap.toFixed(6)} · (A/F) = ${fRet.af.toFixed(6)}`;

                if (reemplazar) {
                    badgeAccion.textContent = "REEMPLAZAR AHORA";
                    badgeAccion.className = "inline-flex items-center gap-1.5 rounded-full bg-aqua px-3 py-1 text-xs font-semibold text-azul-900";
                    dictamenTexto.textContent = `REEMPLAZAR AHORA: El Retador genera un ahorro/beneficio anual equivalente de $${dif.toFixed(2)} frente al Defensor.`;
                } else {
                    badgeAccion.textContent = "CONSERVAR DEFENSOR";
                    badgeAccion.className = "inline-flex items-center gap-1.5 rounded-full bg-blanco/15 px-3 py-1 text-xs font-semibold text-blanco";
                    dictamenTexto.textContent = `CONSERVAR DEFENSOR: Mantener la opción actual resulta más económico por $${dif.toFixed(2)} anuales.`;
                }
            }

            document.querySelectorAll(".reemp-input").forEach((inp) => {
                inp.addEventListener("keydown", function (e) {
                    if (e.key === "-" || e.key === "e" || e.key === "E") e.preventDefault();
                });
                inp.addEventListener("input", recalcularReemplazo);
            });

            if (defModo.value === "DIRECTO") {
                defInputs.p.disabled = true;
                defInputs.vs.disabled = true;
            }

            // =================================================================
            // PANEL 2: VIDA ECONÓMICA DEL ACTIVO (k*) Y CURVA SVG
            // =================================================================
            const vidaP0 = document.getElementById("vida-p0");
            const vidaTmar = document.getElementById("vida-tmar");
            const vidaHorizonte = document.getElementById("vida-horizonte");
            const vidaCaoBase = document.getElementById("vida-cao-base");
            const vidaDepMercado = document.getElementById("vida-dep-mercado");
            const vidaCargarAlt = document.getElementById("vida-cargar-alt");
            const btnProyectar = document.getElementById("btn-proyectar-curva");
            const vidaTbody = document.getElementById("vida-tbody");
            const vidaSvg = document.getElementById("vida-svg-chart");

            function proyectarTablaDeterioro() {
                const p0 = Math.max(0, parseFloat(vidaP0.value) || 0);
                const cao1 = Math.max(0, parseFloat(vidaCaoBase.value) || 0);
                const nMax = Math.max(2, Math.min(25, parseInt(vidaHorizonte.value, 10) || 6));
                const tasaCaida = Math.max(0, Math.min(95, parseFloat(vidaDepMercado.value) || 22)) / 100.0;

                vidaTbody.innerHTML = "";
                for (let k = 1; k <= nMax; k++) {
                    const vsK = r2(p0 * Math.pow(1.0 - tasaCaida, k));
                    const caoK = r2(cao1 * (1.0 + 0.12 * Math.pow(k - 1, 1.35)));

                    const tr = document.createElement("tr");
                    tr.setAttribute("data-anio", String(k));
                    tr.innerHTML = `
                        <th scope="row" class="px-4 py-2.5 text-left font-semibold text-azul">
                            <span>Año ${k}</span>
                            <span class="vida-badge-optimo hidden items-center rounded-full bg-aqua px-2 py-0.5 text-[11px] font-semibold text-azul-900">Óptimo (k*)</span>
                        </th>
                        <td class="px-3 py-2">
                            <div class="campo-unidad">
                                <span>$</span>
                                <input type="number" min="0" step="0.01" value="${vsK.toFixed(2)}" data-anio="${k}" data-campo="vs" class="vida-fila-input campo campo-compacto text-right tabular-nums" />
                            </div>
                        </td>
                        <td class="px-3 py-2">
                            <div class="campo-unidad">
                                <span>$</span>
                                <input type="number" min="0" step="0.01" value="${caoK.toFixed(2)}" data-anio="${k}" data-campo="cao" class="vida-fila-input campo campo-compacto text-right tabular-nums" />
                            </div>
                        </td>
                        <td class="px-4 py-2.5 vida-cell-cr">$0.00</td>
                        <td class="px-4 py-2.5 vida-cell-cao-eq">$0.00</td>
                        <td class="px-4 py-2.5 pr-5 font-semibold text-azul vida-cell-caue">$0.00</td>
                    `;
                    vidaTbody.appendChild(tr);
                }

                recalcularVidaEconomica();
            }

            function renderizarCurvaSvg(filas, anioOptimo) {
                if (!vidaSvg || filas.length === 0) return;

                const W = 760;
                const H = 270;
                const padL = 70;
                const padR = 30;
                const padT = 28;
                const padB = 38;
                const plotW = W - padL - padR;
                const plotH = H - padT - padB;

                let maxY = 0;
                for (const f of filas) {
                    maxY = Math.max(maxY, f.caueExacto, f.crExacto, f.caoEqExacto);
                }
                if (maxY <= 0) maxY = 100;
                maxY *= 1.12;

                const xPos = (idx) =>
                    filas.length === 1
                        ? padL + plotW / 2
                        : padL + (idx / (filas.length - 1)) * plotW;
                const yPos = (val) => padT + plotH - Math.max(0, Math.min(1, val / maxY)) * plotH;

                let gridHtml = "";
                const pasosY = 4;
                for (let g = 0; g <= pasosY; g++) {
                    const valorG = (maxY / pasosY) * g;
                    const y = yPos(valorG);
                    gridHtml += `
                        <line x1="${padL}" y1="${y.toFixed(1)}" x2="${W - padR}" y2="${y.toFixed(1)}" stroke="#D7DBE2" stroke-dasharray="3 3" />
                        <text x="${padL - 8}" y="${(y + 4).toFixed(1)}" text-anchor="end" fill="#4A5275" font-size="11">$${Math.round(valorG)}</text>
                    `;
                }

                const ptsCaue = filas.map((f, idx) => `${xPos(idx).toFixed(1)},${yPos(f.caueExacto).toFixed(1)}`).join(" ");
                const ptsCr = filas.map((f, idx) => `${xPos(idx).toFixed(1)},${yPos(f.crExacto).toFixed(1)}`).join(" ");
                const ptsCao = filas.map((f, idx) => `${xPos(idx).toFixed(1)},${yPos(f.caoEqExacto).toFixed(1)}`).join(" ");

                let nodosHtml = "";
                filas.forEach((f, idx) => {
                    const cx = xPos(idx);
                    const cy = yPos(f.caueExacto);
                    const esOpt = f.anio === anioOptimo;

                    nodosHtml += `<text x="${cx.toFixed(1)}" y="${H - 12}" text-anchor="middle" fill="#1F2856" font-size="11" font-weight="${esOpt ? "700" : "400"}">k=${f.anio}</text>`;

                    if (esOpt) {
                        nodosHtml += `
                            <line x1="${cx.toFixed(1)}" y1="${padT}" x2="${cx.toFixed(1)}" y2="${H - padB}" stroke="#16B7A4" stroke-width="1.5" stroke-dasharray="4 3" />
                            <circle cx="${cx.toFixed(1)}" cy="${cy.toFixed(1)}" r="7" fill="#16B7A4" stroke="#1F2856" stroke-width="2" />
                            <text x="${cx.toFixed(1)}" y="${Math.max(16, cy - 12).toFixed(1)}" text-anchor="middle" fill="#1F2856" font-size="11" font-weight="700">k*=${f.anio} ($${r2(f.caueExacto).toFixed(2)})</text>
                        `;
                    } else {
                        nodosHtml += `<circle cx="${cx.toFixed(1)}" cy="${cy.toFixed(1)}" r="3.5" fill="#1F2856" />`;
                    }
                });

                vidaSvg.innerHTML = `
                    ${gridHtml}
                    <polyline fill="none" stroke="#4A5275" stroke-width="1.75" stroke-dasharray="5 4" points="${ptsCr}" />
                    <polyline fill="none" stroke="#109184" stroke-width="1.75" stroke-dasharray="5 4" points="${ptsCao}" />
                    <polyline fill="none" stroke="#1F2856" stroke-width="2.75" points="${ptsCaue}" />
                    ${nodosHtml}
                `;
            }

            function recalcularVidaEconomica() {
                const p0 = Math.max(0, parseFloat(vidaP0.value) || 0);
                const iPct = Math.max(0, parseFloat(vidaTmar.value) || 0);
                const i = iPct / 100.0;

                const rows = Array.from(vidaTbody.querySelectorAll("tr[data-anio]"));
                let vpCaoAcum = 0;
                let sumaCaoSinDesc = 0;
                let caueMinExacto = Infinity;
                let anioOptimo = null;
                const resultados = [];

                rows.forEach((tr, idx) => {
                    const k = idx + 1;
                    const vsInput = tr.querySelector('input[data-campo="vs"]');
                    const caoInput = tr.querySelector('input[data-campo="cao"]');
                    const vsK = Math.max(0, parseFloat(vsInput?.value) || 0);
                    const caoK = Math.max(0, parseFloat(caoInput?.value) || 0);

                    let crExacto = 0;
                    let caoEqExacto = 0;

                    if (i === 0) {
                        sumaCaoSinDesc += caoK;
                        crExacto = (p0 - vsK) / k;
                        caoEqExacto = sumaCaoSinDesc / k;
                    } else {
                        const pot = Math.pow(1.0 + i, k);
                        const den = pot - 1.0;
                        const ap = den > 0 ? (i * pot) / den : 0;
                        const af = den > 0 ? i / den : 0;

                        vpCaoAcum += caoK / pot;
                        crExacto = p0 * ap - vsK * af;
                        caoEqExacto = vpCaoAcum * ap;
                    }

                    const caueExacto = crExacto + caoEqExacto;
                    if (caueExacto < caueMinExacto - 1e-9) {
                        caueMinExacto = caueExacto;
                        anioOptimo = k;
                    }

                    resultados.push({ tr, anio: k, crExacto, caoEqExacto, caueExacto });
                });

                let filaOptima = null;
                for (const item of resultados) {
                    const esOpt = item.anio === anioOptimo;
                    if (esOpt) filaOptima = item;

                    item.tr.className = esOpt ? "bg-aqua-100/55 font-semibold" : "";
                    const badge = item.tr.querySelector(".vida-badge-optimo");
                    if (badge) {
                        badge.classList.toggle("hidden", !esOpt);
                        badge.classList.toggle("ml-2", esOpt);
                        badge.classList.toggle("inline-flex", esOpt);
                    }

                    const cellCr = item.tr.querySelector(".vida-cell-cr");
                    const cellCaoEq = item.tr.querySelector(".vida-cell-cao-eq");
                    const cellCaue = item.tr.querySelector(".vida-cell-caue");
                    if (cellCr) cellCr.textContent = `$${r2(item.crExacto).toFixed(2)}`;
                    if (cellCaoEq) cellCaoEq.textContent = `$${r2(item.caoEqExacto).toFixed(2)}`;
                    if (cellCaue) cellCaue.textContent = `$${r2(item.caueExacto).toFixed(2)}`;
                }

                document.getElementById("vida-optimo-anio").textContent = anioOptimo ? `Año ${anioOptimo}` : "—";
                document.getElementById("vida-optimo-caue").textContent = filaOptima ? `$${r2(filaOptima.caueExacto).toFixed(2)}` : "$0.00";
                document.getElementById("vida-optimo-cr").textContent = filaOptima ? `$${r2(filaOptima.crExacto).toFixed(2)}` : "$0.00";
                document.getElementById("vida-optimo-cao").textContent = filaOptima ? `$${r2(filaOptima.caoEqExacto).toFixed(2)}` : "$0.00";

                renderizarCurvaSvg(resultados, anioOptimo);
            }

            [vidaP0, vidaTmar].forEach((inp) => {
                inp.addEventListener("input", recalcularVidaEconomica);
            });

            vidaHorizonte.addEventListener("change", proyectarTablaDeterioro);
            btnProyectar.addEventListener("click", proyectarTablaDeterioro);

            vidaCargarAlt.addEventListener("change", function () {
                const alt = alternativasBD[this.value];
                if (!alt) return;
                vidaP0.value = alt.p;
                vidaTmar.value = alt.tmar;
                vidaCaoBase.value = alt.cao;
                vidaHorizonte.value = Math.max(6, Math.min(15, (parseInt(alt.n, 10) || 5) + 3));
                proyectarTablaDeterioro();
            });

            vidaTbody.addEventListener("input", function (e) {
                if (e.target.closest(".vida-fila-input")) {
                    recalcularVidaEconomica();
                }
            });

            // Renderizar la gráfica SVG inicial con los datos precargados del servidor
            recalcularVidaEconomica();
        });
