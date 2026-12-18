/* assets/js/main.js */
/* Funcionalidad global: modo oscuro, botón de accesibilidad y tamaño de texto.
   El sidebar, la topbar y las animaciones viven en dashboard-ui.js. */

document.addEventListener("DOMContentLoaded", function () {

    /* --- Apariencia (Dark Mode) --- */
    const themeSwitch = document.getElementById('darkModeSwitch');
    const quickToggle = document.getElementById('themeQuickToggle');

    function aplicarTema(oscuro) {
        document.documentElement.setAttribute('data-bs-theme', oscuro ? 'dark' : 'light');
        localStorage.setItem('theme', oscuro ? 'dark' : 'light');
        if (themeSwitch) themeSwitch.checked = oscuro;
        if (quickToggle) {
            const icono = quickToggle.querySelector('i');
            if (icono) icono.className = oscuro ? 'fa-regular fa-sun' : 'fa-regular fa-moon';
        }
        document.dispatchEvent(new CustomEvent('edu:theme', { detail: { oscuro } }));
    }

    const temaInicial = localStorage.getItem('theme') === 'dark';
    if (themeSwitch) themeSwitch.checked = temaInicial;
    if (quickToggle && temaInicial) quickToggle.querySelector('i').className = 'fa-regular fa-sun';
    if (temaInicial) document.documentElement.setAttribute('data-bs-theme', 'dark');

    if (themeSwitch) {
        themeSwitch.addEventListener('change', () => aplicarTema(themeSwitch.checked));
    }
    if (quickToggle) {
        quickToggle.addEventListener('click', () => {
            aplicarTema(document.documentElement.getAttribute('data-bs-theme') !== 'dark');
        });
    }
});

/* --- Funciones Globales --- */

function toggleFab() {
    const fab = document.getElementById('fabOptions');
    if (fab) fab.classList.toggle('show');
}

// Tamaño de fuente
function changeFontSize(size) {
    document.body.classList.remove('font-lg', 'font-xl');
    if (size !== 'normal') {
        document.body.classList.add('font-' + size);
    }
}
