document.addEventListener('DOMContentLoaded', function () {

    // MENÚ LATERAL
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');

    if (menuToggle && sidebar) {

        menuToggle.addEventListener('click', function () {
            sidebar.classList.toggle('open');
        });

        sidebar.querySelectorAll('.nav-link').forEach(function (enlace) {
            enlace.addEventListener('click', function () {
                if (window.innerWidth <= 900) {
                    sidebar.classList.remove('open');
                }
            });
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth > 900) {
                sidebar.classList.remove('open');
            }
        });
    }


    // BUSCADOR DE TABLAS
    const buscador = document.getElementById('buscarTabla');
    const tabla = document.getElementById('tablaDatos');

    if (buscador && tabla) {

        buscador.addEventListener('input', function () {

            const texto = buscador.value.toLowerCase();

            tabla.querySelectorAll('tbody tr').forEach(function (fila) {

                const contenido = fila.textContent.toLowerCase();

                fila.style.display = contenido.includes(texto)
                    ? ''
                    : 'none';

            });

        });
    }

});