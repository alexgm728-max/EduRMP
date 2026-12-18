<?php
// views/alumnos/reconocimientos.php
require_once '../../controller/AlumnoReconocimientosController.php';
require_once '../../config/estilo_materia.php';

include '../layouts/header.php';
include '../layouts/sidebar.php';
include '../layouts/navbar.php';

$logros = $datos_rec['logros'];
$materias = $datos_rec['materias'];
$gen = $datos_rec['general'];
$meta = [
    'honor'         => ['fa-crown', 'warning', 'Personal'],
    'perfecto'      => ['fa-gem', 'info', 'Personal'],
    'excelencia'    => ['fa-medal', 'warning', 'Personal'],
    'asistencia'    => ['fa-calendar-check', 'success', 'Personal'],
    'lugar'         => ['fa-ranking-star', 'primary', 'De tu grupo'],
    'mejor_materia' => ['fa-bookmark', 'danger', 'De tu grupo'],
    'mejora'        => ['fa-arrow-trend-up', 'success', 'De tu grupo'],
    'personal'      => ['fa-heart', 'danger', 'De la Dirección'],
];
?>

<style>
    .medalla { flex-shrink: 0; width: 68px; height: 68px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.9rem; box-shadow: 0 6px 16px rgba(0,0,0,.12), inset 0 -4px 8px rgba(0,0,0,.12); }
    .logro-card { transition: transform .15s, box-shadow .15s; }
    .logro-card:hover { transform: translateY(-3px); box-shadow: 0 .6rem 1.2rem rgba(0,0,0,.1) !important; }
</style>

<div class="container-fluid p-4 fade-in-anim">
    <div class="row justify-content-center">
        <div class="col-lg-10">

            <div class="mb-4">
                <h2 class="fw-bold mb-0 text-primary"><i class="fa-solid fa-trophy me-2"></i> Mis reconocimientos</h2>
                <p class="text-muted mb-0">Logros por tus calificaciones y tu asistencia. Se actualizan solos conforme tus profesores capturan.</p>
            </div>

            <?php if (empty($logros)): ?>
                <div class="card border-0 shadow-sm p-4 mb-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="medalla bg-body-secondary text-body-tertiary"><i class="fa-solid fa-trophy"></i></div>
                        <div>
                            <h5 class="fw-bold mb-1">Aún no tienes reconocimientos</h5>
                            <p class="text-muted mb-0 small">Los logros llegan con promedio de <?php echo Reconocimiento::UMBRAL_PROMEDIO; ?> o más y asistencia de <?php echo Reconocimiento::UMBRAL_ASISTENCIA; ?>% o más. Abajo ves qué tan cerca estás.</p>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="row g-3 mb-4">
                    <?php foreach ($logros as $l):
                        [$ico, $col, $sub] = $meta[$l['tipo']] ?? ['fa-award', 'primary', ''];
                        $e = $l['materia'] !== null ? EstiloMateria::resolver($materias[$l['materia']]['materia'], $materias[$l['materia']]['color'], $materias[$l['materia']]['icono']) : null;
                    ?>
                        <div class="col-12 col-lg-6">
                            <div class="card logro-card border-0 shadow-sm h-100">
                                <div class="card-body p-4 d-flex align-items-center gap-3">
                                    <div class="medalla bg-<?php echo $col; ?> <?php echo $col === 'warning' ? 'text-dark' : 'text-white'; ?>"><i class="fa-solid <?php echo $ico; ?>"></i></div>
                                    <div>
                                        <div class="fw-bolder"><?php echo htmlspecialchars($l['titulo']); ?></div>
                                        <div class="text-dark"><?php echo htmlspecialchars($l['detalle']); ?></div>
                                        <div class="small text-muted"><?php echo $sub; ?></div>
                                        <a href="../../controller/ReconocimientoPdf.php?k=<?php echo rawurlencode($l['clave']); ?>" class="btn btn-sm btn-outline-primary rounded-pill mt-2 px-3">
                                            <i class="fa-solid fa-file-pdf me-1"></i> Descargar PDF
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><h5 class="fw-bold mb-0"><i class="fa-solid fa-bullseye text-primary me-2"></i>Qué tan cerca estás</h5></div>
                <div class="card-body p-0">
                    <?php if (empty($materias)): ?>
                        <p class="text-muted p-4 mb-0">Todavía no hay materias con información.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light"><tr><th class="ps-4">Materia</th><th style="width:30%">Promedio (meta <?php echo Reconocimiento::UMBRAL_PROMEDIO; ?>)</th><th style="width:30%">Asistencia (meta <?php echo Reconocimiento::UMBRAL_ASISTENCIA; ?>%)</th></tr></thead>
                                <tbody>
                                <?php foreach ($materias as $m):
                                    $e = EstiloMateria::resolver($m['materia'], $m['color'], $m['icono']);
                                    $p = $m['promedio']; $a = $m['asistencia'];
                                    $p_ok = $p !== null && $p >= Reconocimiento::UMBRAL_PROMEDIO;
                                    $a_ok = $a !== null && $m['registros'] >= Reconocimiento::MIN_REGISTROS && $a >= Reconocimiento::UMBRAL_ASISTENCIA;
                                ?>
                                    <tr>
                                        <td class="ps-4">
                                            <span class="badge bg-<?php echo $e['color']; ?>-subtle text-<?php echo $e['color']; ?>-emphasis"><i class="fa-solid <?php echo htmlspecialchars($e['icono']); ?> me-1"></i><?php echo htmlspecialchars($m['materia']); ?></span>
                                        </td>
                                        <td>
                                            <?php if ($p === null): ?><span class="text-muted small">Sin calificación</span><?php else: ?>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="progress flex-grow-1" style="height:8px;"><div class="progress-bar bg-<?php echo $p_ok ? 'success' : 'primary'; ?>" style="width: <?php echo min(100, $p * 10); ?>%"></div></div>
                                                    <span class="fw-bold small"><?php echo number_format($p, 1); ?> <?php echo $p_ok ? '<i class="fa-solid fa-circle-check text-success"></i>' : ''; ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($a === null): ?><span class="text-muted small">Sin asistencias</span><?php else: ?>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="progress flex-grow-1" style="height:8px;"><div class="progress-bar bg-<?php echo $a_ok ? 'success' : 'primary'; ?>" style="width: <?php echo $a; ?>%"></div></div>
                                                    <span class="fw-bold small"><?php echo $a; ?>% <?php echo $a_ok ? '<i class="fa-solid fa-circle-check text-success"></i>' : ''; ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <p class="text-muted small mt-3 mb-0">La asistencia cuenta presentes y retardos; las faltas justificadas no la bajan. Para el logro de asistencia de una materia se necesitan al menos <?php echo Reconocimiento::MIN_REGISTROS; ?> clases registradas.</p>
        </div>
    </div>
</div>

<?php include '../layouts/footer.php'; ?>
