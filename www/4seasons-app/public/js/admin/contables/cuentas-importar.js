document.addEventListener("DOMContentLoaded", function () {
    const btnImportar = document.getElementById("btn-importar");
    const panel = document.getElementById("panel-importar");

    if (!btnImportar || !panel) return;

    const form = document.getElementById("form-importar");
    const campoArchivo = document.getElementById("archivo");
    const nombreArchivo = document.getElementById("archivo-nombre");
    const btnCancelar = document.getElementById("btn-cancelar-importar");
    const btnEnviar = document.getElementById("btn-enviar-importar");

    function mostrarPanel(mostrar) {
        panel.hidden = !mostrar;
        btnImportar.setAttribute("aria-expanded", String(mostrar));

        if (mostrar) {
            panel.scrollIntoView({ behavior: "smooth", block: "nearest" });
        }
    }

    btnImportar.addEventListener("click", function () {
        mostrarPanel(panel.hidden);
    });

    btnCancelar.addEventListener("click", function () {
        form.reset();
        nombreArchivo.textContent = nombreArchivo.dataset.vacio;
        mostrarPanel(false);
        btnImportar.focus();
    });

    campoArchivo.addEventListener("change", function () {
        nombreArchivo.textContent = campoArchivo.files[0] ? campoArchivo.files[0].name : nombreArchivo.dataset.vacio;
    });

    // Evita enviar el archivo dos veces mientras se procesa.
    form.addEventListener("submit", function () {
        btnEnviar.disabled = true;
        btnEnviar.lastChild.textContent = " Importando…";
    });
});
