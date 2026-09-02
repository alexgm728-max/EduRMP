<?php
// controller/AnunciosPageController.php
require_once __DIR__ . '/Security.php';
require_once __DIR__ . '/../models/Anuncio.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Validar sesión
if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../../index.php");
    exit();
}

$id_usuario = $_SESSION['id_usuario'];
$rol = $_SESSION['id_rol'];

$anuncioModel = new Anuncio(); 

// ÚNICA TAREA: OBTENER ANUNCIOS GLOBALES (ADMIN)
// Traemos más (ej. 20) porque es el historial oficial de la escuela
$globales = $anuncioModel->obtenerRecientes(20); 

?>