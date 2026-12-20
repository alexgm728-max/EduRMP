<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/HistorialAcciones.php
/**
 * HistorialAcciones
 * Controlador encargado de gestionar las acciones relacionadas con el historial de acciones de los alumnos.
 * Permite a los profesores ver el historial de un alumno en una clase específica.
 */
header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../models/ProfesorModel.php';

if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 2) {
    echo json_encode(['status' => 'error', 'message' => 'No autorizado']);
    exit();
}

$model = new ProfesorModel();
$accion = $_POST['accion'] ?? '';

if ($accion == 'ver_historial') {
    $id_clase = $_POST['id_clase'];
    $id_alumno = $_POST['id_alumno'];

    if(empty($id_clase) || empty($id_alumno)) {
        echo json_encode(['status' => 'error', 'message' => 'Datos incompletos']);
        exit();
    }

    try {
        $datos = $model->obtenerHistorialAlumno($id_clase, $id_alumno);
        echo json_encode(['status' => 'success', 'data' => $datos]);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Error al consultar historial']);
    }
}
?>