<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/AdminCicloController.php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

// Verificación de seguridad: Solo usuarios logueados y administradores
if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] == 3) {
    echo json_encode(["status" => "error", "message" => "Acceso denegado. Sesión inválida o sin permisos."]);
    exit();
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    $metodo = $_SERVER['REQUEST_METHOD'];

    // ==============================================================
    // PETICIÓN GET: Leer el ciclo actual de la base de datos
    // ==============================================================
    if ($metodo === 'GET') {
        $stmt = $conn->prepare("SELECT valor FROM configuracion_sistema WHERE parametro = 'ciclo_actual'");
        $stmt->execute();
        $ciclo = $stmt->fetchColumn();
        
        echo json_encode(["status" => "success", "ciclo" => $ciclo]);
        exit();
    } 
    
    // ==============================================================
    // PETICIÓN POST: Ejecutar el Cierre de Ciclo y Actualizar Fechas
    // ==============================================================
    elseif ($metodo === 'POST') {
        $nuevo_ciclo = $_POST['nuevo_ciclo'] ?? '';
        $fecha_inicio = $_POST['fecha_inicio'] ?? '';
        $fecha_fin = $_POST['fecha_fin'] ?? '';
        
        if (empty($nuevo_ciclo) || empty($fecha_inicio) || empty($fecha_fin)) {
            echo json_encode(["status" => "error", "message" => "Todos los campos son obligatorios."]);
            exit();
        }

        // Iniciamos la transacción PDO
        $conn->beginTransaction();

        // 1. Actualizamos el ciclo escolar actual
        $stmtConfig = $conn->prepare("UPDATE configuracion_sistema SET valor = :ciclo WHERE parametro = 'ciclo_actual'");
        $stmtConfig->execute([':ciclo' => $nuevo_ciclo]);

        // 2. Actualizamos la fecha de inicio del periodo
        $stmtIni = $conn->prepare("UPDATE configuracion_sistema SET valor = :f_ini WHERE parametro = 'fecha_inicio'");
        $stmtIni->execute([':f_ini' => $fecha_inicio]);

        // 3. Actualizamos la fecha de fin del periodo
        $stmtFin = $conn->prepare("UPDATE configuracion_sistema SET valor = :f_fin WHERE parametro = 'fecha_fin'");
        $stmtFin->execute([':f_fin' => $fecha_fin]);

        // 4. FORZAR EL PROCESO A ABIERTO: Aseguramos que el switch se ponga en abierto al iniciar ciclo
        $stmtProc = $conn->prepare("UPDATE configuracion_sistema SET valor = 'abierto' WHERE parametro = 'proceso_reinscripcion'");
        $stmtProc->execute();

        // 5. Pasamos a todos los alumnos (rol 3) a "Pausado" para su reinscripción
        $stmtAlumnos = $conn->prepare("UPDATE usuarios SET estado_inscripcion = 'Pausado' WHERE id_rol = 3");
        $stmtAlumnos->execute();

        // Confirmamos los cambios
        $conn->commit();
        
        echo json_encode([
            "status" => "success", 
            "message" => "El ciclo cambió a " . $nuevo_ciclo . " y el proceso se abrió correctamente."
        ]);
        exit();
    }

} catch (PDOException $e) {
    // Si algo falla, deshacemos todos los cambios con rollBack
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(["status" => "error", "message" => "Error de base de datos (PDO): " . $e->getMessage()]);
} catch (Exception $e) {
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(["status" => "error", "message" => "Error general: " . $e->getMessage()]);
}
?>