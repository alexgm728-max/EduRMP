<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/ProfesorDashboardController.php
/**
 * ProfesorDashboardController
 * Controlador encargado de gestionar la lógica del dashboard del profesor.
 * Obtiene los grupos asignados al profesor y sus estilos personalizados.
 */

require_once __DIR__ . '/../models/Anuncio.php'; // Para anuncios globales
require_once __DIR__ . '/../config/funciones.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 2) {
    header("Location: ../../index.php?error=acceso_denegado");
    exit();
}

require_once __DIR__ . '/../models/ProfesorModel.php';

$profesorModel = new ProfesorModel();
$id_profesor = $_SESSION['id_usuario'];

$datos_bd = $profesorModel->obtenerMisGrupos($id_profesor);

$grupos_profesor = [];
$anuncioModel = new Anuncio();

foreach ($datos_bd as $fila) {
    $color = !empty($fila['color']) ? $fila['color'] : 'primary';
    $icono = !empty($fila['icono']) ? $fila['icono'] : 'fa-chalkboard';
    $grupos_profesor[] = [
        'id' => $fila['id_clase'],
        'nombre' => $fila['nombre_materia'],
        'grado' => $fila['nombre_grado'] . '° Grado',
        'grupo' => 'Grupo "' . $fila['nombre_grupo'] . '"',
        'turno' => $fila['turno'],
        'horario' => $fila['turno'], 
        'tareas_pendientes' => 0, 
        'color' => $color, 
        'icono' => $icono  
    ];
}

$rol = 'profesor';
$nombre_usuario = $_SESSION['nombre'];

$anuncios_globales = $anuncioModel->obtenerRecientes(3);
?>