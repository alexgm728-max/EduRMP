<?php
// config/seguridad.php
/**
 * Arranque de seguridad común a todo el sistema.
 *
 * Se incluye en la primera línea de cada archivo que abre sesión (controladores,
 * layouts y el login), ANTES de session_start(), porque las opciones de la cookie
 * de sesión solo tienen efecto si se fijan antes de abrirla.
 *
 * Hace tres cosas:
 *  1. Cookie de sesión segura: HttpOnly (JS no la lee), SameSite=Lax (otro sitio no
 *     la manda en un POST), Secure cuando hay HTTPS, y solo cookies (nada de ?PHPSESSID=).
 *  2. Cabeceras de seguridad básicas en cada respuesta.
 *  3. Bloqueo de POST que vienen de otro sitio (CSRF): si el navegador manda Origin
 *     o Referer y no es este mismo dominio, se corta la petición. Los fetch() y
 *     formularios del propio sistema siempre mandan el Origin correcto, así que no
 *     hay que tocar el JS.
 */

if (defined('EDURMP_SEGURIDAD')) {
    return;
}
define('EDURMP_SEGURIDAD', true);

if (PHP_SAPI === 'cli') {
    return;
}

final class Seguridad
{
    public static function esHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') == 443)
            || (strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    }

    public static function configurarSesion(): void
    {
        if (session_status() !== PHP_SESSION_NONE || headers_sent()) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        session_name('EDURMPSESS');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => self::esHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    public static function cabeceras(): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: same-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header_remove('X-Powered-By');
        if (self::esHttps()) {
            header('Strict-Transport-Security: max-age=31536000');
        }
    }

    /** Corta los POST/PUT/DELETE que llegan desde otro dominio. */
    public static function verificarOrigen(): void
    {
        $metodo = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if (in_array($metodo, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }

        $host = strtolower($_SERVER['HTTP_HOST'] ?? '');
        $origen = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');

        // Sin Origin ni Referer (algunos navegadores viejos o privacidad estricta):
        // se deja pasar; la cookie SameSite=Lax ya impide el POST desde otro sitio.
        if ($origen === '' || $origen === 'null') {
            if ($origen === 'null') {
                self::rechazar();
            }
            return;
        }

        $hostOrigen = strtolower((string)parse_url($origen, PHP_URL_HOST));
        $puerto = parse_url($origen, PHP_URL_PORT);
        if ($puerto) {
            $hostOrigen .= ':' . $puerto;
        }
        if ($hostOrigen === '' || !hash_equals($host, $hostOrigen)) {
            self::rechazar();
        }
    }

    private static function rechazar(): void
    {
        http_response_code(403);
        $ajax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
            || stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
        if ($ajax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'error', 'message' => 'Solicitud no permitida.']);
        } else {
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Solicitud no permitida.';
        }
        exit();
    }

}

/**
 * Límite de intentos de login por cuenta, guardado en archivos fuera de la carpeta web.
 * 5 contraseñas incorrectas seguidas con la misma CURP o clave bloquean esa cuenta
 * 10 minutos; después se desbloquea sola. Entrar bien reinicia el contador.
 * No hay límite por IP: en reinscripciones muchos papás usan la red de la escuela
 * (IP dinámica) y los errores de unos no deben bloquear a los demás.
 */
final class LimiteLogin
{
    const MAX_FALLOS = 5;
    const BLOQUEO = 600;

    private static function archivo(string $identificador): string
    {
        $d = rtrim(sys_get_temp_dir(), '/\\') . '/edurmp_login';
        if (!is_dir($d)) {
            @mkdir($d, 0700, true);
        }
        return $d . '/' . hash('sha256', 'cuenta:' . strtoupper(trim($identificador))) . '.json';
    }

    private static function leer(string $identificador): array
    {
        $f = self::archivo($identificador);
        $d = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null;
        return is_array($d) ? $d : ['n' => 0, 'hasta' => 0];
    }

    /** Segundos que faltan de bloqueo (0 = puede intentar). */
    public static function bloqueado(string $identificador): int
    {
        return max(0, (int)self::leer($identificador)['hasta'] - time());
    }

    public static function fallo(string $identificador): void
    {
        $d = self::leer($identificador);
        $d['n']++;
        if ($d['n'] >= self::MAX_FALLOS) {
            $d = ['n' => 0, 'hasta' => time() + self::BLOQUEO];
        }
        @file_put_contents(self::archivo($identificador), json_encode($d), LOCK_EX);
    }

    public static function exito(string $identificador): void
    {
        @unlink(self::archivo($identificador));
    }
}

Seguridad::configurarSesion();
Seguridad::cabeceras();
Seguridad::verificarOrigen();
