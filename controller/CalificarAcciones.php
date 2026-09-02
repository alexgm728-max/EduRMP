<?php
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
        throw new Exception('No autorizado');
    }

    $model = new Entrega();
    $accion = $_POST['accion'] ?? '';

    if ($accion == 'guardar_individual') {
        $id_tarea = $_POST['id_tarea'];
        $id_alumno = $_POST['id_alumno'];
        $nota = isset($_POST['nota']) && $_POST['nota'] !== '' ? $_POST['nota'] : null;
        $feedback = $_POST['feedback'] ?? '';

        if ($nota !== null && ($nota < 0 || $nota > 10)) {
            echo json_encode(['status' => 'error', 'message' => 'Nota inválida (0-10)']);
            exit();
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
            throw new Exception('Datos vacíos');
        }

        $lista = json_decode($calificaciones_json, true);
        $errores = 0;

        foreach ($lista as $item) {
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
    echo json_encode(['status' => 'error', 'message' => 'Error del Sistema: ' . $e->getMessage()]);
}
