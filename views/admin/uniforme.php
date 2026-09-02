<?php
// views/admin/uniforme.php
include '../../controller/AdminUniformeController.php'; 
include '../layouts/header.php';
include '../layouts/sidebar.php';
include '../layouts/navbar.php';
?>

<div class="container-fluid p-4 fade-in-anim">
    
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="fw-bold mb-0"><i class="fa-solid fa-clipboard-check me-2 text-info"></i> Control de Observaciones</h2>
            <p class="text-muted mb-0">Registro de incidencias de uniforme y apariencia.</p>
        </div>
        <button class="btn btn-outline-secondary rounded-pill px-4 shadow-sm" onclick="verReporteGlobal()">
            <i class="fa-solid fa-chart-pie me-2"></i> Estadísticas Globales
        </button>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-muted"><i class="fa-regular fa-clock me-1"></i> Turno</label>
                    <select class="form-select" id="filtroTurno" onchange="actualizarSelectGrupos()">
                        <option value="Matutino" selected>Matutino</option>
                        <option value="Vespertino">Vespertino</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-muted"><i class="fa-solid fa-layer-group me-1"></i> Grupo</label>
                    <select class="form-select" id="filtroGrupo">
                        <option selected disabled value="">-- Seleccionar --</option>
                        <?php foreach ($lista_grupos as $g): ?>
                            <option value="<?php echo $g['id_grupo']; ?>" data-turno="<?php echo $g['turno']; ?>">
                                <?php echo $g['nombre_grado'] . ' "' . $g['nombre_grupo'] . '"'; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5 d-flex gap-2">
                    <button class="btn btn-info flex-grow-1 text-white shadow-sm" onclick="cargarAlumnosObservaciones()">
                        <i class="fa-solid fa-search me-2"></i> Cargar Alumnos
                    </button>
                    <button class="btn btn-dark shadow-sm" onclick="generarReporteGrupoPDF()">
                        <i class="fa-solid fa-file-pdf me-2"></i> Reporte Grupo
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div id="contenedor-tabla-uniforme">
                <div class="text-center py-5 text-muted card border-0 shadow-sm">
                    <div class="mb-3"><i class="fa-solid fa-user-check fa-4x opacity-25"></i></div>
                    <h6 class="fw-bold">Lista de Alumnos</h6>
                    <p class="small">Selecciona un grupo para cargar la lista.</p>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-lg sticky-top" style="top: 100px;">
                <div class="card-header bg-info text-white py-3">
                    <h5 class="mb-0 fw-bold"><i class="fa-solid fa-pen-to-square me-2"></i> Registro</h5>
                </div>
                
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3 bg-light p-2 rounded">
                        <div style="overflow: hidden;">
                            <small class="text-muted d-block">Alumno seleccionado:</small>
                            <strong id="obs-alumno-nombre" class="text-dark text-truncate d-block">---</strong>
                        </div>
                        <button class="btn btn-sm btn-outline-danger shadow-sm" id="btn-pdf-individual" onclick="generarPDFIndividual()" disabled>
                            <i class="fa-solid fa-file-pdf"></i> Historial
                        </button>
                    </div>
                    
                    <input type="hidden" id="obs-alumno-id">

                    <div id="form-checklist-container" class="opacity-50 pointer-event-none">
                        <form id="formObservacionesUniforme" class="row g-2">
                            <div class="col-12">
                                <label class="form-label small text-uppercase fw-bold text-muted border-bottom w-100">Prendas Faltantes</label>
                                <?php foreach($observaciones_uniforme['Uniforme'] as $id => $label): ?>
                                    <div class="form-check small">
                                        <input class="form-check-input" type="checkbox" name="obs[]" value="<?php echo $id; ?>" id="<?php echo $id; ?>">
                                        <label class="form-check-label" for="<?php echo $id; ?>"><?php echo $label; ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="col-12 mt-3">
                                <label class="form-label small text-uppercase fw-bold text-muted border-bottom w-100">Apariencia</label>
                                <?php foreach($observaciones_uniforme['Apariencia'] as $id => $label): ?>
                                    <div class="form-check small">
                                        <input class="form-check-input" type="checkbox" name="obs[]" value="<?php echo $id; ?>" id="<?php echo $id; ?>">
                                        <label class="form-check-label" for="<?php echo $id; ?>"><?php echo $label; ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="col-12 mt-4">
                                <label for="obsComentarios" class="form-label small text-muted fw-bold">Comentarios</label>
                                <textarea class="form-control" id="obsComentarios" name="comentarios" rows="3" placeholder="Detalles extra..."></textarea>
                            </div>
                        </form>
                    </div> 
                </div>
                
                <div class="card-footer bg-light border-top text-end">
                    <button type="button" class="btn btn-info text-white rounded-pill px-4 shadow-sm w-100" id="btn-guardar-obs" onclick="guardarObservacionUniforme()" disabled>
                        <i class="fa-solid fa-save me-2"></i> Guardar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalReportePDF" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Vista Previa del Documento</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-secondary bg-opacity-10">
                <div id="area-impresion-uniforme" class="bg-white mx-auto shadow p-5" style="max-width: 100%; min-height: 600px;">
                    </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-danger" onclick="descargarPDFUniforme()">
                    <i class="fa-solid fa-download me-2"></i> Descargar PDF
                </button>
            </div>
        </div>
    </div>
</div>

<script src="../../assets/js/admin_uniforme.js"></script>
<?php include '../layouts/footer.php'; ?>