<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/buscar_alumno_ajax.php
session_start();
header('Content-Type: application/json'); // Forzamos a que siempre responda JSON

// 1. Validar sesión
if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 1) {
    echo json_encode(['status' => 'error', 'message' => 'Sesión perdida o sin permisos de Administrador.']);
    exit();
}

require_once '../config/db.php';

if (isset($_POST['identificador'])) {
    $identificador = strtoupper(trim($_POST['identificador']));

    try {
        $db = new Database();
        $conn = $db->getConnection();

        $stmt = $conn->prepare("
            SELECT u.nombre, u.apellido_paterno, u.apellido_materno, g.nombre_grupo, gr.nombre_grado, g.turno, u.id_rol 
            FROM usuarios u
            LEFT JOIN grupos g ON u.id_grupo = g.id_grupo
            LEFT JOIN grados gr ON g.id_grado = gr.id_grado
            WHERE u.identificador = :id 
            LIMIT 1
        ");
        
        $stmt->execute([':id' => $identificador]);
        $alumno = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($alumno) {
            if ($alumno['id_rol'] != 3) {
                echo json_encode(['status' => 'error', 'message' => 'El usuario es Rol ' . $alumno['id_rol'] . ' (No es alumno)']);
                exit();
            }

            $nombre_completo = trim($alumno['nombre'] . ' ' . $alumno['apellido_paterno'] . ' ' . $alumno['apellido_materno']);
            $grupo_actual = "Sin grupo asignado";
            
            if ($alumno['nombre_grado']) {
                $grupo_actual = $alumno['nombre_grado'] . '° "' . $alumno['nombre_grupo'] . '" - ' . $alumno['turno'];
            }

            echo json_encode([
                'status' => 'success', 
                'nombre' => $nombre_completo,
                'grupo_actual' => $grupo_actual
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'La CURP no existe en la base de datos.']);
        }
    } catch (PDOException $e) {
        // AQUÍ ATRAPAMOS CUALQUIER FALLO DE BASE DE DATOS
        echo json_encode(['status' => 'error', 'message' => 'Fallo SQL: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'El servidor no recibió ninguna CURP.']);
}
?>