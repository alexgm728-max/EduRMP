    <?php
    // views/layouts/navbar.php

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Recuperamos el Rol
    $rol_nav = $_SESSION['id_rol'] ?? 0;

    // Detectamos si estamos dentro de la carpeta '/admin/'
    $en_admin_folder = (strpos($_SERVER['PHP_SELF'], '/admin/') !== false);

    // Definimos la ruta por defecto (funciona si estás en tu propia carpeta)
    $ruta_perfil = 'perfil.php';

    // AJUSTE DE RUTA: 
    // Si soy Profe (2) pero estoy viendo algo dentro de la carpeta Admin...
    // tengo que salir (../) y entrar a profesores.
    if ($rol_nav == 2 && $en_admin_folder) {
        $ruta_perfil = '../profesores/perfil.php';
    }
    // Lo mismo si fuera alumno
    elseif ($rol_nav == 3 && $en_admin_folder) {
        $ruta_perfil = '../alumnos/perfil.php';
    }
    ?>
    <div id="content" class="flex-grow-1">
        <nav class="navbar navbar-expand bg-body-tertiary mb-4 px-3 sticky-top navbar-flotante">
            <div class="container-fluid p-0">

                <button type="button" id="sidebarToggle" class="btn btn-outline-primary border-0 me-3">
                    <i class="fa-solid fa-bars fa-lg"></i>
                </button>

                <div class="d-flex flex-grow-1 me-3 position-relative" style="max-width: 400px;">
                    <i class="fa-solid fa-magnifying-glass search-icon-pos"></i>

                    <input class="form-control search-input-tricolor w-100"
                        type="text"
                        id="globalSearch"
                        placeholder="Buscar herramienta (ej. Perfil, Tareas...)"
                        autocomplete="off">

                    <div id="globalSearchResults" class="list-group position-absolute w-100 shadow-lg mt-1 d-none fade-in-anim"
                        style="z-index: 1050; border-radius: 12px; overflow: hidden; top: 100%;">
                    </div>
                </div>

                <ul class="navbar-nav ms-auto align-items-center">

                    <li class="nav-item dropdown me-3">
                        <a class="nav-link position-relative" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa-regular fa-bell fa-lg" id="bell-icon"></i>

                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none" id="badge-notificaciones">
                                0
                                <span class="visually-hidden">mensajes no leídos</span>
                            </span>
                        </a>

                        <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0"
                            id="lista-notificaciones"
                            style="width: 320px; max-height: 400px; overflow-y: auto;">

                            <li class="text-center py-3">
                                <div class="spinner-border text-primary spinner-border-sm" role="status"></div>
                                <span class="small ms-2">Cargando...</span>
                            </li>
                        </ul>
                    </li>

                    <li class="nav-item dropdown border-start ps-3">
                        <a href="#" class="d-flex align-items-center link-body-emphasis text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">

                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 32px; height: 32px; font-weight: bold;">
                                <?php echo isset($_SESSION['nombre']) ? substr($_SESSION['nombre'], 0, 1) : 'U'; ?>
                            </div>

                            <div class="d-none d-sm-block">
                                <strong class="d-block lh-1" style="font-size: 0.9rem;">
                                    <?php
                                    if (isset($_SESSION['nombre'])) {
                                        echo htmlspecialchars($_SESSION['nombre'] . ' ' . $_SESSION['apellido']);
                                    } else {
                                        echo "Usuario";
                                    }
                                    ?>
                                </strong>

                                <small class="text-muted" style="font-size: 0.75rem;">
                                    <?php
                                    // Convertimos el ID numérico a texto para mostrar
                                    if (isset($_SESSION['id_rol'])) {
                                        switch ($_SESSION['id_rol']) {
                                            case 1:
                                                echo "Administrador";
                                                break;
                                            case 2:
                                                echo "Profesor";
                                                break;
                                            case 3:
                                                echo "Alumno";
                                                break;
                                            default:
                                                echo "Usuario";
                                        }
                                    }
                                    ?>
                                </small>
                            </div>
                        </a>

                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg p-2 rounded-4 mt-2" style="min-width: 230px;">
                            <!-- Opción: Mi Perfil -->
                            <li>
                                <a class="dropdown-item d-flex align-items-center py-2 px-3 rounded-3 text-secondary"
                                    href="<?php echo $ruta_perfil; ?>"
                                    style="font-weight: 500; font-size: 0.95rem; transition: all 0.2s ease;">
                                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 34px; height: 34px;">
                                        <i class="fa-regular fa-user"></i>
                                    </div>
                                    <span>Mi Perfil</span>
                                </a>
                            </li>

                            <li>
                                <hr class="dropdown-divider my-2 opacity-50">
                            </li>

                            <!-- Opción: Cerrar Sesión -->
                            <li>
                                <a class="dropdown-item btn-logout-pro d-flex align-items-center py-2 px-3 rounded-3"
                                    href="../../controller/LogoutController.php">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 34px; height: 34px;">
                                        <i class="fa-solid fa-right-from-bracket me-0"></i>
                                    </div>
                                    <span>Cerrar Sesión</span>
                                </a>
                            </li>
                        </ul>
            </div>
        </nav>
        <script src="../../assets/js/global_search.js"></script>
        <script src="../../assets/js/notificaciones.js"></script>