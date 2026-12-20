<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/AdminEliminarRegistroController.php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] == 3) {
    echo json_encode(["status" => "error", "message" => "Acceso denegado. Permisos insuficientes."]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_alumno = $_POST['id_alumno'] ?? null;

    if (!$id_alumno) {
        echo json_encode(["status" => "error", "message" => "No se proporcionó el identificador del alumno."]);
        exit();
    }

    try {
        $db = new Database();
        $conn = $db->getConnection();

        $conn->beginTransaction();

        // 1. Obtener el ciclo actual
        $stmtCiclo = $conn->prepare("SELECT valor FROM configuracion_sistema WHERE parametro = 'ciclo_actual'");
        $stmtCiclo->execute();
        $ciclo_actual = $stmtCiclo->fetchColumn();

        // 2. Borrar el registro de la tabla 'reinscripciones' de este ciclo
        $stmtDel = $conn->prepare("DELETE FROM reinscripciones WHERE id_alumno = :id_alumno AND ciclo_escolar = :ciclo");
        $stmtDel->execute([
            ':id_alumno' => $id_alumno,
            ':ciclo' => $ciclo_actual
        ]);

        // 3. LOGICA DE DESCENSO CON FILTRO PARA NUEVO INGRESO:
        $stmtUser = $conn->prepare("
            SELECT u.id_grupo, u.anio_ingreso, g.turno, gr.nombre_grado, g.nombre_grupo 
            FROM usuarios u 
            LEFT JOIN grupos g ON u.id_grupo = g.id_grupo 
            LEFT JOIN grados gr ON g.id_grado = gr.id_grado 
            WHERE u.id_usuario = :id
        ");
        $stmtUser->execute([':id' => $id_alumno]);
        $info_actual = $stmtUser->fetch(PDO::FETCH_ASSOC);

        $id_grupo_anterior = $info_actual['id_grupo'];

        // Extraemos el año de inicio del ciclo actual (Ej: de "2026-2027" saca "2026")
        $anio_ciclo_actual = intval(substr($ciclo_actual, 0, 4));
        $anio_ingreso = intval($info_actual['anio_ingreso']);

        // FILTRO PROTECTOR: 
        // Solo aplicamos descenso si es VETERANO (su año de ingreso es menor al ciclo actual).
        // Si es de NUEVO INGRESO (ingresó este mismo año), se queda en su grupo de 1er grado intacto.
        if ($anio_ingreso > 0 && $anio_ingreso < $anio_ciclo_actual) {

            if (!empty($info_actual['nombre_grado']) && intval($info_actual['nombre_grado']) > 1) {
                $grado_anterior_num = intval($info_actual['nombre_grado']) - 1;

                // Buscamos el ID del grado anterior
                $stmtGradoAnt = $conn->prepare("SELECT id_grado FROM grados WHERE nombre_grado = :num");
                $stmtGradoAnt->execute([':num' => strval($grado_anterior_num)]);
                $gradoAnt = $stmtGradoAnt->fetch(PDO::FETCH_ASSOC);

                if ($gradoAnt) {
                    $stmtBuscaGrupoAnt = $conn->prepare("SELECT id_grupo FROM grupos WHERE nombre_grupo = :letra AND turno = :turno AND id_grado = :id_grado");
                    $stmtBuscaGrupoAnt->execute([
                        ':letra' => $info_actual['nombre_grupo'],
                        ':turno' => $info_actual['turno'],
                        ':id_grado' => $gradoAnt['id_grado']
                    ]);
                    $grupoAntExistente = $stmtBuscaGrupoAnt->fetch(PDO::FETCH_ASSOC);

                    if ($grupoAntExistente) {
                        $id_grupo_anterior = $grupoAntExistente['id_grupo'];
                    }
                }
            }
        }

        // 4. Actualizar al alumno: Regresa a "Pausado" Y desciende al grupo que le correspondía
        $stmtUpdate = $conn->prepare("UPDATE usuarios SET estado_inscripcion = 'Pausado', id_grupo = :id_grupo WHERE id_usuario = :id_alumno");
        $stmtUpdate->execute([
            ':id_grupo' => $id_grupo_anterior,
            ':id_alumno' => $id_alumno
        ]);

        $conn->commit();

        echo json_encode([
            "status" => "success",
            "message" => "El registro fue eliminado. El alumno descendió a su grupo previo y pasó a estado 'Pausado'."
        ]);
    } catch (PDOException $e) {
        if (isset($conn) && $conn->inTransaction()) {
            $conn->rollBack();
        }
        echo json_encode(["status" => "error", "message" => "Error de base de datos: " . $e->getMessage()]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Método de solicitud no permitido."]);
}
