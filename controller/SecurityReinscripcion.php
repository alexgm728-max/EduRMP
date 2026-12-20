<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/SecurityReinscripcion.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function verificarReinscripcion()
{
    // Si no es alumno, salimos
    if (!isset($_SESSION['id_rol']) || $_SESSION['id_rol'] != 3) return;

    require_once __DIR__ . '/../config/db.php';
    $db = new Database();
    $conn = $db->getConnection();

    $id_alumno = $_SESSION['id_usuario'];

    // 1. Obtener el estado del alumno
    $stmt = $conn->prepare("SELECT estado_inscripcion FROM usuarios WHERE id_usuario = :id");
    $stmt->execute([':id' => $id_alumno]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) return;

    // 2. Consultar las fechas oficiales desde configuracion_sistema
    $stmtConfig = $conn->prepare("SELECT parametro, valor FROM configuracion_sistema WHERE parametro IN ('fecha_inicio', 'fecha_fin')");
    $stmtConfig->execute();
    $configs = $stmtConfig->fetchAll(PDO::FETCH_KEY_PAIR);

    $fecha_inicio = $configs['fecha_inicio'];
    $fecha_fin = $configs['fecha_fin'];

    $stmtProceso = $conn->prepare("SELECT valor FROM configuracion_sistema WHERE parametro = 'proceso_reinscripcion'");
    $stmtProceso->execute();
    $inscripcion_abierta =$stmtProceso->fetchColumn(); // 'abierto' o 'cerrado'

    // 3. Validar si HOY estamos dentro del rango de fechas oficial
    $hoy = date('Y-m-d');
    $periodo_abierto = ($hoy >= $fecha_inicio && $hoy <= $fecha_fin);

    // 4. LÓGICA DE ACCESO SI EL ALUMNO ESTÁ PAUSADO
    if ($usuario['estado_inscripcion'] == 'Pausado') {
        $archivo_actual = basename($_SERVER['PHP_SELF']);

        // SI EL PERIODO ESTÁ ABIERTO POR FECHAS: Lo mandamos al wizard
        if ($periodo_abierto && $inscripcion_abierta === 'abierto') {
            if ($archivo_actual !== 'wizard_reinscripcion.php') {
                header("Location: ../alumnos/wizard_reinscripcion.php");
             
                exit();
            }
        } else {
            // SI EL PERIODO YA CERRÓ POR FECHAS: No puede llenar formularios
            if ($archivo_actual === 'wizard_reinscripcion.php') {
                header("Location: ../alumnos/dashboard.php?error=periodo_cerrado");
                exit();
            }
        }
    }
}
