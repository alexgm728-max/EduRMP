<?php
// views/alumnos/anuncios.php
require_once '../../controller/AnunciosPageController.php';
require_once '../../config/estilo_materia.php';
require_once '../../config/archivos.php';

include '../layouts/header.php';
include '../layouts/sidebar.php';
include '../layouts/navbar.php';

$es_alumno = (($_SESSION['id_rol'] ?? 0) == 3);
$n_inst = count($globales);
$n_mat = count($avisos_clase);
$n_para_ti = count(array_filter($avisos_clase, function ($a) { return ($a['alcance'] ?? 'grupo') === 'alumnos'; }));

// Pestaña inicial: la que tenga el aviso más reciente (en empate, la de las materias)
$tab_inicial = 'inst';
if ($es_alumno && $n_mat > 0) {
    $f_inst = $n_inst ? strtotime($globales[0]['fecha_publicacion']) : 0;
    $f_mat = strtotime($avisos_clase[0]['fecha_publicacion']);
    $tab_inicial = ($f_mat >= $f_inst) ? 'mat' : 'inst';
}

/** Tarjeta vacía compacta */
function aviso_vacio($icono, $titulo, $texto)
{
    echo '<div class="d-flex align-items-center gap-3 p-3 rounded-3 bg-body-tertiary text-muted">'
        . '<i class="fa-regular ' . $icono . ' fa-xl opacity-50"></i>'
        . '<div><div class="fw-bold small">' . htmlspecialchars($titulo) . '</div>'
        . '<div class="small">' . htmlspecialchars($texto) . '</div></div></div>';
}
?>

<style>
    .av-tabs .nav-link { border-radius: 999px; font-weight: 600; color: var(--bs-secondary-color); padding: .55rem 1.1rem; }
    .av-tabs .nav-link.active { background: var(--bs-primary); color: #fff; }
    .av-tabs .nav-link.active .badge { background: rgba(255,255,255,.25) !important; color: #fff !important; }
    .av-materia { display: inline-flex; align-items: center; gap: .45rem; padding: .2rem .7rem .2rem .25rem; border-radius: 999px; font-size: .85rem; }
    .av-materia .ico { width: 26px; height: 26px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: .75rem; }
    .av-personal { background: linear-gradient(90deg, var(--bs-primary-bg-subtle) 0, #fff 45%); }
</style>

<div class="container-fluid p-4 fade-in-anim">
    <div class="row justify-content-center">
        <div class="col-lg-10">

            <div class="mb-4">
                <h2 class="fw-bold mb-0 text-primary"><i class="fa-solid fa-bullhorn me-2"></i> Avisos</h2>
                <p class="text-muted mb-0">Comunicados de la escuela y mensajes de tus profesores, cada uno en su lugar.</p>
            </div>

            <?php if ($es_alumno): ?>
                <ul class="nav nav-pills av-tabs gap-2 mb-4" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link <?php echo $tab_inicial === 'inst' ? 'active' : ''; ?>" data-bs-toggle="pill" data-bs-target="#tab-inst" type="button" role="tab">
                            <i class="fa-solid fa-school me-1"></i> Institucionales
                            <span class="badge bg-secondary-subtle text-secondary-emphasis rounded-pill ms-1"><?php echo $n_inst; ?></span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link <?php echo $tab_inicial === 'mat' ? 'active' : ''; ?>" data-bs-toggle="pill" data-bs-target="#tab-mat" type="button" role="tab">
                            <i class="fa-solid fa-chalkboard-user me-1"></i> De mis materias
                            <span class="badge bg-secondary-subtle text-secondary-emphasis rounded-pill ms-1"><?php echo $n_mat; ?></span>
                        </button>
                    </li>
                </ul>
            <?php endif; ?>

            <div class="tab-content">

                <!-- ============ INSTITUCIONALES ============ -->
                <div class="tab-pane fade <?php echo (!$es_alumno || $tab_inicial === 'inst') ? 'show active' : ''; ?>" id="tab-inst" role="tabpanel">
                    <?php if (empty($globales)): ?>
                        <?php aviso_vacio('fa-newspaper', 'Sin comunicados oficiales', 'La Dirección no ha publicado comunicados recientes.'); ?>
                    <?php else: ?>
                        <div class="row g-3">
                            <?php foreach ($globales as $g): ?>
                                <div class="col-12">
                                    <div class="card border-0 shadow-sm hover-shadow transition-all border-start border-4 border-primary">
                                        <div class="card-body p-4">
                                            <div class="d-flex align-items-center mb-3">
                                                <div class="bg-primary bg-opacity-10 text-primary rounded-circle p-3 me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                                    <i class="fa-solid fa-school fa-lg"></i>
                                                </div>
                                                <div>
                                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                                        <h5 class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($g['titulo']); ?></h5>
                                                        <?php if (strtotime($g['fecha_publicacion']) > strtotime('-3 days')): ?>
                                                            <span class="badge bg-danger rounded-pill small">Nuevo</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <small class="text-muted">
                                                        <span class="badge bg-primary-subtle text-primary-emphasis me-1">Institucional</span>
                                                        Publicado por <strong><?php echo htmlspecialchars($g['nombre'] . ' ' . $g['apellido_paterno']); ?></strong>
                                                        &bull; <?php echo date('d M Y, h:i A', strtotime($g['fecha_publicacion'])); ?>
                                                    </small>
                                                </div>
                                            </div>
                                            <div class="bg-light p-3 rounded border border-light">
                                                <p class="card-text text-secondary mb-0" style="white-space: pre-line; font-size: 1.05rem;"><?php echo htmlspecialchars($g['mensaje']); ?></p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($es_alumno): ?>
                <!-- ============ DE MIS MATERIAS ============ -->
                <div class="tab-pane fade <?php echo $tab_inicial === 'mat' ? 'show active' : ''; ?>" id="tab-mat" role="tabpanel">
                    <?php if (empty($avisos_clase)): ?>
                        <?php aviso_vacio('fa-bell', 'Sin avisos de tus materias', 'Tus profesores aún no han publicado avisos.'); ?>
                    <?php else: ?>
                        <?php if ($n_para_ti > 0): ?>
                            <div class="btn-group btn-group-sm mb-3" role="group" id="filtro-alcance">
                                <button type="button" class="btn btn-outline-primary active" data-f="todos">Todos (<?php echo $n_mat; ?>)</button>
                                <button type="button" class="btn btn-outline-primary" data-f="alumnos"><i class="fa-solid fa-user me-1"></i>Para ti (<?php echo $n_para_ti; ?>)</button>
                                <button type="button" class="btn btn-outline-primary" data-f="grupo"><i class="fa-solid fa-users me-1"></i>Del grupo (<?php echo $n_mat - $n_para_ti; ?>)</button>
                            </div>
                        <?php endif; ?>
                        <div class="row g-3" id="lista-avisos-materias">
                            <?php foreach ($avisos_clase as $a):
                                $e = EstiloMateria::resolver($a['nombre_materia'], $a['color'] ?? null, $a['icono'] ?? null);
                                $c = $e['color'];
                                $txt_ico = ($c === 'warning') ? 'text-dark' : 'text-white';
                                $personal = (($a['alcance'] ?? 'grupo') === 'alumnos');
                            ?>
                                <div class="col-12 aviso-item" data-alcance="<?php echo $personal ? 'alumnos' : 'grupo'; ?>">
                                    <div class="card border-0 shadow-sm hover-shadow transition-all border-start border-4 border-<?php echo $c; ?> <?php echo $personal ? 'av-personal' : ''; ?>">
                                        <div class="card-body p-4">
                                            <div class="d-flex align-items-center flex-wrap gap-2 mb-2">
                                                <span class="av-materia bg-<?php echo $c; ?>-subtle text-<?php echo $c; ?>-emphasis">
                                                    <span class="ico bg-<?php echo $c; ?> <?php echo $txt_ico; ?>"><i class="fa-solid <?php echo htmlspecialchars($e['icono']); ?>"></i></span>
                                                    <span class="fw-bold"><?php echo htmlspecialchars($a['nombre_materia']); ?></span>
                                                </span>
                                                <span class="small text-dark">Prof. <strong><?php echo EstiloMateria::profesor($a['profesor_nombre'], $a['profesor_apellido']); ?></strong></span>
                                                <span class="ms-auto small text-muted"><?php echo date('d M Y, h:i A', strtotime($a['fecha_publicacion'])); ?></span>
                                            </div>
                                            <div class="d-flex align-items-center gap-2 flex-wrap mb-2">
                                                <h5 class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($a['titulo']); ?></h5>
                                                <?php if (strtotime($a['fecha_publicacion']) > strtotime('-3 days')): ?>
                                                    <span class="badge bg-danger rounded-pill small">Nuevo</span>
                                                <?php endif; ?>
                                                <?php if ($personal): ?>
                                                    <span class="badge bg-primary rounded-pill"><i class="fa-solid fa-user me-1"></i> Solo para ti</span>
                                                <?php else: ?>
                                                    <span class="badge bg-success-subtle text-success-emphasis rounded-pill"><i class="fa-solid fa-users me-1"></i> Todo el grupo</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="bg-light p-3 rounded border border-light">
                                                <p class="card-text text-secondary mb-0" style="white-space: pre-line; font-size: 1.05rem;"><?php echo htmlspecialchars($a['mensaje']); ?></p>
                                            </div>
                                            <?php if (!empty($a['archivo'])): ?>
                                                <div class="mt-3 d-flex align-items-center flex-wrap gap-2">
                                                    <a href="../../controller/ArchivoController.php?t=aviso&id=<?php echo (int)$a['id']; ?>" target="_blank"
                                                        class="btn btn-sm btn-outline-<?php echo $c === 'warning' ? 'dark' : $c; ?> rounded-pill px-3">
                                                        <i class="fa-solid fa-paperclip me-1"></i> <?php echo htmlspecialchars($a['archivo_nombre'] ?: 'Archivo adjunto'); ?>
                                                        <?php if (!empty($a['archivo_tamano'])): ?>
                                                            <span class="text-muted">(<?php echo Archivos::formatoTamano($a['archivo_tamano']); ?>)</span>
                                                        <?php endif; ?>
                                                    </a>
                                                    <?php if (!empty($a['es_material'])): ?>
                                                        <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill">
                                                            <i class="fa-solid fa-book-bookmark me-1"></i> También en Material de consulta
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</div>

<script>
    // Filtro "Todos / Para ti / Del grupo" de los avisos de materias
    (function () {
        const barra = document.getElementById('filtro-alcance');
        if (!barra) return;
        barra.addEventListener('click', function (ev) {
            const b = ev.target.closest('button[data-f]');
            if (!b) return;
            barra.querySelectorAll('button').forEach(x => x.classList.toggle('active', x === b));
            document.querySelectorAll('#lista-avisos-materias .aviso-item').forEach(el => {
                el.classList.toggle('d-none', b.dataset.f !== 'todos' && el.dataset.alcance !== b.dataset.f);
            });
        });
    })();
</script>

<?php include '../layouts/footer.php'; ?>
