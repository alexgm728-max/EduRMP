<?php
require_once __DIR__ . '/../config/seguridad.php';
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
require_once __DIR__ . '/../models/Boleta.php';
require_once __DIR__ . '/../config/estilo_materia.php';
require_once __DIR__ . '/../models/Material.php';
require_once __DIR__ . '/../config/funciones.php';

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

// La clase debe ser del grupo del alumno (si no, de regreso al dashboard)
if (empty($info_clase)) {
    header("Location: dashboard.php");
    exit();
}

// Color e icono: los del profesor si los personalizó; si no, uno automático según la materia
$estilo = EstiloMateria::resolver($info_clase['nombre_materia'], $info_clase['color'] ?? null, $info_clase['icono'] ?? null);
$materia_actual = [
    'titulo' => $info_clase['nombre_materia'],
    'grupo' => $info_clase['nombre_grupo'],
    'profesor' => $info_clase['nombre_profe'] . ' ' . $info_clase['apellido_profe'],
    'icono' => $estilo['icono'],
    'color' => $estilo['color']
];

// Estadísticas de la materia (boleta por trimestre + asistencia) para la sección Calificaciones
try {
    $stats_materia = (new Boleta())->estadisticasMateriaAlumno((int)$id_clase, (int)$id_alumno);
} catch (Throwable $e) {
    error_log('AlumnoTareasController (stats): ' . $e->getMessage());
    $stats_materia = null;
}

function obtenerNivelLogro($calificacion) {
    if ($calificacion === null || $calificacion === '') return null;
    if ($calificacion >= 9) return ['emoji' => '🏆', 'titulo' => 'Excelente', 'clase' => 'warning', 'mensaje' => '¡Excelente!'];
    if ($calificacion >= 8) return ['emoji' => '📚', 'titulo' => 'Bien', 'clase' => 'info', 'mensaje' => 'Buen progreso'];
    if ($calificacion >= 6) return ['emoji' => '🎯', 'titulo' => 'Regular', 'clase' => 'primary', 'mensaje' => 'Cumplido'];
    return ['emoji' => '💪', 'titulo' => 'Tú puedes', 'clase' => 'secondary', 'mensaje' => 'Esfuérzate'];
}

// Lógica original de tareas (NO TOCADA)
// Con TAREAS_ALUMNOS apagado (config/funciones.php) no se carga ninguna tarea: solo avisos
$lista_crudas = Funciones::TAREAS_ALUMNOS ? $model->obtenerTareasClase($id_clase, $id_alumno) : [];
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
// OJO: aquí NO se usa obtenerAnuncios() (esa es la vista del profesor y trae TODOS los avisos).
// Este método filtra: avisos del grupo + los dirigidos a ESTE alumno.
$lista_anuncios = $claseModel->obtenerAnunciosDeClaseParaAlumno($id_clase, $id_alumno);
// Control de "visto" para el profesor
$claseModel->marcarAnunciosVistos(array_column($lista_anuncios, 'id'), $id_alumno);

foreach ($lista_anuncios as $anuncio) {
    // Agregamos al array $contenidos_clase que ya tenías
    $contenidos_clase[] = [
        'id' => $anuncio['id'],
        'tipo' => 'anuncio', // Identificador nuevo para el filtro
        'alcance' => $anuncio['alcance'] ?? 'grupo', // 'grupo' | 'alumnos' (personal)
        'aviso_archivo' => !empty($anuncio['archivo']) ? ($anuncio['archivo_nombre'] ?: basename($anuncio['archivo'])) : null,
        'aviso_archivo_tamano' => $anuncio['archivo_tamano'] ?? null,
        'es_material' => (int)($anuncio['es_material'] ?? 0),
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

// Material de consulta de ESTA materia (pestaña "Material")
try {
    $material_clase = (new Material())->listarParaAlumno((int)$id_alumno, (int)$id_clase);
} catch (Throwable $e) {
    error_log('AlumnoTareasController (material): ' . $e->getMessage());
    $material_clase = [];
}

// Las tareas ya no se crean: su botón y su tabla solo aparecen si la materia aún tiene tareas viejas
$tareas_clase = array_values(array_filter($contenidos_clase, function ($i) { return ($i['tipo'] ?? '') === 'tarea'; }));
$hay_tareas = !empty($tareas_clase);

$rol = 'alumno';
$nombre_usuario = $_SESSION['nombre'];
?>