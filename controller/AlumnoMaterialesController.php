<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/AlumnoMaterialesController.php
/**
 * Material de consulta del alumno: reúne el material de todas las materias de su grupo
 * (o solo de una, con ?id_clase=). Variables para la vista:
 *   $materiales, $clases_alumno, $id_clase_filtro, $rol, $nombre_usuario
 */
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['id_usuario']) || (int)($_SESSION['id_rol'] ?? 0) !== 3) {
    header("Location: ../../index.php");
    exit();
}

require_once __DIR__ . '/../models/AlumnoModel.php';
require_once __DIR__ . '/../models/Material.php';
require_once __DIR__ . '/../config/archivos.php';

$id_alumno = (int)$_SESSION['id_usuario'];

$id_clase_filtro = (isset($_GET['id_clase']) && ctype_digit((string)$_GET['id_clase'])) ? (int)$_GET['id_clase'] : null;

$clases_alumno = [];
$materiales = [];
try {
    $alumnoModel = new AlumnoModel();
    $grupo = $alumnoModel->obtenerGrupoAlumno($id_alumno);
    if ($grupo && !empty($grupo['id_grupo'])) {
        $clases_alumno = $alumnoModel->obtenerClasesPorGrupo($grupo['id_grupo']);
    }
    $materialModel = new Material();
    $materiales = $materialModel->listarParaAlumno($id_alumno, $id_clase_filtro);
} catch (Throwable $e) {
    error_log('AlumnoMaterialesController: ' . $e->getMessage());
}

$rol = 'alumno';
$nombre_usuario = $_SESSION['nombre'];
