<?php
// controller/AnuncioClaseAcciones.php
/**
 * Anuncios de clase que publica el profesor desde grupo_detalle.php.
 *
 * Acciones (POST):
 *  - crear:    id_clase, titulo, mensaje, alcance ('grupo' | 'alumnos'), ids_alumnos (JSON, solo si alcance = 'alumnos')
 *  - eliminar: id_clase, id_anuncio
 * Respuesta: { status: 'success' | 'error', message: '...' }
 */
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../models/Clase.php';

header('Content-Type: application/json; charset=utf-8');

function responder($status, $message)
{
    echo json_encode(['status' => $status, 'message' => $message]);
    exit();
}

// ---------- Seguridad ----------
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

try {
    $claseModel = new Clase();

    // La clase debe ser de este profesor
    if (!$claseModel->esDelProfesor($id_clase, $id_profesor)) {
        responder('error', 'No tienes acceso a esta clase');
    }

    // ---------- CREAR ----------
    if ($accion === 'crear') {
        $titulo = trim($_POST['titulo'] ?? '');
        $mensaje = trim($_POST['mensaje'] ?? '');
        $alcance = $_POST['alcance'] ?? 'grupo';

        if ($titulo === '' || $mensaje === '') {
            responder('error', 'El título y el mensaje son obligatorios');
        }
        if (mb_strlen($titulo) > 150) {
            responder('error', 'El título no puede pasar de 150 caracteres');
        }
        if (mb_strlen($mensaje) > 5000) {
            responder('error', 'El mensaje es demasiado largo (máximo 5000 caracteres)');
        }
        if (!in_array($alcance, ['grupo', 'alumnos'], true)) {
            responder('error', 'Tipo de aviso no válido');
        }

        $ids_alumnos = [];
        if ($alcance === 'alumnos') {
            $enviados = json_decode($_POST['ids_alumnos'] ?? '', true);
            if (!is_array($enviados) || empty($enviados)) {
                responder('error', 'Selecciona al menos un alumno');
            }

            // Cada alumno elegido debe pertenecer al grupo de esta clase
            $permitidos = array_flip($claseModel->obtenerIdsAlumnos($id_clase));
            foreach ($enviados as $id) {
                if (!ctype_digit((string)$id) || !isset($permitidos[(int)$id])) {
                    responder('error', 'Uno de los alumnos no pertenece a este grupo');
                }
                $ids_alumnos[(int)$id] = (int)$id; // sin repetidos
            }
            $ids_alumnos = array_values($ids_alumnos);
        }

        if ($claseModel->crearAnuncio($id_clase, $titulo, $mensaje, $alcance, $ids_alumnos)) {
            responder('success', $alcance === 'alumnos'
                ? 'Aviso publicado para ' . count($ids_alumnos) . ' alumno(s)'
                : 'Aviso publicado para todo el grupo');
        }
        responder('error', 'Error al guardar en base de datos');
    }

    // ---------- ELIMINAR ----------
    if ($accion === 'eliminar') {
        $id_anuncio = $_POST['id_anuncio'] ?? '';
        if ($id_anuncio === '' || !ctype_digit((string)$id_anuncio)) {
            responder('error', 'Falta el aviso a eliminar');
        }

        // Solo borra si el aviso es de ESTA clase (que ya sabemos que es del profesor)
        if ($claseModel->eliminarAnuncio((int)$id_anuncio, $id_clase)) {
            responder('success', 'El aviso ha sido eliminado');
        }
        responder('error', 'No se encontró el aviso');
    }

    responder('error', 'Acción no válida');

} catch (Throwable $e) {
    error_log('AnuncioClaseAcciones: ' . $e->getMessage());
    responder('error', 'Error en el servidor');
}