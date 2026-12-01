document.addEventListener("DOMContentLoaded", function () {
            const evidenciasOptions = document.getElementById("evidencias-options-template").innerHTML;
            const datosOptions = document.getElementById("datos-options-template").innerHTML;

            // Mismo botón e ícono que las filas renderizadas en el servidor.
            const botonQuitar = `
                <button type="button" class="btn-remove-row btn-icono" aria-label="Quitar fila">
                    <svg class="pointer-events-none size-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            `;

            let costoIdx = document.querySelectorAll("#tabla-costos tbody tr").length;
            document.getElementById("btn-add-costo").addEventListener("click", function () {
                const tbody = document.querySelector("#tabla-costos tbody");
                const tr = document.createElement("tr");
                tr.innerHTML = `
                    <td class="px-3 py-2.5 pl-5">
                        <input type="hidden" name="costos[${costoIdx}][id]" value="" />
                        <input type="text" name="costos[${costoIdx}][concepto]" maxlength="150" placeholder="Ej: Gasolina, Seguro" aria-label="Concepto" class="campo campo-compacto" />
                    </td>
                    <td class="px-3 py-2.5">
                        <div class="campo-unidad">
                            <span>$</span>
                            <input type="number" name="costos[${costoIdx}][monto_anual]" step="0.01" min="0" aria-label="Monto anual" class="campo campo-compacto tabular-nums" />
                        </div>
                    </td>
                    <td class="px-3 py-2.5">
                        <select name="costos[${costoIdx}][fuente_evidencia_id]" aria-label="Evidencia (archivo)" class="campo campo-compacto">${evidenciasOptions}</select>
                    </td>
                    <td class="px-3 py-2.5">
                        <input type="text" name="costos[${costoIdx}][fuente_nota]" maxlength="255" placeholder="Ej: Entrevista" aria-label="Otra fuente (nota)" class="campo campo-compacto" />
                    </td>
                    <td class="px-3 py-2.5 pr-5 text-right">${botonQuitar}</td>
                `;
                tbody.appendChild(tr);
                tr.querySelector("input[type=text]").focus();
                costoIdx++;
            });

            let fuenteIdx = document.querySelectorAll("#tabla-fuentes tbody tr").length;
            document.getElementById("btn-add-fuente").addEventListener("click", function () {
                const tbody = document.querySelector("#tabla-fuentes tbody");
                const tr = document.createElement("tr");
                tr.innerHTML = `
                    <td class="px-3 py-2.5 pl-5">
                        <input type="hidden" name="fuentes[${fuenteIdx}][id]" value="" />
                        <select name="fuentes[${fuenteIdx}][dato]" aria-label="Dato clave" class="campo campo-compacto">${datosOptions}</select>
                    </td>
                    <td class="px-3 py-2.5">
                        <select name="fuentes[${fuenteIdx}][fuente_evidencia_id]" aria-label="Evidencia (archivo)" class="campo campo-compacto">${evidenciasOptions}</select>
                    </td>
                    <td class="px-3 py-2.5">
                        <input type="text" name="fuentes[${fuenteIdx}][fuente_nota]" maxlength="255" placeholder="Ej: Entrevista" aria-label="Otra fuente (nota)" class="campo campo-compacto" />
                    </td>
                    <td class="px-3 py-2.5 pr-5 text-right">${botonQuitar}</td>
                `;
                tbody.appendChild(tr);
                tr.querySelector("select").focus();
                fuenteIdx++;
            });

            document.addEventListener("click", function (e) {
                const boton = e.target.closest(".btn-remove-row");
                if (boton) {
                    boton.closest("tr").remove();
                }
            });

            // Generación dinámica y proyección en vivo de varianzas anuales (Año 1..vida_util_anios)
            const vidaInput = document.getElementById("vida_util_anios");
            const ingresoInput = document.getElementById("ingreso_anual");
            const costoInput = document.getElementById("costo_operativo_anual");
            const tablaVarianzasBody = document.querySelector("#tabla-varianzas tbody");
            const btnResetVarianzas = document.getElementById("btn-reset-varianzas");

            const varianzasCache = {};
            tablaVarianzasBody.querySelectorAll("tr[data-anio]").forEach((tr) => {
                const anio = parseInt(tr.getAttribute("data-anio"), 10);
                const ingEl = tr.querySelector('input[data-tipo="ingreso"]');
                const costEl = tr.querySelector('input[data-tipo="costo"]');
                varianzasCache[anio] = {
                    ingreso: ingEl ? ingEl.value : "0.00",
                    costo: costEl ? costEl.value : "0.00",
                };
            });

            function actualizarProyeccionFila(anio) {
                const tr = tablaVarianzasBody.querySelector(`tr[data-anio="${anio}"]`);
                if (!tr) return;

                const ingBase = Math.max(0, parseFloat(ingresoInput?.value) || 0);
                const costBase = Math.max(0, parseFloat(costoInput?.value) || 0);
                const ingEl = tr.querySelector('input[data-tipo="ingreso"]');
                const costEl = tr.querySelector('input[data-tipo="costo"]');

                const vIng = parseFloat(ingEl?.value) || 0;
                const vCost = parseFloat(costEl?.value) || 0;

                const ingAnio = ingBase * (1 + vIng / 100);
                const costAnio = costBase * (1 + vCost / 100);
                const netoAnio = ingAnio - costAnio;

                const proyCell = tr.querySelector(".var-proyeccion");
                if (proyCell) {
                    const signo = netoAnio >= 0 ? "+" : "-";
                    proyCell.innerHTML = `Ing: <strong class="font-medium text-azul">$${ingAnio.toFixed(2)}</strong> · Costo: <strong class="font-medium text-azul">$${costAnio.toFixed(2)}</strong> · Neto: <strong class="font-medium ${netoAnio < 0 ? "text-peligro" : "text-exito"}">${signo}$${Math.abs(netoAnio).toFixed(2)}</strong>`;
                }

                const estadoCell = tr.querySelector(".var-estado");
                if (estadoCell) {
                    const sinVarianza = Math.abs(vIng) < 0.001 && Math.abs(vCost) < 0.001;
                    estadoCell.innerHTML = sinVarianza
                        ? '<span class="inline-flex rounded-full bg-neutro px-2.5 py-0.5 text-xs font-medium text-tinta-suave">Sin varianza</span>'
                        : '<span class="inline-flex rounded-full bg-aqua-100 px-2.5 py-0.5 text-xs font-medium text-azul">Ajustado</span>';
                }
            }

            function renderizarFilasVarianzas(n) {
                tablaVarianzasBody.innerHTML = "";

                for (let anio = 1; anio <= n; anio++) {
                    if (!varianzasCache[anio]) {
                        varianzasCache[anio] = { ingreso: "0.00", costo: "0.00" };
                    }
                    const { ingreso, costo } = varianzasCache[anio];
                    const tr = document.createElement("tr");
                    tr.setAttribute("data-anio", String(anio));
                    tr.innerHTML = `
                        <th scope="row" class="px-4 py-2.5 pl-5 font-semibold text-azul tabular-nums">Año ${anio}</th>
                        <td class="px-3 py-2.5">
                            <div class="campo-unidad">
                                <input type="number" name="varianzas[${anio}][varianza_ingreso_pct]" step="0.01" min="-100" max="1000" value="${ingreso}" data-anio="${anio}" data-tipo="ingreso" aria-label="Varianza de ingreso año ${anio} en porcentaje" class="var-anio-input campo campo-compacto tabular-nums" />
                                <span>%</span>
                            </div>
                        </td>
                        <td class="px-3 py-2.5">
                            <div class="campo-unidad">
                                <input type="number" name="varianzas[${anio}][varianza_costo_pct]" step="0.01" min="-100" max="1000" value="${costo}" data-anio="${anio}" data-tipo="costo" aria-label="Varianza de costo año ${anio} en porcentaje" class="var-anio-input campo campo-compacto tabular-nums" />
                                <span>%</span>
                            </div>
                        </td>
                        <td class="px-3 py-2.5 text-sm text-tinta-suave tabular-nums var-proyeccion" data-anio="${anio}">—</td>
                        <td class="px-3 py-2.5 pr-5 text-right var-estado" data-anio="${anio}"></td>
                    `;
                    tablaVarianzasBody.appendChild(tr);
                    actualizarProyeccionFila(anio);
                }
            }

            tablaVarianzasBody.addEventListener("input", function (e) {
                const input = e.target.closest(".var-anio-input");
                if (!input) return;

                const anio = parseInt(input.getAttribute("data-anio"), 10);
                const tipo = input.getAttribute("data-tipo");
                if (!varianzasCache[anio]) {
                    varianzasCache[anio] = { ingreso: "0.00", costo: "0.00" };
                }

                let val = parseFloat(input.value);
                if (!isNaN(val)) {
                    if (val < -100) {
                        val = -100;
                        input.value = "-100";
                    } else if (val > 1000) {
                        val = 1000;
                        input.value = "1000";
                    }
                }

                varianzasCache[anio][tipo] = input.value === "" ? "0.00" : input.value;
                actualizarProyeccionFila(anio);
            });

            function sincronizarVidaUtil() {
                if (!vidaInput) return;
                const raw = vidaInput.value.trim();
                if (raw === "") return;

                let n = parseInt(raw, 10);
                if (isNaN(n)) return;
                if (n < 1) n = 1;
                if (n > 50) n = 50;

                renderizarFilasVarianzas(n);
            }

            if (vidaInput) {
                vidaInput.addEventListener("input", sincronizarVidaUtil);
                vidaInput.addEventListener("change", function () {
                    let n = parseInt(vidaInput.value, 10);
                    if (isNaN(n) || n < 1) n = 1;
                    if (n > 50) n = 50;
                    vidaInput.value = String(n);
                    renderizarFilasVarianzas(n);
                });
            }

            [ingresoInput, costoInput].forEach((el) => {
                if (!el) return;
                el.addEventListener("input", () => {
                    tablaVarianzasBody.querySelectorAll("tr[data-anio]").forEach((tr) => {
                        actualizarProyeccionFila(parseInt(tr.getAttribute("data-anio"), 10));
                    });
                });
            });

            if (btnResetVarianzas) {
                btnResetVarianzas.addEventListener("click", () => {
                    Object.keys(varianzasCache).forEach((k) => {
                        varianzasCache[k] = { ingreso: "0.00", costo: "0.00" };
                    });
                    tablaVarianzasBody.querySelectorAll(".var-anio-input").forEach((inp) => {
                        inp.value = "0.00";
                    });
                    tablaVarianzasBody.querySelectorAll("tr[data-anio]").forEach((tr) => {
                        actualizarProyeccionFila(parseInt(tr.getAttribute("data-anio"), 10));
                    });
                });
            }

            // Inicializar proyecciones en carga
            tablaVarianzasBody.querySelectorAll("tr[data-anio]").forEach((tr) => {
                actualizarProyeccionFila(parseInt(tr.getAttribute("data-anio"), 10));
            });
        });
