<?php
// views/profesores/calificar.php
$rol = 'profesor';
require_once '../../controller/ProfesorCalificarController.php';
include '../layouts/header.php';
include '../layouts/sidebar.php';
include '../layouts/navbar.php';
?>

<div class="container-fluid fade-in-anim">

    <input type="hidden" id="idTareaActual" value="<?php echo $id_tarea; ?>">

    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <a href="grupo_detalle.php?id=<?php echo $tarea_actual['id_clase']; ?>" class="text-decoration-none text-muted small fw-bold mb-1 hover-back d-inline-flex align-items-center">
                <div class="bg-white p-1 me-2 d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;">
                    <i class="fa-solid fa-arrow-left fa-xs"></i>
                </div> Volver al Grupo
            </a>
            <h2 class="fw-bold mb-0">Calificar Actividad</h2>
        </div>

        <div class="d-flex gap-3">
            <div class="text-end">
                <small class="text-muted text-uppercase fw-bold d-block" style="font-size: 0.7rem;">Por Calificar</small>
                <span class="fs-5 fw-bold text-danger"><?php echo $tarea_actual['por_calificar']; ?></span>
            </div>
            <div class="vr"></div>
            <div class="text-end">
                <small class="text-muted text-uppercase fw-bold d-block" style="font-size: 0.7rem;">Avance Grupo</small>
                <span class="fs-5 fw-bold text-success"><?php echo $tarea_actual['entregados']; ?>/<?php echo $tarea_actual['total_alumnos']; ?></span>
            </div>

            <button class="btn btn-primary shadow-sm rounded-pill px-4 ms-3" onclick="guardarTodo()">
                <i class="fa-solid fa-save me-2"></i> Guardar Todo
            </button>
        </div>
    </div>

    <div class="card border-0 shadow-sm overflow-hidden">
        <div class="card-header bg-white border-bottom py-3">
            <div class="row align-items-center g-3">
                <div class="col-md-4">
                    <h5 class="mb-0 fw-bold text-primary"><?php echo htmlspecialchars($tarea_actual['titulo']); ?></h5>
                    <small class="text-muted">Vence: <?php echo $tarea_actual['vencimiento']; ?></small>
                </div>
                <div class="col-md-8 text-md-end">
                    <div class="btn-group shadow-sm" role="group">
                        <button type="button" class="btn btn-outline-secondary btn-sm active filter-btn" onclick="filtrarEntregas('todos')">Todos</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm filter-btn" onclick="filtrarEntregas('calificar')">Calificados/Entregados</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm filter-btn" onclick="filtrarEntregas('pendientes')">Sin Entregar</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="tablaCalificar">
                <thead class="bg-light text-secondary small text-uppercase">
                    <tr>
                        <th class="ps-4">Alumno</th>
                        <th class="text-center">Estado</th>
                        <th class="text-center">Archivo</th>
                        <th class="text-center">Calificación (0-10)</th>
                        <th class="text-center">Feedback</th>
                        <th class="text-end pe-4">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($entregas_tarea)): ?>
                        <?php foreach ($entregas_tarea as $entrega): ?>

                            <tr class="fila-entrega" data-id-alumno="<?php echo $entrega['id_alumno']; ?>"
                                data-estado="<?php echo ($entrega['estado'] == 'pendiente') ? 'pendientes' : 'calificar'; ?>">

                                <td class="ps-4">
                                    <div class="d-flex align-items-center">
                                        <div class="bg-light rounded-circle border d-flex align-items-center justify-content-center me-3" style="width: 35px; height: 35px;">
                                            <i class="fa-solid fa-user text-secondary"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($entrega['nombre']); ?></div>
                                            <small class="text-muted" style="font-size: 0.75rem;">
                                                <?php if ($entrega['estado'] == 'entregada' || $entrega['estado'] == 'calificada'): ?>
                                                    <?php if ($entrega['archivo']): ?>
                                                        <i class="fa-solid fa-file-arrow-up me-1"></i> Envió archivo
                                                    <?php else: ?>
                                                        <i class="fa-solid fa-handshake me-1"></i> Entrega física/oral
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    Sin actividad
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                    </div>
                                </td>

                                <td class="text-center">
                                    <?php if ($entrega['estado'] == 'calificada'): ?>
                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary rounded-pill px-3">Calificada</span>
                                    <?php elseif ($entrega['estado'] == 'entregada'): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success rounded-pill px-3">Entregó</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill px-3">No entregó</span>
                                    <?php endif; ?>
                                </td>

                                <td class="text-center">
                                    <?php if ($entrega['archivo']): ?>
                                        <a href="../../<?php echo $entrega['archivo']; ?>" target="_blank" class="btn btn-light btn-sm text-primary border">
                                            <i class="fa-solid fa-paperclip me-1"></i> Ver
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>

                                <td class="text-center">
                                    <input type="number"
                                        id="nota-<?php echo $entrega['id_alumno']; ?>"
                                        class="form-control form-control-sm input-nota mx-auto text-center fw-bold"
                                        min="0" max="10" step="0.1"
                                        value="<?php echo $entrega['calificacion']; ?>"
                                        placeholder="-">
                                </td>

                                <td class="text-center">
                                    <button class="btn btn-light btn-sm rounded-circle text-muted hover-scale"
                                        onclick="abrirFeedback(<?php echo $entrega['id_alumno']; ?>, '<?php echo $entrega['nombre']; ?>')">
                                        <i class="fa-regular fa-comment-dots fa-lg"></i>
                                    </button>
                                    <input type="hidden" class="input-feedback" id="comentario-<?php echo $entrega['id_alumno']; ?>" value="<?php echo htmlspecialchars($entrega['comentarios'] ?? ''); ?>">
                                </td>

                                <td class="text-end pe-4">
                                    <button id="btn-save-<?php echo $entrega['id_alumno']; ?>"
                                        class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm"
                                        onclick="guardarNota(<?php echo $entrega['id_alumno']; ?>)">
                                        <i class="fa-solid fa-save"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5">No hay alumnos.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalFeedback" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">Retroalimentación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-2">
                <p class="text-muted small mb-3">Alumno: <strong id="feedback-alumno-nombre" class="text-dark">...</strong></p>
                <input type="hidden" id="feedback-alumno-id">
                <div class="form-floating">
                    <textarea class="form-control" placeholder="Escribe un comentario..." id="textoComentario" style="height: 150px"></textarea>
                    <label>Escribe tus observaciones aquí...</label>
                </div>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-primary rounded-pill px-4" onclick="guardarComentarioModal()">Guardar Comentario</button>
            </div>
        </div>
    </div>
</div>

<script src="../../assets/js/profesor_calificar.js"></script>
<?php include '../layouts/footer.php'; ?>