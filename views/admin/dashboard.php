<?php
// views/admin/dashboard.php

// 1. INCLUIMOS EL CONTROLADOR (Él se encarga de la lógica, seguridad y BD)
require_once '../../controller/AdminDashboardController.php';
require_once '../../controller/AnunciosPageController.php';

?>

<?php include '../layouts/header.php'; ?>
<?php include '../layouts/sidebar.php'; ?>
<?php include '../layouts/navbar.php'; ?>

<?php
$labels_grado  = array_map(fn($f) => $f['grado'] . '°', $promedios_grado);
$valores_grado = array_map(fn($f) => round((float)$f['promedio'], 1), $promedios_grado);
$total_riesgo  = count($grupos_riesgo);

// Saludo según la hora en México
$hora_mx = (int)(new DateTime('now', new DateTimeZone('America/Mexico_City')))->format('G');
$saludo  = $hora_mx < 12 ? 'Buenos días' : ($hora_mx < 19 ? 'Buenas tardes' : 'Buenas noches');
?>
<div class="container-fluid p-4 fade-in-anim">

    <!-- ENCABEZADO: saludo a la izquierda, acciones a la derecha -->
    <div class="page-header">
        <div>
            <h2 class="page-header__title"><?php echo $saludo; ?>, <?php echo htmlspecialchars($nombre_usuario); ?></h2>
            <p class="page-header__subtitle">Panel de Control Administrativo</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary rounded-pill px-4 shadow-sm" onclick="crearAnuncioGlobal()">
                <i class="fa-solid fa-bullhorn me-2"></i> Crear Anuncio
            </button>
        </div>
    </div>

    <!-- FILA DE MÉTRICAS (KPIs) -->
    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div class="kpi-card__body">
                    <p class="kpi-card__title">Alumnos inscritos</p>
                    <p class="kpi-card__value" data-count-to="<?php echo (int)$total_alumnos; ?>"><?php echo (int)$total_alumnos; ?></p>
                    <div class="kpi-card__meta">
                        <?php if ($alumnos_por_docente !== null): ?>
                            <span class="kpi-trend"><?php echo $alumnos_por_docente; ?></span> alumnos por docente
                        <?php else: ?>
                            Sin docentes registrados
                        <?php endif; ?>
                    </div>
                </div>
                <span class="kpi-card__icon"><i class="fa-solid fa-user-graduate"></i></span>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div class="kpi-card__body">
                    <p class="kpi-card__title">Docentes activos</p>
                    <p class="kpi-card__value" data-count-to="<?php echo (int)$total_profesores; ?>"><?php echo (int)$total_profesores; ?></p>
                    <div class="kpi-card__meta">Con acceso a la plataforma</div>
                </div>
                <span class="kpi-card__icon"><i class="fa-solid fa-chalkboard-user"></i></span>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div class="kpi-card__body">
                    <p class="kpi-card__title">Grupos abiertos</p>
                    <p class="kpi-card__value" data-count-to="<?php echo (int)$total_clases; ?>"><?php echo (int)$total_clases; ?></p>
                    <div class="kpi-card__meta">
                        <?php if ($total_riesgo > 0): ?>
                            <span class="kpi-trend kpi-trend--warn"><i class="fa-solid fa-arrow-trend-down"></i> <?php echo $total_riesgo; ?></span> en alerta académica
                        <?php else: ?>
                            <span class="kpi-trend kpi-trend--ok"><i class="fa-solid fa-check"></i> 0</span> en alerta académica
                        <?php endif; ?>
                    </div>
                </div>
                <span class="kpi-card__icon"><i class="fa-solid fa-layer-group"></i></span>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div class="kpi-card__body">
                    <p class="kpi-card__title">Aprobación general</p>
                    <?php if ($porcentaje_aprobacion !== null): ?>
                        <p class="kpi-card__value" data-count-to="<?php echo $porcentaje_aprobacion; ?>" data-decimals="1" data-suffix="%"><?php echo $porcentaje_aprobacion; ?>%</p>
                        <div class="kpi-card__meta">Entregas calificadas con 6.0 o más</div>
                    <?php else: ?>
                        <p class="kpi-card__value">—</p>
                        <div class="kpi-card__meta">Aún no hay entregas calificadas</div>
                    <?php endif; ?>
                </div>
                <span class="kpi-card__icon"><i class="fa-solid fa-chart-pie"></i></span>
            </div>
        </div>
    </div>

    <!-- ZONA DE ANÁLISIS: gráfica principal (8) + medidor (4) -->
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="module-card">
                <div class="module-card__header">
                    <div>
                        <h5 class="module-card__title">Promedio por grado</h5>
                        <p class="module-card__subtitle">Promedio de todas las entregas calificadas</p>
                    </div>
                </div>
                <div class="module-card__body">
                    <?php if (!empty($valores_grado)): ?>
                        <div class="chart-box">
                            <canvas data-edu-chart="bar"
                                    data-label="Promedio"
                                    data-max="10"
                                    data-labels='<?php echo htmlspecialchars(json_encode($labels_grado), ENT_QUOTES, 'UTF-8'); ?>'
                                    data-values='<?php echo htmlspecialchars(json_encode($valores_grado), ENT_QUOTES, 'UTF-8'); ?>'
                                    aria-label="Gráfica de barras del promedio por grado" role="img"></canvas>
                        </div>
                    <?php else: ?>
                        <div class="chart-empty">
                            <i class="fa-regular fa-chart-bar fa-2x opacity-50"></i>
                            <span class="small">Todavía no hay calificaciones para graficar.</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="module-card">
                <div class="module-card__header">
                    <div>
                        <h5 class="module-card__title">Índice de aprobación</h5>
                        <p class="module-card__subtitle">Calificación mínima aprobatoria: 6.0</p>
                    </div>
                </div>
                <div class="module-card__body">
                    <?php if ($porcentaje_aprobacion !== null): ?>
                        <div class="gauge-box">
                            <canvas data-edu-chart="gauge" data-value="<?php echo $porcentaje_aprobacion; ?>"
                                    aria-label="Medidor: <?php echo $porcentaje_aprobacion; ?>% de aprobación" role="img"></canvas>
                            <div class="gauge-box__label">
                                <span class="gauge-box__value" data-count-to="<?php echo $porcentaje_aprobacion; ?>" data-decimals="1" data-suffix="%"><?php echo $porcentaje_aprobacion; ?>%</span>
                                <span class="gauge-box__caption">aprobadas</span>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="chart-empty">
                            <i class="fa-solid fa-gauge-high fa-2x opacity-50"></i>
                            <span class="small">Sin datos de aprobación todavía.</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- REGISTROS: alerta académica + accesos rápidos -->
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="module-card">
                <div class="module-card__header">
                    <h5 class="module-card__title text-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i> Alerta Académica</h5>
                </div>
                <div class="module-card__body p-0 pt-2">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Grupo</th>
                                    <th>Materia</th>
                                    <th>Docente</th>
                                    <th class="text-center">Promedio</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($grupos_riesgo)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-3 text-muted">
                                            <i class="fa-solid fa-check-circle text-success me-2"></i>
                                            No hay grupos en riesgo académico. ¡Excelente!
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($grupos_riesgo as $alerta): ?>
                                        <tr>
                                            <td class="ps-4 fw-bold text-dark"><?php echo htmlspecialchars($alerta['grupo']); ?></td>
                                            <td><?php echo htmlspecialchars($alerta['materia']); ?></td>
                                            <td class="text-muted small"><?php echo htmlspecialchars($alerta['docente']); ?></td>
                                            <td class="text-center">
                                                <?php
                                                $prom = floatval($alerta['promedio']);
                                                $color = ($prom < 6.0) ? 'bg-danger' : 'bg-warning text-dark';
                                                ?>
                                                <span class="badge rounded-pill <?php echo $color; ?>">
                                                    <?php echo number_format($prom, 1); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="d-flex flex-column gap-3">
                <a class="quick-action hover-lift" href="usuarios.php" data-transition>
                    <span class="quick-action__icon"><i class="fa-solid fa-user-plus"></i></span>
                    Registrar Alumno
                    <i class="fa-solid fa-chevron-right quick-action__chevron"></i>
                </a>
                <a class="quick-action hover-lift" href="clases.php" data-transition>
                    <span class="quick-action__icon"><i class="fa-solid fa-chalkboard"></i></span>
                    Abrir Clase
                    <i class="fa-solid fa-chevron-right quick-action__chevron"></i>
                </a>
                <a class="quick-action hover-lift" href="uniforme.php" data-transition>
                    <span class="quick-action__icon"><i class="fa-solid fa-shirt"></i></span>
                    Control de Uniforme
                    <i class="fa-solid fa-chevron-right quick-action__chevron"></i>
                </a>
            </div>
        </div>
    </div>
    <div class="row mt-4">
        <div class="col-12">
            <div class="module-card">
                <div class="module-card__header pb-3 border-bottom">
                    <h5 class="module-card__title text-primary">
                        <i class="fa-solid fa-bullhorn me-2"></i> Avisos Institucionales
                    </h5>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($globales)): ?>
                        <div class="p-4 text-center text-muted">
                            <i class="fa-regular fa-newspaper fa-2x mb-2 opacity-50"></i>
                            <p class="mb-0 small">No hay avisos generales por el momento.</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($globales as $aviso): ?>
                                <div class="list-group-item p-3 border-bottom-0 border-top">
                                    <div class="d-flex w-100 justify-content-between align-items-center mb-1">
                                        <h6 class="mb-0 fw-bold text-dark"><?php echo htmlspecialchars($aviso['titulo']); ?></h6>
                                        <small class="text-muted bg-light px-2 rounded border">
                                            <?php echo date('d M Y', strtotime($aviso['fecha_publicacion'])); ?>
                                        </small>
                                    </div>
                                    <p class="mb-1 small text-secondary">
                                        <?php echo nl2br(htmlspecialchars($aviso['mensaje'])); ?>
                                    </p>
                                    <small class="text-muted extra-small">
                                        <i class="fa-solid fa-user-shield me-1"></i>
                                        Publicado por: <?php echo htmlspecialchars($aviso['nombre'] . ' ' . $aviso['apellido_paterno']); ?>
                                    </small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="modalAnuncioGlobal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-bottom-0">
                <h5 class="modal-title fw-bold">📢 Nuevo Anuncio Global</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="formAnuncio">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Título del Anuncio</label>
                        <input type="text" class="form-control bg-light" name="titulo" placeholder="Ej. Gran Kermés Escolar" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Mensaje / Detalles</label>
                        <textarea class="form-control bg-light" name="mensaje" rows="4" placeholder="Escribe aquí los detalles..." required></textarea>
                    </div>
                    <div class="alert alert-warning small">
                        <i class="fa-solid fa-eye"></i> Este anuncio será visible para <b>todos</b> (Alumnos, Profesores, Admin).
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary rounded-pill px-4" onclick="publicarAnuncio()">Publicar</button>
            </div>
        </div>
    </div>
</div>
<script src="../../assets/js/admin_dashboard.js"></script>
<?php include '../layouts/footer.php'; ?>