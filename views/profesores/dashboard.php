<?php
// views/profesores/dashboard.php
$rol = 'profesor';
require_once '../../controller/ProfesorDashboardController.php'; // Asegúrate que este controlador use el nuevo Modelo
include '../layouts/header.php';
include '../layouts/sidebar.php';
include '../layouts/navbar.php';
?>

<div class="container-fluid fade-in-anim">

    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="fw-bold mb-0">Mis Grupos</h2>
            <p class="text-muted mb-0">Gestiona el contenido y apariencia de tus clases.</p>
        </div>
        <?php if (Funciones::TAREAS_PROFESORES): ?>
        <button class="btn btn-primary rounded-pill px-4 shadow-sm" onclick="abrirCrearTareaGlobal()">
            <i class="fa-solid fa-plus me-2"></i> Crear Nueva Tarea
        </button>
        <?php else: ?>
        <button class="btn btn-outline-secondary rounded-pill px-4" onclick="avisoTareasNoDisponible()">
            <i class="fa-solid fa-circle-info me-2"></i> ¿Y las tareas?
        </button>
        <?php endif; ?>
    </div>

    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">

        <?php foreach ($grupos_profesor as $grupo): ?>
            <div class="col">
                <div class="card h-100 group-card shadow-sm transition-all" id="card-grupo-<?php echo $grupo['id']; ?>">

                    <div class="card-header-line bg-<?php echo $grupo['color']; ?>" id="linea-<?php echo $grupo['id']; ?>"></div>

                    <div class="card-body p-4 position-relative">

                        <div class="dropdown position-absolute top-0 end-0 mt-3 me-2">
                            <button class="btn btn-sm border-0 bg-transparent p-2" type="button" data-bs-toggle="dropdown">
                                <i class="fa-solid fa-ellipsis-vertical fa-lg text-dark"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                                <li>
                                    <h6 class="dropdown-header">Opciones</h6>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="#" onclick="abrirPersonalizar(<?php echo $grupo['id']; ?>, '<?php echo $grupo['nombre']; ?>', '<?php echo $grupo['color']; ?>', '<?php echo $grupo['icono']; ?>')">
                                        <i class="fa-solid fa-palette me-2 text-primary"></i> Personalizar Estilo
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <a href="grupo_detalle.php?id=<?php echo $grupo['id']; ?>" class="text-decoration-none text-dark">
                            <div class="d-flex align-items-center mb-3">
                                <div class="icon-container bg-<?php echo $grupo['color']; ?> bg-opacity-10 rounded-circle text-<?php echo $grupo['color']; ?> me-3" id="icono-bg-<?php echo $grupo['id']; ?>">
                                    <i class="fa-solid <?php echo $grupo['icono']; ?> fa-2x" id="icono-icon-<?php echo $grupo['id']; ?>"></i>
                                </div>
                                <div>
                                    <h4 class="card-title fw-bold mb-0"><?php echo $grupo['nombre']; ?></h4>
                                    <small class="text-muted"><?php echo $grupo['grado']; ?> <?php echo $grupo['grupo']; ?></small>
                                </div>
                            </div>

                            <div class="d-flex align-items-center text-secondary small mb-3">
                                <i class="fa-regular fa-clock me-2"></i> <?php echo $grupo['turno']; ?>
                            </div>

                            <div class="mt-2">
                                <span class="badge bg-success bg-opacity-10 text-success border border-success rounded-pill">
                                    <i class="fa-solid fa-check me-1"></i> Activo
                                </span>
                            </div>
                        </a>
                    </div>

                    <div class="card-footer bg-white border-top-0 pt-0 pb-3 text-end">
                        <a href="grupo_detalle.php?id=<?php echo $grupo['id']; ?>" class="btn btn-sm btn-link text-decoration-none fw-bold">
                            Gestionar <i class="fa-solid fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    
</div>

<div class="modal fade" id="modalPersonalizar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-bottom-0">
                <h5 class="modal-title fw-bold">Personalizar Clase</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">

                <p class="text-muted small mb-2 text-uppercase fw-bold">Vista Previa</p>
                <div class="card border-0 shadow-sm mx-auto mb-4 overflow-hidden" style="width: 250px; background-color: #f8f9fa;">
                    <div id="preview-line" class="bg-primary" style="height: 8px;"></div>
                    <div class="card-body p-3 text-start">
                        <div class="d-flex align-items-center mb-2">
                            <div id="preview-icon-bg" class="bg-primary bg-opacity-10 p-2 rounded-circle me-2">
                                <i class="fa-solid fa-chalkboard fa-lg text-primary" id="preview-icon"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-0 text-dark" id="preview-title">Nombre Clase</h6>
                                <small class="text-muted">Vista Previa</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="text-start mb-3 px-3">
                    <label class="small fw-bold text-muted mb-2">1. Elige un Color</label>
                    <div class="d-flex gap-2 flex-wrap">
                        <?php
                        $coloresDisp = ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'dark', 'purple', 'pink', 'orange'];
                        foreach ($coloresDisp as $c):
                        ?>
                            <button onclick="setPreviewColor('<?php echo $c; ?>')"
                                class="btn rounded-circle shadow-sm border-0 bg-<?php echo $c; ?>"
                                style="width: 35px; height: 35px;"></button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="text-start px-3">
                    <label class="small fw-bold text-muted mb-2">2. Elige un Ícono</label>
                    <div class="d-flex gap-2 flex-wrap bg-light p-2 rounded justify-content-center" style="max-height: 150px; overflow-y: auto;">
                        <?php
                        $iconosDisp = [
                            'fa-chalkboard',
                            'fa-book',
                            'fa-calculator',
                            'fa-flask',
                            'fa-dna',
                            'fa-landmark',
                            'fa-globe',
                            'fa-palette',
                            'fa-music',
                            'fa-laptop-code',
                            'fa-robot',
                            'fa-basketball',
                            'fa-language',
                            'fa-gavel',
                            'fa-pen-nib',
                            'fa-microscope',
                            'fa-comments',
                            'fa-user-graduate'
                        ];
                        foreach ($iconosDisp as $ico):
                        ?>
                            <button onclick="setPreviewIcon('<?php echo $ico; ?>')"
                                class="btn btn-outline-secondary border-0 p-2">
                                <i class="fa-solid <?php echo $ico; ?> fa-lg"></i>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <input type="hidden" id="selectedGroupId">
                <input type="hidden" id="selectedColor">
                <input type="hidden" id="selectedIcon">

            </div>
            <div class="modal-footer border-top-0 justify-content-center pb-4">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary rounded-pill px-5 shadow" onclick="guardarPersonalizacion()">
                    <i class="fa-solid fa-save me-2"></i> Guardar
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTareaGlobal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">Nueva Tarea Rápida</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="formTareaGlobal" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label small text-muted fw-bold">Asignar a Grupo:</label>
                        <select class="form-select border-primary border-opacity-25 bg-primary bg-opacity-10 fw-bold text-primary" id="globalGrupoDestino">
                            <option value="" selected disabled>Selecciona una materia...</option>
                            <?php foreach ($grupos_profesor as $g): ?>
                                <option value="<?php echo $g['id']; ?>">
                                    <?php echo $g['nombre']; ?> (<?php echo $g['grado'] . ' ' . $g['grupo']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-muted fw-bold">Título</label>
                        <input type="text" class="form-control" id="globalTitulo" placeholder="Ej: Mapa Mental">
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label small text-muted fw-bold">Vencimiento</label>
                            <input type="date" class="form-control" id="globalFecha">
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label small text-muted fw-bold">Parcial</label>
                            <select class="form-select" id="globalPeriodo">
                                <option>Trimestre 1</option>
                                <option>Trimestre 2</option>
                                <option>Trimestre 3</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-muted fw-bold">Instrucciones</label>
                        <textarea class="form-control" id="globalDesc" rows="2" placeholder="Detalles..."></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-muted fw-bold">Adjuntar Archivo (PDF, Word, Img)</label>
                        <input type="file" class="form-control" id="globalArchivo">
                        <div class="form-text small">Máximo 5MB</div>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary rounded-pill px-4 shadow-sm" onclick="guardarTareaGlobal()">
                    <i class="fa-solid fa-paper-plane me-2"></i> Publicar
                </button>
            </div>
        </div>
    </div>
</div>



<script src="../../assets/js/profesor_dashboard.js"></script>
<?php include '../layouts/footer.php'; ?>