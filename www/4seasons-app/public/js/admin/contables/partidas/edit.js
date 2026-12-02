document.addEventListener("DOMContentLoaded", function () {
            const tbody = document.querySelector("#tabla-movimientos tbody");
            const plantilla = document.getElementById("plantilla-movimiento");
            const totalCargo = document.getElementById("total-cargo");
            const totalAbono = document.getElementById("total-abono");
            const estado = document.getElementById("estado-cuadre");
            const formato = new Intl.NumberFormat("en-US", { style: "currency", currency: "USD" });

            let siguienteIdx = tbody.rows.length;

            function centavos(input) {
                const valor = parseFloat(input.value);
                return Number.isFinite(valor) ? Math.round(valor * 100) : 0;
            }

            function recalcular() {
                let cargo = 0;
                let abono = 0;
                tbody.querySelectorAll("[data-monto=cargo]").forEach((i) => (cargo += centavos(i)));
                tbody.querySelectorAll("[data-monto=abono]").forEach((i) => (abono += centavos(i)));

                totalCargo.textContent = formato.format(cargo / 100);
                totalAbono.textContent = formato.format(abono / 100);

                estado.classList.remove("text-exito", "text-peligro", "text-tinta-suave");
                if (cargo === 0 && abono === 0) {
                    estado.textContent = "";
                } else if (cargo === abono) {
                    estado.textContent = "La partida está cuadrada.";
                    estado.classList.add("text-exito");
                } else {
                    estado.textContent = "Diferencia de " + formato.format(Math.abs(cargo - abono) / 100) + " entre cargos y abonos.";
                    estado.classList.add("text-peligro");
                }
            }

            document.getElementById("btn-add-movimiento").addEventListener("click", function () {
                const html = plantilla.innerHTML.replaceAll("__IDX__", siguienteIdx++);
                tbody.insertAdjacentHTML("beforeend", html);
                const fila = tbody.lastElementChild;
                window.BuscadorCuentas?.init(fila);
                fila.querySelector("[data-bc-input]").focus();
            });

            tbody.addEventListener("input", function (e) {
                const tipo = e.target.dataset.monto;
                if (!tipo) return;

                if (e.target.value !== "" && parseFloat(e.target.value) > 0) {
                    const otro = e.target.closest("tr").querySelector(`[data-monto=${tipo === "cargo" ? "abono" : "cargo"}]`);
                    otro.value = "";
                }
                recalcular();
            });

            tbody.addEventListener("click", function (e) {
                const boton = e.target.closest(".btn-remove-row");
                if (boton) {
                    boton.closest("tr").remove();
                    recalcular();
                }
            });

            window.BuscadorCuentas?.init(tbody);
            recalcular();
        });
