<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/ExportarSabana.php
session_start();
require_once __DIR__ . '/../models/ProfesorModel.php';

// Validar acceso
if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 2) {
    die("Acceso denegado.");
}

$id_clase = $_GET['id_clase'] ?? null;
$periodo = $_GET['periodo'] ?? 'Trimestre 1';

if (!$id_clase) die("Error: ID de clase no especificado.");

$model = new ProfesorModel();

// 1. Obtener la Sábana (Ya trae la lógica del 5 y promedios reales)
$datos = $model->obtenerSabana($id_clase, $periodo);
$tareas = $datos['tareas'];
$alumnos = $datos['alumnos'];

// 2. Info de la clase
$info = $model->obtenerDetalleClase($id_clase, $_SESSION['id_usuario']);
if (!$info) die("Error: Clase no encontrada.");

// 3. Nombre del archivo
$materia_clean = preg_replace('/[^A-Za-z0-9]/', '_', $info['nombre_materia']);
$periodo_clean = str_replace(' ', '_', $periodo);
$nombre_archivo = "Calificaciones_" . $materia_clean . "_" . $periodo_clean . ".xls";

// --- HEADERS EXCEL ---
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=$nombre_archivo");
header("Pragma: no-cache");
header("Expires: 0");
echo "\xEF\xBB\xBF"; // BOM para acentos
?>

<style>
    table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; }
    th { background-color: #0d6efd; color: white; border: 1px solid #000; padding: 10px; text-align: center; vertical-align: middle; }
    td { border: 1px solid #ccc; padding: 5px; text-align: center; vertical-align: middle; }
    .nombre { text-align: left; font-weight: bold; background-color: #f8f9fa; width: 250px; }
    .titulo { font-size: 18px; text-align: center; padding: 20px; background-color: #fff; border: none; }
    .promedio { background-color: #ffc107; font-weight: bold; border: 2px solid #000; }
    .header-info { background-color: #eaeaea; text-align: left; border: none; }
    .nota-baja { color: red; font-weight: bold; }
    .tarea-header { font-size: 11px; background-color: #6c757d; }
</style>

<table>
    <tr>
        <td colspan="<?php echo count($tareas) + 2; ?>" class="titulo">
            CONCENTRADO DE CALIFICACIONES - <?php echo htmlspecialchars($info['nombre_materia']); ?>
        </td>
    </tr>
    <tr>
        <td colspan="<?php echo count($tareas) + 2; ?>" class="header-info">
            Grupo: <?php echo $info['nombre_grado'] . ' ' . $info['nombre_grupo']; ?> | 
            Periodo: <?php echo htmlspecialchars($periodo); ?> | 
            Fecha: <?php echo date('d/m/Y'); ?>
        </td>
    </tr>
    <tr></tr>

    <thead>
        <tr>
            <th style="width: 300px;">Nombre del Alumno</th>
            
            <?php foreach ($tareas as $t): ?>
                <th class="tarea-header" style="width: 80px;">
                    <?php echo htmlspecialchars($t['titulo']); ?>
                    <br>
                    <span style="font-size:9px;">(<?php echo date('d/m', strtotime($t['fecha_vencimiento'])); ?>)</span>
                </th>
            <?php endforeach; ?>

            <th style="background-color: #000; color: #ffc107; width: 80px;">PROMEDIO</th>
        </tr>
    </thead>

    <tbody>
        <?php if(empty($alumnos)): ?>
            <tr><td colspan="<?php echo count($tareas) + 2; ?>">No hay alumnos.</td></tr>
        <?php else: ?>
            <?php foreach ($alumnos as $alu): ?>
                <tr>
                    <td class="nombre">
                        <?php echo htmlspecialchars($alu['nombre_completo']); ?>
                    </td>

                    <?php foreach ($tareas as $t): ?>
                        <?php 
                            $id_t = $t['id_tarea'];
                            // Buscamos la nota
                            $nota = $alu['calificaciones'][$id_t] ?? null;
                            
                            if ($nota === null) {
                                // No entregó: celda roja vacía
                                echo '<td style="background-color: #f8d7da;">-</td>'; 
                            } else {
                                $color = ($nota < 6) ? 'class="nota-baja"' : '';
                                echo "<td $color>$nota</td>";
                            }
                        ?>
                    <?php endforeach; ?>

                    <td class="promedio">
                        <?php echo $alu['promedio']; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>