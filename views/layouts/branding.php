<?php
// views/layouts/branding.php
// Datos de marca compartidos por header (pantalla de entrada), sidebar y topbar.
// Se incluye con require_once, así que se calcula una sola vez por petición.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('edu_branding')) {
    function edu_branding(): array
    {
        static $branding = null;
        if ($branding !== null) {
            return $branding;
        }

        $cfg = require __DIR__ . '/../../config/ui.php';
        $id_rol = (int)($_SESSION['id_rol'] ?? 0);

        // Logo: alumnos usan el escudo de su turno; el resto usa el logo configurado o el icono clásico.
        $logo = $cfg['logo'] ?? null;
        if ($id_rol === 3) {
            $turno = strtolower(trim((string)($_SESSION['turno'] ?? $_SESSION['usuario']['turno'] ?? '')));
            $es_vespertino = strpos($turno, 'vesp') !== false || strpos($turno, 'tarde') !== false;
            $logo = ($es_vespertino ? $cfg['logo_vespertino'] : $cfg['logo_matutino']) . '?v=' . time();
        }

        $roles = [1 => 'Administrador', 2 => 'Profesor', 3 => 'Alumno', 4 => 'Director'];
        $nombre = trim(($_SESSION['nombre'] ?? '') . ' ' . ($_SESSION['apellido'] ?? ''));

        // Perfil: solo profesores y alumnos tienen pantalla de perfil.
        $perfil = null;
        if ($id_rol === 2) $perfil = '/views/profesores/perfil.php';
        if ($id_rol === 3) $perfil = '/views/alumnos/perfil.php';

        $branding = [
            'nombre_sistema' => $cfg['nombre_sistema'] ?? 'EDU RMP',
            'logo'           => $logo,
            'intro'          => !empty($cfg['intro']),
            'id_rol'         => $id_rol,
            'usuario'        => $nombre !== '' ? $nombre : 'Usuario',
            'inicial'        => $nombre !== '' ? mb_strtoupper(mb_substr($nombre, 0, 1)) : 'U',
            'rol'            => $roles[$id_rol] ?? 'Usuario',
            'perfil'         => $perfil,
        ];
        return $branding;
    }

    // Pinta el logo (imagen o icono) con la clase indicada.
    function edu_logo_html(string $clase = 'brand-logo'): string
    {
        $b = edu_branding();
        if (!empty($b['logo'])) {
            return '<img src="' . htmlspecialchars($b['logo'], ENT_QUOTES, 'UTF-8') . '" alt="Logo institucional" class="' . $clase . '">';
        }
        return '<span class="' . $clase . ' brand-logo--icon" aria-hidden="true"><i class="fa-solid fa-graduation-cap"></i></span>';
    }
}
