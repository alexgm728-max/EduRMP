<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/AnuncioClaseAcciones.php
/**
 * Avisos de clase que publica el profesor desde grupo_detalle.php.
 *
 * Acciones (POST):
 *  - crear:    id_clase, titulo, mensaje, alcance ('grupo' | 'alumnos'), ids_alumnos (JSON, solo si alcance = 'alumnos'),
 *              archivo (opcional, multipart), es_material ('1' para dejar el archivo también como material de consulta;
 *              solo para avisos de todo el grupo)
 *  - eliminar: id_clase, id_anuncio
 *  - vistos:   id_clase, id_anuncio  -> lista de destinatarios con fecha en que lo vieron / descargaron el archivo
 * Respuesta: { status: 'success' | 'error', message: '...', ... }
 */
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../models/Clase.php';
require_once __DIR__ . '/../config/archivos.php';

header('Content-Type: application/json; charset=utf-8');

function responder($status, $message, array $extra = [])
{
    echo json_encode(array_merge(['status' => $status, 'message' => $message], $extra));
    exit();
}

// ---------- Seguridad ----------
if (empty($_SESSION['id_usuario']) || (int)($_SESSION['id_rol'] ?? 0) !== 2) {
    responder('error', 'No autorizado');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder('error', 'Solicitud no válida');
}

$accion = $_POST['accion'] ?? '';
$id_clase = $_POST['id_clase'] ?? '';
$id_profesor = (int)$_SESSION['id_usuario'];

if ($id_clase === '' || !ctype_digit((string)$id_clase)) {
    responder('error', 'Falta la clase');
}
$id_clase = (int)$id_clase;

$ruta_subida = null; // para borrar el archivo si algo falla después de guardarlo

try {
    $claseModel = new Clase();

    // La clase debe ser de este profesor
    if (!$claseModel->esDelProfesor($id_clase, $id_profesor)) {
        responder('error', 'No tienes acceso a esta clase');
    }

    // ---------- CREAR ----------
    if ($accion === 'crear') {
        $titulo = trim($_POST['titulo'] ?? '');
        $mensaje = trim($_POST['mensaje'] ?? '');
        $alcance = $_POST['alcance'] ?? 'grupo';
        $es_material = (($_POST['es_material'] ?? '0') === '1');

        if ($titulo === '' || $mensaje === '') {
            responder('error', 'El título y el mensaje son obligatorios');
        }
        if (mb_strlen($titulo) > 150) {
            responder('error', 'El título no puede pasar de 150 caracteres');
        }
        if (mb_strlen($mensaje) > 5000) {
            responder('error', 'El mensaje es demasiado largo (máximo 5000 caracteres)');
        }
        if (!in_array($alcance, ['grupo', 'alumnos'], true)) {
            responder('error', 'Tipo de aviso no válido');
        }

        $ids_alumnos = [];
        if ($alcance === 'alumnos') {
            $enviados = json_decode($_POST['ids_alumnos'] ?? '', true);
            if (!is_array($enviados) || empty($enviados)) {
                responder('error', 'Selecciona al menos un alumno');
            }

            // Cada alumno elegido debe pertenecer al grupo de esta clase
            $permitidos = array_flip($claseModel->obtenerIdsAlumnos($id_clase));
            foreach ($enviados as $id) {
                if (!ctype_digit((string)$id) || !isset($permitidos[(int)$id])) {
                    responder('error', 'Uno de los alumnos no pertenece a este grupo');
                }
                $ids_alumnos[(int)$id] = (int)$id; // sin repetidos
            }
            $ids_alumnos = array_values($ids_alumnos);
        }

        // Archivo opcional (ej. el dosificador)
        $archivo = null;
        $hay_archivo = isset($_FILES['archivo']) && ($_FILES['archivo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if ($hay_archivo || $es_material) {
            if (!$claseModel->soportaArchivosEnAvisos()) {
                responder('error', 'Falta actualizar la base de datos para adjuntar archivos a los avisos');
            }
        }
        if ($es_material && $alcance !== 'grupo') {
            responder('error', 'Solo un aviso para todo el grupo puede quedar como material de consulta');
        }
        if ($es_material && !$hay_archivo) {
            responder('error', 'Para dejarlo como material de consulta adjunta un archivo');
        }
        if ($hay_archivo) {
            $res = Archivos::guardar($_FILES['archivo'], 'avisos', $_POST['nombre_archivo'] ?? null);
            if (!$res['ok']) {
                responder('error', $res['error']);
            }
            $archivo = ['ruta' => $res['ruta'], 'nombre' => $res['nombre'], 'tamano' => $res['tamano']];
            $ruta_subida = $res['ruta'];
        }

        if ($claseModel->crearAnuncio($id_clase, $titulo, $mensaje, $alcance, $ids_alumnos, $archivo, $es_material)) {
            $ruta_subida = null; // quedó guardado: ya no se borra
            responder('success', $alcance === 'alumnos'
                ? 'Aviso publicado para ' . count($ids_alumnos) . ' alumno(s)'
                : 'Aviso publicado para todo el grupo');
        }
        if ($ruta_subida) {
            Archivos::eliminar($ruta_subida);
        }
        responder('error', 'Error al guardar en base de datos');
    }

    // ---------- ELIMINAR ----------
    if ($accion === 'eliminar') {
        $id_anuncio = $_POST['id_anuncio'] ?? '';
        if ($id_anuncio === '' || !ctype_digit((string)$id_anuncio)) {
            responder('error', 'Falta el aviso a eliminar');
        }

        // Solo borra si el aviso es de ESTA clase (que ya sabemos que es del profesor)
        if ($claseModel->eliminarAnuncio((int)$id_anuncio, $id_clase)) {
            responder('success', 'El aviso ha sido eliminado');
        }
        responder('error', 'No se encontró el aviso');
    }

    // ---------- VISTOS (quién ya lo vio) ----------
    if ($accion === 'vistos') {
        $id_anuncio = $_POST['id_anuncio'] ?? '';
        if ($id_anuncio === '' || !ctype_digit((string)$id_anuncio)) {
            responder('error', 'Falta el aviso');
        }
        if (!$claseModel->soportaArchivosEnAvisos()) {
            responder('error', 'Falta actualizar la base de datos para ver quién lo vio');
        }
        $filas = $claseModel->obtenerVistosAnuncio((int)$id_anuncio, $id_clase);
        $alumnos = [];
        $vistos = 0;
        foreach ($filas as $f) {
            $visto = !empty($f['fecha_visto']);
            if ($visto) $vistos++;
            $alumnos[] = [
                'nombre'         => trim($f['apellido_paterno'] . ' ' . ($f['apellido_materno'] ?? '') . ' ' . $f['nombre']),
                'visto'          => $visto,
                'fecha_visto'    => $visto ? date('d/m/Y h:i A', strtotime($f['fecha_visto'])) : null,
                'fecha_descarga' => !empty($f['fecha_descarga']) ? date('d/m/Y h:i A', strtotime($f['fecha_descarga'])) : null,
            ];
        }
        responder('success', 'ok', ['total' => count($alumnos), 'vistos' => $vistos, 'alumnos' => $alumnos]);
    }

    responder('error', 'Acción no válida');

} catch (Throwable $e) {
    if ($ruta_subida) {
        Archivos::eliminar($ruta_subida);
    }
    error_log('AnuncioClaseAcciones: ' . $e->getMessage());
    responder('error', 'Error en el servidor');
}
