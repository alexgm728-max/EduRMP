<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/MaterialAcciones.php
/**
 * Material de consulta que sube el profesor desde grupo_detalle.php.
 *
 * Acciones (POST):
 *  - crear:    id_clase, titulo, descripcion (opcional), tipo ('archivo' | 'enlace'),
 *              archivo (multipart, si tipo = archivo) + nombre_archivo (opcional: nombre que verán los alumnos)
 *              o url (si tipo = enlace)
 *  - eliminar: id_clase, id_material
 * Respuesta: { status: 'success' | 'error', message: '...' }
 *
 * Los archivos están limitados de tamaño (config/archivos.php) para no llenar el servidor;
 * para videos u otros archivos grandes se usa un enlace.
 */
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../models/Clase.php';
require_once __DIR__ . '/../models/Material.php';
require_once __DIR__ . '/../config/archivos.php';

header('Content-Type: application/json; charset=utf-8');

function responder($status, $message)
{
    echo json_encode(['status' => $status, 'message' => $message]);
    exit();
}

if (empty($_SESSION['id_usuario']) || (int)($_SESSION['id_rol'] ?? 0) !== 2) {
    responder('error', 'No autorizado');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder('error', 'Solicitud no válida');
}

$accion = $_POST['accion'] ?? '';
$id_clase = $_POST['id_clase'] ?? '';
$id_profesor = (int)$_SESSION['id_usuario'];

if ($id_clase === '' || !ctype_digit((string)$id_clase)) {
    responder('error', 'Falta la clase');
}
$id_clase = (int)$id_clase;

$ruta_subida = null;

try {
    $claseModel = new Clase();
    if (!$claseModel->esDelProfesor($id_clase, $id_profesor)) {
        responder('error', 'No tienes acceso a esta clase');
    }
    $materialModel = new Material();

    // ---------- CREAR ----------
    if ($accion === 'crear') {
        $titulo = trim($_POST['titulo'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $tipo = $_POST['tipo'] ?? '';

        if ($titulo === '') {
            responder('error', 'El título es obligatorio');
        }
        if (mb_strlen($titulo) > 150) {
            responder('error', 'El título no puede pasar de 150 caracteres');
        }
        if (mb_strlen($descripcion) > 2000) {
            responder('error', 'La descripción es demasiado larga (máximo 2000 caracteres)');
        }
        if (!in_array($tipo, ['archivo', 'enlace'], true)) {
            responder('error', 'Tipo de material no válido');
        }

        $archivo = null;
        $url = null;
        if ($tipo === 'enlace') {
            $url = Archivos::validarUrl($_POST['url'] ?? '');
            if ($url === null) {
                responder('error', 'Escribe un enlace válido que empiece con http:// o https://');
            }
        } else {
            if (!isset($_FILES['archivo']) || ($_FILES['archivo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                responder('error', 'Selecciona el archivo');
            }
            $res = Archivos::guardar($_FILES['archivo'], 'materiales_clase', $_POST['nombre_archivo'] ?? null);
            if (!$res['ok']) {
                responder('error', $res['error']);
            }
            $archivo = ['ruta' => $res['ruta'], 'nombre' => $res['nombre'], 'tamano' => $res['tamano']];
            $ruta_subida = $res['ruta'];
        }

        if ($materialModel->crear($id_clase, $titulo, $descripcion !== '' ? $descripcion : null, $tipo, $archivo, $url)) {
            $ruta_subida = null;
            responder('success', 'Material publicado');
        }
        if ($ruta_subida) {
            Archivos::eliminar($ruta_subida);
        }
        responder('error', 'Error al guardar en base de datos (¿ya se corrió la migración?)');
    }

    // ---------- ELIMINAR ----------
    if ($accion === 'eliminar') {
        $id_material = $_POST['id_material'] ?? '';
        if ($id_material === '' || !ctype_digit((string)$id_material)) {
            responder('error', 'Falta el material a eliminar');
        }
        if ($materialModel->eliminar((int)$id_material, $id_clase)) {
            responder('success', 'Material eliminado');
        }
        responder('error', 'No se encontró el material');
    }

    responder('error', 'Acción no válida');

} catch (Throwable $e) {
    if ($ruta_subida) {
        Archivos::eliminar($ruta_subida);
    }
    error_log('MaterialAcciones: ' . $e->getMessage());
    responder('error', 'Error en el servidor');
}
