<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/ProfesorCalificacionesTrimestralesController.php
/**
 * Guarda las calificaciones de boleta trimestral que captura el profesor.
 *
 * Acciones (POST), las que ya manda profesor_grupo.js:
 *  - guardar_calificacion_trimestral_individual: id_clase, id_alumno, trimestre_1, trimestre_2, trimestre_3
 *  - guardar_calificaciones_masivas: id_clase, calificaciones = JSON [{id_alumno, trimestre_1, trimestre_2, trimestre_3}, ...]
 *
 * Un valor vacío significa "sin calificación" (si había una, se borra).
 * Respuesta: { status: 'success' | 'error', message: '...' }
 */
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../models/boleta.php';

function responder($status, $message, array $extra = [])
{
    echo json_encode(array_merge(['status' => $status, 'message' => $message], $extra));
    exit();
}

// Acepta '' (sin calificación) o un número de 0 a 10 con máximo un decimal.
// Devuelve [es_valido, valor] donde valor es float o null.
function normalizarCalificacion($valor)
{
    $v = str_replace(',', '.', trim((string)$valor));
    if ($v === '') {
        return [true, null];
    }
    if (!preg_match('/^(10(\.0)?|[0-9](\.[0-9])?)$/', $v)) {
        return [false, null];
    }
    return [true, round((float)$v, 1)];
}

// ---------- Seguridad ----------
// Solo profesores (rol 2) pueden guardar calificaciones
if (empty($_SESSION['id_usuario']) || (int)($_SESSION['id_rol'] ?? 0) !== 2) {
    responder('error', 'No autorizado.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder('error', 'Solicitud no válida.');
}

$accion = $_POST['accion'] ?? '';
$id_clase = $_POST['id_clase'] ?? '';
$id_profesor = (int)$_SESSION['id_usuario'];

if ($id_clase === '' || !ctype_digit((string)$id_clase)) {
    responder('error', 'Falta la clase.');
}
$id_clase = (int)$id_clase;

try {
    $boleta = new Boleta();

    // La clase debe ser de este profesor
    if (!$boleta->claseEsDelProfesor($id_clase, $id_profesor)) {
        responder('error', 'No tienes acceso a esta clase.');
    }

    // ---------- Armar la lista de alumnos a guardar ----------
    $registros = [];

    switch ($accion) {
        case 'guardar_calificacion_trimestral_individual':
            $registros[] = [
                'id_alumno'   => $_POST['id_alumno'] ?? '',
                'trimestre_1' => $_POST['trimestre_1'] ?? '',
                'trimestre_2' => $_POST['trimestre_2'] ?? '',
                'trimestre_3' => $_POST['trimestre_3'] ?? ''
            ];
            break;

        case 'guardar_calificaciones_masivas':
            $lista = json_decode($_POST['calificaciones'] ?? '', true);
            if (!is_array($lista) || empty($lista)) {
                responder('error', 'No hay calificaciones para guardar.');
            }
            if (count($lista) > 200) {
                responder('error', 'Demasiados alumnos en una sola petición.');
            }
            $registros = $lista;
            break;

        default:
            responder('error', 'Acción no válida.');
    }

    // ---------- Validar y convertir a celdas ----------
    $permitidos = array_flip($boleta->alumnosDeLaClase($id_clase));
    $filas = [];

    foreach ($registros as $r) {
        if (!is_array($r)) {
            responder('error', 'Datos de calificaciones inválidos.');
        }

        $id_alumno = $r['id_alumno'] ?? '';
        if (!ctype_digit((string)$id_alumno) || !isset($permitidos[(int)$id_alumno])) {
            responder('error', 'Uno de los alumnos no pertenece a este grupo.');
        }

        foreach ([1, 2, 3] as $t) {
            list($valido, $valor) = normalizarCalificacion($r['trimestre_' . $t] ?? '');
            if (!$valido) {
                responder('error', 'Calificación no válida en el trimestre ' . $t . ': debe ser de 0 a 10 con un decimal.');
            }
            $filas[] = ['id_alumno' => (int)$id_alumno, 'trimestre' => $t, 'calificacion' => $valor];
        }
    }

    // ---------- Guardar ----------
    if (!$boleta->guardarLote($id_clase, $id_profesor, $filas)) {
        responder('error', 'No se pudieron guardar las calificaciones. Intenta de nuevo.');
    }

    responder('success', 'Calificaciones guardadas.', ['alumnos' => count($registros)]);

} catch (Throwable $e) {
    error_log('ProfesorCalificacionesTrimestralesController: ' . $e->getMessage());
    responder('error', 'Error en el servidor al guardar las calificaciones.');
}