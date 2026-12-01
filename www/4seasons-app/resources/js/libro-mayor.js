document.addEventListener("DOMContentLoaded", () => {
    const app = document.getElementById("libro-mayor-app");
    if (!app) return;

    const buscador = document.getElementById("lm-buscador-rapido");
    const cards = Array.from(document.querySelectorAll(".lm-folio-card"));
    const btnExpandir = document.getElementById("btn-lm-expandir");
    const btnColapsar = document.getElementById("btn-lm-colapsar");
    const btnPrint = document.getElementById("btn-lm-print");

    cards.forEach((card) => {
        const toggleBtn = card.querySelector(".lm-toggle-btn");
        const body = card.querySelector(".lm-folio-body");
        if (!toggleBtn || !body) return;

        toggleBtn.addEventListener("click", () => {
            const colapsado = body.classList.toggle("is-collapsed");
            toggleBtn.textContent = colapsado ? "Mostrar" : "Ocultar";
            toggleBtn.setAttribute("aria-expanded", String(!colapsado));
        });
    });

    if (btnExpandir) {
        btnExpandir.addEventListener("click", () => {
            cards.forEach((card) => {
                const body = card.querySelector(".lm-folio-body");
                const toggleBtn = card.querySelector(".lm-toggle-btn");
                if (body) body.classList.remove("is-collapsed");
                if (toggleBtn) {
                    toggleBtn.textContent = "Ocultar";
                    toggleBtn.setAttribute("aria-expanded", "true");
                }
            });
        });
    }

    if (btnColapsar) {
        btnColapsar.addEventListener("click", () => {
            cards.forEach((card) => {
                const body = card.querySelector(".lm-folio-body");
                const toggleBtn = card.querySelector(".lm-toggle-btn");
                if (body) body.classList.add("is-collapsed");
                if (toggleBtn) {
                    toggleBtn.textContent = "Mostrar";
                    toggleBtn.setAttribute("aria-expanded", "false");
                }
            });
        });
    }

   
    if (buscador) {
        buscador.addEventListener("input", () => {
            const termino = buscador.value.trim().toLowerCase();

            cards.forEach((card) => {
                if (termino === "") {
                    card.classList.remove("hidden");
                    card.querySelectorAll(".lm-mov-row").forEach((r) => r.classList.remove("hidden"));
                    return;
                }

                const metaCuenta = card.dataset.search || "";
                const coincideCuenta = metaCuenta.includes(termino);
                const filas = Array.from(card.querySelectorAll(".lm-mov-row"));
                let algunaFilaCoincide = false;

                filas.forEach((fila) => {
                    const textoFila = fila.textContent.toLowerCase();
                    if (coincideCuenta || textoFila.includes(termino)) {
                        fila.classList.remove("hidden");
                        algunaFilaCoincide = true;
                    } else {
                        fila.classList.add("hidden");
                    }
                });

                if (coincideCuenta || algunaFilaCoincide) {
                    card.classList.remove("hidden");
                } else {
                    card.classList.add("hidden");
                }
            });
        });
    }

    // 4. Impresión / PDF
    if (btnPrint) {
        btnPrint.addEventListener("click", () => window.print());
    }
});