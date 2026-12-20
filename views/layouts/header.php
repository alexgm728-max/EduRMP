<?php
require_once __DIR__ . '/../../config/seguridad.php';
// Bloqueo: mientras el usuario deba cambiar su contraseña, solo puede ver la pantalla de cambio.
// (La pantalla y el destino los define AuthController en $_SESSION['url_cambio_password'].)
if (session_status() === PHP_SESSION_NONE) session_start();

// Revalidar contra la BD mientras la sesión diga "pendiente": si ya cambió su contraseña por
// cualquier vía (aunque no haya sido PasswordController), se libera aquí mismo y no vuelve a rebotar.
if (!empty($_SESSION['debe_cambiar_password']) && !empty($_SESSION['id_usuario'])) {
    try {
        require_once __DIR__ . '/../../config/db.php';
        $conn_guard = (new Database())->getConnection();
        $stmt_guard = $conn_guard->prepare("SELECT debe_cambiar_password FROM usuarios WHERE id_usuario = :id");
        $stmt_guard->execute([':id' => $_SESSION['id_usuario']]);
        $valor_guard = $stmt_guard->fetchColumn();
        if ($valor_guard !== false && (int)$valor_guard === 0) {
            $_SESSION['debe_cambiar_password'] = false;
            unset($_SESSION['url_cambio_password']);
        }
    } catch (Throwable $e) {
        error_log('header.php (guard contraseña): ' . $e->getMessage());
    }
}

if (!empty($_SESSION['debe_cambiar_password']) && !empty($_SESSION['url_cambio_password'])) {
    if (basename($_SERVER['SCRIPT_NAME']) !== basename($_SESSION['url_cambio_password'])) {
        $destino_cambio = '../' . $_SESSION['url_cambio_password'] . '?cambiar_pass=1';
        if (!headers_sent()) {
            header('Location: ' . $destino_cambio);
        } else {
            echo '<script>window.location.replace(' . json_encode($destino_cambio) . ');</script>';
        }
        exit();
    }
}
?>
<?php
require_once __DIR__ . '/branding.php';
$edu_brand = edu_branding();
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($edu_brand['nombre_sistema']); ?> - Plataforma Escolar</title>

    <!-- Estado visual previo al pintado: evita parpadeos (tema, sidebar compacto, intro). -->
    <script>
    (function () {
        var html = document.documentElement;
        try {
            if (localStorage.getItem('theme') === 'dark') html.setAttribute('data-bs-theme', 'dark');
            if (localStorage.getItem('edu_sidebar') === 'rail') html.classList.add('sidebar-rail');
            var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (reduce) html.classList.add('reduce-motion');
            <?php if ($edu_brand['intro']): ?>
            if (!reduce && !sessionStorage.getItem('edu_intro_visto')) html.classList.add('show-intro');
            <?php endif; ?>
            // Llegamos desde el menú: el skeleton se ve desde el primer pintado
            if (!reduce && sessionStorage.getItem('edu_nav')) html.classList.add('is-loading-view');
        } catch (e) {}
        html.classList.add('js-ui');
        // Respaldo: si dashboard-ui.js no carga, el contenido se muestra igual
        setTimeout(function () { html.classList.add('ui-ready'); }, 1200);
    })();
    </script>

    <link rel="icon" type="image/svg+xml" href="/assets/img/edu-rmp-icon.svg">
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

    <link href="../../assets/css/styles.css" rel="stylesheet">
    <link href="../../assets/css/brand.css" rel="stylesheet">
    <link href="../../assets/css/dashboard-ui.css" rel="stylesheet">
    <link href="../../assets/css/temporadas.css" rel="stylesheet">
</head>
<body>
<?php if ($edu_brand['intro']): ?>
<!-- Pantalla de entrada: logo centrado y cortina que se retira hacia la esquina inferior derecha -->
<div id="introCurtain" class="intro-curtain" aria-hidden="true">
    <div class="intro-curtain__brand">
        <?php echo edu_logo_html('intro-curtain__logo'); ?>
        <span class="intro-curtain__name"><?php echo htmlspecialchars($edu_brand['nombre_sistema']); ?></span>
    </div>
</div>
<?php endif; ?>
<!-- Skeleton de carga entre vistas (se muestra con la clase .is-loading-view en <html>) -->
<div id="viewSkeleton" class="view-skeleton" role="status" aria-live="polite" aria-label="Cargando contenido">
    <div class="page-skeleton container-fluid p-4">
        <div class="sk-header">
            <div class="flex-grow-1"><span class="sk sk-title"></span><span class="sk sk-text"></span></div>
            <span class="sk sk-btn"></span>
        </div>
        <div class="row g-4 mb-4">
            <?php for ($sk = 0; $sk < 4; $sk++): ?>
                <div class="col-sm-6 col-xl-3">
                    <div class="sk-card">
                        <div class="flex-grow-1">
                            <span class="sk sk-line" style="width:45%"></span>
                            <span class="sk sk-value"></span>
                            <span class="sk sk-line" style="width:60%"></span>
                        </div>
                        <span class="sk sk-circle"></span>
                    </div>
                </div>
            <?php endfor; ?>
        </div>
        <div class="row g-4">
            <div class="col-lg-8"><div class="sk-panel sk-panel--lg"><span class="sk sk-line" style="width:30%"></span><span class="sk sk-block"></span></div></div>
            <div class="col-lg-4"><div class="sk-panel sk-panel--lg"><span class="sk sk-line" style="width:50%"></span><span class="sk sk-gauge"></span></div></div>
        </div>
        <span class="visually-hidden">Cargando…</span>
    </div>
</div>
<div id="overlay" class="overlay"></div>
<div class="app-shell d-flex">