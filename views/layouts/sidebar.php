<?php
// views/layouts/sidebar.php
// Menú lateral con dos modos: expandido (240px) y compacto / rail (72px).
// El modo se guarda en localStorage ('edu_sidebar') y lo aplica header.php antes de pintar.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/branding.php';
$edu_brand = edu_branding();

$pagina_actual = basename($_SERVER['PHP_SELF']);

// --- 1. DATOS DE SESIÓN Y PERMISOS ---
$id_rol  = (int)($_SESSION['id_rol'] ?? 0);
$permiso = $_SESSION['permiso_admin'] ?? 0;

$ver_uniformes = ($id_rol == 1 || $id_rol == 4 || ($id_rol == 2 && $permiso == 1));
$ver_anuncios  = ($id_rol == 3 || $id_rol == 2);

// --- 2. RUTAS (absolutas desde la raíz para que los enlaces nunca se rompan) ---
$p_admin = '/views/admin/';
$p_profe = '/views/profesores/';
$p_alum  = '/views/alumnos/';

// --- 3. DEFINICIÓN DEL MENÚ POR SECCIONES ---
// Cada elemento: [etiqueta, icono Font Awesome, url, páginas que lo marcan como activo]
$secciones = [];

if ($id_rol == 3) {
    $secciones['Mi escuela'] = [
        ['Mis materias', 'fa-solid fa-house', $p_alum . 'dashboard.php', ['dashboard.php', 'tareas.php']],
        ['Avisos', 'fa-solid fa-bullhorn', $p_alum . 'anuncios.php', ['anuncios.php']],
        ['Calificaciones', 'fa-solid fa-star', $p_alum . 'calificaciones.php', ['calificaciones.php']],
        ['Reconocimientos', 'fa-solid fa-trophy', $p_alum . 'reconocimientos.php', ['reconocimientos.php']],
        ['Material de consulta', 'fa-solid fa-book-bookmark', $p_alum . 'materiales.php', ['materiales.php']],
    ];
}

if ($id_rol == 2) {
    $secciones['Docencia'] = [
        ['Mis Grupos', 'fa-solid fa-layer-group', $p_profe . 'dashboard.php', ['dashboard.php', 'grupo_detalle.php', 'calificar.php']],
    ];
}

if ($id_rol == 1 || $id_rol == 4) {
    $secciones['Principal'] = [
        ['Panel General', 'fa-solid fa-chart-line', $p_admin . 'dashboard.php', ['dashboard.php']],
        ['Reconocimientos', 'fa-solid fa-award', $p_admin . 'reconocimientos.php', ['reconocimientos.php']],
    ];
}

if ($id_rol == 1) {
    $secciones['Gestión escolar'] = [
        ['Usuarios', 'fa-solid fa-users-gear', $p_admin . 'usuarios.php', ['usuarios.php']],
        ['Clases', 'fa-solid fa-chalkboard', $p_admin . 'clases.php', ['clases.php']],
        ['Cierre / Reinscripciones', 'fa-solid fa-rotate', $p_admin . 'reinscripciones.php', ['reinscripciones.php']],
        ['Enlaces de WhatsApp', 'fa-brands fa-whatsapp', $p_admin . 'enlaces_whatsapp.php', ['enlaces_whatsapp.php']],
    ];
}

if ($ver_uniformes) {
    $grupo = ($id_rol == 2) ? 'Docencia' : (($id_rol == 1) ? 'Gestión escolar' : 'Principal');
    $secciones[$grupo][] = ['Control de Uniforme', 'fa-solid fa-shirt', '/views/admin/uniforme.php', ['uniforme.php']];
}

if ($ver_anuncios && $id_rol == 2) {
    $secciones['Docencia'][] = ['Avisos y Anuncios', 'fa-solid fa-bullhorn', $p_profe . 'anuncios.php', ['anuncios.php']];
}

$secciones['Información'] = [
    ['Aviso de Privacidad', 'fa-solid fa-user-shield', '/views/layouts/privacidad.php', ['privacidad.php']],
];

function edu_sb_link(array $item, string $pagina_actual): void
{
    [$label, $icon, $url, $paginas] = $item;
    $activo = in_array($pagina_actual, $paginas, true);
    $label_html = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
    ?>
    <li class="sb-item">
        <a href="<?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>"
           class="sb-link<?php echo $activo ? ' active' : ''; ?>"
           <?php echo $activo ? 'aria-current="page"' : ''; ?>
           data-sb-tooltip="<?php echo $label_html; ?>">
            <i class="<?php echo $icon; ?> fa-fw sb-icon" aria-hidden="true"></i>
            <span class="sb-label"><?php echo $label_html; ?></span>
        </a>
    </li>
    <?php
}
?>

<nav id="sidebar" class="sidebar" aria-label="Menú principal">

    <!-- Marca: logo + nombre del sistema -->
    <a href="<?php echo htmlspecialchars($secciones ? reset($secciones)[0][2] : '#', ENT_QUOTES, 'UTF-8'); ?>"
       class="sb-brand" data-sb-tooltip="<?php echo htmlspecialchars($edu_brand['nombre_sistema']); ?>">
        <?php echo edu_logo_html('sb-brand__logo'); ?>
        <span class="sb-brand__name"><?php echo htmlspecialchars($edu_brand['nombre_sistema']); ?></span>
    </a>

    <!-- Navegación agrupada. El indicador (píldora) se desliza entre elementos. -->
    <div class="sb-scroll">
        <span class="sb-indicator" aria-hidden="true"></span>
        <?php foreach ($secciones as $titulo => $items): ?>
            <div class="sb-section">
                <p class="sb-section__title"><?php echo htmlspecialchars($titulo); ?></p>
                <ul class="sb-list">
                    <?php foreach ($items as $item) edu_sb_link($item, $pagina_actual); ?>
                </ul>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Perfil anclado al fondo -->
    <div class="sb-profile dropup">
        <button type="button" class="sb-profile__btn" data-bs-toggle="dropdown" aria-expanded="false"
                data-sb-tooltip="<?php echo htmlspecialchars($edu_brand['usuario']); ?>">
            <span class="sb-avatar"><?php echo htmlspecialchars($edu_brand['inicial']); ?></span>
            <span class="sb-profile__info">
                <strong class="sb-profile__name"><?php echo htmlspecialchars($edu_brand['usuario']); ?></strong>
                <small class="sb-profile__role"><?php echo htmlspecialchars($edu_brand['rol']); ?></small>
            </span>
            <i class="fa-solid fa-ellipsis-vertical sb-profile__more" aria-hidden="true"></i>
        </button>
        <ul class="dropdown-menu shadow border-0 p-2 rounded-4">
            <?php if ($edu_brand['perfil']): ?>
                <li>
                    <a class="dropdown-item d-flex align-items-center gap-2 rounded-3 py-2" href="<?php echo $edu_brand['perfil']; ?>">
                        <i class="fa-regular fa-user fa-fw"></i> Mi Perfil
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
            <?php endif; ?>
            <li>
                <a class="dropdown-item btn-logout-pro d-flex align-items-center gap-2 rounded-3 py-2"
                   href="../../controller/LogoutController.php" data-no-transition>
                    <i class="fa-solid fa-right-from-bracket fa-fw"></i> Cerrar Sesión
                </a>
            </li>
        </ul>
    </div>
</nav>
