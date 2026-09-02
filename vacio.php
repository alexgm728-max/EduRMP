<?php
header('Content-Type: application/pdf');

// Ya no necesitamos la conexión a la base de datos ni sesión para un PDF vacío
require_once __DIR__ . '/vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// Función auxiliar para dejar las casillas de verificación (X) en blanco
function check()
{
    return '&nbsp;&nbsp;&nbsp;';
}

// ===============================================
// PREPARACIÓN DEL FONDO COMPLETO (MARCA DE AGUA)
// ==============================================
$ruta_membrete = __DIR__ . '/assets/img/membrete_oficial.png';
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

// Arreglo para imprimir ambos turnos de forma automática
$turnos = [
    [
        'turno' => 'Matutino',
        'escuela' => 'ESC. SEC. OFI. NO. 1062',
        'cct' => '15EES1593Z'
    ],
    [
        'turno' => 'Vespertino',
        'escuela' => 'ESC. SEC. OFI. NO. 1036',
        'cct' => '15EES1563E'
    ]
];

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
            height: 12px; /* Obliga a la línea a dibujarse aunque esté vacía */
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
    </div>';

// Recorrer los turnos para generar la solicitud en blanco para cada uno (Matutino y Vespertino)
foreach ($turnos as $index => $t) {
    
    // Agrega salto de página entre la solicitud del matutino y la del vespertino
    if ($index > 0) {
        $html .= '<div class="salto-pagina"></div>';
    }

    $html .= '
    <div class="header-lema">
        “2026. AÑO DEL HUMANISMO MEXICANO EN EL ESTADO DE MÉXICO”
    </div>

    <div class="header-titles">
        SOLICITUD DE INSCRIPCIÓN Y RE INSCRIPCIÓN<br>
        CICLO ESCOLAR 2026-2027<br><br>
        <div style="text-align: left; padding-left: 20px;">
            MTRO. ALBERTO MARTÍNEZ HERRERA<br>
            DIRECTOR DE LA ' . $t['escuela'] . '<br>
            “MARIANO MATAMOROS” C.C.T ' . $t['cct'] . '<br>
            TURNO ' . mb_strtoupper($t['turno']) . '
        </div>
    </div>

    <p style="text-align: justify; margin-top: 10px;">
        Quien suscribe Padre/Madre/Tutor <span class="u" style="width: 300px;"></span> solicita la inscripción, para el ciclo escolar 2026-2027, al <span class="u" style="width: 30px;"></span> grado, grupo <span class="u" style="width: 30px;"></span> de Educación Secundaria. Aceptando las responsabilidades y compromisos que conlleva, así como el Acuerdo de Convivencia y el Reglamento Interno de la Institución.
    </p>

    <div class="section-title">DATOS DEL ALUMNO</div>
    <table>
        <tr>
            <td width="33%">Primer Apellido: <span class="u" style="width:120px;"></span></td>
            <td width="33%">Segundo Apellido: <span class="u" style="width:120px;"></span></td>
            <td width="34%">Nombre(s): <span class="u" style="width:65%;"></span></td>
        </tr>
    </table>
    <table>
        <tr>
            <td width="50%">Fecha de Nacimiento: <span class="u" style="width:150px;"></span></td>
            <td width="50%">Entidad Federativa de Nacimiento: <span class="u" style="width:150px;"></span></td>
        </tr>
    </table>
    <table>
        <tr>
            <td width="33%">Sexo: <span class="u" style="width:80px;"></span></td>
            <td width="67%">CURP del alumno(a): <span class="u" style="width:250px;"></span></td>
        </tr>
    </table>
    <table>
        <tr>
            <td width="50%">¿Cuál es su escuela de procedencia?: <span class="u" style="width:200px;"></span></td>
            <td width="50%">Correo Electrónico: <span class="u" style="width:200px;"></span></td>
        </tr>
   </table>

   <!-- Folio SAID y Promedio sin condiciones -->
   <table>
       <tr>
           <td width="50%">Folio de Asignación SAID: <span class="u" style="width:200px;"></span></td>
           <td width="50%">Promedio de Primaria: <span class="u" style="width:100px;"></span></td>
       </tr>
   </table>

    <table>
        <tr>
            <td>Tipo de Sangre: <span class="u" style="width:40px;"></span></td>
            <td>Estatura: <span class="u" style="width:40px;"></span></td>
            <td>Peso: <span class="u" style="width:40px;"></span> kg.</td>
            <td>Usa lentes: SI <span class="box">' . check() . '</span> NO <span class="box">' . check() . '</span></td>
            <td>Zapatos ortopédicos: SI <span class="box">' . check() . '</span> NO <span class="box">' . check() . '</span></td>
        </tr>
    </table>
    <table>
        <tr>
            <td width="50%">¿Cuántas personas viven en su casa? Incluyendo al alumno: <span class="u" style="width:30px;"></span></td>
            <td width="20%">¿Tiene alergia?: SI <span class="box">' . check() . '</span> NO <span class="box">' . check() . '</span></td>
            <td width="30%">Descripción: <span class="u" style="width:100px;"></span></td>
        </tr>
        <tr>
            <td width="50%">¿Tiene enfermedad crónica?: SI <span class="box">' . check() . '</span> NO <span class="box">' . check() . '</span></td>
            <td colspan="2">Descripción: <span class="u" style="width:220px;"></span></td>
        </tr>
    </table>
    <table>
        <tr>
            <td>Con quien vive: Padre <span class="box">' . check() . '</span> Madre <span class="box">' . check() . '</span> Ambos <span class="box">' . check() . '</span> Otros <span class="box">' . check() . '</span></td>
            <td>¿Quién sostiene económicamente la casa?: <span class="u" style="width:100px;"></span></td>
        </tr>
    </table>

    <div style="font-weight:bold; margin-top:5px; text-decoration: underline;">SOLO PARA ALUMNOS CON ENTIDAD DE NACIMIENTO EXTRANJERO</div>
    <table>
        <tr>
            <td>País: <span class="u" style="width:120px;"></span></td>
            <td>Estado: <span class="u" style="width:120px;"></span></td>
            <td>Condado: <span class="u" style="width:120px;"></span></td>
        </tr>
    </table>

    <div class="section-title">DOMICILIO DEL ALUMNO</div>
    <table>
        <tr>
            <td width="60%">Calle: <span class="u" style="width:85%;"></span></td>
            <td width="20%">Núm Ext: <span class="u" style="width:50px;"></span></td>
            <td width="20%">Núm Int: <span class="u" style="width:50px;"></span></td>
        </tr>
    </table>
    <table>
        <tr>
            <td width="30%">C.P.: <span class="u" style="width:80px;"></span></td>
            <td width="35%">Entidad: <span class="u" style="width:150px;"></span></td>
            <td width="35%">Municipio: <span class="u" style="width:150px;"></span></td>
        </tr>
    </table>
    <table>
        <tr>
            <td width="30%">Colonia: <span class="u" style="width:150px;"></span></td>
            <td width="70%">Referencia: <span class="u" style="width:90%;"></span></td>
        </tr>
        <tr>
            <td colspan="2">Entre Calles: <span class="u" style="width:85%;"></span></td>
        </tr>
    </table>

    <div class="section-title">DATOS COMPLEMENTARIOS DEL PADRE / MADRE / TUTOR</div>
    <table>
        <tr>
            <td width="25%">Parentesco: <span class="u" style="width:80px;"></span></td>
            <td width="75%">Nombre: <span class="u" style="width:350px;"></span></td>
        </tr>
    </table>
    <table>
        <tr>
            <td width="50%">Fecha Nacimiento: <span class="u" style="width:100px;"></span></td>
            <td width="50%">CURP: <span class="u" style="width:180px;"></span></td>
        </tr>
    </table>
    <table>
        <tr>
            <td>Nacionalidad: <span class="u" style="width:80px;"></span></td>
            <td>Responsable: SI <span class="box">' . check() . '</span> NO <span class="box">' . check() . '</span></td>
            <td>Recoge menor: SI <span class="box">' . check() . '</span> NO <span class="box">' . check() . '</span></td>
        </tr>
    </table>
    <table>
        <tr>
            <td width="33%">Estudios: <span class="u" style="width:100px;"></span></td>
            <td width="33%">Ocupación: <span class="u" style="width:100px;"></span></td>
            <td width="34%">Estado Civil: <span class="u" style="width:100px;"></span></td>
        </tr>
    </table>
    <table>
        <tr>
            <td width="50%">Mismo domicilio del alumno: SI <span class="box">' . check() . '</span> NO <span class="box">' . check() . '</span></td>
            <td width="50%">Teléfono: <span class="u" style="width:120px;"></span></td>
        </tr>
        <tr>
            <td colspan="2">Correo Electrónico: <span class="u" style="width:300px;"></span></td>
        </tr>
    </table>

   <div class="salto-pagina"></div>
   <div class="header-lema">
       “2026. AÑO DEL HUMANISMO MEXICANO EN EL ESTADO DE MÉXICO”
    </div>

    <div style="height: 30px;"></div>

    <div class="section-title">DATOS COMPLEMENTARIOS DEL SEGUNDO TUTOR PADRE / MADRE / TUTOR</div>
    
    <table>
        <tr>
            <td width="25%">Parentesco: <span class="u" style="width:80px;"></span></td>
            <td width="75%">Nombre: <span class="u" style="width:350px;"></span></td>
        </tr>
    </table>
    <table>
        <tr>
            <td width="50%">Fecha Nacimiento: <span class="u" style="width:100px;"></span></td>
            <td width="50%">CURP: <span class="u" style="width:180px;"></span></td>
        </tr>
    </table>
    <table>
        <tr>
            <td>Nacionalidad: <span class="u" style="width:80px;"></span></td>
            <td>Responsable: SI <span class="box">' . check() . '</span> NO <span class="box">' . check() . '</span></td>
            <td>Recoge menor: SI <span class="box">' . check() . '</span> NO <span class="box">' . check() . '</span></td>
        </tr>
    </table>
    <table>
        <tr>
            <td width="50%">Teléfono: <span class="u" style="width:120px;"></span></td>
            <td width="50%">Otro Teléfono: <span class="u" style="width:120px;"></span></td>
        </tr>
    </table>

    <br>
    <table class="border-table" style="width:100%; font-size:10px;">
        <tr>
            <th width="80%">¿El estudiante cuenta con los siguientes apoyos para su aprendizaje?</th>
            <th width="10%">SI</th>
            <th width="10%">NO</th>
        </tr>
        <tr>
            <td style="text-align:left;">Computadora de escritorio o portátil</td>
            <td>' . check() . '</td><td>' . check() . '</td>
        </tr>
        <tr>
            <td style="text-align:left;">Tablet</td>
            <td>' . check() . '</td><td>' . check() . '</td>
        </tr>
        <tr>
            <td style="text-align:left;">Internet en casa</td>
            <td>' . check() . '</td><td>' . check() . '</td>
        </tr>
        <tr>
            <td style="text-align:left;">Internet en celular</td>
            <td>' . check() . '</td><td>' . check() . '</td>
        </tr>
        <tr>
            <td style="text-align:left;">Televisión de paga</td>
            <td>' . check() . '</td><td>' . check() . '</td>
        </tr>
        <tr>
            <td style="text-align:left;">Televisión abierta</td>
            <td>' . check() . '</td><td>' . check() . '</td>
        </tr>
        <tr>
            <td style="text-align:left;">Radio</td>
            <td>' . check() . '</td><td>' . check() . '</td>
        </tr>
    </table>

    <div style="font-weight:bold; margin-top:15px; font-size:11px;">Barreras del aprendizaje</div>
    <table style="font-size: 10px; line-height: 1.8;">
        <tr>
            <td width="50%"><span class="box">' . check() . '</span> Capacidad y aptitudes sobresalientes</td>
            <td width="50%"><span class="box">' . check() . '</span> Discapacidad intelectual</td>
        </tr>
        <tr>
            <td><span class="box">' . check() . '</span> Discapacidad múltiple</td>
            <td><span class="box">' . check() . '</span> Sin discapacidad</td>
        </tr>
        <tr>
            <td><span class="box">' . check() . '</span> Discapacidad física</td>
            <td><span class="box">' . check() . '</span> Discapacidad mental</td>
        </tr>
        <tr>
            <td><span class="box">' . check() . '</span> Discapacidad sensorial</td>
            <td><span class="box">' . check() . '</span> Otra Especificar: <span class="u" style="width:100px;"></span></td>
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
                Fecha: <span class="u" style="width: 120px;"></span>
            </td>
        </tr>
    </table>';
}

$html .= '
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

$nombre_archivo = "Solicitud_Formatos_En_Blanco.pdf";
// Mostrar el PDF en el navegador para guardarlo o imprimirlo (Attachment => false)
$dompdf->stream($nombre_archivo, array("Attachment" => false));