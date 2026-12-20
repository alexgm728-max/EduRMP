<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/ClaseAcciones.php
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);
session_start();

try {
    // 1. Validar rutas de inclusión (ajusta si tus carpetas son diferentes)
    if (!file_exists(__DIR__ . '/../models/Clase.php')) {
        throw new Exception("No se encuentra el modelo Clase.php");
    }
    require_once __DIR__ . '/../models/Clase.php';
    
    function responder($status, $message) {
        echo json_encode(['status' => $status, 'message' => $message]);
        exit();
    }

    // 2. Seguridad
    if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 1) {
        responder('error', 'No autorizado o sesión caducada.');
    }

    $model = new Clase();
    $accion = $_POST['accion'] ?? '';

    // --- ACCIÓN: CREAR MANUAL ---
    if ($accion == 'crear_manual') {
        $id_materia = $_POST['id_materia'] ?? '';
        $id_profesor = $_POST['id_profesor'] ?? '';
        $id_grupo = $_POST['id_grupo'] ?? '';
        $icono = $_POST['icono'] ?? 'fa-chalkboard';
        $color = $_POST['color'] ?? 'primary';

        if(empty($id_materia) || empty($id_profesor) || empty($id_grupo)){
            responder('error', 'Faltan datos obligatorios (Materia, Profesor o Grupo).');
        }

        $datos = [
            'id_profesor' => $id_profesor,
            'id_materia' => $id_materia,
            'id_grupo' => $id_grupo,
            'icono' => $icono,
            'color' => $color
        ];

        if ($model->asignar($datos)) {
            responder('success', 'Clase creada correctamente');
        } else {
            responder('error', 'No se pudo crear (Posible duplicado).');
        }
    }

if ($accion == 'subir_excel_clases') {
        
        if (!isset($_FILES['archivo_csv']) || $_FILES['archivo_csv']['error'] != 0) {
            throw new Exception('Error al subir archivo.');
        }

        $handle = fopen($_FILES['archivo_csv']['tmp_name'], "r");
        if ($handle === FALSE) throw new Exception('No se pudo leer el CSV.');

        $db = new Database();
        $conn = $db->getConnection();
        $insertados = 0;
        $errores = 0;
        $materiasNuevas = 0;
        $fila = 0;

        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            $fila++;
            if (count($data) < 5 || ($fila == 1 && stripos($data[0], 'Profesor') !== false)) {
                continue;
            }

            $dato_profe = trim($data[0]); 
            $nombre_materia = trim($data[1]);
            $grado_num = trim($data[2]);
            $grupo_letra = strtoupper(trim(str_replace('|','',$data[3])));
            $turno_input = strtoupper(trim($data[4]));
            $turno = (strpos($turno_input, 'V') !== false) ? 'Vespertino' : 'Matutino';

            try {
                // 1. Profesor
                $id_profesor = $model->obtenerIdProfesor($dato_profe);
                if (!$id_profesor) $id_profesor = $model->obtenerIdProfesorPorNombre($dato_profe);
                if (!$id_profesor) { $errores++; continue; }

                // 2. Materia
                $checkMat = $conn->prepare("SELECT id_materia FROM materias WHERE nombre_materia = ?");
                $checkMat->execute([$nombre_materia]);
                if($checkMat->rowCount() == 0) $materiasNuevas++;
                $id_materia = $model->obtenerIdMateria($nombre_materia);
                
                // 3. LÓGICA DE GRADO Y GRUPO MEJORADA
                $id_grupo = null;
                $id_grado_real = null;
                $stmtGrado = $conn->prepare("SELECT id_grado FROM grados WHERE nombre_grado = :g LIMIT 1");
                $stmtGrado->execute([':g' => $grado_num]);
                $resGrado = $stmtGrado->fetch(PDO::FETCH_ASSOC);

                if ($resGrado) {
                    $id_grado_real = $resGrado['id_grado'];
                } else {
                    $stmtCrearGrado = $conn->prepare("INSERT INTO grados (nombre_grado) VALUES (:g)");
                    if ($stmtCrearGrado->execute([':g' => $grado_num])) {
                        $id_grado_real = $conn->lastInsertId();
                    } else {
                        $errores++; continue;
                    }
                }

                // B. Resolver ID del Grupo (Usando el ID de Grado seguro)
                if ($id_grado_real) {
                    $stmtG = $conn->prepare("SELECT id_grupo FROM grupos WHERE nombre_grupo = :n AND turno = :t AND id_grado = :ig LIMIT 1");
                    $stmtG->execute([':n' => $grupo_letra, ':t' => $turno, ':ig' => $id_grado_real]);
                    $resGrupo = $stmtG->fetch(PDO::FETCH_ASSOC);
                    
                    if ($resGrupo) {
                        $id_grupo = $resGrupo['id_grupo'];
                    } else {
                        $stmtCrear = $conn->prepare("INSERT INTO grupos (nombre_grupo, turno, id_grado) VALUES (:n, :t, :ig)");
                        if ($stmtCrear->execute([':n' => $grupo_letra, ':t' => $turno, ':ig' => $id_grado_real])) {
                            $id_grupo = $conn->lastInsertId();
                        }
                    }
                }

                // 4. Asignar
                if ($id_grupo && $id_materia && $id_profesor) {
                    $datosClase = [
                        'id_profesor' => $id_profesor,
                        'id_materia' => $id_materia,
                        'id_grupo' => $id_grupo
                    ];
                    if ($model->asignar($datosClase)) $insertados++;
                } else {
                    $errores++;
                }

            } catch (Exception $e) {
                $errores++;
            }
        }
        
        fclose($handle);
        $msg = "Proceso terminado.<br><b>Clases:</b> $insertados | <b>Nuevas Materias:</b> $materiasNuevas | <b>Errores:</b> $errores";
        responder('success', $msg);
    }    
    // Si no entra a ningún if
    if ($accion === '') {
        responder('error', 'Acción no especificada.');
    }

} catch (Throwable $e) { // USAMOS THROWABLE PARA ATRAPAR TODO ERROR
    http_response_code(200); // Enviamos 200 para que JS lea el JSON
    echo json_encode([
        'status' => 'error', 
        'message' => 'Error Interno: ' . $e->getMessage() . ' en línea ' . $e->getLine()
    ]);
}
?>