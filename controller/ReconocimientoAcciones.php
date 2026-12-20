<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/ReconocimientoAcciones.php
/**
 * Reconocimientos personalizados (solo Admin y Director).
 *  - crear:    ids_alumnos (JSON [1,2]), titulo (max 80), motivo (max 300)
 *  - eliminar: id
 *  - alumnos:  id_grupo -> alumnos activos del grupo (para el selector)
 */
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../models/Reconocimiento.php';
header('Content-Type: application/json; charset=utf-8');

function responder($status, $message, array $extra = [])
{
    echo json_encode(array_merge(['status' => $status, 'message' => $message], $extra));
    exit();
}

$id_rol = (int)($_SESSION['id_rol'] ?? 0);
if (empty($_SESSION['id_usuario']) || !in_array($id_rol, [1, 4], true)) responder('error', 'No autorizado');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') responder('error', 'Solicitud no válida');

$accion = $_POST['accion'] ?? '';
try {
    $rec = new Reconocimiento();

    if ($accion === 'alumnos') {
        $g = $_POST['id_grupo'] ?? '';
        if (!ctype_digit((string)$g)) responder('error', 'Grupo no válido');
        $db = (new Database())->getConnection();
        $st = $db->prepare("SELECT id_usuario AS id, CONCAT(apellido_paterno, ' ', IFNULL(apellido_materno,''), ' ', nombre) AS nombre
                            FROM usuarios WHERE id_grupo = :g AND id_rol = 3 AND estado_inscripcion = 'Activo' ORDER BY apellido_paterno, apellido_materno, nombre");
        $st->execute([':g' => (int)$g]);
        responder('success', 'ok', ['alumnos' => $st->fetchAll(PDO::FETCH_ASSOC)]);
    }

    if ($accion === 'crear') {
        $titulo = trim($_POST['titulo'] ?? '');
        $motivo = trim($_POST['motivo'] ?? '');
        $ids = json_decode($_POST['ids_alumnos'] ?? '[]', true);
        if (!is_array($ids) || !$ids) responder('error', 'Elige al menos un alumno');
        if ($titulo === '' || mb_strlen($titulo) > 80) responder('error', 'El título es obligatorio (máximo 80 caracteres)');
        if ($motivo === '' || mb_strlen($motivo) > 300) responder('error', 'Escribe el motivo (máximo 300 caracteres)');
        $motivo = rtrim($motivo, ". \t");
        $n = $rec->crearPersonalizado($ids, $titulo, $motivo, (int)$_SESSION['id_usuario']);
        if ($n === 0) responder('error', 'No se otorgó a nadie (¿ya se corrió la migración de reconocimientos?)');
        responder('success', "Reconocimiento otorgado a $n alumno(s)");
    }

    if ($accion === 'eliminar') {
        $id = $_POST['id'] ?? '';
        if (!ctype_digit((string)$id)) responder('error', 'Falta el reconocimiento');
        if ($rec->eliminarPersonalizado((int)$id)) responder('success', 'Reconocimiento eliminado');
        responder('error', 'No se encontró el reconocimiento');
    }

    responder('error', 'Acción no válida');
} catch (Throwable $e) {
    error_log('ReconocimientoAcciones: ' . $e->getMessage());
    responder('error', 'Error en el servidor');
}
