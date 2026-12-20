<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/CalificarAcciones.php

/**
 * CalificarAcciones
 * Controlador encargado de gestionar las acciones relacionadas con la calificación de tareas.
 * Permite guardar calificaciones individuales o en lote.
 */

ini_set('display_errors', 0);
error_reporting(E_ALL);

header('Content-Type: application/json');
session_start();

try {
    require_once __DIR__ . '/../models/Entrega.php';

    if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 2) {
        throw new Exception('No autorizado', 403);
    }

    require_once __DIR__ . '/../models/Tarea.php';
    $model = new Entrega();
    $tareaModel = new Tarea();
    $accion = $_POST['accion'] ?? '';
    $id_profesor = (int)$_SESSION['id_usuario'];

    // La tarea debe ser de una clase de este profesor
    $id_tarea_post = $_POST['id_tarea'] ?? '';
    if ($id_tarea_post === '' || !$tareaModel->esDelProfesor($id_tarea_post, $id_profesor)) {
        throw new Exception('No tienes permiso sobre esta tarea', 403);
    }

    if ($accion == 'guardar_individual') {
        $id_tarea = $_POST['id_tarea'];
        $id_alumno = $_POST['id_alumno'];
        $nota = isset($_POST['nota']) && $_POST['nota'] !== '' ? $_POST['nota'] : null;
        $feedback = $_POST['feedback'] ?? '';

        if ($nota !== null && ($nota < 0 || $nota > 10)) {
            echo json_encode(['status' => 'error', 'message' => 'Nota inválida (0-10)']);
            exit();
        }

        if (!$tareaModel->alumnoEnTarea($id_tarea, $id_alumno)) {
            throw new Exception('El alumno no pertenece a esta clase', 403);
        }

        if ($model->calificar($id_tarea, $id_alumno, $nota, $feedback)) {
            echo json_encode(['status' => 'success']);
        } else {
            throw new Exception("No se pudo guardar en la BD.");
        }
    }

    // --- GUARDAR TODO ---
    else if ($accion == 'guardar_calificaciones') {
        $id_tarea = $_POST['id_tarea'];
        $calificaciones_json = $_POST['calificaciones'];

        if (empty($id_tarea) || empty($calificaciones_json)) {
            throw new Exception('Datos vacíos', 403);
        }

        $lista = json_decode($calificaciones_json, true);
        $errores = 0;

        if (!is_array($lista)) {
            throw new Exception('Datos inválidos', 403);
        }

        foreach ($lista as $item) {
            if (!isset($item['id_alumno']) || !$tareaModel->alumnoEnTarea($id_tarea, $item['id_alumno'])) {
                $errores++;
                continue;
            }
            $nota = isset($item['nota']) && $item['nota'] !== '' ? $item['nota'] : null;
            $feedback = $item['feedback'] ?? '';

            if ($nota !== null || !empty($feedback)) {
                if ($nota !== null && ($nota < 0 || $nota > 10)) continue;

                if (!$model->calificar($id_tarea, $item['id_alumno'], $nota, $feedback)) {
                    $errores++;
                }
            }
        }

        if ($errores == 0) {
            echo json_encode(['status' => 'success', 'message' => 'Calificaciones guardadas']);
        } else {
            echo json_encode(['status' => 'warning', 'message' => 'Guardado con algunos errores']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Acción desconocida']);
    }
} catch (Exception $e) {
    http_response_code(200); 
    error_log('CalificarAcciones: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => $e->getCode() === 403 ? $e->getMessage() : 'Error del sistema. Intenta de nuevo.']);
}
