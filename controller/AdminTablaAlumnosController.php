<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/AdminTablaAlumnosController.php
session_start();

// 1. Evitar que errores o advertencias (warnings) se impriman y rompan el JSON
ini_set('display_errors', 0);
error_reporting(0);

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';

// Verificación de seguridad
if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] == 3) {
    echo json_encode(["status" => "error", "message" => "Acceso denegado."]);
    exit();
}

try {
    $db = new Database();
    $conn = $db->getConnection();

    // 1. Obtener los grupos para el Select del Excel
    $stmtGrupos = $conn->prepare("
        SELECT g.id_grupo, g.nombre_grupo, g.turno, gr.nombre_grado 
        FROM grupos g
        INNER JOIN grados gr ON g.id_grado = gr.id_grado
        ORDER BY gr.nombre_grado ASC, g.nombre_grupo ASC
    ");
    $stmtGrupos->execute();
    $grupos = $stmtGrupos->fetchAll(PDO::FETCH_ASSOC);

    // ==========================================
    // 2. CONSTRUIR FILTROS DINÁMICOS (LÓGICA MEJORADA)
    // ==========================================
    $whereClause = "WHERE u.id_rol = 3";
    $params = [];
    $filtro_activo = false;

    // Limpiamos los datos que llegan
    $buscar = !empty($_GET['buscar']) ? trim($_GET['buscar']) : '';
    $turno = !empty($_GET['turno']) ? trim($_GET['turno']) : '';
    $id_grupo = !empty($_GET['id_grupo']) ? $_GET['id_grupo'] : '';

    // CASO A: Búsqueda por texto (CURP o Nombre) -> Busca en toda la BD
    if ($buscar !== '') {
        $whereClause .= " AND (u.identificador LIKE :buscar OR u.nombre LIKE :buscar OR u.apellido_paterno LIKE :buscar OR u.apellido_materno LIKE :buscar)";
        $params[':buscar'] = '%' . $buscar . '%';
        $filtro_activo = true;

        // Si además el usuario dejó un turno o grupo seleccionado, se lo sumamos
        if ($turno !== '') {
            $whereClause .= " AND g.turno = :turno";
            $params[':turno'] = $turno;
        }
        if ($id_grupo !== '') {
            if ($id_grupo === 'sin_asignar') {
                $whereClause .= " AND u.id_grupo IS NULL";
            } else {
                $whereClause .= " AND u.id_grupo = :id_grupo";
                $params[':id_grupo'] = $id_grupo;
            }
        }
    }
    // CASO B: No hay texto, pero SÍ seleccionó un Grupo específico
    else if ($id_grupo !== '') {
        if ($id_grupo === 'sin_asignar') {
            $whereClause .= " AND u.id_grupo IS NULL";
        } else {
            $whereClause .= " AND u.id_grupo = :id_grupo";
            $params[':id_grupo'] = $id_grupo;
        }

        // El grupo ya pertenece a un turno, pero lo agregamos por seguridad
        if ($turno !== '') {
            $whereClause .= " AND g.turno = :turno";
            $params[':turno'] = $turno;
        }
        $filtro_activo = true;
    }
    // CASO C: Solo seleccionó Turno (o no seleccionó nada) -> IGNORAR
    else {
        // Al dejar $filtro_activo en false, la tabla devolverá el mensaje de "Usa los filtros..."
        $filtro_activo = false;
    }

    // ==========================================
    // 3. OBTENER LA SÁBANA DE ALUMNOS (SOLO SI HAY FILTRO)
    // ==========================================
    $alumnos = []; // Por defecto, vacío para no cargar 1000 registros de golpe

    if ($filtro_activo) {
        $sqlAlumnos = "
            SELECT 
                u.id_usuario, 
                u.identificador AS curp, 
                CONCAT(u.apellido_paterno, ' ', IFNULL(u.apellido_materno, ''), ' ', u.nombre) AS nombre_completo,
                u.estado_inscripcion, 
                gr.nombre_grado, 
                g.nombre_grupo, 
                g.turno
            FROM usuarios u
            LEFT JOIN grupos g ON u.id_grupo = g.id_grupo
            LEFT JOIN grados gr ON g.id_grado = gr.id_grado
            $whereClause
            ORDER BY gr.nombre_grado ASC, g.nombre_grupo ASC, u.apellido_paterno ASC
        ";

        $stmtAlumnos = $conn->prepare($sqlAlumnos);
        $stmtAlumnos->execute($params);
        $alumnos = $stmtAlumnos->fetchAll(PDO::FETCH_ASSOC);
    }

    // 4. LIMPIEZA FINAL Y ENVÍO DEL JSON
    if (ob_get_length()) ob_clean();

    echo json_encode([
        "status" => "success",
        "grupos" => $grupos,
        "alumnos" => $alumnos,
        "filtro_activo" => $filtro_activo // Le decimos al JS si se aplicó un filtro
    ]);
    exit();
} catch (PDOException $e) {
    if (ob_get_length()) {
        ob_clean();
    }
    echo json_encode(["status" => "error", "message" => "Error de base de datos: " . $e->getMessage()]);
    exit();
}

// ¡MUY IMPORTANTE! En archivos PHP puros que devuelven JSON, 
// NO DEBES PONER la etiqueta de cierre "
?>" al final.
// Déjalo así, vacío.