<?php
// controller/UsuarioAcciones.php

/**
 * UsuarioAcciones
 * Controlador encargado de gestionar las acciones relacionadas con los usuarios.
 * Permite crear, eliminar y listar usuarios, así como la carga masiva desde CSV.
 */
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

// 1. INCLUIR SEGURIDAD 
require_once __DIR__ . '/Security.php';

// 2. VALIDAR PERMISOS
Security::verificarPermisos([1]);
require_once __DIR__ . '/../models/Usuario.php';

try {
    require_once __DIR__ . '/../models/Usuario.php';

    function responder($status, $message)
    {
        echo json_encode(['status' => $status, 'message' => $message]);
        exit();
    }

    if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 1) {
        responder('error', 'No autorizado');
    }

    $model = new Usuario();
    $accion = $_POST['accion'] ?? '';

    // --- ACCIÓN 1: CREAR (MANUAL) ---
    if ($accion == 'crear') {
        if (empty($_POST['identificador']) || empty($_POST['nombre'])) {
            responder('error', 'Faltan datos obligatorios');
        }

        // 1. Lógica para definir si tiene permisos especiales
        $permiso = 0;
        if ($_POST['rol'] == 4 || isset($_POST['es_orientador'])) {
            $permiso = 1;
        }

        $datos = [
            'nombre' => $_POST['nombre'],
            'paterno' => $_POST['paterno'],
            'materno' => $_POST['materno'],
            'identificador' => $_POST['identificador'],
            'rol' => $_POST['rol'],
            'grupo' => $_POST['grupo'],
            'permiso' => $permiso
        ];

        try {
            if ($model->registrar($datos)) {
                responder('success', 'Usuario registrado correctamente');
            }
        } catch (Exception $e) {
            responder('error', 'Error: El identificador ya existe o hay un problema de datos.');
        }
    }

    // --- ACCIÓN 2: ELIMINAR ---
    if ($accion == 'eliminar') {
        $id_eliminar = $_POST['id'] ?? null;
        
        if (!$id_eliminar) {
            responder('error', 'No se proporcionó el ID del usuario a eliminar.');
        }

        try {
            if ($model->eliminar($id_eliminar)) {
                responder('success', 'Usuario eliminado correctamente del sistema.');
            } else {
                responder('error', 'No se pudo eliminar al usuario. Es posible que tenga registros dependientes.');
            }
        } catch (Exception $e) {
            responder('error', 'Error crítico en la base de datos: No se puede eliminar.');
        }
    }
    
    // --- ACCIÓN: RESTABLECER CONTRASEÑA AL IDENTIFICADOR (CURP / CLAVE) ---
    // Solo se recibe el id del usuario. El 'curp' que manda el navegador se IGNORA a propósito:
    // el identificador se lee de la base de datos para que nadie pueda fijar otra contraseña.
    if ($accion == 'restablecer_password_curp') {
        $id_reset = $_POST['id_usuario'] ?? '';

        if ($id_reset === '' || !ctype_digit((string)$id_reset)) {
            responder('error', 'No se indicó el usuario.');
        }

        try {
            if ($model->restablecerPasswordAIdentificador((int)$id_reset)) {
                error_log('Restablecimiento de contraseña: admin ' . $_SESSION['id_usuario'] . ' -> usuario ' . (int)$id_reset);
                responder('success', 'Contraseña restablecida. El usuario deberá cambiarla al iniciar sesión.');
            }
            responder('error', 'No se encontró al usuario.');
        } catch (Throwable $e) {
            error_log('restablecer_password_curp: ' . $e->getMessage());
            responder('error', 'No se pudo restablecer la contraseña.');
        }
    }

    // --- ACCIÓN 3: LISTAR ALUMNOS POR GRUPO ---
    if ($accion == 'listar_por_grupo') {
        $id_grupo = $_POST['id_grupo'] ?? null;
        if (!$id_grupo) {
            echo json_encode([]);
            exit();
        }

        // AQUÍ ESTÁ EL ARREGLO: Si mandamos "NULL" desde el select, buscamos los vacíos
        if ($id_grupo === 'NULL') {
            $db = new Database();
            $conn = $db->getConnection();
            $stmt = $conn->prepare("SELECT * FROM usuarios WHERE id_rol = 3 AND (id_grupo IS NULL OR id_grupo = 0) ORDER BY apellido_paterno ASC");
            $stmt->execute();
            $alumnos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($alumnos);
            exit();
        }

        // Si es un grupo normal, usamos tu modelo normal
        $alumnos = $model->obtenerPorGrupo($id_grupo);
        echo json_encode($alumnos);
        exit();
    }

    // --- ACCIÓN 4: CARGA MASIVA (ACTUALIZAR E INSERTAR) ---
    if ($accion == 'subir_excel') {

        if (!isset($_FILES['archivo_csv']) || $_FILES['archivo_csv']['error'] != 0) {
            throw new Exception('Error al subir el archivo.');
        }

        $archivo = $_FILES['archivo_csv']['tmp_name'];
        $handle = fopen($archivo, "r");
        if ($handle === FALSE) throw new Exception('No se pudo leer el archivo.');

        $db = new Database();
        $conn = $db->getConnection();

        $insertados = 0;
        $actualizados = 0;
        $errores = 0;
        $gruposCreados = 0;
        $fila = 0;

        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            $fila++;
            // PARCHE: ARREGLO DE Ñ Y ACENTOS DE EXCEL ---
            // Detecta si Excel mandó el texto en formato viejo y lo sanitiza a UTF-8
            $data = array_map(function($texto) {
                return mb_convert_encoding($texto, 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');
            }, $data);
            // -----------------------------------------------------
            
            // Validamos que tenga la cantidad correcta de columnas. Si es cabecera, saltamos.
            if (count($data) < 5 || ($fila == 1 && stripos($data[0], 'Nombre') !== false)) {
                continue;
            }

            // ATENCIÓN: Los índices se ajustaron por la nueva columna Folio SAID
            $nombre = trim($data[0]);
            $paterno = trim($data[1]);
            $materno = trim($data[2] ?? '');
            $curp = trim($data[3]);
            $folio_said = trim($data[4] ?? ''); // <-- NUEVO: Atrapamos el Folio SAID
            $rol = (int)trim($data[5]);
            
            $id_grupo = NULL; 

            // Buscamos/creamos grupo 
            if ($rol == 3 && !empty($data[6]) && !empty($data[7]) && !empty($data[8])) {
                $grado_num = trim($data[6]);
                $grupo_letra = strtoupper(trim(str_replace('|', '', $data[7])));
                $turno_input = strtoupper(trim($data[8]));
                $turno = (strpos($turno_input, 'V') !== false) ? 'Vespertino' : 'Matutino';

                try {
                    $stmtGrado = $conn->prepare("SELECT id_grado FROM grados WHERE nombre_grado = :g LIMIT 1");
                    $stmtGrado->execute([':g' => $grado_num]);
                    $resGrado = $stmtGrado->fetch(PDO::FETCH_ASSOC);

                    if ($resGrado) {
                        $id_grado_real = $resGrado['id_grado'];
                        $stmtG = $conn->prepare("SELECT id_grupo FROM grupos WHERE nombre_grupo = :n AND turno = :t AND id_grado = :ig LIMIT 1");
                        $stmtG->execute([':n' => $grupo_letra, ':t' => $turno, ':ig' => $id_grado_real]);
                        $resGrupo = $stmtG->fetch(PDO::FETCH_ASSOC);

                        if ($resGrupo) {
                            $id_grupo = $resGrupo['id_grupo'];
                        } else {
                            $stmtCrear = $conn->prepare("INSERT INTO grupos (nombre_grupo, turno, id_grado) VALUES (:n, :t, :ig)");
                            if ($stmtCrear->execute([':n' => $grupo_letra, ':t' => $turno, ':ig' => $id_grado_real])) {
                                $id_grupo = $conn->lastInsertId();
                                $gruposCreados++;
                            }
                        }
                    }
                } catch (Exception $e) {
                }
            }

            // --- LÓGICA DE UPSERT ---
            try {
                $stmtCheck = $conn->prepare("SELECT id_usuario FROM usuarios WHERE identificador = :id LIMIT 1");
                $stmtCheck->execute([':id' => $curp]);
                $userExists = $stmtCheck->fetch(PDO::FETCH_ASSOC);

                if ($userExists) {
                    // SI EXISTE (Veterano): Solo actualizamos el id_grupo. Su contraseña actual no se toca.
                    $sqlUpdate = "UPDATE usuarios 
                                  SET id_grupo = :grupo 
                                  WHERE id_usuario = :id_u";
                    $conn->prepare($sqlUpdate)->execute([
                        ':grupo' => $id_grupo,
                        ':id_u' => $userExists['id_usuario']
                    ]);
                    $actualizados++;
                } else {
                    // SI NO EXISTE (Nuevo Ingreso):
                    
                    // --- NUEVA LÓGICA DE CONTRASEÑA ---
                    // Si trae Folio SAID en el Excel, esa será su contraseña. Si por algún error viene vacío, usa el CURP por seguridad.
                    $password_inicial = !empty($folio_said) ? $folio_said : $curp;

                    $datosUsuario = [
                        'nombre' => $nombre,
                        'paterno' => $paterno,
                        'materno' => $materno,
                        'identificador' => $curp,
                        'password' => $password_inicial, // <--- Pasamos el Folio SAID como password
                        'rol' => $rol,
                        'grupo' => $id_grupo
                    ];

                    // Llamamos al modelo modificado para registrar
                    $model->registrar($datosUsuario);

                    // Forzamos a 'Pausado' y estampamos el año de ingreso automáticamente
                    $anio_actual = date('Y');
                    $conn->prepare("UPDATE usuarios 
                                    SET estado_inscripcion = 'Pausado', 
                                        anio_ingreso = :anio 
                                    WHERE identificador = :id")
                        ->execute([':anio' => $anio_actual, ':id' => $curp]);

                    $insertados++;
                }
            } catch (Exception $e) {
                $errores++;
            }
        }

        fclose($handle);

        $msg = "<div class='text-start'>";
        $msg .= "<h6>Resumen de Carga:</h6>";
        $msg .= "<ul class='mb-0'>";
        $msg .= "<li><span class='text-success fw-bold'>Nuevos Alumnos:</span> $insertados</li>";
        $msg .= "<li><span class='text-info fw-bold'>Alumnos Actualizados:</span> $actualizados</li>";
        $msg .= "<li><span class='text-primary fw-bold'>Nuevos Grupos Creados:</span> $gruposCreados</li>";
        if ($errores > 0) {
            $msg .= "<li><span class='text-danger fw-bold'>Errores en fila:</span> $errores</li>";
        }
        $msg .= "</ul></div>";

        responder('success', $msg);
    }
} catch (Exception $e) {
    http_response_code(200);
    echo json_encode(['status' => 'error', 'message' => 'Error Crítico: ' . $e->getMessage()]);
    exit();
}

// --- ACCIÓN 5: CAMBIAR GRUPO DE UN ALUMNO ---
if ($accion === 'cambiar_grupo_alumno') {
    $id_alumno = $_POST['id_alumno'] ?? '';
    $id_nuevo_grupo = $_POST['id_grupo'] ?? '';

    if (empty($id_alumno) || empty($id_nuevo_grupo)) {
        echo json_encode(['status' => 'error', 'message' => 'Faltan datos para la transferencia.']);
        exit();
    }

    try {
        $db = new Database();
        $conn = $db->getConnection();

        $stmtCheck = $conn->prepare("SELECT id_grupo FROM usuarios WHERE id_usuario = :id_usuario AND id_rol = 3 LIMIT 1");
        $stmtCheck->execute([':id_usuario' => $id_alumno]);
        $alumno = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if (!$alumno) {
            echo json_encode(['status' => 'error', 'message' => 'Alumno no encontrado.']);
            exit();
        }

        if ($alumno['id_grupo'] == $id_nuevo_grupo) {
            echo json_encode(['status' => 'error', 'message' => 'El alumno ya pertenece a ese grupo y turno.']);
            exit();
        }

        $stmtUpdate = $conn->prepare("UPDATE usuarios SET id_grupo = :nuevo_grupo WHERE id_usuario = :id_usuario");
        $stmtUpdate->execute([
            ':nuevo_grupo' => $id_nuevo_grupo,
            ':id_usuario' => $id_alumno
        ]);

        echo json_encode(['status' => 'success', 'message' => 'Grupo actualizado correctamente.']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Error de BD: ' . $e->getMessage()]);
    }
    exit();
}