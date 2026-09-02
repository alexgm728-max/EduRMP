<?php
// controller/UniformeAcciones.php

/**
 * UniformeAcciones
 * Controlador encargado de gestionar las acciones relacionadas con el control de uniforme.
 * Permite registrar incidentes, ver reportes y obtener estadísticas.
 */
ob_start();

// 1. INCLUIR SEGURIDAD
require_once __DIR__ . '/Security.php';

// 2. VALIDAR PERMISOS COMPLEJOS
Security::verificarPermisos([1, 4, 2], true);

header('Content-Type: application/json');

function responderJSON($data)
{
    ob_clean();
    echo json_encode($data);
    exit();
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Uniforme.php';


$accion = $_POST['accion'] ?? '';
$model = new Uniforme();
$db = new Database();
$conn = $db->getConnection();

// --- 1. CARGAR ALUMNOS ---
if ($accion == 'cargar_alumnos_grupo') {
    $id = $_POST['id_grupo'];
    try {
        $stmt = $conn->prepare("SELECT id_usuario, nombre, apellido_paterno, apellido_materno FROM usuarios WHERE id_grupo = :id AND id_rol = 3 ORDER BY apellido_paterno ASC");
        $stmt->execute([':id' => $id]);
        responderJSON(['status' => 'success', 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    } catch (Exception $e) {
        responderJSON(['status' => 'error', 'message' => $e->getMessage()]);
    }
}

// --- 2. GUARDAR ---
if ($accion == 'guardar_incidente') {
    $obs = $_POST['obs'] ?? []; 
    $datos = [
        ':id_alumno' => $_POST['id_alumno'],
        ':id_reporta' => $_SESSION['id_usuario'],
        ':extra' => $_POST['comentarios'] ?? '',
        ':sueter' => in_array('obsSueter', $obs) ? 1 : 0,
        ':playera' => in_array('obsPlayera', $obs) ? 1 : 0,
        ':falda' => in_array('obsFalda', $obs) ? 1 : 0,
        ':pantalon' => in_array('obsPantalon', $obs) ? 1 : 0,
        ':chamarraD' => in_array('obsChamarraD', $obs) ? 1 : 0,
        ':pants' => in_array('obsPants', $obs) ? 1 : 0,
        ':playeraD' => in_array('obsPlayeraD', $obs) ? 1 : 0,
        ':uniformeNo' => in_array('obsUniformeNo', $obs) ? 1 : 0,
        ':piercing' => in_array('obsPiercing', $obs) ? 1 : 0,
        ':pelo' => in_array('obsPeloPintado', $obs) ? 1 : 0,
        ':maquillaje' => in_array('obsMaquillaje', $obs) ? 1 : 0,
        ':pestanas' => in_array('obsPestanas', $obs) ? 1 : 0,
        ':unas' => in_array('obsUnas', $obs) ? 1 : 0
    ];
    if ($model->registrar($datos)) responderJSON(['status' => 'success', 'message' => 'Guardado']);
    else responderJSON(['status' => 'error', 'message' => 'Error BD']);
}

// --- 3. REPORTE GLOBAL ---
if ($accion == 'reporte_global') {
    $stats = $model->obtenerEstadisticas();
    if ($stats) responderJSON(['status' => 'success', 'data' => $stats]);
    else responderJSON(['status' => 'error', 'message' => 'Sin datos']);
}

// --- 4. HISTORIAL INDIVIDUAL ---
if ($accion == 'ver_historial_alumno') {
    $historial = $model->obtenerHistorialAlumno($_POST['id_alumno']);
    responderJSON(['status' => 'success', 'data' => procesarTexto($historial)]);
}

// --- 5. REPORTE GRUPO ---
if ($accion == 'ver_reporte_grupo') {
    $lista = $model->obtenerReporteGrupo($_POST['id_grupo']);
    foreach ($lista as &$alum) {
        $alum['historial_legible'] = procesarTexto($alum['incidentes']);
    }
    responderJSON(['status' => 'success', 'data' => $lista]);
}

function procesarTexto($incidentes)
{
    $etiquetas = [
        'obsSueter' => 'Suéter',
        'obsPlayera' => 'Playera',
        'obsFalda' => 'Falda',
        'obsPantalon' => 'Pantalón',
        'obsChamarraD' => 'Chamarra Dep.',
        'obsPants' => 'Pants',
        'obsPlayeraD' => 'Playera Dep.',
        'obsUniformeNo' => 'Uniforme Incorrecto',
        'obsPiercing' => 'Piercing',
        'obsPeloPintado' => 'Cabello',
        'obsMaquillaje' => 'Maquillaje',
        'obsPestanas' => 'Pestañas',
        'obsUnas' => 'Uñas'
    ];
    $res = [];
    foreach ($incidentes as $inc) {
        $det = [];
        foreach ($etiquetas as $k => $v) {
            if (isset($inc[$k]) && $inc[$k] == 1) $det[] = $v;
        }
        $res[] = [
            'fecha' => date('d/m/Y', strtotime($inc['fecha'])),
            'detalles' => implode(', ', $det),
            'comentarios' => $inc['observacion_extra'] ?? '',
            'reporto' => $inc['quien_reporto'] ?? 'Sistema'
        ];
    }
    return $res;
}
responderJSON(['status' => 'error', 'message' => 'Acción inválida']);
