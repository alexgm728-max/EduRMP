<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/AlumnoDashboardController.php

/**
 * AlumnoDashboardController
 * Controlador encargado de gestionar la lógica del dashboard del alumno.
 * Obtiene las clases y anuncios globales.
 */

// 1. INCLUIR MODELOS
require_once __DIR__ . '/../models/Anuncio.php'; // Para anuncios globales
require_once __DIR__ . '/../models/Clase.php';   // Para info de clases
require_once __DIR__ . '/../models/AlumnoModel.php';
require_once __DIR__ . '/../config/estilo_materia.php';
require_once __DIR__ . '/../config/funciones.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// 2. VERIFICAR SESIÓN
if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 3) {
    header("Location: ../../index.php");
    exit();
}

// 3. INSTANCIAR OBJETOS
$model = new AlumnoModel();
$anuncioModel = new Anuncio(); // Instanciamos Anuncio para los globales

$id_alumno = $_SESSION['id_usuario'];
$nombre_usuario = $_SESSION['nombre'];
$rol = 'alumno';

// 4. OBTENER CLASES DEL ALUMNO
$grupo = $model->obtenerGrupoAlumno($id_alumno);
$mis_clases = [];

if ($grupo && $grupo['id_grupo']) {
    $clases_raw = $model->obtenerClasesPorGrupo($grupo['id_grupo']);

    foreach ($clases_raw as $c) {
        // Contamos tareas pendientes para mostrar la burbuja roja
        $pendientes = Funciones::TAREAS_ALUMNOS ? $model->contarPendientes($c['id_clase'], $id_alumno) : 0;
        // Avisos de los últimos 7 días de esta materia (sin marcarlos como vistos)
        $avisos_nuevos = 0;
        try {
            foreach ((new Clase())->obtenerAnunciosDeClaseParaAlumno($c['id_clase'], $id_alumno) as $av) {
                if (strtotime($av['fecha_publicacion']) > strtotime('-7 days')) $avisos_nuevos++;
            }
        } catch (Throwable $e) { /* sin migración: se omite */ }
        
        $estilo = EstiloMateria::resolver($c['nombre_materia'], $c['color'] ?? null, $c['icono'] ?? null);
        $mis_clases[] = [
            'id' => $c['id_clase'],
            'materia' => $c['nombre_materia'],
            'profesor' => $c['nombre_profe'] . ' ' . $c['apellido_profe'],
            'color' => $estilo['color'],
            'icono' => $estilo['icono'],
            'horario' => 'Por definir', // Opcional si tienes horarios
            'tareas_pendientes' => $pendientes,
            'avisos_nuevos' => $avisos_nuevos
        ];
    }
}

// 5. OBTENER ANUNCIOS GLOBALES (INSTITUCIONALES)
// Esto mostrará los avisos del Director en el Dashboard principal
$anuncios_globales = $anuncioModel->obtenerRecientes(3);

// NOTA: No mezclamos anuncios de clase aquí porque estamos en el Dashboard general.
// Los anuncios específicos de materia se verán al entrar a cada clase.
?>