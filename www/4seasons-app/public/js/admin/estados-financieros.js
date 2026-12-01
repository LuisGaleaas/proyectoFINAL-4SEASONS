document.addEventListener("DOMContentLoaded", function () {
            const buttons = document.querySelectorAll(".ef-tab-btn");
            const panels = document.querySelectorAll("[data-ef-panel]");
            const btnExcel = document.getElementById("btn-export-excel");
            const btnCsv = document.getElementById("btn-export-csv");

            function actualizarEnlacesExportacion(estado) {
                [btnExcel, btnCsv].forEach((link) => {
                    if (!link) return;
                    const url = new URL(link.dataset.baseUrl, window.location.origin);
                    url.searchParams.set("estado", estado);
                    link.href = url.toString();
                });
            }

            buttons.forEach((btn) => {
                btn.addEventListener("click", () => {
                    const target = btn.getAttribute("data-ef-tab");

                    buttons.forEach((b) => {
                        b.classList.remove("bg-azul", "text-blanco", "font-semibold");
                        b.classList.add("border", "border-linea", "bg-blanco", "text-azul", "font-medium");
                    });
                    btn.classList.remove("border", "border-linea", "bg-blanco", "text-azul", "font-medium");
                    btn.classList.add("bg-azul", "text-blanco", "font-semibold");

                    panels.forEach((panel) => {
                        if (target === "todos" || panel.getAttribute("data-ef-panel") === target) {
                            panel.classList.remove("hidden");
                        } else {
                            panel.classList.add("hidden");
                        }
                    });

                    actualizarEnlacesExportacion(target);
                });
            });
        });
