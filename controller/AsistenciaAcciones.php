<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/AsistenciaAcciones.php

/**
 * AsistenciaAcciones
 * Controlador de asistencia: guardar (por día o por rango), consultar y reporte.
 */
header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Asistencia.php';
require_once __DIR__ . '/../models/ProfesorModel.php';

function responder(array $respuesta): void
{
    echo json_encode($respuesta);
    exit();
}

function fechaValida($fecha): bool
{
    $d = DateTime::createFromFormat('Y-m-d', (string)$fecha);
    return $d && $d->format('Y-m-d') === $fecha;
}

function estadoValido($estado): bool
{
    return in_array($estado, ['Presente', 'Falta'], true);
}

// ---------- Seguridad ----------
if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 2) {
    responder(['status' => 'error', 'message' => 'No autorizado']);
}

$accion = $_POST['accion'] ?? '';
$id_clase = $_POST['id_clase'] ?? '';

if ($id_clase === '') {
    responder(['status' => 'error', 'message' => 'Falta la clase']);
}

// La clase debe pertenecer al profesor que hace la petición
$profesorModel = new ProfesorModel();
if (!$profesorModel->obtenerDetalleClase($id_clase, $_SESSION['id_usuario'])) {
    responder(['status' => 'error', 'message' => 'No tienes acceso a esta clase']);
}

$model = new Asistencia();

switch ($accion) {

    // 1. GUARDAR UN DÍA (vista "Por día")
    case 'guardar_asistencia':
        $fecha = $_POST['fecha'] ?? '';
        $lista = json_decode($_POST['datos'] ?? '', true);

        if (!fechaValida($fecha) || !is_array($lista) || empty($lista)) {
            responder(['status' => 'error', 'message' => 'Faltan datos o son inválidos']);
        }
        foreach ($lista as $a) {
            if (!isset($a['id'], $a['estado']) || !ctype_digit((string)$a['id']) || !estadoValido($a['estado'])) {
                responder(['status' => 'error', 'message' => 'Datos de asistencia inválidos']);
            }
        }

        if ($model->guardarLote($id_clase, $fecha, $lista)) {
            responder(['status' => 'success', 'message' => 'Asistencia guardada/actualizada']);
        }
        responder(['status' => 'error', 'message' => 'Error en la base de datos']);
        break;

    // 2. CONSULTAR UN DÍA
    case 'consultar_fecha':
        $fecha = $_POST['fecha'] ?? '';
        if (!fechaValida($fecha)) {
            responder(['status' => 'error', 'message' => 'Fecha inválida']);
        }
        responder(['status' => 'success', 'data' => $model->obtenerPorFecha($id_clase, $fecha)]);
        break;

    // 3. CONSULTAR UN RANGO (vista "Por rango")
    case 'consultar_rango':
        $inicio = $_POST['fecha_inicio'] ?? '';
        $fin = $_POST['fecha_fin'] ?? '';

        if (!fechaValida($inicio) || !fechaValida($fin)) {
            responder(['status' => 'error', 'message' => 'Fechas inválidas']);
        }
        if ($inicio > $fin) {
            responder(['status' => 'error', 'message' => 'La fecha inicial no puede ser mayor que la final']);
        }
        if ((strtotime($fin) - strtotime($inicio)) / 86400 > 366) {
            responder(['status' => 'error', 'message' => 'El rango máximo es de un año']);
        }

        responder(['status' => 'success', 'data' => $model->obtenerPorRango($id_clase, $inicio, $fin)]);
        break;

    // 4. GUARDAR CAMBIOS DE VARIAS FECHAS (vista "Por rango")
    case 'guardar_rango':
        $cambios = json_decode($_POST['cambios'] ?? '', true);

        if (!is_array($cambios) || empty($cambios) || count($cambios) > 5000) {
            responder(['status' => 'error', 'message' => 'No hay cambios válidos para guardar']);
        }
        foreach ($cambios as $c) {
            if (
                !isset($c['fecha'], $c['id'], $c['estado'])
                || !fechaValida($c['fecha'])
                || !ctype_digit((string)$c['id'])
                || !estadoValido($c['estado'])
            ) {
                responder(['status' => 'error', 'message' => 'Alguno de los cambios es inválido']);
            }
        }

        if ($model->guardarRango($id_clase, $cambios)) {
            responder(['status' => 'success', 'message' => 'Cambios guardados', 'total' => count($cambios)]);
        }
        responder(['status' => 'error', 'message' => 'Error en la base de datos']);
        break;

    // 5. REPORTE POR RANGO (versión antigua, el Excel oficial usa ExportarAsistencia.php)
    case 'reporte_rango':
        $inicio = $_POST['fecha_inicio'] ?? '';
        $fin = $_POST['fecha_fin'] ?? '';

        if (empty($inicio) || empty($fin)) {
            responder(['status' => 'error', 'message' => 'Faltan fechas o clase']);
        }

        try {
            $db = new Database();
            $conn = $db->getConnection();
            $sql = "SELECT
                        a.fecha as Fecha,
                        CONCAT(u.nombre, ' ', u.apellido_paterno, ' ', u.apellido_materno) as Alumno,
                        a.estado as Asistencia
                    FROM asistencias a
                    INNER JOIN usuarios u ON a.id_alumno = u.id_usuario
                    WHERE a.id_clase = :id_clase
                      AND a.fecha BETWEEN :inicio AND :fin
                    ORDER BY a.fecha ASC, u.apellido_paterno ASC";
            $stmt = $conn->prepare($sql);
            $stmt->execute([':id_clase' => $id_clase, ':inicio' => $inicio, ':fin' => $fin]);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($data)) {
                responder(['status' => 'error', 'message' => 'No se encontraron asistencias en esas fechas.']);
            }
            responder(['status' => 'success', 'data' => $data]);
        } catch (Exception $e) {
            error_log('reporte_rango -> ' . $e->getMessage());
            responder(['status' => 'error', 'message' => 'Error al generar el reporte']);
        }
        break;

    default:
        responder(['status' => 'error', 'message' => 'Acción no válida']);
}
