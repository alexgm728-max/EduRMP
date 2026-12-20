<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/AlumnoReconocimientosController.php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['id_usuario']) || (int)($_SESSION['id_rol'] ?? 0) !== 3) {
    header("Location: ../../index.php");
    exit();
}
require_once __DIR__ . '/../models/Reconocimiento.php';

$datos_rec = ['materias' => [], 'general' => ['promedio' => null, 'asistencia' => null], 'logros' => []];
try {
    $datos_rec = (new Reconocimiento())->obtener((int)$_SESSION['id_usuario']);
} catch (Throwable $e) {
    error_log('AlumnoReconocimientosController: ' . $e->getMessage());
}
$rol = 'alumno';
$nombre_usuario = $_SESSION['nombre'];
