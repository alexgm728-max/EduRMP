<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/AlumnoReinscripcionController.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 3) {
    echo json_encode(["status" => "error", "message" => "Sesión inválida o no autorizada."]);
    exit();
}

require_once __DIR__ . '/../config/db.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    $conn->beginTransaction();

    $id_alumno = $_SESSION['id_usuario'];
    
    // Consultar el ciclo escolar vigente desde la configuración global
    $stmtCiclo = $conn->prepare("SELECT valor FROM configuracion_sistema WHERE parametro = 'ciclo_actual'");
    $stmtCiclo->execute();
    $ciclo_escolar = $stmtCiclo->fetchColumn();

    // ==========================================
    // 1. VERIFICAR SI YA EXISTE UN REGISTRO PREVIO (Prevenir duplicados)
    // ==========================================
    $stmtCheck = $conn->prepare("SELECT id_reinscripcion, id_domicilio FROM reinscripciones WHERE id_alumno = :id AND ciclo_escolar = :ciclo");
    $stmtCheck->execute([':id' => $id_alumno, ':ciclo' => $ciclo_escolar]);
    $registro_previo = $stmtCheck->fetch(PDO::FETCH_ASSOC);

    // ==========================================
    // 2. GUARDAR O ACTUALIZAR DOMICILIO
    // ==========================================
    if ($registro_previo && !empty($registro_previo['id_domicilio'])) {
        $id_domicilio = $registro_previo['id_domicilio'];
        $sql_dom = "UPDATE domicilios SET calle=:calle, num_ext=:num_ext, num_int=:num_int, cp=:cp, colonia=:colonia, entidad_federativa=:entidad_federativa, municipio=:municipio, entre_calles=:entre_calles, referencia=:referencia WHERE id_domicilio=:id_domicilio";
        $stmt_dom = $conn->prepare($sql_dom);
        $stmt_dom->execute([
            ':calle' => $_POST['calle'],
            ':num_ext' => $_POST['num_ext'],
            ':num_int' => $_POST['num_int'] ?: null,
            ':cp' => $_POST['cp'],
            ':colonia' => $_POST['colonia'],
            ':entidad_federativa' => $_POST['entidad_federativa'],
            ':municipio' => $_POST['municipio'],
            ':entre_calles' => $_POST['entre_calles'],
            ':referencia' => $_POST['referencia'],
            ':id_domicilio' => $id_domicilio
        ]);
    } else {
        $sql_dom = "INSERT INTO domicilios (calle, num_ext, num_int, cp, colonia, entidad_federativa, municipio, entre_calles, referencia) VALUES (:calle, :num_ext, :num_int, :cp, :colonia, :entidad_federativa, :municipio, :entre_calles, :referencia)";
        $stmt_dom = $conn->prepare($sql_dom);
        $stmt_dom->execute([
            ':calle' => $_POST['calle'],
            ':num_ext' => $_POST['num_ext'],
            ':num_int' => $_POST['num_int'] ?: null,
            ':cp' => $_POST['cp'],
            ':colonia' => $_POST['colonia'],
            ':entidad_federativa' => $_POST['entidad_federativa'],
            ':municipio' => $_POST['municipio'],
            ':entre_calles' => $_POST['entre_calles'],
            ':referencia' => $_POST['referencia']
        ]);
        $id_domicilio = $conn->lastInsertId();
    }

    // ==========================================
    // 3. GUARDAR O ACTUALIZAR REINSCRIPCIÓN
    // ==========================================
    $folio_said = $_POST['folio_said'] ?? null;
    $promedio_primaria = $_POST['promedio_primaria'] ?? null;
    $acepto_aviso_privacidad = isset($_POST['acepto_aviso_privacidad']) ? 1 : 0;
    $fecha_aceptacion = date('Y-m-d H:i:s');

    $params_re = [
        ':fecha_nacimiento' => $_POST['fecha_nacimiento'],
        ':sexo' => $_POST['sexo'],
        ':entidad_nacimiento' => $_POST['entidad_nacimiento'],
        ':escuela_procedencia' => $_POST['escuela_procedencia'],
        ':correo_avisos' => $_POST['correo_avisos'],
        ':tipo_sangre' => $_POST['tipo_sangre'],
        ':estatura' => $_POST['estatura'],
        ':peso' => $_POST['peso'],
        ':usa_lentes' => $_POST['usa_lentes'],
        ':zapatos_ortopedicos' => $_POST['zapatos_ortopedicos'],
        ':alergia_si' => $_POST['alergia_si'],
        ':alergia_desc' => ($_POST['alergia_si'] == 1) ? $_POST['alergia_desc'] : null,
        ':enfermedad_si' => $_POST['enfermedad_si'],
        ':enfermedad_desc' => ($_POST['enfermedad_si'] == 1) ? $_POST['enfermedad_desc'] : null,
        ':personas_casa' => $_POST['personas_casa'],
        ':vive_con' => $_POST['vive_con'],
        ':sosten_economico' => $_POST['sosten_economico'],
        ':extranjero_pais' => $_POST['extranjero_pais'] ?: null,
        ':extranjero_estado' => $_POST['extranjero_estado'] ?: null,
        ':extranjero_condado' => $_POST['extranjero_condado'] ?: null,
        ':rec_pc' => isset($_POST['rec_pc']) ? 1 : 0,
        ':rec_tablet' => isset($_POST['rec_tablet']) ? 1 : 0,
        ':rec_internet_casa' => isset($_POST['rec_internet_casa']) ? 1 : 0,
        ':rec_internet_celular' => isset($_POST['rec_internet_celular']) ? 1 : 0,
        ':rec_tv_paga' => isset($_POST['rec_tv_paga']) ? 1 : 0,
        ':rec_tv_abierta' => isset($_POST['rec_tv_abierta']) ? 1 : 0,
        ':rec_radio' => isset($_POST['rec_radio']) ? 1 : 0,
        ':barrera_aprendizaje' => $_POST['barrera_aprendizaje'],
        ':barrera_especificar' => ($_POST['barrera_aprendizaje'] === 'Otra') ? $_POST['barrera_especificar'] : null,
        ':folio_said' => $folio_said,
        ':promedio_primaria' => $promedio_primaria,
        ':acepto_aviso_privacidad' => $acepto_aviso_privacidad,
        ':fecha_aceptacion' => $fecha_aceptacion
    ];

    if ($registro_previo) {
        $sql_re = "UPDATE reinscripciones SET fecha_nacimiento=:fecha_nacimiento, sexo=:sexo, entidad_nacimiento=:entidad_nacimiento, escuela_procedencia=:escuela_procedencia, correo_avisos=:correo_avisos, tipo_sangre=:tipo_sangre, estatura=:estatura, peso=:peso, usa_lentes=:usa_lentes, zapatos_ortopedicos=:zapatos_ortopedicos, alergia_si=:alergia_si, alergia_desc=:alergia_desc, enfermedad_si=:enfermedad_si, enfermedad_desc=:enfermedad_desc, personas_casa=:personas_casa, vive_con=:vive_con, sosten_economico=:sosten_economico, extranjero_pais=:extranjero_pais, extranjero_estado=:extranjero_estado, extranjero_condado=:extranjero_condado, rec_pc=:rec_pc, rec_tablet=:rec_tablet, rec_internet_casa=:rec_internet_casa, rec_internet_celular=:rec_internet_celular, rec_tv_paga=:rec_tv_paga, rec_tv_abierta=:rec_tv_abierta, rec_radio=:rec_radio, barrera_aprendizaje=:barrera_aprendizaje, barrera_especificar=:barrera_especificar, folio_said=:folio_said, promedio_primaria=:promedio_primaria, acepto_aviso_privacidad=:acepto_aviso_privacidad, fecha_aceptacion=:fecha_aceptacion WHERE id_reinscripcion = :id_re";
        $params_re[':id_re'] = $registro_previo['id_reinscripcion'];
        $stmt_re = $conn->prepare($sql_re);
        $stmt_re->execute($params_re);
    } else {
        $sql_re = "INSERT INTO reinscripciones (
            id_alumno, ciclo_escolar, fecha_nacimiento, sexo, entidad_nacimiento, escuela_procedencia, 
            correo_avisos, tipo_sangre, estatura, peso, usa_lentes, zapatos_ortopedicos, alergia_si, 
            alergia_desc, enfermedad_si, enfermedad_desc, personas_casa, vive_con, sosten_economico, 
            extranjero_pais, extranjero_estado, extranjero_condado, rec_pc, rec_tablet, rec_internet_casa, 
            rec_internet_celular, rec_tv_paga, rec_tv_abierta, rec_radio, barrera_aprendizaje, 
            barrera_especificar, folio_said, promedio_primaria, id_domicilio, acepto_aviso_privacidad, fecha_aceptacion
        ) VALUES (
            :id_alumno, :ciclo_escolar, :fecha_nacimiento, :sexo, :entidad_nacimiento, :escuela_procedencia, 
            :correo_avisos, :tipo_sangre, :estatura, :peso, :usa_lentes, :zapatos_ortopedicos, :alergia_si, 
            :alergia_desc, :enfermedad_si, :enfermedad_desc, :personas_casa, :vive_con, :sosten_economico, 
            :extranjero_pais, :extranjero_estado, :extranjero_condado, :rec_pc, :rec_tablet, :rec_internet_casa, 
            :rec_internet_celular, :rec_tv_paga, :rec_tv_abierta, :rec_radio, :barrera_aprendizaje, 
            :barrera_especificar, :folio_said, :promedio_primaria, :id_domicilio, :acepto_aviso_privacidad, :fecha_aceptacion
        )";
        $params_re[':id_alumno'] = $id_alumno;
        $params_re[':ciclo_escolar'] = $ciclo_escolar;
        $params_re[':id_domicilio'] = $id_domicilio;
        $stmt_re = $conn->prepare($sql_re);
        $stmt_re->execute($params_re);
    }

    // ==========================================
    // 4. TUTORES
    // ==========================================
    $stmtDelTutores = $conn->prepare("DELETE FROM tutores WHERE id_alumno = :id");
    $stmtDelTutores->execute([':id' => $id_alumno]);

    // Insertar Tutor 1
    $sql_t1 = "INSERT INTO tutores (id_alumno, tipo_tutor, nombre, apellidos, parentesco, fecha_nacimiento, curp, nacionalidad, nivel_estudios, ocupacion, estado_civil, telefono, correo, mismo_domicilio, es_responsable, recoge_menor) VALUES (:id_alumno, 'Tutor1', :nombre, :apellidos, :parentesco, :fecha_nacimiento, :curp, :nacionalidad, :nivel_estudios, :ocupacion, :estado_civil, :telefono, :correo, :mismo_domicilio, :es_responsable, :recoge_menor)";
    $stmt_t1 = $conn->prepare($sql_t1);
    $stmt_t1->execute([
        ':id_alumno' => $id_alumno,
        ':nombre' => $_POST['t1_nombre'],
        ':apellidos' => $_POST['t1_apellido1'] . ' ' . $_POST['t1_apellido2'],
        ':parentesco' => $_POST['t1_parentesco'],
        ':fecha_nacimiento' => $_POST['t1_fecha_nacimiento'],
        ':curp' => strtoupper($_POST['t1_curp']),
        ':nacionalidad' => $_POST['t1_nacionalidad'],
        ':nivel_estudios' => $_POST['t1_nivel_estudios'],
        ':ocupacion' => $_POST['t1_ocupacion'],
        ':estado_civil' => $_POST['t1_estado_civil'],
        ':telefono' => $_POST['t1_telefono'],
        ':correo' => $_POST['t1_correo'],
        ':mismo_domicilio' => $_POST['t1_mismo_domicilio'],
        ':es_responsable' => $_POST['t1_es_responsable'],
        ':recoge_menor' => $_POST['t1_recoge_menor']
    ]);

    // Insertar Tutor 2
    $sql_t2 = "INSERT INTO tutores (id_alumno, tipo_tutor, nombre, apellidos, parentesco, fecha_nacimiento, curp, nacionalidad, nivel_estudios, ocupacion, estado_civil, telefono, telefono_alt, correo, mismo_domicilio, es_responsable, recoge_menor) VALUES (:id_alumno, 'Tutor2', :nombre, :apellidos, :parentesco, :fecha_nacimiento, :curp, :nacionalidad, :nivel_estudios, :ocupacion, :estado_civil, :telefono, :telefono_alt, :correo, :mismo_domicilio, :es_responsable, :recoge_menor)";
    $stmt_t2 = $conn->prepare($sql_t2);
    $stmt_t2->execute([
        ':id_alumno' => $id_alumno,
        ':nombre' => $_POST['t2_nombre'],
        ':apellidos' => $_POST['t2_apellido1'] . ' ' . $_POST['t2_apellido2'],
        ':parentesco' => $_POST['t2_parentesco'] ?: null,
        ':fecha_nacimiento' => $_POST['t2_fecha_nacimiento'] ?: null,
        ':curp' => $_POST['t2_curp'] ? strtoupper($_POST['t2_curp']) : null,
        ':nacionalidad' => $_POST['t2_nacionalidad'] ?: null,
        ':nivel_estudios' => $_POST['t2_nivel_estudios'] ?: null,
        ':ocupacion' => $_POST['t2_ocupacion'] ?: null,
        ':estado_civil' => $_POST['t2_estado_civil'] ?: null,
        ':telefono' => $_POST['t2_telefono'] ?: null,
        ':telefono_alt' => $_POST['t2_telefono_alt'] ?: null,
        ':correo' => $_POST['t2_correo'] ?: null,
        ':mismo_domicilio' => $_POST['t2_mismo_domicilio'] ?? 1,
        ':es_responsable' => $_POST['t2_es_responsable'] ?? 0,
        ':recoge_menor' => $_POST['t2_recoge_menor'] ?? 0
    ]);

    // ==========================================
    // 5. CONFIRMAR LUGAR (NUEVA LÓGICA ULTRA-RÁPIDA)
    // ==========================================
    // Simplemente lo pasamos a "Activo" en el grupo que ya tiene asignado
    $sql_update_user = "UPDATE usuarios SET estado_inscripcion = 'Activo' WHERE id_usuario = :id_alumno";
    $stmt_update_user = $conn->prepare($sql_update_user);
    $stmt_update_user->execute([':id_alumno' => $id_alumno]);

    // Actualizamos las variables de sesión para que su Dashboard funcione de inmediato
    $_SESSION['estado_inscripcion'] = 'Activo';
    
    $stmtTraerGrupo = $conn->prepare("SELECT id_grupo FROM usuarios WHERE id_usuario = :id");
    $stmtTraerGrupo->execute([':id' => $id_alumno]);
    $id_grupo_actual = $stmtTraerGrupo->fetchColumn();
    if ($id_grupo_actual) {
        $_SESSION['id_grupo'] = $id_grupo_actual;
    }

    $conn->commit();

    echo json_encode(["status" => "success", "message" => "Reinscripción guardada correctamente."]);

} catch (PDOException $e) {
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(["status" => "error", "message" => "Error interno en el servidor: " . $e->getMessage()]);
} catch (Exception $e) {
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(["status" => "error", "message" => "Error inesperado: " . $e->getMessage()]);
}