<?php
// views/layouts/temporada.php
// Elige la temporada del día (config/temporadas.php) y pinta el letrero y los adornos.

if (!function_exists('edu_temporada')) {

    // Devuelve la temporada activa (o null). Con sesión, el cumpleaños del usuario gana a todo.
    function edu_temporada(): ?array
    {
        static $cache = false;
        if ($cache !== false) return $cache;

        $ui = require __DIR__ . '/../../config/ui.php';
        if (isset($ui['temporadas']) && !$ui['temporadas']) return $cache = null;

        $lista = require __DIR__ . '/../../config/temporadas.php';
        $hoy = (new DateTime('now', new DateTimeZone('America/Mexico_City')))->format('m-d');

        $nombre = trim((string)($_SESSION['nombre'] ?? ''));
        $cumple = [
            'clave' => 'cumple', 'titulo' => '¡Feliz cumpleaños' . ($nombre !== '' ? ', ' . $nombre : '') . '!',
            'mensaje' => 'Que tengas un gran día.',
            'icono' => 'fa-solid fa-cake-candles', 'adorno' => 'confeti',
        ];

        // Vista previa: ?temporada=clave (solo cambia la decoración)
        $prueba = isset($_GET['temporada']) ? preg_replace('/[^a-z\-]/', '', (string)$_GET['temporada']) : '';
        if ($prueba === 'cumple') return $cache = $cumple;
        if ($prueba !== '' && isset($lista[$prueba])) return $cache = ['clave' => $prueba] + $lista[$prueba];

        if (!empty($_SESSION['cumple']) && $_SESSION['cumple'] === $hoy) return $cache = $cumple;

        $elegida = null;
        $duracion = PHP_INT_MAX;
        foreach ($lista as $clave => $t) {
            if ($hoy < $t['desde'] || $hoy > $t['hasta']) continue;
            $dias = (int)substr($t['hasta'], 0, 2) * 31 + (int)substr($t['hasta'], 3) - ((int)substr($t['desde'], 0, 2) * 31 + (int)substr($t['desde'], 3));
            if ($dias < $duracion) {
                $duracion = $dias;
                $elegida = ['clave' => $clave] + $t;
            }
        }
        return $cache = $elegida;
    }

    // Letrero compacto para la barra superior
    function edu_temporada_chip(): string
    {
        $t = edu_temporada();
        if (!$t) return '';
        $titulo = htmlspecialchars($t['titulo'], ENT_QUOTES, 'UTF-8');
        $mensaje = htmlspecialchars($t['mensaje'], ENT_QUOTES, 'UTF-8');
        return '<span class="season-chip season--' . $t['clave'] . '" tabindex="0" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-title="' . $mensaje . '">'
            . '<i class="' . $t['icono'] . ' season-chip__icon" aria-hidden="true"></i>'
            . '<span class="season-chip__text">' . $titulo . '</span>'
            . '</span>';
    }

    // Letrero colgante para el login
    function edu_temporada_letrero(): string
    {
        $t = edu_temporada();
        if (!$t) return '';
        return '<div class="season-sign season--' . $t['clave'] . '" role="note">'
            . '<i class="' . $t['icono'] . '" aria-hidden="true"></i>'
            . '<div><strong>' . htmlspecialchars($t['titulo'], ENT_QUOTES, 'UTF-8') . '</strong>'
            . '<small>' . htmlspecialchars($t['mensaje'], ENT_QUOTES, 'UTF-8') . '</small></div>'
            . '</div>';
    }

    // Adorno (guirnalda) según la temporada. El confeti se muestra una sola vez al día (dashboard-ui.js).
    function edu_temporada_adorno(string $lugar = 'topbar'): string
    {
        $t = edu_temporada();
        if (!$t || empty($t['adorno'])) return '';
        $tipo = $t['adorno'];
        $piezas = '';
        $n = ['luces' => 22, 'papel-tricolor' => 18, 'papel-muertos' => 18, 'corazones' => 10, 'flores' => 12, 'confeti' => 28][$tipo] ?? 0;
        for ($i = 0; $i < $n; $i++) {
            // Variaciones fijas por pieza (altura, retraso, deriva) para que no se vean en fila perfecta
            $y = ($i * 7) % 5;
            $d = (($i * 7) % 10) / 10;
            $x = ($i % 5) - 2;
            $piezas .= '<span style="--i:' . $i . ';--y:' . $y . ';--d:' . $d . ';--x:' . $x . '"></span>';
        }
        $extra = ($tipo === 'confeti' && $lugar === 'topbar') ? ' data-once-per-day="confeti-' . $t['clave'] . '"' : '';
        return '<div class="season-deco season-deco--' . $tipo . ' season-deco--' . $lugar . '" aria-hidden="true"' . $extra . '>' . $piezas . '</div>';
    }
}
