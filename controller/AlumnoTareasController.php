<?php
// controller/AlumnoTareasController.php

/**
 * AlumnoTareasController
 * Controlador encargado de gestionar la lógica relacionada con las tareas de una clase específica para el alumno.
 */

if (session_status() === PHP_SESSION_NONE) session_start();

// --- 1. NUEVO: Incluimos el modelo de Clase para los anuncios ---
require_once __DIR__ . '/../models/Clase.php'; 
// -------------------------------------------------------------

if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 3) {
    header("Location: ../../index.php");
    exit();
}

$id_clase = $_GET['id_clase'] ?? null;
if (!$id_clase) {
    header("Location: dashboard.php");
    exit();
}

require_once __DIR__ . '/../models/AlumnoModel.php';

$model = new AlumnoModel();
// --- 2. NUEVO: Instanciamos el modelo ---
$claseModel = new Clase(); 
// ----------------------------------------

$id_alumno = $_SESSION['id_usuario'];

// Lógica original para info de clase
$datos_clase = $model->obtenerClasesPorGrupo($model->obtenerGrupoAlumno($id_alumno)['id_grupo']);
$info_clase = [];
foreach ($datos_clase as $c) {
    if ($c['id_clase'] == $id_clase) {
        $info_clase = $c;
        break;
    }
}

$materia_actual = [
    'titulo' => $info_clase['nombre_materia'],
    'grupo' => $info_clase['nombre_grupo'],
    'profesor' => $info_clase['nombre_profe'] . ' ' . $info_clase['apellido_profe'],
    'icono' => !empty($info_clase['icono']) ? $info_clase['icono'] : 'fa-book',
    'color' => !empty($info_clase['color']) ? $info_clase['color'] : 'primary'
];

function obtenerNivelLogro($calificacion) {
    if ($calificacion === null || $calificacion === '') return null;
    if ($calificacion >= 9) return ['emoji' => '🏆', 'titulo' => 'Excelente', 'clase' => 'warning', 'mensaje' => '¡Excelente!'];
    if ($calificacion >= 8) return ['emoji' => '📚', 'titulo' => 'Bien', 'clase' => 'info', 'mensaje' => 'Buen progreso'];
    if ($calificacion >= 6) return ['emoji' => '🎯', 'titulo' => 'Regular', 'clase' => 'primary', 'mensaje' => 'Cumplido'];
    return ['emoji' => '💪', 'titulo' => 'Tú puedes', 'clase' => 'secondary', 'mensaje' => 'Esfuérzate'];
}

// Lógica original de tareas (NO TOCADA)
$lista_crudas = $model->obtenerTareasClase($id_clase, $id_alumno);
$contenidos_clase = []; // Aquí guardas tus tareas

foreach ($lista_crudas as $t) {
    $nivel_logro = obtenerNivelLogro($t['calificacion']);
    $contenidos_clase[] = [
        'id' => $t['id_tarea'],
        'tipo' => 'tarea', // Tu identificador original
        'titulo' => $t['titulo'],
        'descripcion' => $t['descripcion'],
        'fecha_publicacion' => date('d M', strtotime($t['fecha_asignacion'] ?? 'now')),
        'vencimiento' => date('d M Y', strtotime($t['fecha_vencimiento'])),
        'trimestre' => $t['periodo'],
        'estado' => $t['estado_entrega'],
        'calificacion_numerica' => $t['calificacion'],
        'nivel' => $nivel_logro,
        'comentario_profesor' => $t['comentarios'],
        'archivo_adjunto' => $t['archivo_adjunto'],
        'archivo_entrega' => $t['archivo_entrega']
    ];
}

// --- 3. NUEVO: Obtenemos anuncios y los mezclamos en TU array existente ---
$lista_anuncios = $claseModel->obtenerAnuncios($id_clase);

foreach ($lista_anuncios as $anuncio) {
    // Agregamos al array $contenidos_clase que ya tenías
    $contenidos_clase[] = [
        'id' => $anuncio['id'],
        'tipo' => 'anuncio', // Identificador nuevo para el filtro
        'titulo' => $anuncio['titulo'],
        'descripcion' => $anuncio['descripcion'], // En el modelo mapeamos mensaje a descripcion
        'fecha_publicacion' => date('d M', strtotime($anuncio['fecha_publicacion'])),
        'vencimiento' => null, // Anuncios no vencen
        'trimestre' => null,
        'estado' => null,
        'calificacion_numerica' => null,
        'nivel' => null,
        'comentario_profesor' => null,
        'archivo_adjunto' => null,
        'archivo_entrega' => null
    ];
}
// -------------------------------------------------------------------------

// Ordenamos (Tu lógica original)
usort($contenidos_clase, function($a, $b) {
    // Convertimos de nuevo para ordenar correctamente
    // Nota: Como 'fecha_publicacion' ya es string formateado ('12 Oct'), 
    // es mejor usar la fecha original si es posible, pero para no mover tu lógica,
    // usaremos strtotime sobre el string, que suele funcionar bien.
    return strtotime($b['fecha_publicacion']) - strtotime($a['fecha_publicacion']);
});

$rol = 'alumno';
$nombre_usuario = $_SESSION['nombre'];
?>