<?php
// controller/AdminDashboardController.php
/**
 * AdminDashboardController
 * Controlador encargado de gestionar la lógica del dashboard del administrador.
 * Obtiene estadísticas clave y datos relevantes para mostrar en el panel.
 */

require_once __DIR__ . '/Security.php';
require_once __DIR__ . '/../models/AdminModel.php';

// 1. SEGURIDAD: Admin (1) y Directivo (4)
Security::verificarPermisos([1, 4]);

// 2. DATOS DEL USUARIO
$nombre_usuario = $_SESSION['nombre'];
$apellido_usuario = isset($_SESSION['apellido']) ? $_SESSION['apellido'] : ''; 
$rol = 'admin'; 

// 3. OBTENER DATOS
$modelo = new AdminModel();
$stats = $modelo->obtenerEstadisticas();

$total_alumnos = $stats['total_alumnos'];
$total_profesores = $stats['total_profesores'];
$total_clases = $stats['total_clases'];

$grupos_riesgo = $modelo->obtenerGruposEnRiesgo(7.0);
$eventos_proximos = [];

// 4. DATOS PARA GRÁFICAS DEL PANEL
$promedios_grado = $modelo->obtenerPromedioPorGrado();
$porcentaje_aprobacion = $modelo->obtenerPorcentajeAprobacion(6.0);
$alumnos_por_docente = $total_profesores > 0 ? round($total_alumnos / $total_profesores, 1) : null;
?>