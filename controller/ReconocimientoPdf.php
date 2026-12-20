<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/ReconocimientoPdf.php
/**
 * Descarga un reconocimiento en PDF (diploma, hoja carta horizontal).
 *  - Alumno:           ?k=<clave del logro>             (solo puede bajar los que realmente tiene)
 *  - Admin/Director:   ?k=personal:<id>&alumno=<id>     (para imprimir los que otorgan)
 * La clave se vuelve a validar en el servidor: no se puede fabricar un diploma que no se ganó.
 */
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Reconocimiento.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

function pdf_error($codigo, $msg)
{
    http_response_code($codigo);
    header('Content-Type: text/plain; charset=utf-8');
    echo $msg;
    exit();
}

$id_rol = (int)($_SESSION['id_rol'] ?? 0);
if (empty($_SESSION['id_usuario'])) pdf_error(403, 'Acceso denegado');

$clave = (string)($_GET['k'] ?? '');
if ($clave === '' || strlen($clave) > 40 || !preg_match('/^[a-z_]+(:\d+)?$/', $clave)) pdf_error(400, 'Reconocimiento no válido');

if ($id_rol === 3) {
    $id_alumno = (int)$_SESSION['id_usuario'];
} elseif (($id_rol === 1 || $id_rol === 4) && ctype_digit((string)($_GET['alumno'] ?? '')) && strpos($clave, 'personal:') === 0) {
    $id_alumno = (int)$_GET['alumno'];
} else {
    pdf_error(403, 'Acceso denegado');
}

try {
    $rec = new Reconocimiento();
    $logro = $rec->buscar($id_alumno, $clave);
    if (!$logro) pdf_error(404, 'Este reconocimiento no está disponible');

    $db = (new Database())->getConnection();
    $st = $db->prepare(
        "SELECT u.nombre, u.apellido_paterno, u.apellido_materno, g.nombre_grupo, g.turno, gr.nombre_grado
         FROM usuarios u LEFT JOIN grupos g ON g.id_grupo = u.id_grupo LEFT JOIN grados gr ON gr.id_grado = g.id_grado
         WHERE u.id_usuario = :a AND u.id_rol = 3"
    );
    $st->execute([':a' => $id_alumno]);
    $al = $st->fetch(PDO::FETCH_ASSOC);
    if (!$al) pdf_error(404, 'Alumno no encontrado');
} catch (Throwable $e) {
    error_log('ReconocimientoPdf: ' . $e->getMessage());
    pdf_error(500, 'No se pudo generar el reconocimiento');
}

$h = function ($t) { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); };
$nombre = mb_strtoupper(trim($al['nombre'] . ' ' . $al['apellido_paterno'] . ' ' . $al['apellido_materno']), 'UTF-8');
$vesp = (stripos((string)$al['turno'], 'vesp') !== false);
$escuela = $vesp ? 'ESC. SEC. OFI. NO. 1036' : 'ESC. SEC. OFI. NO. 1062'; // mismos números que usa la hoja de reinscripción
$logo = __DIR__ . '/../assets/img/' . ($vesp ? 'Turno_Vespertino.jpeg' : 'Turno_Matutino.jpeg');
$logo_src = is_file($logo) ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($logo)) : '';

$meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$fecha = date('j') . ' de ' . $meses[(int)date('n') - 1] . ' de ' . date('Y');
$grado_grupo = trim(($al['nombre_grado'] ? $al['nombre_grado'] . ' ' : '') . ($al['nombre_grupo'] ?? '') . ($al['turno'] ? ' · Turno ' . strtolower($al['turno']) : ''));

$colorLinea = '#b8892b';   // dorado
$colorTitulo = '#1d3a6b';   // azul marino

$html = '<html><head><meta charset="utf-8"><style>
@page { margin: 0; }
body { margin: 0; font-family: "DejaVu Serif", serif; color: #222; }
.marco { position: absolute; top: 22px; left: 22px; right: 22px; bottom: 22px; border: 6px double ' . $colorLinea . '; }
.interior { position: absolute; top: 46px; left: 44px; right: 44px; bottom: 36px; text-align: center; }
.escuela { font-size: 11pt; letter-spacing: 3px; color: ' . $colorTitulo . '; margin-top: 4px; }
.titulo { font-size: 38pt; color: ' . $colorTitulo . '; letter-spacing: 6px; margin: 14px 0 0 0; }
.sub { font-size: 14pt; color: ' . $colorLinea . '; letter-spacing: 2px; margin: 0 0 14px 0; }
.otorga { font-size: 12pt; color: #555; margin: 8px 0 6px 0; }
.nombre { font-size: 25pt; color: #111; border-bottom: 2px solid ' . $colorLinea . '; display: inline-block; padding: 0 26px 4px 26px; margin-bottom: 4px; }
.gg { font-size: 10pt; color: #666; margin-bottom: 14px; }
.motivo { font-size: 14pt; line-height: 1.55; margin: 0 50px; color: #333; }
.premio { font-size: 20pt; color: ' . $colorTitulo . '; font-weight: bold; margin: 14px 0 10px 0; }
.firmas { margin-top: 92px; }
.firmas td { text-align: center; width: 33%; font-size: 10pt; color: #444; vertical-align: bottom; }
.linea { border-top: 1px solid #555; margin: 0 24px; padding-top: 4px; }
.estrella { font-family: "DejaVu Sans", sans-serif; font-size: 22pt; color: ' . $colorLinea . '; margin: 2px 0 0 0; }
</style></head><body>
<div class="marco"></div>
<div class="interior">
  ' . ($logo_src ? '<img src="' . $logo_src . '" style="height:84px;">' : '') . '
  <div class="escuela">' . $h($escuela) . '</div>
  <div class="titulo">RECONOCIMIENTO</div>
  <div class="estrella">&#9733;</div>
  <div class="otorga">Se otorga el presente a</div>
  <div class="nombre">' . $h($nombre) . '</div>
  <div class="gg">' . $h($grado_grupo) . '</div>
  <div class="premio">' . $h($logro['titulo']) . '</div>
  <div class="motivo">por ' . $h($logro['motivo']) . '.</div>
  <table class="firmas" width="100%"><tr>
    <td><div class="linea">Dirección</div></td>
    <td>' . $h($fecha) . '</td>
    <td><div class="linea">Docente</div></td>
  </tr></table>
</div></body></html>';

$options = new Options();
$options->set('isRemoteEnabled', false);
$options->set('chroot', realpath(__DIR__ . '/..'));
$options->set('defaultFont', 'DejaVu Serif');
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('Letter', 'landscape');
$dompdf->render();

$limpio = function ($t) { $t = iconv('UTF-8', 'ASCII//TRANSLIT', (string)$t); return trim(preg_replace('/[^A-Za-z0-9]+/', '_', $t), '_'); };
$archivo = 'Reconocimiento_' . $limpio($logro['titulo']) . '_' . $limpio($al['nombre'] . ' ' . $al['apellido_paterno']) . '.pdf';
$dompdf->stream($archivo, ['Attachment' => true]);
