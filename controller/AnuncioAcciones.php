<?php
require_once __DIR__ . '/../config/seguridad.php';
session_start();
require_once __DIR__ . '/../models/Anuncio.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 1) { // Solo Admin
        echo json_encode(['success' => false, 'message' => 'No autorizado']);
        exit;
    }

    $titulo = $_POST['titulo'] ?? '';
    $mensaje = $_POST['mensaje'] ?? '';

    if (empty($titulo) || empty($mensaje)) {
        echo json_encode(['success' => false, 'message' => 'Todos los campos son obligatorios']);
        exit;
    }

    $anuncio = new Anuncio();
    $resultado = $anuncio->crear($titulo, $mensaje, $_SESSION['id_usuario']);

    if ($resultado) {
        echo json_encode(['success' => true, 'message' => 'Anuncio publicado correctamente']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al guardar el anuncio']);
    }
}
?>