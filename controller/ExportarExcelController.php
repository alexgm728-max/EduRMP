<?php
require_once __DIR__ . '/../config/seguridad.php';
// APAGAMOS CUALQUIER SALIDA DE ERRORES AL NAVEGADOR
ini_set('display_errors', 0);
error_reporting(0);

// PRENDEMOS EL BUFFER EN LA LÍNEA 1 PARA ATRAPAR BASURA INVISIBLE
ob_start();

// controller/ExportarExcelController.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/db.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] == 3) {
    die("Acceso denegado.");
}

$tipo = $_GET['tipo'] ?? 'masivo';
$grupo_id = $_GET['grupo'] ?? '';
$turno = $_GET['turno'] ?? ''; // <-- Recibimos el turno de la vista

try {
    $db = new Database();
    $conn = $db->getConnection();

    // 1. Armar Filtros SQL
    $whereClause = "WHERE u.id_rol = 3 AND u.estado_inscripcion != 'Egresado'";
    $params = [];

    // Si seleccionó un turno en la pantalla, lo aplicamos
    if (!empty($turno)) {
        $whereClause .= " AND g.turno = :turno";
        $params[':turno'] = $turno;
    }

    if ($tipo === 'grupo' && !empty($grupo_id)) {
        if ($grupo_id === 'sin_asignar') {
            $whereClause .= " AND u.id_grupo IS NULL";
        } else {
            $whereClause .= " AND u.id_grupo = :grupo_id";
            $params[':grupo_id'] = $grupo_id;
        }
    }

    $sql = "
        SELECT 
            u.identificador AS curp, u.nombre, u.apellido_paterno, u.apellido_materno, u.estado_inscripcion,
            gr.nombre_grado, g.nombre_grupo, g.turno,
            r.*, d.*,
            t1.parentesco AS t1_parentesco, t1.nombre AS t1_nombre, t1.apellidos AS t1_apellidos, t1.fecha_nacimiento AS t1_fecha_nac, t1.curp AS t1_curp, t1.nacionalidad AS t1_nac, t1.es_responsable AS t1_resp, t1.recoge_menor AS t1_recoge, t1.nivel_estudios AS t1_estudios, t1.ocupacion AS t1_ocupacion, t1.estado_civil AS t1_civil, t1.mismo_domicilio AS t1_mismo_dom, t1.telefono AS t1_tel, t1.correo AS t1_correo,
            t2.parentesco AS t2_parentesco, t2.nombre AS t2_nombre, t2.apellidos AS t2_apellidos, t2.fecha_nacimiento AS t2_fecha_nac, t2.curp AS t2_curp, t2.nacionalidad AS t2_nac, t2.es_responsable AS t2_resp, t2.recoge_menor AS t2_recoge, t2.telefono AS t2_tel, t2.telefono_alt AS t2_tel_alt
        FROM usuarios u
        LEFT JOIN grupos g ON u.id_grupo = g.id_grupo
        LEFT JOIN grados gr ON g.id_grado = gr.id_grado
        LEFT JOIN reinscripciones r ON u.id_usuario = r.id_alumno AND r.ciclo_escolar = (SELECT valor FROM configuracion_sistema WHERE parametro = 'ciclo_actual')
        LEFT JOIN domicilios d ON r.id_domicilio = d.id_domicilio
        LEFT JOIN tutores t1 ON u.id_usuario = t1.id_alumno AND t1.tipo_tutor = 'Tutor1'
        LEFT JOIN tutores t2 ON u.id_usuario = t2.id_alumno AND t2.tipo_tutor = 'Tutor2'
        $whereClause
        ORDER BY gr.nombre_grado ASC, g.nombre_grupo ASC, u.apellido_paterno ASC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $alumnos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. AGRUPAR ALUMNOS POR PESTAÑAS (GRADO, GRUPO Y TURNO)
    $alumnosAgrupados = [];
    foreach ($alumnos as $alumno) {
        if (empty($alumno['nombre_grado']) || empty($alumno['nombre_grupo'])) {
            $nombreHoja = 'Nuevos (Sin Asignar)';
        } else {
            // Ejemplo de nombre: "1-A (M)" o "1-A (V)"
            $inicialTurno = strtoupper(substr($alumno['turno'] ?? 'M', 0, 1));
            $nombreHoja = $alumno['nombre_grado'] . '-' . $alumno['nombre_grupo'] . ' (' . $inicialTurno . ')';
        }
        $alumnosAgrupados[$nombreHoja][] = $alumno;
    }

    $spreadsheet = new Spreadsheet();
    $spreadsheet->removeSheetByIndex(0); // Borramos la hoja en blanco por defecto

    // Función auxiliar para SÍ/NO
    function siono($valor)
    {
        if ($valor === null || $valor === '') return '';
        return ($valor == 1) ? 'SÍ' : 'NO';
    }

    $cabeceras = [
        'CURP',
        'APELLIDO PATERNO',
        'APELLIDO MATERNO',
        'NOMBRE(S)',
        'ESTADO',
        'GRADO',
        'GRUPO',
        'TURNO',
        'ESCUELA PROCEDENCIA',
        'FOLIO SAID',
        'PROMEDIO PRIMARIA',
        'CORREO ALUMNO',
        'FECHA NACIMIENTO',
        'ENTIDAD NACIMIENTO',
        'SEXO',
        'EXTRANJERO PAÍS',
        'EXTRANJERO ESTADO',
        'EXTRANJERO CONDADO',
        'CALLE',
        'NÚM EXT',
        'NÚM INT',
        'C.P.',
        'ENTIDAD',
        'MUNICIPIO',
        'COLONIA',
        'REFERENCIA',
        'ENTRE CALLES',
        'TIPO SANGRE',
        'ESTATURA (m)',
        'PESO (kg)',
        'USA LENTES',
        'ZAPATOS ORTOPÉDICOS',
        'ALERGIA',
        'DESC. ALERGIA',
        'ENFERMEDAD',
        'DESC. ENFERMEDAD',
        'PERSONAS EN CASA',
        'VIVE CON',
        'SOSTÉN ECONÓMICO',
        'PC/LAPTOP',
        'TABLET',
        'INTERNET CASA',
        'INTERNET CELULAR',
        'TV PAGA',
        'TV ABIERTA',
        'RADIO',
        'BARRERAS DE APRENDIZAJE',
        'ESPECIFICAR BARRERA',
        'T1 PARENTESCO',
        'T1 NOMBRE',
        'T1 APELLIDOS',
        'T1 FECHA NAC.',
        'T1 CURP',
        'T1 NACIONALIDAD',
        'T1 ESTUDIOS',
        'T1 OCUPACIÓN',
        'T1 ESTADO CIVIL',
        'T1 TELÉFONO',
        'T1 CORREO',
        'T1 RESPONSABLE',
        'T1 RECOGE MENOR',
        'T2 PARENTESCO',
        'T2 NOMBRE',
        'T2 APELLIDOS',
        'T2 FECHA NAC.',
        'T2 CURP',
        'T2 NACIONALIDAD',
        'T2 TELÉFONO',
        'T2 TELÉFONO ALT.',
        'T2 RESPONSABLE',
        'T2 RECOGE MENOR'
    ];

    // 3. SI NO HAY DATOS
    if (empty($alumnosAgrupados)) {
        $sheet = $spreadsheet->createSheet(0);
        $sheet->setTitle('Sin Datos');
        $sheet->setCellValue('A1', 'No se encontraron alumnos con los filtros seleccionados.');
    } else {
        // 4. CREAR UNA PESTAÑA POR CADA GRUPO
        $sheetIndex = 0;
        foreach ($alumnosAgrupados as $nombreHoja => $listaAlumnos) {
            $sheet = $spreadsheet->createSheet($sheetIndex);

            // Excel solo permite 31 caracteres en el nombre de la pestaña
            $sheet->setTitle(substr($nombreHoja, 0, 31));

            // Pintar Cabeceras
            $columna = 'A';
            foreach ($cabeceras as $cabecera) {
                $sheet->setCellValue($columna . '1', $cabecera);
                $sheet->getStyle($columna . '1')->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_WHITE));
                $sheet->getStyle($columna . '1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF0d6efd');
                $columna++;
            }

            // Llenar Datos de esa pestaña específica
            $fila = 2;
            foreach ($listaAlumnos as $alumno) {
                $col = 'A';

                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['curp'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['apellido_paterno'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['apellido_materno'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['nombre'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['estado_inscripcion'] ?? ''));
                $sheet->setCellValue($col++ . $fila, $alumno['nombre_grado'] ?? 'S/A');
                $sheet->setCellValue($col++ . $fila, $alumno['nombre_grupo'] ?? 'S/A');
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['turno'] ?? 'S/A'));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['escuela_procedencia'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['folio_said'] ?? ''));
                $sheet->setCellValue($col++ . $fila, $alumno['promedio_primaria'] ?? '');
                $sheet->setCellValue($col++ . $fila, $alumno['correo_avisos'] ?? '');

                $sheet->setCellValue($col++ . $fila, !empty($alumno['fecha_nacimiento']) ? date('d/m/Y', strtotime($alumno['fecha_nacimiento'])) : '');
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['entidad_nacimiento'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['sexo'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['extranjero_pais'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['extranjero_estado'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['extranjero_condado'] ?? ''));

                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['calle'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['num_ext'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['num_int'] ?? ''));
                $sheet->setCellValue($col++ . $fila, $alumno['cp'] ?? '');
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['entidad_federativa'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['municipio'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['colonia'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['referencia'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['entre_calles'] ?? ''));

                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['tipo_sangre'] ?? ''));
                $sheet->setCellValue($col++ . $fila, $alumno['estatura'] ?? '');
                $sheet->setCellValue($col++ . $fila, $alumno['peso'] ?? '');
                $sheet->setCellValue($col++ . $fila, siono($alumno['usa_lentes']));
                $sheet->setCellValue($col++ . $fila, siono($alumno['zapatos_ortopedicos']));
                $sheet->setCellValue($col++ . $fila, siono($alumno['alergia_si']));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['alergia_desc'] ?? ''));
                $sheet->setCellValue($col++ . $fila, siono($alumno['enfermedad_si']));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['enfermedad_desc'] ?? ''));

                $sheet->setCellValue($col++ . $fila, $alumno['personas_casa'] ?? '');
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['vive_con'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['sosten_economico'] ?? ''));

                $sheet->setCellValue($col++ . $fila, siono($alumno['rec_pc'] ?? null));
                $sheet->setCellValue($col++ . $fila, siono($alumno['rec_tablet'] ?? null));
                $sheet->setCellValue($col++ . $fila, siono($alumno['rec_internet_casa'] ?? null));
                $sheet->setCellValue($col++ . $fila, siono($alumno['rec_internet_celular'] ?? null));
                $sheet->setCellValue($col++ . $fila, siono($alumno['rec_tv_paga'] ?? null));
                $sheet->setCellValue($col++ . $fila, siono($alumno['rec_tv_abierta'] ?? null));
                $sheet->setCellValue($col++ . $fila, siono($alumno['rec_radio'] ?? null));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['barrera_aprendizaje'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['barrera_especificar'] ?? ''));

                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['t1_parentesco'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['t1_nombre'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['t1_apellidos'] ?? ''));
                $sheet->setCellValue($col++ . $fila, !empty($alumno['t1_fecha_nac']) ? date('d/m/Y', strtotime($alumno['t1_fecha_nac'])) : '');
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['t1_curp'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['t1_nac'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['t1_estudios'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['t1_ocupacion'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['t1_civil'] ?? ''));
                $sheet->setCellValueExplicit($col++ . $fila, $alumno['t1_tel'] ?? '', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $sheet->setCellValue($col++ . $fila, $alumno['t1_correo'] ?? '');
                $sheet->setCellValue($col++ . $fila, siono($alumno['t1_resp'] ?? null));
                $sheet->setCellValue($col++ . $fila, siono($alumno['t1_recoge'] ?? null));

                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['t2_parentesco'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['t2_nombre'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['t2_apellidos'] ?? ''));
                $sheet->setCellValue($col++ . $fila, !empty($alumno['t2_fecha_nac']) ? date('d/m/Y', strtotime($alumno['t2_fecha_nac'])) : '');
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['t2_curp'] ?? ''));
                $sheet->setCellValue($col++ . $fila, mb_strtoupper($alumno['t2_nac'] ?? ''));
                $sheet->setCellValueExplicit($col++ . $fila, $alumno['t2_tel'] ?? '', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $sheet->setCellValueExplicit($col++ . $fila, $alumno['t2_tel_alt'] ?? '', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $sheet->setCellValue($col++ . $fila, siono($alumno['t2_resp'] ?? null));
                $sheet->setCellValue($col++ . $fila, siono($alumno['t2_recoge'] ?? null));

                // ========================================================
                // MAGIA VISUAL: COLOREAR A LOS "PAUSADOS" PARA QUE RESALTEN
                // ========================================================
                $estado_actual = mb_strtoupper($alumno['estado_inscripcion'] ?? '');
                $ultimaColumnaEscrita = $sheet->getHighestColumn();
                $rangoFilaCompleta = 'A' . $fila . ':' . $ultimaColumnaEscrita . $fila;

                if ($estado_actual === 'PAUSADO') {
                    // Si está pausado, pintamos TODA la fila de un color amarillo claro (advertencia)
                    $sheet->getStyle($rangoFilaCompleta)->getFill()
                        ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                        ->getStartColor()->setARGB('FFFFE699'); // Código Hexadecimal de un amarillo suave

                    // Y ponemos la palabra "PAUSADO" en texto rojo y negrita (Columna E es el ESTADO)
                    $sheet->getStyle('E' . $fila)->getFont()->getColor()->setARGB('FFFF0000');
                    $sheet->getStyle('E' . $fila)->getFont()->setBold(true);
                } else if ($estado_actual === 'ACTIVO') {
                    // Si está activo, solo pintamos la palabra "ACTIVO" en verde para confirmar visualmente
                    $sheet->getStyle('E' . $fila)->getFont()->getColor()->setARGB('FF198754');
                    $sheet->getStyle('E' . $fila)->getFont()->setBold(true);
                }

                $fila++;
            }

            // Auto-ajustar columnas en esta hoja (SOLO LAS QUE EXISTEN)
            $ultimaColumna = $sheet->getHighestColumn();
            $sheet->setAutoFilter('A1:' . $ultimaColumna . '1');

            // Usamos un iterador nativo de PhpSpreadsheet para evitar warnings
            $columnIterator = $sheet->getColumnIterator('A', $ultimaColumna);
            foreach ($columnIterator as $column) {
                $sheet->getColumnDimension($column->getColumnIndex())->setAutoSize(true);
            }

            $sheetIndex++;
        }
    }
    // 5. PONER LA PRIMERA PESTAÑA COMO ACTIVA AL ABRIR
    $spreadsheet->setActiveSheetIndex(0);

    $nombreArchivo = ($tipo === 'masivo') ? 'Matricula_' . ($turno ? $turno : 'Completa') . '.xlsx' : 'Grupo_' . ($grupo_id === 'sin_asignar' ? 'Nuevos' : $grupo_id) . '.xlsx';

    // 6. LIMPIEZA EXTREMA: Vaciamos el buffer que abrimos en la línea 1
    if (ob_get_length()) {
        ob_clean();
    }

    // Cabeceras estrictas para forzar la descarga de Excel
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $nombreArchivo . '"');
    header('Cache-Control: max-age=0');
    header('Cache-Control: max-age=1');
    header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
    header('Cache-Control: cache, must-revalidate');
    header('Pragma: public');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');

    // Matamos el proceso para que no se imprima nada más
    exit();
} catch (Exception $e) {
    // Si hay un error real, lo mostramos en pantalla (pero el archivo no se descarga)
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    die("Error crítico al generar el Excel: " . $e->getMessage());
}
