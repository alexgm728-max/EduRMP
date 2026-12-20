<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/AlumnoCalificacionesController.php

/**
 * AlumnoCalificacionesController
 * Controlador de la vista de calificaciones del alumno (views/alumnos/calificaciones.php).
 *
 * Arma $boleta con una fila por materia del grupo del alumno:
 *  - 1er, 2do y 3er trimestre y PROMEDIO: salen de la boleta que capturan los profesores
 *    (tabla calificaciones_boleta, modelo Boleta).
 *  - Cumplimiento de tareas (entregadas / total): sale de las tareas (AlumnoModel), solo informativo.
 *  - Nivel (emoji, título, mensaje): se calcula con el promedio de la boleta.
 *
 * La vista no cambia: espera estas mismas llaves (materia, icono, color, promedio,
 * trimestre_1..3, tareas_entregadas, porcentaje_cumplimiento, nivel).
 */
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 3) {
    header("Location: ../../index.php");
    exit();
}

require_once __DIR__ . '/../models/AlumnoModel.php';
require_once __DIR__ . '/../models/Boleta.php';
require_once __DIR__ . '/../config/estilo_materia.php';
require_once __DIR__ . '/../config/funciones.php';

$model = new AlumnoModel();
$boletaModel = new Boleta();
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

// 1. Tareas: cumplimiento por materia (se indexa por nombre de materia)
$promedios_raw = $model->obtenerPromediosGlobales($id_alumno);
$tareas_por_materia = [];
foreach ($promedios_raw as $row) {
    $tareas_por_materia[$row['nombre_materia']] = $row;
}

// 2. Boleta trimestral: una fila por materia del grupo del alumno
try {
    $filas_boleta = $boletaModel->obtenerBoletaAlumno($id_alumno);
} catch (Throwable $e) {
    // Por ejemplo, si aún no se corrió la migración de calificaciones_boleta
    error_log('AlumnoCalificacionesController (boleta): ' . $e->getMessage());
    $filas_boleta = [];
}

$boleta = [];

if (!empty($filas_boleta)) {
    foreach ($filas_boleta as $fila) {
        $tareas = $tareas_por_materia[$fila['materia']] ?? null;

        $promedio_num = is_numeric($fila['promedio']) ? (float)$fila['promedio'] : null;
        $total_tareas = $tareas ? (int)$tareas['total_tareas'] : 0;
        $entregadas = $tareas ? (int)$tareas['entregadas'] : 0;
        $cumplimiento = ($total_tareas > 0) ? round(($entregadas / $total_tareas) * 100) : 0;

        $estilo = EstiloMateria::resolver($fila['materia'], $fila['color'] ?? null, $fila['icono'] ?? null);
        $icono = $estilo['icono'];
        $color = $estilo['color'];

        $boleta[] = [
            'materia' => $fila['materia'],
            'icono' => $icono,
            'color' => $color,
            'trimestre_1' => $fila['trimestre_1'] ?? '-',
            'trimestre_2' => $fila['trimestre_2'] ?? '-',
            'trimestre_3' => $fila['trimestre_3'] ?? '-',
            'promedio' => $fila['promedio'],
            'tareas_entregadas' => $entregadas . '/' . $total_tareas,
            'porcentaje_cumplimiento' => $cumplimiento,
            'nivel' => obtenerNivel($promedio_num)
        ];
    }
} else {
    // Respaldo: si no hay boleta (p. ej. la tabla aún no existe) se deja como antes, con los datos de tareas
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
}

$rol = 'alumno';
$nombre_usuario = $_SESSION['nombre'];