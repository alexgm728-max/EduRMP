<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/ProfesorGrupoController.php

/**
 * ProfesorGrupoController
 * Controlador encargado de gestionar la lógica relacionada con un grupo específico del profesor.
 */

require_once __DIR__ . '/../config/funciones.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 2) {
    header("Location: ../../index.php?error=acceso_denegado");
    exit();
}
if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

// 1. INCLUIR TODOS LOS MODELOS NECESARIOS
require_once __DIR__ . '/../models/ProfesorModel.php';
require_once __DIR__ . '/../models/Tarea.php';
require_once __DIR__ . '/../models/Clase.php'; // <--- FALTABA ESTO
require_once __DIR__ . '/../models/Material.php';
require_once __DIR__ . '/../config/archivos.php';

// 2. INSTANCIAR LOS OBJETOS
$profesorModel = new ProfesorModel();
$tareaModel = new Tarea();
$claseModel = new Clase(); // <--- FALTABA ESTO (Sin esto, $claseModel es null)

$id_clase = $_GET['id'];
$id_profesor = $_SESSION['id_usuario'];

// Obtener info básica de la clase
$info_clase = $profesorModel->obtenerDetalleClase($id_clase, $id_profesor);

if (!$info_clase) {
    header("Location: dashboard.php?error=clase_no_encontrada");
    exit();
}

// Obtener listas de datos
$lista_alumnos = $profesorModel->obtenerAlumnosClase($id_clase);
$lista_tareas = $tareaModel->obtenerPorClase($id_clase);

// Obtener Sábana
$periodo_actual = 'Trimestre 1';
$sabana = $profesorModel->obtenerSabana($id_clase, $periodo_actual);

// Calificaciones de la BOLETA trimestral ya capturadas (sección "Boleta Trimestral"):
// [id_alumno => ['trimestre_1' => '8.5', 'trimestre_2' => '9.0', ...]]
$sabana_trimestral = [];
try {
    require_once __DIR__ . '/../models/Boleta.php';
    $boletaModel = new Boleta();
    $sabana_trimestral = $boletaModel->obtenerPorClase((int)$id_clase, $boletaModel->cicloActual());
} catch (Throwable $e) {
    // Si aún no existe la tabla (falta correr la migración), la página sigue funcionando
    error_log('ProfesorGrupoController (boleta): ' . $e->getMessage());
}

// Datos de sesión
$rol = 'profesor';
$nombre_usuario = $_SESSION['nombre'];

// --- AQUÍ ESTABA EL ERROR ---
// Ahora ya funciona porque $claseModel ya fue creado arriba con 'new Clase()'
$lista_anuncios = $claseModel->obtenerAnuncios($id_clase); 

// Material de consulta de la clase (archivos, enlaces, archivos de avisos marcados y adjuntos viejos de tareas)
$lista_materiales = [];
try {
    $materialModel = new Material();
    $lista_materiales = $materialModel->listarPorClase((int)$id_clase);
} catch (Throwable $e) {
    error_log('ProfesorGrupoController (materiales): ' . $e->getMessage());
}
// Límite de tamaño de archivos (MB) para mostrarlo en los formularios
$limite_archivo_mb = Archivos::limiteMB();

// Asegurar que las listas sean arrays antes de mezclar (por seguridad)
if (!is_array($lista_tareas)) $lista_tareas = [];
if (!is_array($lista_anuncios)) $lista_anuncios = [];

// Mezclar Tareas y Anuncios para el Muro General
$contenidos_clase = array_merge($lista_tareas, $lista_anuncios);

// Ordenar por fecha (del más reciente al más antiguo)
usort($contenidos_clase, function ($a, $b) {
    // Validar que exista la fecha, si no usar fecha actual para no romper el sort
    $fechaA = isset($a['fecha_publicacion']) ? strtotime($a['fecha_publicacion']) : 0;
    $fechaB = isset($b['fecha_publicacion']) ? strtotime($b['fecha_publicacion']) : 0;
    return $fechaB - $fechaA;
});
?>