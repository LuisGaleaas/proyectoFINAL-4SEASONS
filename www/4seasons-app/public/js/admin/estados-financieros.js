document.addEventListener("DOMContentLoaded", function () {
    const tabs = document.querySelectorAll("[data-ef-tab]");
    const panels = document.querySelectorAll("[data-ef-panel]");
    const enlacesExportacion = [
        document.getElementById("btn-export-excel"),
        document.getElementById("btn-export-csv"),
    ];

    function actualizarEnlacesExportacion(estado) {
        enlacesExportacion.forEach((link) => {
            if (!link || !link.dataset.baseUrl) return;
            const url = new URL(link.dataset.baseUrl, window.location.origin);
            url.searchParams.set("estado", estado);
            link.href = url.toString();
        });
    }

    function mostrarEstado(estado) {
        tabs.forEach((tab) => {
            tab.setAttribute("aria-selected", tab.dataset.efTab === estado ? "true" : "false");
        });

        panels.forEach((panel) => {
            const visible = estado === "todos" || panel.dataset.efPanel === estado;
            panel.classList.toggle("hidden", !visible);
        });

        actualizarEnlacesExportacion(estado);
    }

    tabs.forEach((tab) => {
        tab.addEventListener("click", () => mostrarEstado(tab.dataset.efTab));
    });
});
