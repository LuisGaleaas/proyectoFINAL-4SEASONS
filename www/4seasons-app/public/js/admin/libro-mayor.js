document.addEventListener("DOMContentLoaded", function () {
    const folios = Array.from(document.querySelectorAll("[data-lm-folio]"));
    const buscador = document.getElementById("lm-buscar");
    const sinResultados = document.getElementById("lm-sin-resultados");

    if (folios.length === 0) return;

    // Minúsculas y sin tildes, igual que el atributo data-buscar generado en el servidor
    function normalizar(texto) {
        return texto.normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase().trim();
    }

    function mostrarCuerpo(folio, abierto) {
        const cuerpo = folio.querySelector("[data-lm-cuerpo]");
        const boton = folio.querySelector("[data-lm-alternar]");
        if (!cuerpo || !boton) return;

        cuerpo.classList.toggle("hidden", !abierto);
        boton.setAttribute("aria-expanded", String(abierto));
        boton.querySelector("[data-lm-texto]").textContent = abierto ? "Ocultar" : "Mostrar";
    }

    folios.forEach(function (folio) {
        const boton = folio.querySelector("[data-lm-alternar]");
        if (!boton) return;

        boton.addEventListener("click", function () {
            mostrarCuerpo(folio, boton.getAttribute("aria-expanded") !== "true");
        });
    });

    document.querySelectorAll("[data-lm-todos]").forEach(function (boton) {
        boton.addEventListener("click", function () {
            const abrir = boton.dataset.lmTodos === "abrir";
            folios.forEach((folio) => mostrarCuerpo(folio, abrir));
        });
    });

    // Búsqueda en pantalla: si coincide la cuenta se muestran todos sus movimientos;
    // si no, solo los movimientos que coinciden (concepto, documento, fecha o partida)
    if (buscador) {
        buscador.addEventListener("input", function () {
            const termino = normalizar(buscador.value);
            let visibles = 0;

            folios.forEach(function (folio) {
                const filas = Array.from(folio.querySelectorAll("[data-lm-movimiento]"));
                const coincideCuenta = termino === "" || folio.dataset.buscar.includes(termino);
                let filasVisibles = 0;

                filas.forEach(function (fila) {
                    const mostrar = coincideCuenta || normalizar(fila.textContent).includes(termino);
                    fila.classList.toggle("hidden", !mostrar);
                    if (mostrar) filasVisibles++;
                });

                const mostrarFolio = coincideCuenta || filasVisibles > 0;
                folio.classList.toggle("hidden", !mostrarFolio);
                if (mostrarFolio) {
                    visibles++;
                    if (termino !== "") mostrarCuerpo(folio, true);
                }
            });

            if (sinResultados) sinResultados.hidden = visibles > 0;
        });
    }
});
