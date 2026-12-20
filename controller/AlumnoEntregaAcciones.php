<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/AlumnoEntregaAcciones.php
header('Content-Type: application/json');
session_start();

// 1. CONFIGURAR ZONA HORARIA (IMPORTANTE)
date_default_timezone_set('America/Mexico_City');

if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 3) {
    echo json_encode(['status' => 'error', 'message' => 'No autorizado']);
    exit();
}

require_once __DIR__ . '/../config/funciones.php';
require_once __DIR__ . '/../models/AlumnoModel.php';

if (!Funciones::TAREAS_ALUMNOS) {
    echo json_encode(['status' => 'error', 'message' => 'Las tareas ya no están disponibles. Tu profesor comparte la información por avisos.']);
    exit();
}

$accion = $_POST['accion'] ?? '';
$id_alumno = $_SESSION['id_usuario'];
$id_tarea = $_POST['id_tarea'] ?? null;
$model = new AlumnoModel();

if (!$id_tarea) {
    echo json_encode(['status' => 'error', 'message' => 'Falta ID Tarea']);
    exit();
}

// La tarea debe ser de una clase del grupo del alumno
require_once __DIR__ . '/../models/Tarea.php';
if (!(new Tarea())->alumnoEnTarea($id_tarea, $id_alumno)) {
    echo json_encode(['status' => 'error', 'message' => 'Esta tarea no es de tu grupo']);
    exit();
}

// --- VALIDACIÓN DE FECHA ROBUSTA ---
$fecha_vencimiento_raw = $model->obtenerVencimiento($id_tarea); // Puede venir como "2026-01-01 00:00:00"

if ($fecha_vencimiento_raw) {
    // 1. Limpiamos la fecha para quedarnos solo con YYYY-MM-DD (primeros 10 caracteres)
    $fecha_limpia = substr($fecha_vencimiento_raw, 0, 10);
    
    // 2. Creamos la fecha límite (Ese día a las 23:59:59)
    $limite = strtotime($fecha_limpia . ' 23:59:59');
    $ahora = time();

    // 3. Comparamos
    if ($limite < $ahora) {
        echo json_encode([
            'status' => 'error', 
            'message' => 'El plazo de entrega ha vencido. (Cierre: ' . date('d/m/Y', $limite) . ')'
        ]);
        exit();
    }
}

// CASO 1: SUBIR O REEMPLAZAR ARCHIVO
if ($accion == 'subir_tarea') {
    
    if (!isset($_FILES['archivo']) || $_FILES['archivo']['error'] != UPLOAD_ERR_OK) {
        echo json_encode(['status' => 'error', 'message' => 'Error al subir el archivo']);
        exit();
    }

    $archivo = $_FILES['archivo'];
    $ext = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    $permitidos = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'zip', 'pptx', 'xlsx'];

    if (!in_array($ext, $permitidos)) {
        echo json_encode(['status' => 'error', 'message' => 'Formato no permitido']);
        exit();
    }

    // Crear carpeta si no existe
    $directorio = __DIR__ . '/../uploads/entregas/';
    if (!is_dir($directorio)) mkdir($directorio, 0777, true);

    $nuevo_nombre = "entrega_{$id_tarea}_{$id_alumno}_" . time() . "." . $ext;
    $ruta_final = $directorio . $nuevo_nombre;
    $ruta_bd = "uploads/entregas/" . $nuevo_nombre;

    if (move_uploaded_file($archivo['tmp_name'], $ruta_final)) {
        if ($model->subirTarea($id_tarea, $id_alumno, $ruta_bd)) {
            echo json_encode(['status' => 'success', 'message' => 'Entrega guardada correctamente']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Error al guardar en BD']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error al mover el archivo']);
    }
}

// CASO 2: ELIMINAR ENTREGA (QUITAR ARCHIVO)
else if ($accion == 'eliminar_entrega') {
    if ($model->eliminarEntrega($id_tarea, $id_alumno)) {
        echo json_encode(['status' => 'success', 'message' => 'Entrega eliminada. La tarea vuelve a estar pendiente.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error al eliminar la entrega']);
    }
}
?>