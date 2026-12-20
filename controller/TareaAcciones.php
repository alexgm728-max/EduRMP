<?php
// controller/TareaAcciones.php

/**
 * TareaAcciones
 * Controlador encargado de gestionar las acciones relacionadas con las tareas.
 * Permite a los profesores crear tareas, eliminar tareas y obtener reportes de entregas.
 */
header('Content-Type: application/json');

// 1. SEGURIDAD CENTRALIZADA (Reemplaza el session_start manual)
require_once __DIR__ . '/Security.php';
Security::verificarPermisos([2]);
require_once __DIR__ . '/../models/Tarea.php';
require_once __DIR__ . '/../config/funciones.php';

$model = new Tarea();
$accion = $_POST['accion'] ?? '';
$id_profesor = (int)$_SESSION['id_usuario'];

// Toda acción sobre una tarea existente exige que la tarea sea de una clase de este profesor
if (isset($_POST['id_tarea']) && !$model->esDelProfesor($_POST['id_tarea'], $id_profesor)) {
    echo json_encode(['status' => 'error', 'message' => 'No tienes permiso sobre esta tarea']);
    exit();
}

// --- 1. CREAR TAREA ---
if ($accion == 'crear' || $accion == 'crear_tarea') {

    if (!Funciones::TAREAS_PROFESORES) {
        echo json_encode(['status' => 'error', 'message' => 'Las tareas ya no están disponibles. Publica un Aviso (puedes adjuntar un PDF y dejarlo como material de consulta).']);
        exit();
    }

    $id_clase = $_POST['id_grupo'] ?? $_POST['id_clase'] ?? '';

    if (empty($_POST['titulo']) || empty($id_clase) || empty($_POST['fecha_vencimiento'])) { // Ojo: JS envía fecha_entrega, PHP viejo fecha_vencimiento
        $_POST['fecha_vencimiento'] = $_POST['fecha_vencimiento'] ?? $_POST['fecha_entrega'] ?? '';

        if (empty($_POST['fecha_vencimiento'])) {
            echo json_encode(['status' => 'error', 'message' => 'Faltan datos obligatorios']);
            exit();
        }
    }

    require_once __DIR__ . '/../models/Clase.php';
    if (!(new Clase())->esDelProfesor($id_clase, $id_profesor)) {
        echo json_encode(['status' => 'error', 'message' => 'No tienes permiso sobre esta clase']);
        exit();
    }

    $archivo_nombre = null;

    if (isset($_FILES['archivo']) && $_FILES['archivo']['error'] == 0) {
        $file = $_FILES['archivo'];
        if ($file['size'] > 5242880) {
            echo json_encode(['status' => 'error', 'message' => 'El archivo es muy pesado (Máx 5MB)']);
            exit();
        }
        $directorio = __DIR__ . '/../uploads/materiales/';
        if (!file_exists($directorio)) {
            mkdir($directorio, 0777, true);
        }

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $nombre_unico = uniqid('material_') . '.' . $ext;

        if (move_uploaded_file($file['tmp_name'], $directorio . $nombre_unico)) {
            $archivo_nombre = 'uploads/materiales/' . $nombre_unico;
        }
    } elseif (isset($_FILES['archivo_adjunto']) && $_FILES['archivo_adjunto']['error'] == 0) {
        $file = $_FILES['archivo_adjunto'];
        $directorio = __DIR__ . '/../uploads/materiales/';
        if (!file_exists($directorio)) {
            mkdir($directorio, 0777, true);
        }
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $nombre_unico = uniqid('material_') . '.' . $ext;
        if (move_uploaded_file($file['tmp_name'], $directorio . $nombre_unico)) {
            $archivo_nombre = 'uploads/materiales/' . $nombre_unico;
        }
    }

    $datos = [
        'id_clase' => $id_clase,
        'titulo' => $_POST['titulo'],
        'descripcion' => $_POST['descripcion'] ?? '',
        'fecha_vencimiento' => $_POST['fecha_vencimiento'] ?? $_POST['fecha_entrega'],
        'periodo' => $_POST['periodo'] ?? 'Trimestre 1',
        'archivo' => $archivo_nombre
    ];

    if ($model->crear($datos)) {
        echo json_encode(['status' => 'success', 'message' => 'Tarea publicada correctamente']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error al guardar en BD']);
    }
    exit();
}

if ($accion == 'eliminar') {
    $id_tarea = $_POST['id_tarea'] ?? null;
    if (!$id_tarea) {
        echo json_encode(['status' => 'error', 'message' => 'Falta ID tarea']);
        exit();
    }
    if ($model->eliminar($id_tarea)) {
        echo json_encode(['status' => 'success', 'message' => 'Tarea eliminada']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error al eliminar']);
    }
    exit();
}

if ($accion == 'obtener_entregas' || $accion == 'reporte_entrega_tarea') {
    $id_tarea = $_POST['id_tarea'] ?? null;

    if (!$id_tarea) {
        echo json_encode(['status' => 'error', 'message' => 'Falta ID tarea']);
        exit();
    }

    try {
        require_once __DIR__ . '/../config/db.php';
        $db = new Database();
        $conn = $db->getConnection();
        $sql = "SELECT 
                    u.nombre, 
                    u.apellido_paterno, 
                    u.apellido_materno,
                    e.fecha_entrega, 
                    e.calificacion, 
                    e.comentarios 
                FROM tareas t
                INNER JOIN clases c ON t.id_clase = c.id_clase
                INNER JOIN usuarios u ON c.id_grupo = u.id_grupo
                LEFT JOIN entregas e ON e.id_tarea = t.id_tarea AND e.id_alumno = u.id_usuario
                WHERE t.id_tarea = :id_tarea 
                  AND u.id_rol = 3
                ORDER BY u.apellido_paterno ASC";

        $stmt = $conn->prepare($sql);
        $stmt->execute([':id_tarea' => $id_tarea]);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['status' => 'success', 'data' => $data]);
    } catch (Exception $ex) {
        error_log('TareaAcciones: ' . $ex->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Error al obtener las entregas']);
    }
    exit();
}
