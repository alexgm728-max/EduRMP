<?php
// views/layouts/navbar.php
// Barra superior (topbar): botón de menú, buscador, accesos rápidos, tema y notificaciones.
// El perfil del usuario vive en el fondo del sidebar.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/branding.php';
$edu_brand = edu_branding();
?>
<div id="content" class="app-content flex-grow-1">
    <header class="topbar sticky-top">
        <button type="button" id="sidebarToggle" class="topbar__icon-btn"
                aria-controls="sidebar" aria-expanded="true" aria-label="Expandir o compactar menú">
            <i class="fa-solid fa-bars"></i>
        </button>

        <!-- Buscador global (global_search.js) -->
        <div class="topbar__search position-relative">
            <i class="fa-solid fa-magnifying-glass search-icon-pos"></i>
            <input class="form-control search-input-tricolor w-100"
                   type="text"
                   id="globalSearch"
                   placeholder="Buscar herramienta (ej. Perfil, Tareas...)"
                   aria-label="Buscar herramienta"
                   autocomplete="off">
            <div id="globalSearchResults" class="list-group position-absolute w-100 shadow-lg mt-1 d-none fade-in-anim"
                 style="z-index: 1050; border-radius: 12px; overflow: hidden; top: 100%;">
            </div>
        </div>

        <div class="topbar__actions">
            <!-- Acceso rápido: modo claro / oscuro (sincronizado con el interruptor del botón de accesibilidad) -->
            <button type="button" class="topbar__icon-btn" id="themeQuickToggle" aria-label="Cambiar modo claro u oscuro"
                    data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-title="Modo claro / oscuro">
                <i class="fa-regular fa-moon"></i>
            </button>

            <!-- Notificaciones (notificaciones.js) -->
            <div class="dropdown">
                <button type="button" class="topbar__icon-btn position-relative" data-bs-toggle="dropdown"
                        aria-expanded="false" aria-label="Notificaciones">
                    <i class="fa-regular fa-bell" id="bell-icon"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none" id="badge-notificaciones">
                        0
                        <span class="visually-hidden">mensajes no leídos</span>
                    </span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0"
                    id="lista-notificaciones"
                    style="width: 320px; max-height: 400px; overflow-y: auto;">
                    <li class="text-center py-3">
                        <div class="spinner-border text-primary spinner-border-sm" role="status"></div>
                        <span class="small ms-2">Cargando...</span>
                    </li>
                </ul>
            </div>

            <!-- Avatar compacto: visible en móvil, donde el sidebar está oculto -->
            <span class="topbar__avatar d-lg-none" title="<?php echo htmlspecialchars($edu_brand['usuario']); ?>">
                <?php echo htmlspecialchars($edu_brand['inicial']); ?>
            </span>
        </div>
    </header>
    <script src="../../assets/js/global_search.js"></script>
    <script src="../../assets/js/notificaciones.js"></script>
