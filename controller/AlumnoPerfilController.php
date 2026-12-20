<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/AlumnoPerfilController.php
/**
 * AlumnoPerfilController
 * Controlador encargado de gestionar la lógica del perfil del alumno.
 * Permite ver y actualizar la información del perfil, incluyendo la subida de foto.
 */
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 3) {
    header("Location: ../../index.php"); exit();
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/AlumnoModel.php';

$db = new Database();
$conn = $db->getConnection();
$usuarioModel = new Usuario(); 
$alumnoModel = new AlumnoModel();

$id_alumno = $_SESSION['id_usuario'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'subir_foto') {
    ob_clean();
    header('Content-Type: application/json');
    
    if (!isset($_FILES['foto']) || $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['status' => 'error', 'message' => 'Error al recibir la imagen.']);
        exit;
    }

    $file = $_FILES['foto'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (!in_array($ext, $allowed)) {
        echo json_encode(['status' => 'error', 'message' => 'Formato no permitido. Solo imágenes.']);
        exit;
    }

    $uploadDir = __DIR__ . '/../uploads/perfiles/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

    $nuevoNombre = uniqid() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $rutaFinal = $uploadDir . $nuevoNombre;
    $rutaBD = 'uploads/perfiles/' . $nuevoNombre;

    if (move_uploaded_file($file['tmp_name'], $rutaFinal)) {
        if ($usuarioModel->actualizarFoto($id_alumno, $rutaBD)) {
            $_SESSION['foto'] = $rutaBD; // la topbar muestra la foto nueva sin volver a iniciar sesión
            echo json_encode(['status' => 'success', 'url' => '../../' . $rutaBD]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Error al guardar en base de datos.']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error al guardar archivo en servidor.']);
    }
    exit; 
}

$datos_user = $usuarioModel->obtenerPorId($id_alumno);

$grado_nombre = "N/A";
$grupo_nombre = "Sin asignar";

if ($datos_user['id_grupo']) {
    $sql = "SELECT g.nombre_grupo, gr.nombre_grado 
            FROM grupos g 
            INNER JOIN grados gr ON g.id_grado = gr.id_grado 
            WHERE g.id_grupo = :id";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':id' => $datos_user['id_grupo']]);
    $info_acad = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($info_acad) {
        $grado_nombre = $info_acad['nombre_grado'];
        $grupo_nombre = $info_acad['nombre_grupo'];
    }
}

$alumno = [
    'nombre' => $datos_user['nombre'] . ' ' . $datos_user['apellido_paterno'],
    'matricula' => $datos_user['identificador'],
    'grado' => $grado_nombre,
    'grupo' => $grupo_nombre,
    'foto' => !empty($datos_user['foto']) ? '../../' . $datos_user['foto'] : ''
];

$stats = $alumnoModel->obtenerEstadisticasLogros($id_alumno);
$logros = [
    'excelente' => (int) ($stats['excelente'] ?? 0),
    'bien' => (int) ($stats['bien'] ?? 0),
    'esfuerzo' => (int) ($stats['esfuerzo'] ?? 0)
];

$rol = 'alumno';
?>