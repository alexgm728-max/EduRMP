<?php
require_once __DIR__ . '/config/mantenimiento.php';
bloquearSiMantenimiento();
require_once __DIR__ . '/views/layouts/branding.php';
$ui = require __DIR__ . '/config/ui.php';
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($ui['nombre_sistema']); ?> - Iniciar Sesión</title>
    <link rel="icon" type="image/svg+xml" href="assets/img/edu-rmp-icon.svg">
    <script>
        try { if (localStorage.getItem('theme') === 'dark') document.documentElement.setAttribute('data-bs-theme', 'dark'); } catch (e) {}
    </script>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/brand.css">
    <link rel="stylesheet" href="assets/css/login.css">
</head>

<body class="login-page">

    <main class="auth">

        <!-- Panel de marca (escritorio) -->
        <section class="auth__brand" aria-hidden="true">
            <span class="auth__blob auth__blob--1"></span>
            <span class="auth__blob auth__blob--2"></span>
            <span class="auth__grid"></span>

            <div class="auth__brand-inner">
                <div class="auth__logo"><?php echo edu_mark_svg(); ?></div>
                <h2 class="auth__brand-name"><?php echo htmlspecialchars($ui['nombre_sistema']); ?></h2>
                <p class="auth__school">Escuela Secundaria Mariano Matamoros</p>

                <ul class="auth__features">
                    <li><span><i class="fa-solid fa-book-open"></i></span> Tareas, materiales y entregas</li>
                    <li><span><i class="fa-solid fa-star"></i></span> Calificaciones al día</li>
                    <li><span><i class="fa-solid fa-bullhorn"></i></span> Avisos de la escuela y de cada grupo</li>
                </ul>
            </div>

            <p class="auth__copy">&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($ui['nombre_sistema']); ?> · Plataforma escolar</p>
        </section>

        <!-- Formulario -->
        <section class="auth__panel">
            <div class="auth-card">
                <div class="auth-card__brand">
                    <span class="auth-card__logo"><?php echo edu_mark_svg(); ?></span>
                    <span class="auth-card__name"><?php echo htmlspecialchars($ui['nombre_sistema']); ?></span>
                </div>

                <h1 class="auth-card__title">Bienvenido</h1>
                <p class="auth-card__subtitle">Inicia sesión con tu CURP o tu clave de trabajo.</p>

                <?php if (isset($_GET['error'])): ?>
                    <div class="auth-alert" role="alert">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        Credenciales incorrectas. Intenta de nuevo.
                    </div>
                <?php endif; ?>

                <form id="login-form" action="controller/AuthController.php" method="POST">
                    <div class="auth-field">
                        <label for="identificador" class="auth-field__label">Usuario</label>
                        <div class="auth-field__control">
                            <i class="fa-regular fa-user auth-field__icon" aria-hidden="true"></i>
                            <input type="text" class="auth-field__input text-uppercase" id="identificador" name="identificador"
                                   placeholder="CURP o Clave de Trabajo" autocomplete="username" autocapitalize="characters" required autofocus>
                        </div>
                    </div>

                    <div class="auth-field">
                        <label for="password" class="auth-field__label">Contraseña</label>
                        <div class="auth-field__control">
                            <i class="fa-solid fa-lock auth-field__icon" aria-hidden="true"></i>
                            <input type="password" class="auth-field__input" id="password" name="password"
                                   placeholder="Ingresa tu contraseña" autocomplete="current-password" required>
                            <button type="button" class="auth-field__toggle password-toggle" id="togglePassword" aria-label="Mostrar u ocultar contraseña">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <p class="auth-field__help">
                            <i class="fas fa-circle-info"></i> Respeta mayúsculas y minúsculas. Pulsa <i class="fas fa-eye"></i> para ver tu contraseña.
                        </p>
                        <div id="capsLockAlert" class="auth-field__caps" style="display: none;">
                            <i class="fas fa-triangle-exclamation me-1"></i> Mayúsculas activadas
                        </div>
                    </div>

                    <button type="submit" class="btn login-btn auth-submit w-100">
                        <span>Acceder a la Plataforma</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </form>
            </div>
        </section>
    </main>

    <script src="assets/js/login.js" defer></script>
</body>

</html>
