/* assets/js/main.js */
/* 1. JS encargado de la funcionalidad global del sistema
incluye sidebar, modo oscuro y funciones comunes */

document.addEventListener("DOMContentLoaded", function () {

    const sidebar = document.getElementById('sidebar');
    const content = document.getElementById('content');
    const toggleBtn = document.getElementById('sidebarToggle');
    const overlay = document.getElementById('overlay');

    if (toggleBtn) {
        toggleBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            if (window.innerWidth <= 768) {
                // Móvil
                sidebar.classList.toggle('mobile-active');
                if (sidebar.classList.contains('mobile-active')) {
                    overlay.classList.add('active');
                    document.body.style.overflow = 'hidden';
                } else {
                    overlay.classList.remove('active');
                    document.body.style.overflow = '';
                }
            } else {
                // Escritorio
                sidebar.classList.toggle('collapsed');
                content.classList.toggle('expanded');
            }
        });
    }

    if (overlay) {
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('mobile-active');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        });
    }

    /* --- Lógica de Apariencia (Dark Mode) --- */
    const themeSwitch = document.getElementById('darkModeSwitch');

    if (localStorage.getItem('theme') === 'dark') {
        if (themeSwitch) themeSwitch.checked = true;
        document.documentElement.setAttribute('data-bs-theme', 'dark');
    }

    if (themeSwitch) {
        themeSwitch.addEventListener('change', () => {
            if (themeSwitch.checked) {
                document.documentElement.setAttribute('data-bs-theme', 'dark');
                localStorage.setItem('theme', 'dark');
            } else {
                document.documentElement.setAttribute('data-bs-theme', 'light');
                localStorage.setItem('theme', 'light');
            }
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