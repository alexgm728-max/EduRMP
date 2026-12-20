<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/AnunciosPageController.php
require_once __DIR__ . '/Security.php';
require_once __DIR__ . '/../models/Anuncio.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Validar sesión
if (!isset($_SESSION['id_usuario'])) {
    header("Location: ../../index.php");
    exit();
}

$id_usuario = $_SESSION['id_usuario'];
$rol = $_SESSION['id_rol'];

$anuncioModel = new Anuncio(); 

// ÚNICA TAREA: OBTENER ANUNCIOS GLOBALES (ADMIN)
// Traemos más (ej. 20) porque es el historial oficial de la escuela
$globales = $anuncioModel->obtenerRecientes(20); 

// AVISOS DE LAS CLASES (solo alumnos): los de todo su grupo + los dirigidos a él.
// Cada fila trae: id, titulo, mensaje, fecha_publicacion, alcance ('grupo' | 'alumnos'),
// nombre_materia, icono, color, profesor_nombre, profesor_apellido.
$avisos_clase = [];
if ($rol == 3) {
    try {
        require_once __DIR__ . '/../models/Clase.php';
        $claseModel = new Clase();
        $avisos_clase = $claseModel->obtenerAnunciosAlumno($id_usuario, 30);
        // Control de "visto" para el profesor: estos avisos ya aparecieron en la pantalla del alumno
        $claseModel->marcarAnunciosVistos(array_column($avisos_clase, 'id'), $id_usuario);
    } catch (Throwable $e) {
        // Por ejemplo, si aún no se corrió la migración de anuncios de clase
        error_log('AnunciosPageController (avisos de clase): ' . $e->getMessage());
        $avisos_clase = [];
    }
}

?>