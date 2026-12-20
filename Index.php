<?php
require_once __DIR__ . '/config/seguridad.php';
require_once __DIR__ . '/config/mantenimiento.php';
bloquearSiMantenimiento();
require_once __DIR__ . '/views/layouts/branding.php';
require_once __DIR__ . '/views/layouts/temporada.php';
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
    <link rel="stylesheet" href="assets/css/temporadas.css">
</head>

<body class="login-page">

    <main class="auth">

        <!-- Panel de marca: stickers de materias que flotan y siguen al cursor -->
        <section class="auth__brand" id="authBrand">
            <span class="auth__blob auth__blob--1" aria-hidden="true"></span>
            <span class="auth__blob auth__blob--2" aria-hidden="true"></span>
            <div class="auth__stickers" aria-hidden="true">
                <span class="sticker sticker--s1"><i class="fa-solid fa-pencil"></i></span>
                <span class="sticker sticker--s2"><i class="fa-solid fa-book-open"></i></span>
                <span class="sticker sticker--s3"><i class="fa-solid fa-flask"></i></span>
                <span class="sticker sticker--s4"><i class="fa-solid fa-calculator"></i></span>
                <span class="sticker sticker--s5"><i class="fa-solid fa-earth-americas"></i></span>
                <span class="sticker sticker--s6"><i class="fa-solid fa-futbol"></i></span>
                <span class="sticker sticker--s7"><i class="fa-solid fa-music"></i></span>
                <span class="sticker sticker--s8"><i class="fa-solid fa-palette"></i></span>
                <span class="sticker sticker--s9"><i class="fa-solid fa-lightbulb"></i></span>
                <span class="sticker sticker--s10"><i class="fa-solid fa-star"></i></span>
            </div>

            <?php echo edu_temporada_adorno('login'); ?>

            <div class="auth__brand-inner">
                <?php echo edu_temporada_letrero(); ?>
                <div class="auth__badge">
                    <span class="auth__badge-logo"><?php echo edu_mark_svg(); ?></span>
                    <span><?php echo htmlspecialchars($ui['nombre_sistema']); ?></span>
                </div>
                <h2 class="auth__headline">
                    Hoy toca
                    <span class="auth__rotator" id="authRotator" aria-live="polite">
                        <span class="is-active">revisar tareas</span>
                        <span>ver tu calificacion</span>
                        <span>leer los avisos</span>
                        <span>bajar material</span>
                    </span>
                </h2>
                <p class="auth__school">Escuela Secundaria Mariano Matamoros</p>
            </div>
        </section>

        <!-- Formulario -->
        <section class="auth__panel">
            <div class="auth-card">
                <h1 class="auth-card__title">¡Hola de nuevo!</h1>
                <p class="auth-card__subtitle">
                    <strong>Alumnos:</strong> entra con tu CURP.<br>
                    <strong>Docentes y personal:</strong> con tu clave de trabajo.
                </p>

                <?php if (($_GET['error'] ?? '') === 'demasiados_intentos'): ?>
                    <div class="auth-alert auth-alert--error" role="alert">
                        <i class="fa-solid fa-clock"></i>
                        <div>
                            <strong>Muchos intentos seguidos.</strong>
                            Por seguridad espera 10 minutos antes de volver a intentar. Si olvidaste tu contraseña, pide que te la restablezcan en Dirección.
                        </div>
                    </div>
                <?php elseif (isset($_GET['error'])): ?>
                    <div class="auth-alert auth-alert--error" role="alert">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <div>
                            <strong>No pudimos entrar con esos datos.</strong>
                            Revisa letra por letra tu CURP o clave de trabajo y tu contraseña. Las mayúsculas y minúsculas cuentan.
                        </div>
                    </div>
                <?php else: ?>
                    <div class="auth-alert auth-alert--tip">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <div>
                            <strong>Revisa antes de entrar.</strong>
                            Una letra o un número de más en tu CURP, clave o contraseña basta para que no te deje pasar.
                        </div>
                    </div>
                <?php endif; ?>

                <form id="login-form" action="controller/AuthController.php" method="POST">
                    <div class="auth-field">
                        <div class="auth-field__top">
                            <label for="identificador" class="auth-field__label">CURP o clave de trabajo</label>
                            <span class="auth-field__counter" id="curpCounter" aria-live="polite"></span>
                        </div>
                        <div class="auth-field__control">
                            <i class="fa-regular fa-user auth-field__icon" aria-hidden="true"></i>
                            <input type="text" class="auth-field__input text-uppercase" id="identificador" name="identificador"
                                   placeholder="CURP o clave de trabajo" autocomplete="username" autocapitalize="characters"
                                   spellcheck="false" required>
                        </div>
                    </div>

                    <div class="auth-field">
                        <label for="password" class="auth-field__label">Contraseña</label>
                        <div class="auth-field__control">
                            <i class="fa-solid fa-lock auth-field__icon" aria-hidden="true"></i>
                            <input type="password" class="auth-field__input" id="password" name="password"
                                   placeholder="Tu contraseña" autocomplete="current-password" required>
                            <button type="button" class="auth-field__toggle password-toggle" id="togglePassword" aria-label="Mostrar u ocultar contraseña">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div id="capsLockAlert" class="auth-field__caps" style="display: none;">
                            <i class="fas fa-triangle-exclamation me-1"></i> Tienes las mayúsculas activadas
                        </div>
                    </div>

                    <button type="submit" class="btn login-btn auth-submit w-100">
                        <span>Entrar</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </form>

                <details class="auth-forgot">
                    <summary><i class="fa-regular fa-circle-question"></i> ¿Olvidaste o perdiste tu contraseña?</summary>
                    <p>
                        Solo la puede restablecer <strong>Dirección</strong>; no hay otra forma de recuperarla.
                        Acude con tu CURP o clave de trabajo y ahí te asignan una nueva.
                    </p>
                </details>
            </div>
        </section>
    </main>

    <script src="assets/js/login.js" defer></script>
</body>

</html>
