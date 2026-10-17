<?php
// views/layouts/sidebar.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pagina_actual = basename($_SERVER['PHP_SELF']);

// --- 1. RECUPERAR DATOS DE SESIÓN ---
$id_rol = $_SESSION['id_rol'] ?? 0;
$permiso = $_SESSION['permiso_admin'] ?? 0;

// --- 2. DEFINIR $rol ---
$rol = '';
if ($id_rol == 1) $rol = 'admin';
elseif ($id_rol == 2) $rol = 'profesor';
elseif ($id_rol == 3) $rol = 'alumno';
elseif ($id_rol == 4) $rol = 'admin'; // El Director (SE LEDA ACCCESO DE ADMIN)

// --- 3. LÓGICA DE PERMISOS ESPECÍFICOS ---
$ver_uniformes = ($id_rol == 1 || $id_rol == 4 || ($id_rol == 2 && $permiso == 1));
$ver_anuncios = ($id_rol == 3 || $id_rol == 2 || ($id_rol == 2 && $permiso == 1));


// --- 4. RUTAS INTELIGENTES (Simplificadas) ---
// Usamos prefijos absolutos desde la raíz (/) para que los enlaces nunca se rompan
$p_admin = '/views/admin/';
$p_profe = '/views/profesores/';
$p_alum  = '/views/alumnos/';

$link_uniforme = '/views/admin/uniforme.php';
$link_privacidad = '/views/layouts/privacidad.php';
?>

<nav id="sidebar" class="bg-body-tertiary d-flex flex-column border-end">
    <a href="#" class="d-flex align-items-center p-3 link-body-emphasis text-decoration-none border-bottom" style="height: 70px;">
        <i class="fa-solid fa-graduation-cap fa-2x text-primary ms-1"></i>
        <span class="fs-4 fw-bold ms-2 logo-text">EDU RMP</span>
    </a>

    <ul class="nav nav-pills flex-column mb-auto p-2 gap-2">

        <?php if ($id_rol == 3): ?>
            <li class="nav-item">
                <a href="<?php echo $p_alum; ?>dashboard.php"
                    class="nav-link d-flex align-items-center <?php echo ($pagina_actual == 'dashboard.php' || $pagina_actual == 'tareas.php') ? 'active' : 'text-dark'; ?>">
                    <i class="fa-solid fa-home fa-fw"></i>
                    <span class="sidebar-text ms-3">Disciplinas</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo $p_alum; ?>calificaciones.php"
                    class="nav-link d-flex align-items-center <?php echo ($pagina_actual == 'calificaciones.php') ? 'active' : 'text-dark'; ?>">
                    <i class="fa-solid fa-star fa-fw"></i>
                    <span class="sidebar-text ms-3">Calificaciones</span>
                </a>
            </li>
        <?php endif; ?>

        <?php if ($id_rol == 2): ?> <!-- Profesores -->
            <li class="nav-item">
                <a href="<?php echo $p_profe; ?>dashboard.php"
                    class="nav-link d-flex align-items-center <?php echo ($pagina_actual == 'dashboard.php' || $pagina_actual == 'grupo_detalle.php' || $pagina_actual == 'calificar.php') ? 'active' : 'text-dark'; ?>">
                    <i class="fa-solid fa-layer-group fa-fw"></i>
                    <span class="sidebar-text ms-3">Mis Grupos</span>
                </a>
            </li>
        <?php endif; ?>

        <?php if ($id_rol == 1 || $id_rol == 4): ?>
            <li class="nav-item">
                <a href="<?php echo $p_admin; ?>dashboard.php"
                    class="nav-link d-flex align-items-center <?php echo ($pagina_actual == 'dashboard.php') ? 'active' : 'text-dark'; ?>">
                    <i class="fa-solid fa-chart-line fa-fw"></i>
                    <span class="sidebar-text ms-3">Panel General</span>
                </a>
            </li>
        <?php endif; ?>

        <?php if ($id_rol == 1): ?>
            <li class="nav-item">
                <a href="<?php echo $p_admin; ?>usuarios.php"
                    class="nav-link d-flex align-items-center <?php echo ($pagina_actual == 'usuarios.php') ? 'active' : 'text-dark'; ?>">
                    <i class="fa-solid fa-users-gear fa-fw"></i>
                    <span class="sidebar-text ms-3">Usuarios</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="<?php echo $p_admin; ?>clases.php"
                    class="nav-link d-flex align-items-center <?php echo ($pagina_actual == 'clases.php') ? 'active' : 'text-dark'; ?>">
                    <i class="fa-solid fa-layer-group fa-fw"></i>
                    <span class="sidebar-text ms-3">Clases</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo $p_admin; ?>reinscripciones.php"
                    class="nav-link d-flex align-items-center <?php echo ($pagina_actual == 'reinscripciones.php') ? 'active' : 'text-dark'; ?>">
                    <i class="fas fa-sync-alt"></i>
                    <span class="sidebar-text ms-3">Cierre / Reinscripciones</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo $p_admin; ?>enlaces_whatsapp.php"
                    class="nav-link d-flex align-items-center <?php echo ($pagina_actual == 'enlaces_whatsapp.php') ? 'active' : 'text-dark'; ?>">
                    <i class="fab fa-whatsapp"></i>
                    <span class="sidebar-text ms-3">Enlaces de WhatsApp</span>
                </a>
            </li>

        <?php endif; ?>

        <?php if ($ver_uniformes): ?>
            <li class="nav-item">
                <a href="<?php echo $link_uniforme; ?>"
                    class="nav-link d-flex align-items-center <?php echo ($pagina_actual == 'uniforme.php') ? 'active' : 'text-dark'; ?>">
                    <i class="fa-solid fa-shirt me-2"></i>
                    <span class="sidebar-text ms-3">Control de Uniforme</span>
                </a>
            </li>
        <?php endif; ?>

        <!-- Enlace a Avisos y Anuncios para Profesores y Alumnos -->
        <?php if ($ver_anuncios): ?>
            <li class="nav-item">
                <a href="<?php echo ($id_rol == 2 ? $p_profe : ($id_rol == 3 ? $p_alum : '')); ?>anuncios.php"
                    class="nav-link d-flex align-items-center <?php echo ($pagina_actual == 'anuncios.php') ? 'active' : 'text-dark'; ?>">
                    <i class="fa-solid fa-bullhorn fa-fw"></i>
                    <span class="sidebar-text ms-3">Avisos y Anuncios</span>
                </a>
            </li>
        <?php endif; ?>

    </ul>

    <!-- --- AVISO DE PRIVACIDAD --- -->
    <div class="p-2 border-top">
        <ul class="nav nav-pills flex-column">
            <?php if (isset($link_privacidad)): ?>
                <li class="nav-item">
                    <a href="<?php echo $link_privacidad; ?>"
                        class="nav-link d-flex align-items-center <?php echo ($pagina_actual == 'privacidad.php') ? 'active' : 'text-dark'; ?>">
                        <i class="fa-solid fa-user-shield fa-fw"></i>
                        <span class="sidebar-text ms-3">Aviso de Privacidad</span>
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    </div>
</nav>