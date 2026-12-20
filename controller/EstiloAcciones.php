<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/EstiloAcciones.php
/**
 * EstiloAcciones
 * Controlador encargado de gestionar las acciones relacionadas con el estilo de las clases.
 * Permite actualizar el color e ícono de una clase.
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

if ($accion == 'actualizar_estilo') {
    $id_clase = $_POST['id_clase'];
    $color = $_POST['color'];
    $icono = $_POST['icono'];

    if ($model->actualizarEstilo($id_clase, $color, $icono)) {
        echo json_encode(['status' => 'success', 'message' => 'Estilo actualizado']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error al guardar en BD']);
    }
}
?>