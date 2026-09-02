<?php
// controller/AnuncioClaseAcciones.php
session_start();
require_once __DIR__ . '/../models/Clase.php';

header('Content-Type: application/json');

// Validar que sea Profesor (Rol 2)
if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 2) {
    echo json_encode(['status' => 'error', 'message' => 'No autorizado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {
        $id_clase = $_POST['id_clase'] ?? '';
        $titulo = $_POST['titulo'] ?? '';
        $mensaje = $_POST['mensaje'] ?? '';

        if (empty($id_clase) || empty($titulo) || empty($mensaje)) {
            echo json_encode(['status' => 'error', 'message' => 'Todos los campos son obligatorios']);
            exit;
        }

        $claseModel = new Clase();
        // Usamos la función que ya creaste en tu modelo Clase.php
        if ($claseModel->crearAnuncio($id_clase, $titulo, $mensaje)) {
            echo json_encode(['status' => 'success', 'message' => 'Aviso publicado correctamente']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Error al guardar en base de datos']);
        }
    }
}
?>