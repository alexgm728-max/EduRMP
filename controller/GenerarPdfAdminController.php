<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/GenerarPdfAdminController.php
header('Content-Type: application/pdf');

session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// 1. Verificación de seguridad: solo Administración (1) y Dirección (4).
// La hoja trae CURP y domicilio del alumno, así que ningún otro rol puede sacarla.
if (!isset($_SESSION['id_usuario']) || !in_array((int)$_SESSION['id_rol'], [1, 4], true)) {
    die("Acceso denegado. Permisos insuficientes.");
}

// 2. Recibir el ID del alumno desde la URL (lo mandamos desde el botón de la tabla)
$id_alumno = $_GET['id'] ?? null;

if (!$id_alumno || !ctype_digit((string)$id_alumno)) {
    die("Error: No se proporcionó el identificador del alumno.");
}

try {
    $db = new Database();
    $conn = $db->getConnection();

    // Obtener el ciclo escolar actual para imprimir el PDF correcto
    $stmtCiclo = $conn->prepare("SELECT valor FROM configuracion_sistema WHERE parametro = 'ciclo_actual'");
    $stmtCiclo->execute();
    $ciclo_actual = $stmtCiclo->fetchColumn();

    // 1. Obtener datos del alumno y su reinscripción del CICLO ACTUAL
    $query = "SELECT r.*, d.*, u.nombre, u.apellido_paterno, u.apellido_materno, u.identificador,
                     u.id_grupo, g.nombre_grupo, g.turno, gr.nombre_grado
              FROM reinscripciones r
              INNER JOIN usuarios u ON r.id_alumno = u.id_usuario
              INNER JOIN domicilios d ON r.id_domicilio = d.id_domicilio
              LEFT JOIN grupos g ON u.id_grupo = g.id_grupo
              LEFT JOIN grados gr ON g.id_grado = gr.id_grado
              WHERE r.id_alumno = :id_alumno AND r.ciclo_escolar = :ciclo_actual
              ORDER BY r.id_reinscripcion DESC LIMIT 1";

    $stmt = $conn->prepare($query);
    $stmt->execute([':id_alumno' => $id_alumno, ':ciclo_actual' => $ciclo_actual]);
    $datos = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$datos) {
        die("Error: El alumno seleccionado no tiene una solicitud de reinscripción generada para el ciclo {$ciclo_actual}.");
    }

    // ==========================================
    // LÓGICA AUTOMÁTICA DE GRADO, GRUPO Y TURNO
    // ==========================================
    if (empty($datos['id_grupo'])) {
        // Es de NUEVO INGRESO
        $grado_pdf = "1";
        $grupo_pdf = "";
        $turno_pdf = "Matutino"; 
    } else {
        // Es alumno de REINSCRIPCIÓN
        $grado_pdf = $datos['nombre_grado'];
        $grupo_pdf = $datos['nombre_grupo'];
        $turno_pdf = $datos['turno'];
    }

    // Definir Escuela y CCT según el turno
    if ($turno_pdf === 'Vespertino') {
        $escuela_pdf = "ESC. SEC. OFI. NO. 1036";
        $cct_pdf = "15EES1563E";
    } else {
        // Turno Matutino
        $escuela_pdf = "ESC. SEC. OFI. NO. 1062"; // <-- ACTUALIZADO 
        $cct_pdf = "15EES1593Z";                 // <-- ACTUALIZADO
    }

    // 2. Obtener Tutor 1
    $stmtT1 = $conn->prepare("SELECT * FROM tutores WHERE id_alumno = :id_alumno AND tipo_tutor = 'Tutor1' LIMIT 1");
    $stmtT1->execute([':id_alumno' => $id_alumno]);
    $tutor1 = $stmtT1->fetch(PDO::FETCH_ASSOC);

    // 3. Obtener Tutor 2 (puede estar vacío)
    $stmtT2 = $conn->prepare("SELECT * FROM tutores WHERE id_alumno = :id_alumno AND tipo_tutor = 'Tutor2' LIMIT 1");
    $stmtT2->execute([':id_alumno' => $id_alumno]);
    $tutor2 = $stmtT2->fetch(PDO::FETCH_ASSOC);

    // Función auxiliar para las casillas (X)
    function check($condicion)
    {
        return $condicion ? 'X' : '&nbsp;&nbsp;&nbsp;';
    }
    
    // Función para auto-ajustar el tamaño de la letra
    function autoLetra($texto)
    {
        $texto = trim($texto ?? '');
        if (empty($texto)) return '';

        $len = mb_strlen($texto, 'UTF-8');
        $texto_mayus = mb_strtoupper($texto);

        // Si es larguísimo, letra pequeña; si es medio largo, letra mediana
        if ($len > 60) {
            return '<span style="font-size: 7.5px;">' . $texto_mayus . '</span>';
        } elseif ($len > 35) {
            return '<span style="font-size: 8.5px;">' . $texto_mayus . '</span>';
        }
        return $texto_mayus;
    }

    // ===============================================
    // PREPARACIÓN DEL FONDO COMPLETO (MARCA DE AGUA)
    // ==============================================
    $ruta_membrete = __DIR__ . '/../assets/img/membrete_oficial.png';
    $membrete_base64 = '';
    $error_imagen = '';

    if (file_exists($ruta_membrete)) {
        $tipo_img = pathinfo($ruta_membrete, PATHINFO_EXTENSION);
        $data_img = file_get_contents($ruta_membrete);
        $membrete_base64 = 'data:image/' . $tipo_img . ';base64,' . base64_encode($data_img);
    } else {
        $error_imagen = '<div style="color:red; font-weight:bold; text-align:center; padding: 20px; border: 2px solid red;">
                         ERROR: No se encontró la imagen del membrete.<br>
                         Por favor, guarda la imagen exactamente en esta ruta:<br>' . $ruta_membrete . '</div>';
    }

    // ==========================================
    // CONSTRUCCIÓN DEL HTML PARA EL PDF
    // ==========================================
    $html = '
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <style>
            @page { margin: 0px; }
            body { 
                font-family: Arial, sans-serif; 
                font-size: 10px; 
                line-height: 1.2; 
                margin: 140px 40px 60px 40px; 
            }
            #bg-image { 
                position: fixed; 
                top: 0px; 
                left: 0px; 
                width: 100%; 
                height: 100%; 
                z-index: -1000; 
            }
            #bg-image img { width: 100%; height: 100%; }
            .header-lema { text-align: center; font-style: italic; font-size: 11px; color: #555; margin-bottom: 10px; }
            .header-titles { text-align: center; font-weight: bold; font-size: 11px; margin-bottom: 10px; }
            .section-title { background-color: #d9d9d9; font-weight: bold; padding: 4px; margin-top: 10px; margin-bottom: 5px; text-transform: uppercase; border: 1px solid #000; }
            table { width: 100%; border-collapse: collapse; margin-bottom: 5px; }
            td { padding: 3px 2px; vertical-align: bottom; }
            .u { 
                border-bottom: 1px solid #000; 
                display: inline-block; 
                padding: 0 5px; 
                text-align: center; 
                vertical-align: bottom;
                white-space: normal; 
                max-width: 100%;
                box-sizing: border-box;
            }        
            .border-table th, .border-table td { border: 1px solid #000; padding: 4px; text-align: center; }
            .border-table th { background-color: #f2f2f2; }
            .box { display: inline-block; border: 1px solid #000; width: 12px; height: 12px; text-align: center; line-height: 12px; font-weight: bold; font-size: 10px; margin-right: 3px;}
            .salto-pagina { page-break-before: always; }
        </style>
    </head>
    <body>
        <div id="bg-image">
            ' . ($membrete_base64 ? '<img src="' . $membrete_base64 . '">' : '') . '
        </div>

        <div class="header-lema">
            “2026. AÑO DEL HUMANISMO MEXICANO EN EL ESTADO DE MÉXICO”
        </div>

        <div class="header-titles">
            SOLICITUD DE INSCRIPCIÓN Y RE INSCRIPCIÓN<br>
            CICLO ESCOLAR ' . $ciclo_actual . '<br><br>
            <div style="text-align: left; padding-left: 20px;">
                MTRO. ALBERTO MARTÍNEZ HERRERA<br>
                DIRECTOR DE LA ' . $escuela_pdf . '<br>
                “MARIANO MATAMOROS” C.C.T ' . $cct_pdf . '<br>
                TURNO ' . mb_strtoupper($turno_pdf) . '
            </div>
        </div>

        <p style="text-align: justify; margin-top: 10px;">
            Quien suscribe Padre/Madre/Tutor <span class="u" style="width: 300px;">' . mb_strtoupper($tutor1['nombre'] . ' ' . $tutor1['apellidos']) . '</span> solicita la inscripción, para el ciclo escolar ' . $ciclo_actual . ', al <span class="u" style="width: 30px;">' . $grado_pdf . '</span> grado, grupo <span class="u" style="width: 30px;">' . $grupo_pdf . '</span> de Educación Secundaria. Aceptando las responsabilidades y compromisos que conlleva, así como el Acuerdo de Convivencia y el Reglamento Interno de la Institución.
        </p>

        <div class="section-title">DATOS DEL ALUMNO</div>
        <table>
            <tr>
                <td width="33%">Primer Apellido: <span class="u" style="width:120px;">' . mb_strtoupper($datos['apellido_paterno']) . '</span></td>
                <td width="33%">Segundo Apellido: <span class="u" style="width:120px;">' . mb_strtoupper($datos['apellido_materno'] ?? '') . '</span></td>
                <td width="34%">Nombre(s): <span class="u" style="width:65%;">' . autoLetra($datos['nombre']) . '</span></td>
            </tr>
        </table>
        <table>
            <tr>
                <td width="50%">Fecha de Nacimiento: <span class="u" style="width:150px;">' . date("d / m / Y", strtotime($datos['fecha_nacimiento'])) . '</span></td>
                <td width="50%">Entidad Federativa de Nacimiento: <span class="u" style="width:150px;">' . mb_strtoupper($datos['entidad_nacimiento']) . '</span></td>
            </tr>
        </table>
        <table>
            <tr>
                <td width="33%">Sexo: <span class="u" style="width:80px;">' . mb_strtoupper($datos['sexo']) . '</span></td>
                <td width="67%">CURP del alumno(a): <span class="u" style="width:250px;">' . mb_strtoupper($datos['identificador'] ?? 'PENDIENTE') . '</span></td>
            </tr>
        </table>
        <table>
            <tr>
                <td width="50%">¿Cuál es su escuela de procedencia?: <span class="u" style="width:200px;">' . mb_strtoupper($datos['escuela_procedencia']) . '</span></td>
                <td width="50%">Correo Electrónico: <span class="u" style="width:200px;">' . $datos['correo_avisos'] . '</span></td>
            </tr>
       </table>

       <table>
           <tr>
               <td width="50%">Folio de Asignación SAID: <span class="u" style="width:200px;">' . mb_strtoupper($datos['folio_said'] ?? '') . '</span></td>
               <td width="50%">Promedio de Primaria: <span class="u" style="width:100px;">' . ($datos['promedio_primaria'] ?? '') . '</span></td>
           </tr>
       </table>

        <table>
            <tr>
                <td>Tipo de Sangre: <span class="u" style="width:40px;">' . $datos['tipo_sangre'] . '</span></td>
                <td>Estatura: <span class="u" style="width:40px;">' . $datos['estatura'] . '</span></td>
                <td>Peso: <span class="u" style="width:40px;">' . $datos['peso'] . '</span> kg.</td>
                <td>Usa lentes: SI <span class="box">' . check($datos['usa_lentes'] == 1) . '</span> NO <span class="box">' . check($datos['usa_lentes'] == 0) . '</span></td>
                <td>Zapatos ortopédicos: SI <span class="box">' . check($datos['zapatos_ortopedicos'] == 1) . '</span> NO <span class="box">' . check($datos['zapatos_ortopedicos'] == 0) . '</span></td>
            </tr>
        </table>
        <table>
            <tr>
                <td width="50%">¿Cuántas personas viven en su casa? Incluyendo al alumno: <span class="u" style="width:30px;">' . $datos['personas_casa'] . '</span></td>
                <td width="20%">¿Tiene alergia?: SI <span class="box">' . check($datos['alergia_si'] == 1) . '</span> NO <span class="box">' . check($datos['alergia_si'] == 0) . '</span></td>
                <td width="30%">Descripción: <span class="u" style="width:100px;">' . mb_strtoupper($datos['alergia_desc'] ?? 'NINGUNA') . '</span></td>
            </tr>
            <tr>
                <td width="50%">¿Tiene enfermedad crónica?: SI <span class="box">' . check($datos['enfermedad_si'] == 1) . '</span> NO <span class="box">' . check($datos['enfermedad_si'] == 0) . '</span></td>
                <td colspan="2">Descripción: <span class="u" style="width:220px;">' . mb_strtoupper($datos['enfermedad_desc'] ?? 'NINGUNA') . '</span></td>
            </tr>
        </table>
        <table>
            <tr>
                <td>Con quien vive: Padre <span class="box">' . check($datos['vive_con'] == 'Padre') . '</span> Madre <span class="box">' . check($datos['vive_con'] == 'Madre') . '</span> Ambos <span class="box">' . check($datos['vive_con'] == 'Ambos') . '</span> Otros <span class="box">' . check($datos['vive_con'] == 'Otros') . '</span></td>
                <td>¿Quién sostiene económicamente la casa?: <span class="u" style="width:100px;">' . mb_strtoupper($datos['sosten_economico']) . '</span></td>
            </tr>
        </table>

        <div style="font-weight:bold; margin-top:5px; text-decoration: underline;">SOLO PARA ALUMNOS CON ENTIDAD DE NACIMIENTO EXTRANJERO</div>
        <table>
            <tr>
                <td>País: <span class="u" style="width:120px;">' . mb_strtoupper($datos['extranjero_pais'] ?? '') . '</span></td>
                <td>Estado: <span class="u" style="width:120px;">' . mb_strtoupper($datos['extranjero_estado'] ?? '') . '</span></td>
                <td>Condado: <span class="u" style="width:120px;">' . mb_strtoupper($datos['extranjero_condado'] ?? '') . '</span></td>
            </tr>
        </table>

        <div class="section-title">DOMICILIO DEL ALUMNO</div>
        <table>
            <tr>
                <td width="60%">Calle: <span class="u" style="width:85% ;">' . autoLetra($datos['calle']) . '</span></td>
                <td width="20%">Núm Ext: <span class="u" style="width:50px;">' . mb_strtoupper($datos['num_ext']) . '</span></td>
                <td width="20%">Núm Int: <span class="u" style="width:50px;">' . mb_strtoupper($datos['num_int'] ?? '') . '</span></td>
            </tr>
        </table>
        <table>
            <tr>
                <td width="30%">C.P.: <span class="u" style="width:80px;">' . $datos['cp'] . '</span></td>
                <td width="35%">Entidad: <span class="u" style="width:150px;">' . mb_strtoupper($datos['entidad_federativa']) . '</span></td>
                <td width="35%">Municipio: <span class="u" style="width:150px;">' . mb_strtoupper($datos['municipio']) . '</span></td>
            </tr>
        </table>
        <table>
            <tr>
                <td width="30%">Colonia: <span class="u" style="width:150px;">' . mb_strtoupper($datos['colonia']) . '</span></td>
                <td width="70%">Referencia: <span class="u" style="width:90%;">' . autoLetra($datos['referencia']) . '</span></td>
            </tr>
            <tr>
                <td colspan="2">Entre Calles: <span class="u" style="width:85%;">' . autoLetra($datos['entre_calles']) . '</span></td>
            </tr>
        </table>

        <div class="section-title">DATOS COMPLEMENTARIOS DEL PADRE / MADRE / TUTOR</div>
        <table>
            <tr>
                <td width="25%">Parentesco: <span class="u" style="width:80px;">' . mb_strtoupper($tutor1['parentesco']) . '</span></td>
                <td width="75%">Nombre: <span class="u" style="width:350px;">' . mb_strtoupper($tutor1['nombre'] . ' ' . $tutor1['apellidos']) . '</span></td>
            </tr>
        </table>
        <table>
            <tr>
                <td width="50%">Fecha Nacimiento: <span class="u" style="width:100px;">' . date("d/m/Y", strtotime($tutor1['fecha_nacimiento'])) . '</span></td>
                <td width="50%">CURP: <span class="u" style="width:180px;">' . mb_strtoupper($tutor1['curp']) . '</span></td>
            </tr>
        </table>
        <table>
            <tr>
                <td>Nacionalidad: <span class="u" style="width:80px;">' . mb_strtoupper($tutor1['nacionalidad']) . '</span></td>
                <td>Responsable: SI <span class="box">' . check($tutor1['es_responsable'] == 1) . '</span> NO <span class="box">' . check($tutor1['es_responsable'] == 0) . '</span></td>
                <td>Recoge menor: SI <span class="box">' . check($tutor1['recoge_menor'] == 1) . '</span> NO <span class="box">' . check($tutor1['recoge_menor'] == 0) . '</span></td>
            </tr>
        </table>
        <table>
            <tr>
                <td width="33%">Estudios: <span class="u" style="width:100px;">' . mb_strtoupper($tutor1['nivel_estudios']) . '</span></td>
                <td width="33%">Ocupación: <span class="u" style="width:100px;">' . mb_strtoupper($tutor1['ocupacion']) . '</span></td>
                <td width="34%">Estado Civil: <span class="u" style="width:100px;">' . mb_strtoupper($tutor1['estado_civil']) . '</span></td>
            </tr>
        </table>
        <table>
            <tr>
                <td width="50%">Mismo domicilio del alumno: SI <span class="box">' . check($tutor1['mismo_domicilio'] == 1) . '</span> NO <span class="box">' . check($tutor1['mismo_domicilio'] == 0) . '</span></td>
                <td width="50%">Teléfono: <span class="u" style="width:120px;">' . $tutor1['telefono'] . '</span></td>
            </tr>
            <tr>
                <td colspan="2">Correo Electrónico: <span class="u" style="width:300px;">' . $tutor1['correo'] . '</span></td>
            </tr>
        </table>

       <div class="salto-pagina"></div>
       <div class="header-lema">
           “2026. AÑO DEL HUMANISMO MEXICANO EN EL ESTADO DE MÉXICO”
        </div>

        <div style="height: 30px;"></div>

        <div class="section-title">DATOS COMPLEMENTARIOS DEL SEGUNDO TUTOR PADRE / MADRE / TUTOR</div>
        ';

    if ($tutor2) {
        $html .= '
            <table>
                <tr>
                    <td width="25%">Parentesco: <span class="u" style="width:80px;">' . mb_strtoupper($tutor2['parentesco']) . '</span></td>
                    <td width="75%">Nombre: <span class="u" style="width:350px;">' . mb_strtoupper($tutor2['nombre'] . ' ' . $tutor2['apellidos']) . '</span></td>
                </tr>
            </table>
            <table>
                <tr>
                    <td width="50%">Fecha Nacimiento: <span class="u" style="width:100px;">' . (!empty($tutor2['fecha_nacimiento']) ? date("d/m/Y", strtotime($tutor2['fecha_nacimiento'])) : '') . '</span></td>
                    <td width="50%">CURP: <span class="u" style="width:180px;">' . mb_strtoupper($tutor2['curp']) . '</span></td>
                </tr>
            </table>
            <table>
                <tr>
                    <td>Nacionalidad: <span class="u" style="width:80px;">' . mb_strtoupper($tutor2['nacionalidad']) . '</span></td>
                    <td>Responsable: SI <span class="box">' . check($tutor2['es_responsable'] == 1) . '</span> NO <span class="box">' . check($tutor2['es_responsable'] == 0) . '</span></td>
                    <td>Recoge menor: SI <span class="box">' . check($tutor2['recoge_menor'] == 1) . '</span> NO <span class="box">' . check($tutor2['recoge_menor'] == 0) . '</span></td>
                </tr>
            </table>
            <table>
                <tr>
                    <td width="50%">Teléfono: <span class="u" style="width:120px;">' . $tutor2['telefono'] . '</span></td>
                    <td width="50%">Otro Teléfono: <span class="u" style="width:120px;">' . $tutor2['telefono_alt'] . '</span></td>
                </tr>
            </table>';
    } else {
        $html .= '<p style="text-align:center; font-style:italic;">NO REGISTRÓ SEGUNDO TUTOR</p>';
    }

    $html .= '
        <br>
        <table class="border-table" style="width:100%; font-size:10px;">
            <tr>
                <th width="80%">¿El estudiante cuenta con los siguientes apoyos para su aprendizaje?</th>
                <th width="10%">SI</th>
                <th width="10%">NO</th>
            </tr>
            <tr>
                <td style="text-align:left;">Computadora de escritorio o portátil</td>
                <td>' . check($datos['rec_pc'] == 1) . '</td><td>' . check($datos['rec_pc'] == 0) . '</td>
            </tr>
            <tr>
                <td style="text-align:left;">Tablet</td>
                <td>' . check($datos['rec_tablet'] == 1) . '</td><td>' . check($datos['rec_tablet'] == 0) . '</td>
            </tr>
            <tr>
                <td style="text-align:left;">Internet en casa</td>
                <td>' . check($datos['rec_internet_casa'] == 1) . '</td><td>' . check($datos['rec_internet_casa'] == 0) . '</td>
            </tr>
            <tr>
                <td style="text-align:left;">Internet en celular</td>
                <td>' . check($datos['rec_internet_celular'] == 1) . '</td><td>' . check($datos['rec_internet_celular'] == 0) . '</td>
            </tr>
            <tr>
                <td style="text-align:left;">Televisión de paga</td>
                <td>' . check($datos['rec_tv_paga'] == 1) . '</td><td>' . check($datos['rec_tv_paga'] == 0) . '</td>
            </tr>
            <tr>
                <td style="text-align:left;">Televisión abierta</td>
                <td>' . check($datos['rec_tv_abierta'] == 1) . '</td><td>' . check($datos['rec_tv_abierta'] == 0) . '</td>
            </tr>
            <tr>
                <td style="text-align:left;">Radio</td>
                <td>' . check($datos['rec_radio'] == 1) . '</td><td>' . check($datos['rec_radio'] == 0) . '</td>
            </tr>
        </table>

        <div style="font-weight:bold; margin-top:15px; font-size:11px;">Barreras del aprendizaje</div>
        <table style="font-size: 10px; line-height: 1.8;">
            <tr>
                <td width="50%"><span class="box">' . check($datos['barrera_aprendizaje'] == 'Capacidad y aptitudes sobresalientes') . '</span> Capacidad y aptitudes sobresalientes</td>
                <td width="50%"><span class="box">' . check($datos['barrera_aprendizaje'] == 'Discapacidad intelectual') . '</span> Discapacidad intelectual</td>
            </tr>
            <tr>
                <td><span class="box">' . check($datos['barrera_aprendizaje'] == 'Discapacidad múltiple') . '</span> Discapacidad múltiple</td>
                <td><span class="box">' . check($datos['barrera_aprendizaje'] == 'Sin discapacidad') . '</span> Sin discapacidad</td>
            </tr>
            <tr>
                <td><span class="box">' . check($datos['barrera_aprendizaje'] == 'Discapacidad física') . '</span> Discapacidad física</td>
                <td><span class="box">' . check($datos['barrera_aprendizaje'] == 'Discapacidad mental') . '</span> Discapacidad mental</td>
            </tr>
            <tr>
                <td><span class="box">' . check($datos['barrera_aprendizaje'] == 'Discapacidad sensorial') . '</span> Discapacidad sensorial</td>
                <td><span class="box">' . check($datos['barrera_aprendizaje'] == 'Otra') . '</span> Especificar: <span class="u" style="width:100px;">' . mb_strtoupper($datos['barrera_especificar'] ?? '') . '</span></td>
            </tr>
        </table>

        <table style="margin-top: 50px; text-align: center;">
            <tr>
                <td width="50%">
                        <div style="height: 30px;"></div>

                    ___________________________________________________<br>
                    Nombre y firma del padre/madre/tutor/quien inscribe.
                </td>
                <td width="50%">
                    Fecha de Solicitud: <span class="u" style="width: 120px;">' . date("d / m / Y", strtotime($datos['fecha_creacion'] ?? 'now')) . '</span>
                </td>
            </tr>
        </table>
    </body>
    </html>';

    // ==========================================
    // RENDERIZADO DEL PDF CON DOMPDF
    // ==========================================
    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', true);

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html);

    // TAMAÑO CARTA
    $dompdf->setPaper('Letter', 'portrait');

    $dompdf->render();

    $nombre_archivo = "Solicitud_" . mb_strtoupper($datos['identificador']) . "_" . $ciclo_actual . ".pdf";
    $dompdf->stream($nombre_archivo, array("Attachment" => true));
} catch (PDOException $e) {
    error_log('GenerarPdfAdmin: ' . $e->getMessage());
    die("Error al generar el documento. Intenta de nuevo.");
}
?>