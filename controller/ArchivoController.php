<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/ArchivoController.php
/**
 * Entrega los archivos de avisos y materiales comprobando permisos, y registra cuándo
 * un alumno abre el archivo de un aviso (para el control de "visto" del profesor).
 *
 * GET:  t = 'aviso' | 'material' | 'tarea'   (tarea = adjuntos viejos de las tareas)
 *       id = id del aviso / material / tarea
 *
 * Permisos: alumno del grupo (y si el aviso es personal, que sea para él), el profesor de la clase,
 * o administración (roles 1 y 4).
 */
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../models/Clase.php';
require_once __DIR__ . '/../models/Material.php';
require_once __DIR__ . '/../config/archivos.php';

function negar($codigo, $texto)
{
    http_response_code($codigo);
    header('Content-Type: text/plain; charset=utf-8');
    echo $texto;
    exit();
}

if (empty($_SESSION['id_usuario'])) {
    negar(403, 'Debes iniciar sesión.');
}
$id_usuario = (int)$_SESSION['id_usuario'];
$id_rol = (int)($_SESSION['id_rol'] ?? 0);

$tipo = $_GET['t'] ?? '';
$id = $_GET['id'] ?? '';
if (!in_array($tipo, ['aviso', 'material', 'tarea'], true) || $id === '' || !ctype_digit((string)$id)) {
    negar(400, 'Solicitud no válida.');
}
$id = (int)$id;

try {
    $claseModel = new Clase();
    $materialModel = new Material();

    $ruta = null;
    $nombre = null;
    $id_grupo = null;
    $id_profesor = null;
    $es_aviso_personal = false;

    if ($tipo === 'aviso') {
        $fila = $claseModel->obtenerAnuncioPorId($id);
        if (!$fila || empty($fila['archivo'])) negar(404, 'Archivo no encontrado.');
        $ruta = $fila['archivo'];
        $nombre = $fila['archivo_nombre'];
        $id_grupo = (int)$fila['id_grupo'];
        $id_profesor = (int)$fila['id_profesor'];
    } elseif ($tipo === 'material') {
        $fila = $materialModel->obtenerPorId($id);
        if (!$fila || $fila['tipo'] !== 'archivo' || empty($fila['archivo'])) negar(404, 'Archivo no encontrado.');
        $ruta = $fila['archivo'];
        $nombre = $fila['archivo_nombre'];
        $id_grupo = (int)$fila['id_grupo'];
        $id_profesor = (int)$fila['id_profesor'];
    } else { // tarea (adjuntos viejos): solo la carpeta uploads/materiales/
        $fila = $materialModel->obtenerTareaPorId($id);
        if (!$fila || empty($fila['archivo_adjunto'])) negar(404, 'Archivo no encontrado.');
        if (strpos($fila['archivo_adjunto'], 'uploads/materiales/') !== 0) negar(404, 'Archivo no encontrado.');
        $ruta = $fila['archivo_adjunto'];
        $nombre = basename($ruta);
        $id_grupo = (int)$fila['id_grupo'];
        $id_profesor = (int)$fila['id_profesor'];
    }

    // ---------- Permisos ----------
    $permitido = false;
    if ($id_rol === 1 || $id_rol === 4) {
        $permitido = true;
    } elseif ($id_rol === 2) {
        $permitido = ($id_profesor === $id_usuario);
    } elseif ($id_rol === 3) {
        if ($tipo === 'aviso') {
            $permitido = $claseModel->alumnoPuedeVerAnuncio($id, $id_usuario);
        } else {
            // material / tarea: el alumno debe ser del grupo de la clase
            $conn = (new Database())->getConnection();
            $q = $conn->prepare("SELECT 1 FROM usuarios WHERE id_usuario = :u AND id_rol = 3 AND id_grupo = :g");
            $q->execute([':u' => $id_usuario, ':g' => $id_grupo]);
            $permitido = (bool)$q->fetchColumn();
        }
    }
    if (!$permitido) negar(403, 'No tienes permiso para ver este archivo.');

    $abs = Archivos::rutaAbsoluta($ruta);
    if ($abs === null) negar(404, 'El archivo ya no está en el servidor.');

    // Registrar que el alumno abrió el archivo del aviso
    if ($tipo === 'aviso' && $id_rol === 3) {
        $claseModel->marcarDescargaAnuncio($id, $id_usuario);
    }

    // ---------- Entrega ----------
    $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
    $tipos = [
        'pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt' => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'csv' => 'text/csv',
    ];
    $mime = $tipos[$ext] ?? 'application/octet-stream';
    $en_navegador = in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true);

    $nombre_descarga = preg_replace('/[^\p{L}\p{N} ._-]/u', '_', (string)($nombre ?: basename($abs)));
    if ($nombre_descarga === '' || $nombre_descarga === null) $nombre_descarga = 'archivo.' . $ext;

    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($abs));
    header('Content-Disposition: ' . ($en_navegador ? 'inline' : 'attachment') . "; filename*=UTF-8''" . rawurlencode($nombre_descarga));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=0, must-revalidate');
    readfile($abs);
    exit();

} catch (Throwable $e) {
    error_log('ArchivoController: ' . $e->getMessage());
    negar(500, 'Error en el servidor.');
}
