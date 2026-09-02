<?php
// controller/AlumnoCalificacionesController.php

/**
 * AlumnoCalificacionesController
 * Controlador encargado de gestionar la lógica relacionada con la visualización de calificaciones para los alumnos.
 * Permite a los alumnos ver sus promedios, niveles y cumplimiento de tareas por materia.
 */
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 3) {
    header("Location: ../../index.php");
    exit();
}

require_once __DIR__ . '/../models/AlumnoModel.php';

$model = new AlumnoModel();
$id_alumno = $_SESSION['id_usuario'];

// Función de Niveles 
function obtenerNivel($promedio)
{
    if ($promedio === null) return ['emoji' => '⏳', 'titulo' => 'Sin Calificar', 'clase' => 'secondary', 'mensaje' => 'Pendiente'];

    $p = round($promedio, 1);

    if ($p >= 9.0) return ['emoji' => '🏆', 'titulo' => 'Excelente', 'clase' => 'warning', 'mensaje' => '¡Impresionante!'];
    if ($p >= 8.0) return ['emoji' => '📚', 'titulo' => 'Bien', 'clase' => 'info', 'mensaje' => 'Buen trabajo'];
    if ($p >= 6.0) return ['emoji' => '🎯', 'titulo' => 'Regular', 'clase' => 'primary', 'mensaje' => 'Aprobado'];

    return ['emoji' => '💪', 'titulo' => 'Tú puedes', 'clase' => 'danger', 'mensaje' => 'Necesitas apoyo'];
}

$promedios_raw = $model->obtenerPromediosGlobales($id_alumno);
$boleta = [];

foreach ($promedios_raw as $row) {
    $nivel = obtenerNivel($row['promedio']);
    $cumplimiento = ($row['total_tareas'] > 0) ? round(($row['entregadas'] / $row['total_tareas']) * 100) : 0;
    $boleta[] = [
        'materia' => $row['nombre_materia'],
        'icono' => !empty($row['icono']) ? $row['icono'] : 'fa-book',
        'color' => !empty($row['color']) ? $row['color'] : 'primary',
        'promedio' => $row['promedio'] !== null ? round($row['promedio'], 1) : '-',
        'tareas_entregadas' => $row['entregadas'] . '/' . $row['total_tareas'],
        'porcentaje_cumplimiento' => $cumplimiento,
        'nivel' => $nivel
    ];
}
$rol = 'alumno';
$nombre_usuario = $_SESSION['nombre'];
