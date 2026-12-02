
//Buscador de cuentas para los movimientos de una partida.
(function () {
    "use strict";

    // Normalización del texto
    const normalizar = (texto) =>
        texto
            .normalize("NFD")
            .replace(/[̀-ͯ]/g, "")
            .toLowerCase();

    function iniciar(caja) {
        if (caja.dataset.bcListo) return;
        caja.dataset.bcListo = "1";

        const valor = caja.querySelector("[data-bc-valor]");
        const input = caja.querySelector("[data-bc-input]");
        const lista = caja.querySelector("[data-bc-lista]");
        const vacio = caja.querySelector("[data-bc-vacio]");
        const opciones = Array.from(caja.querySelectorAll("[data-bc-opcion]"));

        if (!valor || !input || !lista) return;

        // Texto de busqueda de cada opcion
        opciones.forEach((li) => {
            li.dataset.etiqueta = li.textContent.replace(/\s+/g, " ").trim();
            li.dataset.clave = normalizar(li.dataset.etiqueta);
        });

        let visibles = opciones.slice();
        let activo = -1;

        const opcionElegida = () => opciones.find((li) => li.dataset.valor === valor.value);

        function textoElegido() {
            const li = opcionElegida();
            return li ? li.dataset.etiqueta : "";
        }

        // La lista es fixed para que el overflow-x-auto de la tabla no la recorte,
        // asi que hay que calcularle la posicion a mano.
        function colocar() {
            const margen = 8;
            const r = input.getBoundingClientRect();
            const libreAbajo = window.innerHeight - r.bottom - margen;
            const libreArriba = r.top - margen;
            const haciaArriba = libreAbajo < Math.min(lista.scrollHeight, 256) && libreArriba > libreAbajo;
            const disponible = haciaArriba ? libreArriba : libreAbajo;
            const ancho = Math.max(r.width, 320);

            // Nunca mas alta que el espacio libre, para que no se salga de la pantalla.
            lista.style.maxHeight = Math.max(96, Math.min(256, disponible)) + "px";
            lista.style.width = ancho + "px";
            lista.style.left = Math.round(Math.max(margen, Math.min(r.left, window.innerWidth - ancho - margen))) + "px";

            if (haciaArriba) {
                lista.style.top = "auto";
                lista.style.bottom = Math.round(window.innerHeight - r.top + 4) + "px";
            } else {
                lista.style.bottom = "auto";
                lista.style.top = Math.round(r.bottom + 4) + "px";
            }
        }

        function marcar(indice, desplazar) {
            activo = indice;
            opciones.forEach((li) => li.setAttribute("aria-selected", "false"));

            const li = visibles[indice];
            if (li) {
                li.setAttribute("aria-selected", "true");
                input.setAttribute("aria-activedescendant", li.id);
                if (desplazar) li.scrollIntoView({ block: "nearest" });
            } else {
                input.removeAttribute("aria-activedescendant");
            }
        }

        function filtrar(consulta) {
            const palabras = normalizar(consulta).split(/\s+/).filter(Boolean);

            visibles = [];
            opciones.forEach((li) => {
                const coincide = palabras.every((p) => li.dataset.clave.includes(p));
                li.hidden = !coincide;
                li.classList.toggle("font-semibold", li.dataset.valor === valor.value);
                if (coincide) visibles.push(li);
            });

            if (vacio) vacio.hidden = visibles.length > 0;

            // Resalta la cuenta ya elegida si esta visible; si no, la primera coincidencia.
            const yaElegida = visibles.indexOf(opcionElegida());
            marcar(visibles.length ? (yaElegida >= 0 ? yaElegida : 0) : -1, true);
        }

        function abrir(consulta) {
            filtrar(consulta);
            lista.hidden = false;
            input.setAttribute("aria-expanded", "true");
            colocar();
        }

        function cerrar() {
            lista.hidden = true;
            input.setAttribute("aria-expanded", "false");
            input.removeAttribute("aria-activedescendant");
            activo = -1;
        }

        function elegir(li) {
            if (valor.value !== li.dataset.valor) {
                valor.value = li.dataset.valor;
                valor.dispatchEvent(new Event("change", { bubbles: true }));
            }
            input.value = li.dataset.etiqueta;
            input.removeAttribute("aria-invalid");
            cerrar();
        }

        input.addEventListener("focus", () => {
            input.select();
            abrir("");
        });

        input.addEventListener("click", () => {
            if (lista.hidden) abrir("");
        });

        input.addEventListener("input", () => {
            // Si borra el texto, la cuenta queda sin seleccionar.
            if (input.value.trim() === "" && valor.value !== "") {
                valor.value = "";
                valor.dispatchEvent(new Event("change", { bubbles: true }));
            }
            abrir(input.value);
        });

        input.addEventListener("keydown", (e) => {
            if (e.key === "ArrowDown") {
                e.preventDefault();
                if (lista.hidden) abrir(input.value === textoElegido() ? "" : input.value);
                else if (visibles.length) marcar((activo + 1) % visibles.length, true);
            } else if (e.key === "ArrowUp") {
                e.preventDefault();
                if (visibles.length) marcar((activo - 1 + visibles.length) % visibles.length, true);
            } else if (e.key === "Enter") {
                // Evita que Enter envie el formulario mientras se elige una cuenta.
                if (!lista.hidden) {
                    e.preventDefault();
                    if (visibles[activo]) elegir(visibles[activo]);
                }
            } else if (e.key === "Escape") {
                if (!lista.hidden) {
                    e.preventDefault();
                    input.value = textoElegido();
                    cerrar();
                }
            }
        });

        // mousedown y no click: el input pierde el foco antes de que llegue el click.
        lista.addEventListener("mousedown", (e) => {
            const li = e.target.closest("[data-bc-opcion]");
            if (!li) return;
            e.preventDefault();
            elegir(li);
        });

        lista.addEventListener("mousemove", (e) => {
            const li = e.target.closest("[data-bc-opcion]");
            const i = li ? visibles.indexOf(li) : -1;
            if (i >= 0 && i !== activo) marcar(i, false);
        });

        // Si escribio algo sin elegir, vuelve a mostrar la cuenta realmente seleccionada.
        input.addEventListener("blur", () => {
            input.value = textoElegido();
            cerrar();
        });

        const recolocar = () => {
            if (!lista.hidden) colocar();
        };
        window.addEventListener("scroll", recolocar, true);
        window.addEventListener("resize", recolocar);
    }

    window.BuscadorCuentas = {
        init(raiz) {
            (raiz || document).querySelectorAll("[data-buscador-cuenta]").forEach(iniciar);
        },
    };
})();
