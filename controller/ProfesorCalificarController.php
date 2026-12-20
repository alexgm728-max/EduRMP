<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/ProfesorCalificarController.php

/**
 * ProfesorCalificarController
 * Controlador encargado de gestionar la lógica relacionada con la calificación de tareas por parte de los profesores.
 * Permite ver las entregas de una tarea específica y su estado de calificación.
 */

if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 2) {
    header("Location: ../../index.php");
    exit();
}

$id_tarea = $_GET['id_tarea'] ?? null;
require_once __DIR__ . '/../models/Entrega.php';
require_once __DIR__ . '/../models/Tarea.php';
$model = new Entrega();

// Solo el profesor dueño de la clase puede ver las entregas de la tarea
if (!$id_tarea || !(new Tarea())->esDelProfesor($id_tarea, (int)$_SESSION['id_usuario'])) {
    header("Location: dashboard.php?error=acceso_denegado");
    exit();
}

$info = $model->obtenerInfoTarea($id_tarea);
$lista = $model->obtenerPorTarea($id_tarea);

$calificados_count = 0;
$entregas_tarea = [];

foreach ($lista as $row) {
    $tiene_nota = !is_null($row['calificacion']);
    if ($tiene_nota) $calificados_count++;

    // Estados visuales
    $estado = 'pendiente';
    if ($tiene_nota) $estado = 'calificada';
    elseif (!empty($row['archivo_entrega'])) $estado = 'entregada';

    $entregas_tarea[] = [
        'id_alumno' => $row['id_usuario'],
        'nombre' => $row['nombre'] . ' ' . $row['apellido_paterno'],
        'foto' => !empty($row['foto']) ? $row['foto'] : '../../assets/images/default_avatar.png',
        'fecha_entrega' => $row['fecha_entrega'] ? date('d M, H:i', strtotime($row['fecha_entrega'])) : null,
        'estado' => $estado,
        'archivo' => $row['archivo_entrega'],
        'calificacion' => $row['calificacion'],
        'comentarios' => $row['comentarios']
    ];
}

$por_calificar = $info['total_alumnos'] - $calificados_count;

$tarea_actual = [
    'titulo' => $info['titulo'],
    'vencimiento' => date('d M Y', strtotime($info['fecha_vencimiento'])),
    'total_alumnos' => $info['total_alumnos'],
    'entregados' => $info['entregados'],
    'por_calificar' => ($por_calificar < 0) ? 0 : $por_calificar,
    'id_clase' => $info['id_clase']
];

$rol = 'profesor';
$nombre_usuario = $_SESSION['nombre'];
