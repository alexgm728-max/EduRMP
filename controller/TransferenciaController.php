<?php
require_once __DIR__ . '/../config/seguridad.php';
session_start();

// Validar que sea administrador (Rol 1)
if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 1) {
    header("Location: ../../login.php"); 
    exit();
}

// Excelente uso de __DIR__ para asegurar la ruta
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 1. CORRECCIÓN: El input del formulario HTML se llama 'identificador_alumno'
    $identificador = strtoupper(trim($_POST['identificador_alumno']));
    $id_nuevo_grupo = $_POST['id_nuevo_grupo'];

    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // 2. CORRECCIÓN: Ajustamos la consulta para traer el apellido paterno
        // y buscar estrictamente en la columna 'identificador'
        $stmtCheck = $conn->prepare("SELECT id_usuario, id_grupo, nombre, apellido_paterno FROM usuarios WHERE identificador = :id AND id_rol = 3 LIMIT 1");
        $stmtCheck->execute([':id' => $identificador]);
        $alumno = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if (!$alumno) {
            echo "Error: No se encontró ningún alumno válido para transferir con ese identificador.";
            exit();
        }

        // 3. Verificamos que no lo estén moviendo al mismo grupo donde ya está
        if ($alumno['id_grupo'] == $id_nuevo_grupo) {
            echo "Aviso: El alumno ya pertenece a ese grupo y turno. No se realizaron cambios.";
            exit();
        }

        // 4. Ejecutamos la transferencia
        $stmtUpdate = $conn->prepare("UPDATE usuarios SET id_grupo = :nuevo_grupo WHERE id_usuario = :id_usuario");
        $stmtUpdate->execute([
            ':nuevo_grupo' => $id_nuevo_grupo,
            ':id_usuario'  => $alumno['id_usuario']
        ]);

        // Armamos el nombre completo para el mensaje de éxito
        $nombre_completo = trim($alumno['nombre'] . ' ' . $alumno['apellido_paterno']);

        // 5. Redirigir de vuelta (Ajusta los ../ según la ubicación de tu archivo)
        header("Location: ../views/admin/transferencia_grupos.php?status=success&nombre=" . urlencode($nombre_completo));
        exit();

    } catch (PDOException $e) {
        echo "Error crítico en BD: " . $e->getMessage();
    }
}
?>