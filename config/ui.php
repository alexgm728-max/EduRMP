<?php
// config/ui.php
// ---------------------------------------------------------------------------
// PERSONALIZACIÓN DE MARCA DEL DASHBOARD (lado PHP)
// Los colores se configuran en assets/css/dashboard-ui.css (bloque :root).
// Aquí solo se define el nombre del sistema y la ruta del logo.
// ---------------------------------------------------------------------------
return [
    // Nombre que aparece junto al logo en el sidebar y en la pantalla de entrada.
    'nombre_sistema' => 'EDU RMP',

    // Ruta absoluta (desde la raíz del sitio) del logo para Administración, Dirección y Profesores.
    // Déjalo en null para conservar el icono actual (birrete de Font Awesome).
    // Ejemplo: '/assets/img/logo_escuela.png'
    'logo' => null,

    // Logos por turno para Alumnos (se conservan los escudos actuales).
    'logo_matutino'  => '/assets/img/Turno_Matutino.jpeg',
    'logo_vespertino' => '/assets/img/Turno_Vespertino.jpeg',

    // Pantalla de entrada (logo + cortina). Se muestra una sola vez por sesión del navegador.
    'intro' => true,

    // Detalles de temporada (Navidad, Fiestas Patrias, cumpleaños...). Fechas en config/temporadas.php.
    'temporadas' => true,
];
