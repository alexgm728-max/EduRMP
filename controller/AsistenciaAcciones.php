<?php
// controller/AsistenciaAcciones.php

/**
 * AsistenciaAcciones
 * Controlador encargado de gestionar las acciones relacionadas con la asistencia.
 * Permite guardar, consultar y generar reportes de asistencia.
 */
header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Asistencia.php';

if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 2) {
    echo json_encode(['status' => 'error', 'message' => 'No autorizado']);
    exit();
}

$model = new Asistencia();
$accion = $_POST['accion'] ?? '';

// 1. GUARDAR (O ACTUALIZAR)
if ($accion == 'guardar_asistencia') {
    $id_clase = $_POST['id_clase'];
    $fecha = $_POST['fecha'];
    $datos_json = $_POST['datos'];

    if (empty($id_clase) || empty($fecha) || empty($datos_json)) {
        echo json_encode(['status' => 'error', 'message' => 'Faltan datos']);
        exit();
    }

    $lista = json_decode($datos_json, true);

    if ($model->guardarLote($id_clase, $fecha, $lista)) {
        echo json_encode(['status' => 'success', 'message' => 'Asistencia guardada/actualizada']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error en la base de datos']);
    }
}

// 2. CONSULTAR FECHA 
if ($accion == 'consultar_fecha') {
    $id_clase = $_POST['id_clase'];
    $fecha = $_POST['fecha'];
    $registros = $model->obtenerPorFecha($id_clase, $fecha);
    echo json_encode(['status' => 'success', 'data' => $registros]);
}

// 3. NUEVO: REPORTE POR RANGO (Para el Excel)
if ($accion == 'reporte_rango') {
    $id_clase = $_POST['id_clase'] ?? '';
    $inicio = $_POST['fecha_inicio'] ?? '';
    $fin = $_POST['fecha_fin'] ?? '';

    if (empty($id_clase) || empty($inicio) || empty($fin)) {
        echo json_encode(['status' => 'error', 'message' => 'Faltan fechas o clase']);
        exit();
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
        $stmt->execute([
            ':id_clase' => $id_clase,
            ':inicio' => $inicio,
            ':fin' => $fin
        ]);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($data)) {
            echo json_encode(['status' => 'error', 'message' => 'No se encontraron asistencias en esas fechas.']);
        } else {
            echo json_encode(['status' => 'success', 'data' => $data]);
        }
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Error DB: ' . $e->getMessage()]);
    }
    exit();
}
