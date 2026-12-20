<?php
require_once __DIR__ . '/../../config/seguridad.php';
// views/layouts/navbar.php
// Barra superior (topbar): botón de menú, buscador, accesos rápidos, tema y notificaciones.
// El perfil del usuario vive en el fondo del sidebar.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/branding.php';
require_once __DIR__ . '/temporada.php';
$edu_brand = edu_branding();
$es_inicio = basename($_SERVER['PHP_SELF']) === 'dashboard.php';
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
            <!-- Detalle de temporada (config/temporadas.php) -->
            <?php echo edu_temporada_chip(); ?>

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

            <!-- Perfil: foto o inicial, con acceso a Mi Perfil y Cerrar sesión -->
            <div class="dropdown topbar__profile">
                <button type="button" class="topbar__profile-btn" data-bs-toggle="dropdown" aria-expanded="false"
                        aria-label="Menú de <?php echo htmlspecialchars($edu_brand['usuario']); ?>">
                    <?php echo edu_avatar_html('user-avatar'); ?>
                    <span class="topbar__profile-info d-none d-md-flex">
                        <strong><?php echo htmlspecialchars($edu_brand['usuario']); ?></strong>
                        <small><?php echo htmlspecialchars($edu_brand['rol']); ?></small>
                    </span>
                    <i class="fa-solid fa-chevron-down topbar__profile-caret d-none d-md-inline" aria-hidden="true"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end profile-menu">
                    <div class="profile-menu__head">
                        <?php echo edu_avatar_html('user-avatar user-avatar--lg'); ?>
                        <div class="min-w-0">
                            <strong class="d-block text-truncate"><?php echo htmlspecialchars($edu_brand['usuario']); ?></strong>
                            <small><?php echo htmlspecialchars($edu_brand['rol']); ?></small>
                        </div>
                    </div>
                    <?php if ($edu_brand['perfil']): ?>
                        <a class="dropdown-item profile-menu__item" href="<?php echo $edu_brand['perfil']; ?>">
                            <i class="fa-regular fa-id-badge fa-fw"></i> Mi perfil
                            <span class="profile-menu__hint">Foto y datos</span>
                        </a>
                    <?php endif; ?>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item profile-menu__item btn-logout-pro" href="../../controller/LogoutController.php" data-no-transition>
                        <i class="fa-solid fa-right-from-bracket fa-fw"></i> Cerrar sesión
                    </a>
                </div>
            </div>
        </div>
        <?php if ($es_inicio) echo edu_temporada_adorno('topbar'); ?>
    </header>
    <script src="../../assets/js/global_search.js"></script>
    <script src="../../assets/js/notificaciones.js"></script>
