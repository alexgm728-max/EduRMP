<?php
// config/mantenimiento.php
/**
 * MODO MANTENIMIENTO
 *
 * Se ACTIVA con solo crear el archivo  config/MANTENIMIENTO  y se DESACTIVA borrándolo
 * (también con:  php tools/mantenimiento.php on | off | status ).
 *
 * Mientras esté activo, cualquier petición que toque la base de datos (casi todo el sistema:
 * login, páginas, endpoints AJAX) recibe el letrero de mantenimiento, salvo el equipo de pruebas:
 *   - IPs permitidas, o
 *   - quien entre una vez con el enlace secreto  ...?acceso_pruebas=TOKEN  (queda una cookie de 12 horas).
 * Las IPs y el token se guardan en config/mantenimiento_acceso.php, un archivo SOLO del servidor
 * (no se sube a GitHub). Ver config/mantenimiento_acceso.ejemplo.php.
 *
 * Se llama desde config/db.php (todo el sistema lo carga) y desde index.php (la pantalla de login).
 */

const MANTENIMIENTO_ARCHIVO = __DIR__ . '/MANTENIMIENTO';
const MANTENIMIENTO_COOKIE = 'edurmp_pruebas';

function mantenimientoActivo()
{
    return is_file(MANTENIMIENTO_ARCHIVO);
}

// Texto opcional que se escribe dentro del archivo MANTENIMIENTO (p. ej. "Volvemos a las 6:00 p. m.")
function mantenimientoMensaje()
{
    $texto = @file_get_contents(MANTENIMIENTO_ARCHIVO);
    return $texto === false ? '' : trim($texto);
}

function mantenimientoAcceso()
{
    $porDefecto = ['token' => '', 'ips' => []];
    $archivo = __DIR__ . '/mantenimiento_acceso.php';

    if (is_file($archivo)) {
        $cfg = include $archivo;
        if (is_array($cfg)) {
            return array_merge($porDefecto, $cfg);
        }
    }
    return $porDefecto;
}

// ¿Esta petición es del equipo de pruebas?
function mantenimientoPermitido()
{
    // Scripts de terminal (tools/...) siempre pasan
    if (PHP_SAPI === 'cli') {
        return true;
    }

    $cfg = mantenimientoAcceso();

    // 1) IP permitida
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if ($ip !== '' && in_array($ip, (array)$cfg['ips'], true)) {
        return true;
    }

    // 2) Enlace secreto + cookie (SOPORTA MÚLTIPLES TOKENS)
    // Forzamos a que siempre sea un array, así no falla si pones uno o varios
    $tokens = is_array($cfg['token']) ? $cfg['token'] : [$cfg['token']]; 
    
    foreach ($tokens as $token) {
        $token = (string)$token;
        if ($token !== '') {
            $valor_cookie = hash('sha256', $token);

            if (isset($_GET['acceso_pruebas']) && hash_equals($token, (string)$_GET['acceso_pruebas'])) {
                setcookie(MANTENIMIENTO_COOKIE, $valor_cookie, [
                    'expires'  => time() + 43200, // 12 horas
                    'path'     => '/',
                    'secure'   => !empty($_SERVER['HTTPS']),
                    'httponly' => true,
                    'samesite' => 'Lax'
                ]);
                return true;
            }

            if (isset($_COOKIE[MANTENIMIENTO_COOKIE]) && hash_equals($valor_cookie, (string)$_COOKIE[MANTENIMIENTO_COOKIE])) {
                return true;
            }
        }
        //url de prueba:  http://localhost/MarianoMatamoros-main/Index.php?acceso_pruebas=Adanae123
    }

    return false;
}
// Si hay mantenimiento y la petición no es del equipo: muestra el letrero y corta.
function bloquearSiMantenimiento()
{
    if (!mantenimientoActivo() || mantenimientoPermitido()) {
        return;
    }

    $mensaje = mantenimientoMensaje();

    http_response_code(503);                       // "servicio no disponible, temporal"
    header('Retry-After: 600');
    header('Cache-Control: no-store, no-cache, must-revalidate');

    // Navegación normal (páginas) -> letrero. Peticiones AJAX/fetch -> JSON que el JS ya sabe mostrar.
    $quiere_html = stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html') !== false;

    if (!$quiere_html) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status'      => 'error',
            'success'     => false,
            'maintenance' => true,
            'message'     => 'El sistema está en mantenimiento. Intenta de nuevo en unos minutos.'
                             . ($mensaje !== '' ? ' ' . $mensaje : '')
        ]);
        exit();
    }

    header('Content-Type: text/html; charset=utf-8');
    $pagina = @file_get_contents(__DIR__ . '/mantenimiento.html');
    if ($pagina === false) {
        $pagina = '<!DOCTYPE html><meta charset="utf-8"><title>Mantenimiento</title>'
                . '<h1>Sistema en mantenimiento</h1><p>{{MENSAJE}}</p>';
    }
    echo str_replace('{{MENSAJE}}', htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'), $pagina);
    exit();
}