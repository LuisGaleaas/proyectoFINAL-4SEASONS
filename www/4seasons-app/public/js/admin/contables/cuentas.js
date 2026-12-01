document.addEventListener("DOMContentLoaded", function () {
                const form = document.getElementById("filtros-cuentas");
                const campoBuscar = document.getElementById("buscar");
                const campoTipo = document.getElementById("tipo");
                const btnBuscar = document.getElementById("btn-buscar");
                const btnLimpiar = document.getElementById("btn-limpiar");
                const btnLimpiarVacio = document.getElementById("btn-limpiar-vacio");
                const resumen = document.getElementById("resumen-filtro");
                const sinResultados = document.getElementById("fila-sin-resultados");
                const filas = Array.from(document.querySelectorAll("#tabla-cuentas .fila-cuenta"));

                btnBuscar.hidden = true;

                function normalizar(texto) {
                    return texto.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase().trim();
                }

                function filtrar() {
                    const texto = normalizar(campoBuscar.value);
                    const tipo = campoTipo.value;
                    let visibles = 0;

                    filas.forEach(function (fila) {
                        const coincideNombre = texto === "" || fila.dataset.nombre.includes(texto);
                        const coincideTipo = tipo === "" || fila.dataset.tipo === tipo;
                        const mostrar = coincideNombre && coincideTipo;

                        fila.hidden = !mostrar;
                        if (mostrar) visibles++;
                    });

                    const hayFiltros = texto !== "" || tipo !== "";

                    sinResultados.hidden = visibles > 0;
                    btnLimpiar.hidden = !hayFiltros;
                    resumen.hidden = !hayFiltros;

                    let mensaje = visibles + (visibles === 1 ? " resultado" : " resultados");
                    if (campoBuscar.value.trim() !== "") mensaje += " para «" + campoBuscar.value.trim() + "»";
                    if (tipo !== "") mensaje += " en " + tipo;
                    resumen.textContent = mensaje + ".";

                    const url = new URL(window.location.href);
                    campoBuscar.value.trim() !== "" ? url.searchParams.set("buscar", campoBuscar.value.trim()) : url.searchParams.delete("buscar");
                    tipo !== "" ? url.searchParams.set("tipo", tipo) : url.searchParams.delete("tipo");
                    window.history.replaceState(null, "", url);
                }

                function limpiar(e) {
                    e.preventDefault();
                    campoBuscar.value = "";
                    campoTipo.value = "";
                    filtrar();
                    campoBuscar.focus();
                }

                campoBuscar.addEventListener("input", filtrar);
                campoTipo.addEventListener("change", filtrar);
                btnLimpiar.addEventListener("click", limpiar);
                btnLimpiarVacio.addEventListener("click", limpiar);

                form.addEventListener("submit", function (e) {
                    e.preventDefault();
                    filtrar();
                });

                filtrar();
            });
