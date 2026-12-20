<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/ExportarAsistencia.php
// Genera la "Lista Oficial" de asistencia en Excel con estructura tipo SEP:
// membrete, datos del grupo, tabla N° / Alumno / Días / A / %

ini_set('display_errors', 0);
error_reporting(0);
ob_start(); // Atrapamos cualquier espacio en blanco o warning invisible

session_start();
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../models/ProfesorModel.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

// Mínimo de columnas de día. Si hay menos fechas registradas, se rellenan
// columnas en blanco (como en la lista impresa) para que la hoja se vea completa.
const MIN_COLUMNAS_DIA = 20;

function letraCol(int $i): string {
    return Coordinate::stringFromColumnIndex($i);
}

// ==========================================
// VALIDACIONES
// ==========================================
if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 2) {
    die("Acceso denegado. No tienes permisos.");
}

$id_clase = $_GET['id_clase'] ?? null;
$inicio = !empty($_GET['inicio']) ? $_GET['inicio'] : null;
$fin = !empty($_GET['fin']) ? $_GET['fin'] : null;

if (!$id_clase) die("Error: ID de clase no especificado.");

foreach ([$inicio, $fin] as $f) {
    if ($f !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $f)) {
        die("Error: formato de fecha inválido.");
    }
}

try {
    $model = new ProfesorModel();

    // Primero verificamos que la clase sea de este profesor y después pedimos los datos
    $info = $model->obtenerDetalleClase($id_clase, $_SESSION['id_usuario']);
    if (!$info) die("Error: No se encontró información de la clase.");

    $datos = $model->obtenerReporteAsistenciaCompleto($id_clase, $inicio, $fin);
    $fechas = array_values($datos['fechas'] ?? []);
    $alumnos = $datos['alumnos'] ?? [];
    $mapa = $datos['mapa'] ?? [];

    // ==========================================
    // CÁLCULOS DE ESTRUCTURA
    // ==========================================
    $n_dias = count($fechas);
    $n_dias_cols = max($n_dias, MIN_COLUMNAS_DIA);

    $idx_primer_dia = 3;                           // A = N°, B = Nombre, C = primer día
    $idx_ultimo_dia = 2 + $n_dias_cols;
    $idx_a = $idx_ultimo_dia + 1;                  // Columna "A" (total asistencias)
    $idx_pct = $idx_ultimo_dia + 2;                // Columna "%"

    $L_ultimo_dia = letraCol($idx_ultimo_dia);
    $L_a = letraCol($idx_a);
    $L_pct = letraCol($idx_pct);                   // Última columna de la hoja

    $meses_espanol = [
        '01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo', '04' => 'Abril',
        '05' => 'Mayo', '06' => 'Junio', '07' => 'Julio', '08' => 'Agosto',
        '09' => 'Septiembre', '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre'
    ];
    $meses_detectados = [];
    foreach ($fechas as $f) {
        $ts = strtotime($f);
        $meses_detectados[date('Y-m', $ts)] = $meses_espanol[date('m', $ts)];
    }
    $texto_asistencia = 'ASISTENCIA' . (empty($meses_detectados) ? '' : ' ' . implode('-', $meses_detectados));

    // Ciclo escolar: empieza en agosto (ago-dic => año-año+1, ene-jul => año-1-año)
    $anio = (int)date('Y');
    $mes = (int)date('n');
    $anio_inicio = ($mes >= 8) ? $anio : $anio - 1;
    $ciclo_str = $anio_inicio . '-' . ($anio_inicio + 1);

    $profesor = trim(
        ($_SESSION['nombre'] ?? '') . ' ' .
        ($_SESSION['apellido_paterno'] ?? '') . ' ' .
        ($_SESSION['apellido_materno'] ?? '')
    );

    $periodo_txt = ($inicio && $fin)
        ? date('d/m/Y', strtotime($inicio)) . ' al ' . date('d/m/Y', strtotime($fin))
        : 'Historial completo';

    // ==========================================
    // HOJA Y ESTILO BASE
    // ==========================================
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Lista Oficial');
    $sheet->setShowGridlines(false);
    $spreadsheet->getDefaultStyle()->getFont()->setName('Arial')->setSize(9);

    // ==========================================
    // 1. MEMBRETE
    // ==========================================
    $membrete = [
        1 => 'GOBIERNO DEL ESTADO DE MÉXICO',
        2 => 'SECRETARÍA DE EDUCACIÓN',
        3 => 'ESCUELA SECUNDARIA OFICIAL NO. 1062 "MARIANO MATAMOROS"',
        4 => 'C.C.T. 15EES1593Z',
    ];
    foreach ($membrete as $fila_m => $texto) {
        $sheet->mergeCells("A{$fila_m}:{$L_pct}{$fila_m}");
        $sheet->setCellValue("A{$fila_m}", $texto);
    }
    $sheet->getStyle("A1:{$L_pct}4")->getFont()->setBold(true);
    $sheet->getStyle("A1:{$L_pct}4")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle("A1:{$L_pct}3")->getFont()->setSize(11);

    // ==========================================
    // 2. DATOS DEL GRUPO (filas 6 a 8)
    // Bloque izquierdo: A:B  |  Bloque derecho: C hasta la última columna
    // ==========================================
    $idx_mitad = 2 + intdiv($n_dias_cols + 2, 2);
    $L_mitad = letraCol($idx_mitad);
    $L_mitad_sig = letraCol($idx_mitad + 1);

    // Fila 6: Profesor | Ciclo escolar
    $sheet->mergeCells('A6:B6');
    $sheet->setCellValue('A6', 'NOMBRE DEL PROFESOR (A): ' . mb_strtoupper($profesor));
    $sheet->mergeCells("C6:{$L_pct}6");
    $sheet->setCellValue('C6', 'CICLO ESCOLAR: ' . $ciclo_str);

    // Fila 7: Asignatura | Grado | Grupo
    $sheet->mergeCells('A7:B7');
    $sheet->setCellValue('A7', 'ASIGNATURA: ' . mb_strtoupper($info['nombre_materia']));
    $sheet->mergeCells("C7:{$L_mitad}7");
    $sheet->setCellValue('C7', 'GRADO: ' . $info['nombre_grado'] . '°');
    $sheet->mergeCells("{$L_mitad_sig}7:{$L_pct}7");
    $sheet->setCellValue("{$L_mitad_sig}7", 'GRUPO: "' . $info['nombre_grupo'] . '"');

    // Fila 8: Periodo | Fecha de emisión
    $sheet->mergeCells('A8:B8');
    $sheet->setCellValue('A8', 'PERIODO: ' . $periodo_txt);
    $sheet->mergeCells("C8:{$L_pct}8");
    $sheet->setCellValue('C8', 'FECHA DE EMISIÓN: ' . date('d/m/Y'));

    $sheet->getStyle('A6:' . $L_pct . '8')->getFont()->setBold(true);
    $sheet->getStyle("C6:{$L_pct}8")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

    // ==========================================
    // 3. CABECERAS DE LA TABLA (filas 10 y 11)
    // ==========================================
    $h1 = 10;
    $h2 = 11;

    $sheet->mergeCells("A{$h1}:A{$h2}");
    $sheet->setCellValue("A{$h1}", 'N°');

    $sheet->mergeCells("B{$h1}:B{$h2}");
    $sheet->setCellValue("B{$h1}", 'NOMBRE DEL ALUMNO (A)');

    // Texto "ASISTENCIA <meses>" abarcando todas las columnas de día
    $sheet->mergeCells("C{$h1}:{$L_ultimo_dia}{$h1}");
    $sheet->setCellValue("C{$h1}", mb_strtoupper($texto_asistencia));

    // Número de día (sin cero a la izquierda). Las columnas sobrantes quedan en blanco.
    for ($i = 0; $i < $n_dias; $i++) {
        $sheet->setCellValue(letraCol($idx_primer_dia + $i) . $h2, (int)date('j', strtotime($fechas[$i])));
    }

    $sheet->mergeCells("{$L_a}{$h1}:{$L_a}{$h2}");
    $sheet->setCellValue("{$L_a}{$h1}", 'A');
    $sheet->mergeCells("{$L_pct}{$h1}:{$L_pct}{$h2}");
    $sheet->setCellValue("{$L_pct}{$h1}", '%');

    // Anchos de columna
    $sheet->getColumnDimension('A')->setWidth(4.5);
    $sheet->getColumnDimension('B')->setWidth(42);
    for ($i = $idx_primer_dia; $i <= $idx_ultimo_dia; $i++) {
        $sheet->getColumnDimension(letraCol($i))->setWidth(3.6);
    }
    $sheet->getColumnDimension($L_a)->setWidth(4.5);
    $sheet->getColumnDimension($L_pct)->setWidth(5.5);

    // Estilo de cabecera
    $rango_cabecera = "A{$h1}:{$L_pct}{$h2}";
    $sheet->getStyle($rango_cabecera)->getFont()->setBold(true);
    $sheet->getStyle($rango_cabecera)->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
        ->setVertical(Alignment::VERTICAL_CENTER);
    $sheet->getStyle($rango_cabecera)->getFill()
        ->setFillType(Fill::FILL_SOLID)
        ->getStartColor()->setARGB('FFF2F2F2');
    $sheet->getRowDimension($h1)->setRowHeight(18);
    $sheet->getRowDimension($h2)->setRowHeight(16);

    // ==========================================
    // 4. DATOS DE ALUMNOS
    // ==========================================
    $fila = 12;
    $primera_fila_datos = $fila;
    $contador = 1;

    if (empty($alumnos)) {
        $sheet->mergeCells("A{$fila}:{$L_pct}{$fila}");
        $sheet->setCellValue("A{$fila}", 'No hay alumnos inscritos en este grupo.');
        $sheet->getStyle("A{$fila}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $fila++;
    } else {
        foreach ($alumnos as $alu) {
            $id = $alu['id_usuario'];
            $nombre_completo = mb_strtoupper(trim(preg_replace(
                '/\s+/', ' ',
                ($alu['apellido_paterno'] ?? '') . ' ' . ($alu['apellido_materno'] ?? '') . ' ' . ($alu['nombre'] ?? '')
            )));

            $sheet->setCellValue('A' . $fila, $contador++);
            $sheet->setCellValue('B' . $fila, $nombre_completo);

            $total_p = 0;
            for ($i = 0; $i < $n_dias; $i++) {
                $estado = $mapa[$id][$fechas[$i]] ?? '';
                $celda = letraCol($idx_primer_dia + $i) . $fila;

                // 1 = Presente o Retardo, 0 = Falta, vacío = sin registro
                if ($estado === 'Presente' || $estado === 'Retardo') {
                    $sheet->setCellValue($celda, 1);
                    $total_p++;
                } elseif ($estado === 'Falta') {
                    $sheet->setCellValue($celda, 0);
                }
            }

            // Fórmulas (no valores fijos): si el profesor edita los 1 y 0, A y % se recalculan solos.
            // COUNT cuenta solo celdas con número (1 o 0), así que las vacías no cuentan como falta.
            $rango_dias_fila = "C{$fila}:{$L_ultimo_dia}{$fila}";
            $sheet->setCellValue($L_a . $fila, "=SUM({$rango_dias_fila})");
            $sheet->setCellValue($L_pct . $fila, "=IF(COUNT({$rango_dias_fila})=0,0,ROUND({$L_a}{$fila}/COUNT({$rango_dias_fila})*100,0))");

            $sheet->getRowDimension($fila)->setRowHeight(15);
            $fila++;
        }
    }
    $ultima_fila = $fila - 1;

    // Alineaciones de la zona de datos
    $sheet->getStyle("A{$primera_fila_datos}:A{$ultima_fila}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    if (!empty($alumnos)) {
        $sheet->getStyle("B{$primera_fila_datos}:B{$ultima_fila}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_LEFT)->setIndent(1);
        $sheet->getStyle("C{$primera_fila_datos}:{$L_pct}{$ultima_fila}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("{$L_a}{$primera_fila_datos}:{$L_pct}{$ultima_fila}")->getFont()->setBold(true);
    }
    $sheet->getStyle("A{$primera_fila_datos}:{$L_pct}{$ultima_fila}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

    // ==========================================
    // 5. BORDES
    // ==========================================
    $sheet->getStyle("A{$h1}:{$L_pct}{$ultima_fila}")->applyFromArray([
        'borders' => [
            'allBorders' => ['borderStyle' => Border::BORDER_THIN,   'color' => ['argb' => 'FF000000']],
            'outline'    => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['argb' => 'FF000000']],
        ],
    ]);
    // Línea gruesa entre el nombre y los días, como en la lista impresa
    $sheet->getStyle("C{$h1}:C{$ultima_fila}")->getBorders()->getLeft()->setBorderStyle(Border::BORDER_MEDIUM);

    // ==========================================
    // 6. LEYENDA
    // ==========================================
    $fila_leyenda = $ultima_fila + 2;
    $sheet->mergeCells("A{$fila_leyenda}:{$L_pct}{$fila_leyenda}");
    $sheet->setCellValue("A{$fila_leyenda}", 'A = total de asistencias   |   1 = Presente / Retardo   |   0 = Falta   |   Celda vacía = sin registro   |   A y % se recalculan si editas los 1 y 0');
    $sheet->getStyle("A{$fila_leyenda}")->getFont()->setItalic(true)->setSize(8);

    // ==========================================
    // 7. VISTA E IMPRESIÓN
    // ==========================================
    $sheet->freezePane('C12'); // Nombres y cabecera siempre visibles al hacer scroll

    $ps = $sheet->getPageSetup();
    $ps->setPaperSize(PageSetup::PAPERSIZE_LETTER);
    $ps->setOrientation($n_dias_cols > 24 ? PageSetup::ORIENTATION_LANDSCAPE : PageSetup::ORIENTATION_PORTRAIT);
    $ps->setFitToWidth(1);
    $ps->setFitToHeight(0);
    $ps->setHorizontalCentered(true);
    $ps->setPrintArea("A1:{$L_pct}{$fila_leyenda}");
    $ps->setRowsToRepeatAtTopByStartAndEnd($h1, $h2);
    $sheet->getPageMargins()->setTop(0.5)->setBottom(0.5)->setLeft(0.4)->setRight(0.4);

    // ==========================================
    // 8. DESCARGA
    // ==========================================
    if (ob_get_length()) {
        ob_clean();
    }

    $materia_clean = preg_replace('/[^A-Za-z0-9]/', '_', $info['nombre_materia']);
    $rango_file = ($inicio && $fin) ? $inicio . "_al_" . $fin : "Completo";
    $nombreArchivo = "Lista_Oficial_{$materia_clean}_{$rango_file}.xlsx";

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $nombreArchivo . '"');
    header('Cache-Control: max-age=0');
    header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
    header('Pragma: public');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit();

} catch (Throwable $e) {
    error_log('ExportarAsistencia: ' . $e->getMessage());
    if (ob_get_length()) {
        ob_clean();
    }
    http_response_code(500);
    echo 'No se pudo generar el archivo de asistencia.';
    exit();
}