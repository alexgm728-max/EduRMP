<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/EnlacesWhatsappAcciones.php
/**
 * Asignar, cambiar y quitar el enlace de WhatsApp de un grupo.
 *
 * Acciones (POST):
 *  - guardar_enlace:  url_whatsapp + (id_grupo  |  turno + grado + grupo)
 *        · con id_grupo        -> cambia el enlace de ese grupo (botón "Modificar" / "Asignar" de la fila)
 *        · con turno/grado/grupo -> botón "Asignar Enlace" (el grupo se busca por turno, grado y letra)
 *  - eliminar_enlace: id_grupo
 * Respuesta: { status: 'success' | 'error', message: '...' }
 * Acceso: administrador (1) y director (4).
 */
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../models/EnlaceWhatsapp.php';

function responder($status, $message)
{
    echo json_encode(['status' => $status, 'message' => $message]);
    exit();
}

/**
 * Solo enlaces de WhatsApp por https. Se valida porque el enlace se pinta como <a href> para los
 * alumnos y se inserta en un script: así nadie puede guardar un "javascript:..." ni otro sitio.
 */
function urlWhatsappValida($url)
{
    if ($url === '' || strlen($url) > 255) return false;
    if (preg_match('/[\s`$\\\\<>"\']/', $url)) return false;
    if (!filter_var($url, FILTER_VALIDATE_URL)) return false;

    $p = parse_url($url);
    if (!isset($p['scheme'], $p['host']) || strtolower($p['scheme']) !== 'https') return false;

    return in_array(strtolower($p['host']), ['chat.whatsapp.com', 'whatsapp.com', 'www.whatsapp.com', 'wa.me'], true);
}

// ---------- Seguridad ----------
if (empty($_SESSION['id_usuario']) || !in_array((int)($_SESSION['id_rol'] ?? 0), [1, 4], true)) {
    responder('error', 'No autorizado');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder('error', 'Solicitud no válida');
}

$accion = $_POST['accion'] ?? '';

try {
    $model = new EnlaceWhatsapp();

    // ---------- GUARDAR (asignar o cambiar) ----------
    if ($accion === 'guardar_enlace') {
        $url = trim($_POST['url_whatsapp'] ?? '');
        if (!urlWhatsappValida($url)) {
            responder('error', 'El enlace no es válido. Debe ser un enlace de WhatsApp que empiece con https://chat.whatsapp.com/');
        }

        $id_grupo = $_POST['id_grupo'] ?? '';
        if ($id_grupo !== '') {
            // Desde la fila: ya se sabe qué grupo es
            if (!ctype_digit((string)$id_grupo) || !$model->existeGrupo((int)$id_grupo)) {
                responder('error', 'El grupo no existe');
            }
            $id_grupo = (int)$id_grupo;
        } else {
            // Desde "Asignar Enlace": se busca por turno + grado + letra ("1°" se guarda como "1")
            $turno = $_POST['turno'] ?? '';
            $grado = trim(str_replace('°', '', $_POST['grado'] ?? ''));
            $letra = strtoupper(trim($_POST['grupo'] ?? ''));

            if (!in_array($turno, ['Matutino', 'Vespertino'], true) || $grado === '' || $letra === '') {
                responder('error', 'Elige el turno, el grado y el grupo');
            }
            $id_grupo = $model->buscarIdGrupo($turno, $grado, $letra);
            if ($id_grupo === false) {
                responder('error', 'Ese grupo no existe en el sistema (' . $grado . '° "' . $letra . '" ' . $turno . ')');
            }
        }

        if ($model->guardar($id_grupo, $url)) {
            responder('success', 'Enlace guardado correctamente');
        }
        responder('error', 'No se pudo guardar el enlace');
    }

    // ---------- ELIMINAR ----------
    if ($accion === 'eliminar_enlace') {
        $id_grupo = $_POST['id_grupo'] ?? '';
        if ($id_grupo === '' || !ctype_digit((string)$id_grupo) || !$model->existeGrupo((int)$id_grupo)) {
            responder('error', 'El grupo no existe');
        }

        if ($model->eliminar((int)$id_grupo)) {
            responder('success', 'Enlace eliminado');
        }
        responder('error', 'No se pudo eliminar el enlace');
    }

    responder('error', 'Acción no válida');

} catch (Throwable $e) {
    error_log('EnlacesWhatsappAcciones: ' . $e->getMessage());
    responder('error', 'Error en el servidor');
}