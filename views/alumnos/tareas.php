<?php
// views/alumnos/tareas.php
$rol = 'alumno';
// Conectamos al controlador
require_once '../../controller/AlumnoTareasController.php';
require_once '../../controller/SecurityReinscripcion.php';
verificarReinscripcion();

include '../layouts/header.php';
include '../layouts/sidebar.php';
include '../layouts/navbar.php';
?>

<div class="container-fluid fade-in-anim">

    <input type="hidden" id="idAlumno" value="<?php echo $_SESSION['id_usuario']; ?>">

    <div class="mb-3 mt-2">
        <a href="dashboard.php" class="text-decoration-none text-secondary fw-bold d-inline-flex align-items-center hover-back">
            <div class="bg-white p-2 rounded-circle shadow-sm me-2 d-flex align-items-center justify-content-center" style="width: 35px; height: 35px;">
                <i class="fa-solid fa-arrow-left text-primary"></i>
            </div>
            <span>Volver a mis Disciplinas</span>
        </a>
    </div>

    <div class="d-flex align-items-center mb-4 p-4 bg-white rounded shadow-sm border-start border-5 border-<?php echo $materia_actual['color']; ?> position-relative overflow-hidden">
        <div class="position-absolute top-0 end-0 opacity-10 pe-3 pt-2">
            <i class="fa-solid <?php echo $materia_actual['icono']; ?> fa-5x text-<?php echo $materia_actual['color']; ?>"></i>
        </div>
        <div class="me-4 text-<?php echo $materia_actual['color']; ?> position-relative">
            <div class="bg-<?php echo $materia_actual['color']; ?> bg-opacity-10 p-3 rounded-circle">
                <i class="fa-solid <?php echo $materia_actual['icono']; ?> fa-2x"></i>
            </div>
        </div>
        <div class="position-relative">
            <h2 class="fw-bold mb-1 text-dark"><?php echo htmlspecialchars($materia_actual['titulo']); ?></h2>
            <p class="text-muted mb-0">
                <span class="badge bg-light text-dark border me-2">
                    <i class="fa-solid fa-layer-group text-<?php echo $materia_actual['color']; ?> me-1"></i> <?php echo htmlspecialchars($materia_actual['grupo']); ?>
                </span>
                <span class="small"><i class="fa-solid fa-user-tie me-1"></i> <?php echo htmlspecialchars($materia_actual['profesor']); ?></span>
            </p>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-3">
            <div class="list-group shadow-sm sticky-top" style="top: 90px; z-index: 1;">
                <button onclick="filtrarMuro('todo')" class="list-group-item list-group-item-action active border-0 py-3 d-flex align-items-center" id="btn-muro">
                    <i class="fa-solid fa-stream me-3 fa-fw"></i> General
                </button>
                <button onclick="filtrarMuro('tarea')" class="list-group-item list-group-item-action border-0 py-3 d-flex align-items-center" id="btn-tareas">
                    <i class="fa-solid fa-list-check me-3 fa-fw"></i> Tareas
                    <?php
                    $pendientes = count(array_filter($contenidos_clase, function ($t) {
                        return $t['estado'] == 'pendiente';
                    }));
                    ?>
                    <?php if ($pendientes > 0): ?>
                        <span id="badge-tareas" class="badge bg-danger ms-auto rounded-pill"><?php echo $pendientes; ?></span>
                    <?php endif; ?>
                </button>
                <button onclick="mostrarCalificaciones()" class="list-group-item list-group-item-action border-0 py-3 d-flex align-items-center" id="btn-calificaciones">
                    <i class="fa-solid fa-star me-3 fa-fw"></i> Calificaciones
                </button>
                <button onclick="filtrarMuro('anuncio')" class="list-group-item list-group-item-action border-0 py-3 d-flex align-items-center" id="btn-anuncios">
                    <i class="fa-solid fa-bullhorn me-3 fa-fw"></i> Anuncios
                </button>

            </div>
        </div>

        <div class="col-lg-9">

            <div id="seccion-muro" class="seccion-content">
                <h5 class="mb-3 text-muted fw-bold text-uppercase small ls-1" id="titulo-seccion">Publicaciones Recientes</h5>

                <?php if (empty($contenidos_clase)): ?>
    <div class="text-center py-5">
        <i class="fa-regular fa-folder-open fa-3x text-muted opacity-25 mb-3"></i>
        <p class="text-muted">No hay actividades recientes.</p>
    </div>
<?php else: ?>
    <?php foreach ($contenidos_clase as $item): ?>
        
        <?php if (isset($item['tipo']) && $item['tipo'] == 'anuncio'): ?>
            <div class="card mb-3 shadow-sm border-0 border-start border-4 border-info item-muro" data-tipo="anuncio">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <span class="badge bg-info text-white mb-2">
                                <i class="fa-solid fa-bullhorn me-1"></i> Aviso
                            </span>
                            <h5 class="card-title fw-bold mb-1 text-dark"><?php echo htmlspecialchars($item['titulo']); ?></h5>
                        </div>
                        <small class="text-muted text-end" style="min-width: 80px;">
                            <?php echo $item['fecha_publicacion']; ?>
                        </small>
                    </div>
                    
                    <p class="card-text text-secondary mt-2" style="white-space: pre-line;">
                        <?php echo htmlspecialchars($item['descripcion']); ?>
                    </p>
                    
                    </div>
            </div>

        <?php else: ?>
            <div class="card mb-3 shadow-sm border-0 hover-shadow transition-all item-muro" data-tipo="tarea">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <span class="badge bg-primary bg-opacity-10 text-primary mb-2">Tarea</span>
                            <?php if(!empty($item['trimestre'])): ?>
                                <span class="badge bg-light text-secondary border mb-2 ms-1">
                                    <i class="fa-regular fa-calendar me-1"></i> <?php echo $item['trimestre']; ?>
                                </span>
                            <?php endif; ?>
                            <h5 class="card-title fw-bold mb-1"><?php echo htmlspecialchars($item['titulo']); ?></h5>
                        </div>
                        <small class="text-muted text-end" style="min-width: 80px;">
                            <?php echo $item['fecha_publicacion']; ?>
                        </small>
                    </div>
                    
                    <p class="card-text text-secondary mb-3 text-truncate">
                        <?php echo htmlspecialchars($item['descripcion']); ?>
                    </p>

                    <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                        <small class="text-danger fw-semibold">
                            <i class="fa-regular fa-clock me-1"></i> Vence: <?php echo $item['vencimiento'] ?? 'S/F'; ?>
                        </small>

                        <?php if (isset($item['estado']) && $item['estado'] == 'pendiente'): ?>
                            <button onclick="verDetalleTarea(<?php echo $item['id']; ?>)" class="btn btn-sm btn-primary px-4 rounded-pill shadow-sm">
                                Entregar Tarea <i class="fa-solid fa-arrow-right ms-1"></i>
                            </button>
                        <?php else: ?>
                            <button onclick="verDetalleTarea(<?php echo $item['id']; ?>)" class="btn btn-sm btn-success px-4 rounded-pill shadow-sm">
                                Ver Entrega <i class="fa-solid fa-check ms-1"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    <?php endforeach; ?>
<?php endif; ?>
            </div>

            <div id="seccion-detalle" class="seccion-content d-none">
                <button onclick="volverAlMuro()" class="btn btn-link text-decoration-none mb-3 ps-0 fw-bold text-secondary">
                    <i class="fa-solid fa-arrow-left me-1"></i> Regresar
                </button>
                <div class="card border-0 shadow-lg overflow-hidden">
                    <div class="card-header bg-white p-4 border-bottom">
                        <div class="d-flex justify-content-between align-items-start">
                            <h3 class="fw-bold text-primary mb-0" id="detalle-titulo">...</h3>
                            <span class="badge bg-danger rounded-pill px-3 py-2" id="detalle-vencimiento">...</span>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <h6 class="text-uppercase text-muted fw-bold small mb-3">Instrucciones</h6>
                        <p id="detalle-desc" class="lead fs-6 mb-5">...</p>

                        <div id="detalle-adjunto-profe" class="mb-4 d-none bg-light p-3 rounded border">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="text-muted small fw-bold mb-0">Material de apoyo:</h6>
                                <a href="#" target="_blank" id="link-adjunto-profe" class="btn btn-white border text-primary btn-sm shadow-sm py-0">
                                    <i class="fa-solid fa-download me-1"></i> Descargar
                                </a>
                            </div>

                            <div id="preview-adjunto" class="text-center bg-white p-2 rounded border shadow-sm d-none"></div>
                        </div>
                        <div class="row justify-content-center">
                            <div class="col-md-8">
                                <input type="hidden" id="idTareaActual">
                                <input type="file" id="inputArchivoReal" class="d-none" onchange="archivoSeleccionado()">

                                <div class="card bg-body-tertiary border-dashed text-center py-5 px-3 cursor-pointer" id="dropzone" onclick="abrirSelectorArchivo()">
                                    <div class="mb-3"><i class="fa-solid fa-cloud-arrow-up fa-3x text-primary opacity-50" id="upload-icon"></i></div>
                                    <h5 class="fw-bold text-dark" id="upload-title">Tu Trabajo</h5>
                                    <p class="text-muted small mb-3" id="upload-desc">Haz clic para adjuntar tu archivo</p>
                                    <button class="btn btn-outline-primary btn-sm rounded-pill px-4" id="upload-btn">Seleccionar Archivo</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer bg-white p-3 text-end border-top">
                        <button class="btn btn-secondary px-4 py-2 shadow-sm fw-bold" id="btn-entregar" onclick="entregarTarea()" disabled>
                            <i class="fa-solid fa-paper-plane me-2"></i> Entregar Tarea
                        </button>
                    </div>
                </div>
            </div>

            <div id="seccion-calificaciones" class="seccion-content d-none">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-3 d-flex align-items-center">
                        <div class="bg-primary bg-opacity-10 p-2 rounded-circle me-2 text-primary">
                            <i class="fa-solid fa-award"></i>
                        </div>
                        <h5 class="mb-0 fw-bold">Reporte de Desempeño</h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4 py-3">Tarea</th>
                                    <th>Vencimiento</th>
                                    <th class="text-center">Estatus</th>
                                    <th class="text-center">Nivel de Logro</th>
                                    <th class="text-center pe-4">Comentarios</th>
                                </tr>
                            </thead>
                            <!-- Tabla de calificaciones -->
                            <tbody>
                                <?php foreach ($contenidos_clase as $tarea): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold"><?php echo htmlspecialchars($tarea['titulo']); ?></div>
                                        </td>
                                        <td class="text-muted small"><?php echo $tarea['vencimiento']; ?></td>

                                        <td class="text-center">
                                            <?php if ($tarea['estado'] == 'calificada'): ?>
                                                <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3">Calificada</span>
                                            <?php elseif ($tarea['estado'] == 'entregada'): ?>
                                                <span class="badge bg-info bg-opacity-10 text-info rounded-pill px-3">Enviada</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill px-3">Pendiente</span>
                                            <?php endif; ?>
                                        </td>

                                        <td class="text-center">
                                            <?php if ($tarea['nivel']): ?>
                                                <div class="flip-card mx-auto">
                                                    <div class="flip-inner">
                                                        <div class="flip-front bg-<?php echo $tarea['nivel']['clase']; ?> bg-opacity-10 border border-<?php echo $tarea['nivel']['clase']; ?>">
                                                            <span class="fs-4"><?php echo $tarea['nivel']['emoji']; ?></span>
                                                        </div>
                                                        <div class="flip-back bg-<?php echo $tarea['nivel']['clase']; ?> text-white small d-flex align-items-center justify-content-center">
                                                            <?php echo $tarea['nivel']['titulo']; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted small">-</span>
                                            <?php endif; ?>
                                        </td>

                                        <td class="text-center pe-4">
                                            <?php if (!empty($tarea['comentario_profesor'])): ?>
                                                <button class="btn btn-outline-primary btn-sm rounded-circle shadow-sm"
                                                    onclick="verComentarioProfesor('<?php echo addslashes($tarea['titulo']); ?>', '<?php echo addslashes($tarea['comentario_profesor']); ?>')">
                                                    <i class="fa-solid fa-eye"></i>
                                                </button>
                                            <?php else: ?>
                                                <span class="text-muted small">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <!-- ANUNCIOS -->
            <div id="seccion-anuncios-lista" class="seccion-content d-none">
                <h5 class="mb-3 text-muted fw-bold text-uppercase small ls-1">Avisos del Profesor</h5>

                <?php
                // Filtramos solo los anuncios para esta vista limpia
                $solo_anuncios = array_filter($contenidos_clase, function ($item) {
                    return isset($item['tipo']) && $item['tipo'] == 'anuncio';
                });
                ?>

                <?php if (empty($solo_anuncios)): ?>
                    <div class="text-center py-5">
                        <i class="fa-regular fa-comments fa-3x text-muted opacity-25 mb-3"></i>
                        <p class="text-muted">El profesor no ha publicado avisos recientes en esta materia.</p>
                    </div>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($solo_anuncios as $aviso): ?>
                            <div class="col-12">
                                <div class="card border-0 shadow-sm border-start border-4 border-info">
                                    <div class="card-body p-4">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h5 class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($aviso['titulo']); ?></h5>
                                            <small class="text-muted"><?php echo date('d M, h:i A', strtotime($aviso['fecha_publicacion'])); ?></small>
                                        </div>
                                        <p class="text-secondary mb-0 mt-2" style="white-space: pre-line;">
                                            <?php echo htmlspecialchars($aviso['descripcion']); ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<script>
    const tareasData = <?php echo json_encode($contenidos_clase); ?>;
</script>
<script src="../../assets/js/tareas.js"></script>
<?php include '../layouts/footer.php'; ?>