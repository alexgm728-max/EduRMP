// assets/js/global_search.js

document.addEventListener('DOMContentLoaded', function() {
    const input = document.getElementById('globalSearch');
    const resultsContainer = document.getElementById('globalSearchResults');

    if (!input || !resultsContainer) return; // Si no existe el buscador, no hacer nada

    // 1. DEFINIR EL MAPA DE NAVEGACIÓN
    // Detectamos en qué módulo estamos por la URL
    const path = window.location.pathname;
    let menu = [];

    // Opciones Comunes
    const common = [
        { nombre: 'Mi Perfil', url: 'perfil.php', icon: 'fa-user' },
        { nombre: 'Cerrar Sesión', url: '../../controller/LogoutController.php', icon: 'fa-power-off', class: 'text-danger' },
        { nombre: 'Avisos y Anuncios', url: 'anuncios.php', icon: 'fa-bullhorn' }
    ];

    // Opciones Específicas por ROL
    if (path.includes('/admin/')) {
        menu = [
            { nombre: 'Inicio / Dashboard', url: 'dashboard.php', icon: 'fa-chart-line' },
            { nombre: 'Gestión de Usuarios', url: 'usuarios.php', icon: 'fa-users-gear' },
            { nombre: 'Gestión de Clases', url: 'clases.php', icon: 'fa-layer-group' },
            { nombre: 'Control de Uniformes', url: 'uniforme.php', icon: 'fa-shirt' },
            ...common
        ];
    } else if (path.includes('/profesores/')) {
        menu = [
            { nombre: 'Mis Grupos (Inicio)', url: 'dashboard.php', icon: 'fa-chalkboard-user' },
            // Aquí podríamos agregar lógica para listar sus grupos específicos si tuviéramos los datos en JS
            ...common
        ];
    } else if (path.includes('/alumnos/')) {
        menu = [
            { nombre: 'Mis Disciplinas', url: 'dashboard.php', icon: 'fa-shapes' },
            { nombre: 'Mis Calificaciones', url: 'calificaciones.php', icon: 'fa-star' },
            ...common
        ];
    }

    // 2. EVENTO DE BÚSQUEDA (AL ESCRIBIR)
    input.addEventListener('input', function(e) {
        const texto = e.target.value.toLowerCase().trim();
        resultsContainer.innerHTML = ''; // Limpiar anterior

        if (texto.length < 2) { // Mínimo 2 letras para buscar
            resultsContainer.classList.add('d-none');
            return;
        }

        // Filtrar coincidencias
        const coincidencias = menu.filter(item => 
            item.nombre.toLowerCase().includes(texto)
        );

        if (coincidencias.length > 0) {
            resultsContainer.classList.remove('d-none');
            
            coincidencias.forEach(item => {
                const link = document.createElement('a');
                link.href = item.url;
                link.className = `list-group-item list-group-item-action border-0 px-4 py-3 ${item.class || ''}`;
                link.innerHTML = `
                    <div class="d-flex align-items-center">
                        <div class="bg-light rounded-circle p-2 me-3 d-flex align-items-center justify-content-center" style="width:35px; height:35px;">
                            <i class="fa-solid ${item.icon} text-secondary"></i>
                        </div>
                        <span class="fw-bold">${item.nombre}</span>
                        <i class="fa-solid fa-arrow-right ms-auto text-muted small opacity-50"></i>
                    </div>
                `;
                resultsContainer.appendChild(link);
            });
        } else {
            resultsContainer.classList.remove('d-none');
            resultsContainer.innerHTML = `
                <div class="list-group-item border-0 px-4 py-3 text-muted text-center">
                    <i class="fa-regular fa-face-frown mb-1"></i><br>
                    <small>No encontramos herramientas con ese nombre.</small>
                </div>
            `;
        }
    });

    // 3. CERRAR AL HACER CLICK FUERA
    document.addEventListener('click', function(e) {
        if (!input.contains(e.target) && !resultsContainer.contains(e.target)) {
            resultsContainer.classList.add('d-none');
        }
    });

    // 4. ATAJO DE TECLADO (Ctrl + K o /)
    document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey && e.key === 'k') || e.key === '/') {
            e.preventDefault(); // Evitar escribir el /
            input.focus();
        }
        // Cerrar con ESC
        if (e.key === 'Escape') {
            resultsContainer.classList.add('d-none');
            input.blur();
        }
    });
});