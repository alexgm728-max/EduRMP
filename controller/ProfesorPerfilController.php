<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/ProfesorPerfilController.php
/**
 * ProfesorPerfilController
 * Controlador encargado de gestionar la lógica relacionada con el perfil del profesor.
 * Permite ver y actualizar la información del perfil, incluyendo foto y contraseña.
 */
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../../index.php");
    exit();
}

require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/ProfesorModel.php';

$usuarioModel = new Usuario();
$profesorModel = new ProfesorModel();
$id_usuario = $_SESSION['id_usuario'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $accion = $_POST['accion'] ?? '';
    $response = ['status' => 'error', 'message' => 'Acción no válida'];

    try {
        if ($accion === 'subir_foto') {
            if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                $permitidos = ['jpg', 'jpeg', 'png'];
                
                if (in_array($ext, $permitidos)) {
                    $nuevo_nombre = uniqid('prof_' . $id_usuario . '_') . '.' . $ext;
                    
                    $ruta_servidor_dir = __DIR__ . '/../uploads/perfiles/';
                    $ruta_servidor_file = $ruta_servidor_dir . $nuevo_nombre;
                    $ruta_db = '../../uploads/perfiles/' . $nuevo_nombre;

                    if (!is_dir($ruta_servidor_dir)) {
                        mkdir($ruta_servidor_dir, 0777, true);
                    }

                    if (move_uploaded_file($_FILES['foto']['tmp_name'], $ruta_servidor_file)) {
                        
                        if ($usuarioModel->actualizarFoto($id_usuario, $ruta_db)) {
                            $_SESSION['foto'] = $ruta_db;
                            $response = [
                                'status' => 'success', 
                                'message' => 'Foto actualizada', 
                                'url' => $ruta_db
                            ];
                        } else {
                            if(file_exists($ruta_servidor_file)) unlink($ruta_servidor_file);
                            $response['message'] = 'Error al guardar en BD';
                        }
                    } else {
                        $response['message'] = 'Error al mover el archivo. Verifica permisos de carpeta.';
                    }
                } else {
                    $response['message'] = 'Formato no permitido';
                }
            } else {    
                $response['message'] = 'No se recibió imagen';
            }
        }

        elseif ($accion === 'cambiar_password') {
            $passActual = $_POST['passActual'] ?? '';
            $passNueva = $_POST['passNueva'] ?? '';

            if ($usuarioModel->verificarPassword($id_usuario, $passActual)) {
                if ($usuarioModel->actualizarPassword($id_usuario, $passNueva)) {
                    $response = ['status' => 'success', 'message' => 'Contraseña actualizada'];
                } else {
                    $response['message'] = 'Error al actualizar BD';
                }
            } else {
                $response['message'] = 'Contraseña actual incorrecta';
            }
        }

    } catch (Exception $e) {
        $response['message'] = 'Error: ' . $e->getMessage();
    }

    echo json_encode($response);
    exit;
}

$datos = $usuarioModel->obtenerPorId($id_usuario);
$grupos = $profesorModel->obtenerMisGrupos($id_usuario);

$total_alumnos = 0;
foreach ($grupos as $g) {
    $alumnos = $profesorModel->obtenerAlumnosClase($g['id_clase']);
    $total_alumnos += count($alumnos);
}

$perfil_profesor = [
    'nombre' => $datos['nombre'] . ' ' . $datos['apellido_paterno'] . ' ' . $datos['apellido_materno'],
    'nombre_corto' => $datos['nombre'], 
    'especialidad' => 'Docente Titular',
    'id_empleado' => $datos['identificador'],
    'foto' => !empty($datos['foto']) ? $datos['foto'] : '' 
];

$stats_profesor = [
    'total_grupos' => count($grupos),
    'total_alumnos' => $total_alumnos
];
?>