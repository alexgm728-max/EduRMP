<?php
require_once __DIR__ . '/../../config/seguridad.php';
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
            $ruta = $es_vespertino ? $cfg['logo_vespertino'] : $cfg['logo_matutino'];
            // Versión por fecha de modificación: el navegador lo guarda en caché y solo
            // lo vuelve a descargar cuando el archivo cambia (antes se bajaba en cada página).
            $archivo = __DIR__ . '/../..' . $ruta;
            $logo = $ruta . '?v=' . (is_file($archivo) ? filemtime($archivo) : '1');
        }

        $roles = [1 => 'Administrador', 2 => 'Profesor', 3 => 'Alumno', 4 => 'Director'];
        $nombre = trim(($_SESSION['nombre'] ?? '') . ' ' . ($_SESSION['apellido'] ?? ''));

        // Perfil: solo profesores y alumnos tienen pantalla de perfil.
        $perfil = null;
        if ($id_rol === 2) $perfil = '/views/profesores/perfil.php';
        if ($id_rol === 3) $perfil = '/views/alumnos/perfil.php';

        // Foto de perfil: en BD se guarda como 'uploads/...' o '../../uploads/...'; se normaliza a ruta absoluta.
        $foto = null;
        $foto_bd = ltrim(preg_replace('#^(\.\./)+#', '', (string)($_SESSION['foto'] ?? '')), '/');
        if ($foto_bd !== '' && strpos($foto_bd, 'uploads/') === 0 && is_file(__DIR__ . '/../../' . $foto_bd)) {
            $foto = '/' . $foto_bd;
        }

        $branding = [
            'nombre_sistema' => $cfg['nombre_sistema'] ?? 'EDU RMP',
            'logo'           => $logo,
            'intro'          => !empty($cfg['intro']),
            'id_rol'         => $id_rol,
            'usuario'        => $nombre !== '' ? $nombre : 'Usuario',
            'inicial'        => $nombre !== '' ? mb_strtoupper(mb_substr($nombre, 0, 1)) : 'U',
            'rol'            => $roles[$id_rol] ?? 'Usuario',
            'perfil'         => $perfil,
            'foto'           => $foto,
        ];
        return $branding;
    }

    // Icono del sistema EDU RMP (SVG en línea: toma los colores de brand.css).
    function edu_mark_svg(string $clase = ''): string
    {
        static $n = 0;
        $id = 'eduMark' . (++$n);
        return '<svg class="edu-mark ' . $clase . '" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">'
            . '<defs><linearGradient id="' . $id . '" x1="0" y1="0" x2="1" y2="1">'
            . '<stop offset="0" style="stop-color:var(--brand-primary-strong,#0061ff)"/>'
            . '<stop offset="1" style="stop-color:var(--brand-primary,#0d6efd)"/>'
            . '</linearGradient></defs>'
            . '<rect width="48" height="48" rx="13" fill="url(#' . $id . ')"/>'
            . '<path d="M24 10.5 41.5 18.6 24 26.7 6.5 18.6Z" fill="#fff"/>'
            . '<path d="M13.5 22.4v6.9c0 3 4.7 5.7 10.5 5.7s10.5-2.7 10.5-5.7v-6.9L24 27.3Z" fill="#fff" opacity=".82"/>'
            . '<path d="M41.5 18.6v9.6" stroke="var(--brand-accent,#60efff)" stroke-width="2.2" stroke-linecap="round"/>'
            . '<circle cx="41.5" cy="30.2" r="2.6" fill="var(--brand-accent,#60efff)"/>'
            . '</svg>';
    }

    // Avatar del usuario: foto si existe, si no la inicial.
    function edu_avatar_html(string $clase = 'user-avatar'): string
    {
        $b = edu_branding();
        $inicial = htmlspecialchars($b['inicial'], ENT_QUOTES, 'UTF-8');
        if (!empty($b['foto'])) {
            return '<span class="' . $clase . '" data-inicial="' . $inicial . '">'
                . '<img src="' . htmlspecialchars($b['foto'], ENT_QUOTES, 'UTF-8') . '" alt="" decoding="async"'
                . ' onerror="this.parentNode.textContent=this.parentNode.dataset.inicial">'
                . '</span>';
        }
        return '<span class="' . $clase . '">' . $inicial . '</span>';
    }

    // Pinta el logo: imagen configurada / escudo del turno, o el icono del sistema.
    function edu_logo_html(string $clase = 'brand-logo'): string
    {
        $b = edu_branding();
        if (!empty($b['logo'])) {
            return '<img src="' . htmlspecialchars($b['logo'], ENT_QUOTES, 'UTF-8') . '" alt="Logo institucional" class="' . $clase . '" decoding="async">';
        }
        return '<span class="' . $clase . ' brand-logo--mark">' . edu_mark_svg() . '</span>';
    }
}
