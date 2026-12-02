//Libro diario: abre el cuadro de impresión para guardar la página como PDF.
document.addEventListener("DOMContentLoaded", function () {
    const boton = document.getElementById("btn-imprimir-diario");

    if (boton) {
        boton.addEventListener("click", function () {
            window.print();
        });
    }

    const params = new URLSearchParams(window.location.search);

    if (params.get("imprimir") === "1") {
        window.addEventListener("load", function () {
            window.print();
        });
    }
});
