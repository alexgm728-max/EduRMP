<?php
// controller/ExportarAsistencia.php
session_start();
require_once __DIR__ . '/../models/ProfesorModel.php';

// Validar acceso
if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 2) {
    die("Acceso denegado. No tienes permisos.");
}

$id_clase = $_GET['id_clase'] ?? null;

// Capturar fechas y validar vacíos (convertir '' a null)
$inicio = !empty($_GET['inicio']) ? $_GET['inicio'] : null;
$fin = !empty($_GET['fin']) ? $_GET['fin'] : null;

if (!$id_clase) die("Error: ID de clase no especificado.");

$model = new ProfesorModel();

// Obtener los datos del reporte
// Si $inicio y $fin son null, el modelo traerá TODO el historial
$datos = $model->obtenerReporteAsistenciaCompleto($id_clase, $inicio, $fin);

$fechas = $datos['fechas'];
$alumnos = $datos['alumnos'];
$mapa = $datos['mapa'];

// Obtener info de la clase para el encabezado
$info = $model->obtenerDetalleClase($id_clase, $_SESSION['id_usuario']);

if (!$info) die("Error: No se encontró información de la clase.");

// Generar nombre del archivo dinámico
$rango_txt = "Historial_Completo";
if($inicio && $fin) {
    $rango_txt = $inicio . "_al_" . $fin;
}
// Limpiamos nombre de caracteres raros
$materia_clean = preg_replace('/[^A-Za-z0-9]/', '_', $info['nombre_materia']);
$nombre_archivo = "Asistencia_" . $materia_clean . "_" . $rango_txt . ".xls";

// --- HEADERS PARA DESCARGA ---
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=$nombre_archivo");
header("Pragma: no-cache");
header("Expires: 0");

// BOM para que Excel reconozca acentos y ñ
echo "\xEF\xBB\xBF";
?>

<style>
    table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; }
    th { background-color: #0d6efd; color: white; border: 1px solid #000; padding: 10px; text-align: center; }
    td { border: 1px solid #ccc; padding: 5px; text-align: center; vertical-align: middle; }
    .nombre { text-align: left; font-weight: bold; background-color: #f8f9fa; width: 250px; }
    .presente { color: green; font-weight: bold; background-color: #d1e7dd; }
    .falta { color: red; font-weight: bold; background-color: #f8d7da; }
    .retardo { color: orange; font-weight: bold; }
    .header-info { background-color: #eaeaea; font-size: 14px; font-weight: bold; text-align: left; border: none; }
    .titulo { font-size: 18px; text-align: center; padding: 20px; background-color: #fff; border: none; }
</style>

<table>
    <tr>
        <td colspan="<?php echo count($fechas) + 4; ?>" class="titulo">
            REPORTE DE ASISTENCIA - <?php echo htmlspecialchars($info['nombre_materia']); ?>
        </td>
    </tr>
    <tr>
        <td colspan="<?php echo count($fechas) + 4; ?>" class="header-info">
            Grupo: <?php echo $info['nombre_grado'] . ' ' . $info['nombre_grupo']; ?> | 
            Turno: <?php echo $info['turno']; ?> | 
            Rango: <?php echo ($inicio && $fin) ? "$inicio al $fin" : "Historial Completo"; ?>
        </td>
    </tr>
    <tr></tr>

    <thead>
        <tr>
            <th style="width: 300px;">Nombre del Alumno</th>
            
            <?php if(empty($fechas)): ?>
                <th style="background-color: #6c757d;">Sin Registros</th>
            <?php else: ?>
                <?php foreach ($fechas as $f): ?>
                    <th style="width: 80px;"><?php echo date('d/m', strtotime($f)); ?></th>
                <?php endforeach; ?>
            <?php endif; ?>

            <th style="background-color: #198754; width: 60px;">Asist.</th>
            <th style="background-color: #dc3545; width: 60px;">Faltas</th>
            <th style="background-color: #6c757d; width: 60px;">%</th>
        </tr>
    </thead>

    <tbody>
        <?php if(empty($alumnos)): ?>
            <tr><td colspan="5">No hay alumnos inscritos.</td></tr>
        <?php else: ?>
            <?php foreach ($alumnos as $alu): ?>
                <?php 
                    $id = $alu['id_usuario'];
                    $total_p = 0; // Contador Presentes
                    $total_f = 0; // Contador Faltas
                    $total_clases = count($fechas);
                ?>
                <tr>
                    <td class="nombre">
                        <?php echo htmlspecialchars($alu['apellido_paterno'] . ' ' . $alu['apellido_materno'] . ' ' . $alu['nombre']); ?>
                    </td>

                    <?php if(!empty($fechas)): ?>
                        <?php foreach ($fechas as $f): ?>
                            <?php 
                                $estado = $mapa[$id][$f] ?? '-';
                                $clase_css = '';
                                $texto = '-';

                                if ($estado == 'Presente') {
                                    $clase_css = 'presente';
                                    $texto = '•'; 
                                    $total_p++;
                                } elseif ($estado == 'Falta') {
                                    $clase_css = 'falta';
                                    $texto = 'F';
                                    $total_f++;
                                } elseif ($estado == 'Retardo') {
                                    $clase_css = 'retardo';
                                    $texto = 'R';
                                    $total_p++; 
                                }
                            ?>
                            <td class="<?php echo $clase_css; ?>"><?php echo $texto; ?></td>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <td>-</td>
                    <?php endif; ?>

                    <?php 
                        $porcentaje = ($total_clases > 0) ? round(($total_p / $total_clases) * 100) : 0;
                    ?>
                    <td style="font-weight: bold;"><?php echo $total_p; ?></td>
                    <td style="font-weight: bold; color: red;"><?php echo $total_f; ?></td>
                    <td style="font-weight: bold;"><?php echo $porcentaje; ?>%</td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>