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

    <?php $c = htmlspecialchars($materia_actual['color'], ENT_QUOTES, 'UTF-8'); ?>
    <style>
        .materia-banner { background: linear-gradient(120deg, var(--bs-<?php echo $c; ?>-bg-subtle, #f1f5f9) 0%, #fff 70%); }
        .materia-banner .materia-titulo { color: var(--bs-<?php echo $c; ?>-text-emphasis, #212529); letter-spacing: -.3px; }
        .materia-icono { width: 72px; height: 72px; background: var(--bs-<?php echo $c; ?>); color: <?php echo $c === 'warning' ? '#212529' : '#fff'; ?>; }
    </style>
    <div class="materia-banner d-flex align-items-center mb-4 p-4 rounded-4 shadow-sm border-start border-5 border-<?php echo $c; ?> position-relative overflow-hidden">
        <div class="position-absolute top-0 end-0 opacity-10 pe-4 pt-2">
            <i class="fa-solid <?php echo htmlspecialchars($materia_actual['icono']); ?> fa-6x text-<?php echo $c; ?>"></i>
        </div>
        <div class="materia-icono rounded-4 d-flex align-items-center justify-content-center me-4 flex-shrink-0 shadow-sm position-relative">
            <i class="fa-solid <?php echo htmlspecialchars($materia_actual['icono']); ?> fa-2x"></i>
        </div>
        <div class="position-relative">
            <h2 class="materia-titulo fw-bolder mb-1"><?php echo htmlspecialchars($materia_actual['titulo']); ?></h2>
            <p class="text-muted mb-0 d-flex flex-wrap align-items-center gap-2">
                <span class="fw-bold text-dark"><i class="fa-solid fa-user-tie me-1 text-<?php echo $c; ?>"></i><?php echo htmlspecialchars($materia_actual['profesor']); ?></span>
                <span class="badge bg-white text-dark border">
                    <i class="fa-solid fa-layer-group text-<?php echo $c; ?> me-1"></i> <?php echo htmlspecialchars($materia_actual['grupo']); ?>
                </span>
            </p>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-3">
            <div class="list-group shadow-sm sticky-top" style="top: 90px; z-index: 1;">
                <button onclick="filtrarMuro('todo')" class="list-group-item list-group-item-action active border-0 py-3 d-flex align-items-center" id="btn-muro">
                    <i class="fa-solid fa-stream me-3 fa-fw"></i> General
                </button>
                <?php if ($hay_tareas): ?>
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
                <?php endif; ?>
                <button onclick="mostrarCalificaciones()" class="list-group-item list-group-item-action border-0 py-3 d-flex align-items-center" id="btn-calificaciones">
                    <i class="fa-solid fa-star me-3 fa-fw"></i> Calificaciones
                </button>
                <button onclick="filtrarMuro('anuncio')" class="list-group-item list-group-item-action border-0 py-3 d-flex align-items-center" id="btn-anuncios">
                    <i class="fa-solid fa-bullhorn me-3 fa-fw"></i> Anuncios
                </button>
                <button onclick="mostrarMaterial()" class="list-group-item list-group-item-action border-0 py-3 d-flex align-items-center" id="btn-material">
                    <i class="fa-solid fa-book-bookmark me-3 fa-fw"></i> Material
                    <?php if (!empty($material_clase)): ?><span class="badge bg-secondary-subtle text-secondary-emphasis ms-auto rounded-pill"><?php echo count($material_clase); ?></span><?php endif; ?>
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
            <div class="card mb-3 shadow-sm border-0 border-start border-4 border-<?php echo $c; ?> item-muro" data-tipo="anuncio">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <span class="badge bg-<?php echo $c; ?> <?php echo $c === 'warning' ? 'text-dark' : 'text-white'; ?> mb-2">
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
                    <?php if (!empty($item['aviso_archivo'])): ?>
                        <a href="../../controller/ArchivoController.php?t=aviso&id=<?php echo (int)$item['id']; ?>" target="_blank"
                            class="btn btn-sm btn-outline-primary rounded-pill px-3 mt-2">
                            <i class="fa-solid fa-paperclip me-1"></i> <?php echo htmlspecialchars($item['aviso_archivo']); ?>
                        </a>
                        <?php if (!empty($item['es_material'])): ?><span class="badge bg-warning-subtle text-warning-emphasis rounded-pill ms-1">También en Material de consulta</span><?php endif; ?>
                    <?php endif; ?>
                    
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

            <?php if ($hay_tareas): // detalle y entrega de tareas: solo si la materia aún tiene tareas (ver config/funciones.php) ?>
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
            <?php endif; ?>

            <div id="seccion-calificaciones" class="seccion-content d-none">
                <?php
                $st = $stats_materia;
                $tri = $st['trimestres'] ?? [];
                $as = $st['asistencia'] ?? null;
                $hay_notas = $st && $st['promedio'] !== null;
                $nivel_prom = $hay_notas ? obtenerNivelLogro($st['promedio']) : null;
                ?>
                <div class="row g-3 mb-3">
                    <div class="col-md-5">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-4 text-center d-flex flex-column justify-content-center">
                                <div class="text-uppercase small fw-bold text-muted mb-2">Mi promedio en <?php echo htmlspecialchars($materia_actual['titulo']); ?></div>
                                <?php if ($hay_notas): ?>
                                    <div class="display-3 fw-bolder" style="color: var(--bs-<?php echo $c; ?>-text-emphasis);"><?php echo number_format($st['promedio'], 1); ?></div>
                                    <div class="fs-5"><?php echo $nivel_prom['emoji']; ?> <span class="fw-bold"><?php echo $nivel_prom['titulo']; ?></span></div>
                                    <div class="text-muted small mt-1">Ciclo <?php echo htmlspecialchars($st['ciclo']); ?></div>
                                <?php else: ?>
                                    <div class="display-3 fw-bolder text-body-tertiary">–</div>
                                    <div class="text-muted small">Tu profesor aún no captura calificaciones de esta materia.</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-7">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-4">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="fw-bold mb-0"><i class="fa-solid fa-chart-column text-<?php echo $c; ?> me-2"></i>Por trimestre</h6>
                                    <span class="small text-muted">
                                        <span class="d-inline-block rounded-1 me-1 bg-<?php echo $c; ?>" style="width:10px;height:10px;"></span>Tú
                                        <span class="d-inline-block rounded-1 ms-2 me-1 bg-secondary bg-opacity-25" style="width:10px;height:10px;"></span>Promedio del grupo
                                    </span>
                                </div>
                                <div class="d-flex justify-content-around align-items-end" style="height: 150px;">
                                    <?php foreach ([1 => '1er', 2 => '2do', 3 => '3er'] as $n => $et):
                                        $mio = $tri[$n]['alumno'] ?? null;
                                        $grupo = $tri[$n]['grupo'] ?? null;
                                    ?>
                                        <div class="text-center flex-fill">
                                            <div class="d-flex justify-content-center align-items-end gap-2" style="height: 110px;">
                                                <div class="d-flex flex-column justify-content-end align-items-center" style="height:100%;">
                                                    <small class="fw-bold mb-1"><?php echo $mio !== null ? number_format($mio, 1) : '–'; ?></small>
                                                    <div class="rounded-top-2 bg-<?php echo $c; ?>" style="width: 26px; height: <?php echo $mio !== null ? max(4, $mio * 8) : 3; ?>px; <?php echo $mio === null ? 'opacity:.2;' : ''; ?>"></div>
                                                </div>
                                                <div class="d-flex flex-column justify-content-end align-items-center" style="height:100%;">
                                                    <small class="text-muted mb-1"><?php echo $grupo !== null ? number_format($grupo, 1) : '–'; ?></small>
                                                    <div class="rounded-top-2 bg-secondary bg-opacity-25" style="width: 26px; height: <?php echo $grupo !== null ? max(4, $grupo * 8) : 3; ?>px;"></div>
                                                </div>
                                            </div>
                                            <div class="small fw-bold text-muted mt-2 border-top pt-1"><?php echo $et; ?> trimestre</div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-7">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body p-4 d-flex align-items-center gap-4">
                                <?php if ($as && $as['porcentaje'] !== null):
                                    $pct = (int)$as['porcentaje'];
                                    $col_as = $pct >= 90 ? 'success' : ($pct >= 80 ? 'warning' : 'danger');
                                ?>
                                    <div class="rounded-circle flex-shrink-0 d-flex align-items-center justify-content-center"
                                        style="width: 110px; height: 110px; background: conic-gradient(var(--bs-<?php echo $col_as; ?>) <?php echo $pct * 3.6; ?>deg, var(--bs-secondary-bg) 0);">
                                        <div class="bg-white rounded-circle d-flex align-items-center justify-content-center fw-bolder fs-4" style="width: 80px; height: 80px;"><?php echo $pct; ?>%</div>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-2"><i class="fa-solid fa-calendar-check text-<?php echo $c; ?> me-2"></i>Mi asistencia</h6>
                                        <div class="small text-muted">
                                            <span class="me-3"><i class="fa-solid fa-circle-check text-success"></i> <?php echo (int)$as['presentes']; ?> presentes</span>
                                            <span class="me-3"><i class="fa-solid fa-clock text-warning"></i> <?php echo (int)$as['retardos']; ?> retardos</span><br>
                                            <span class="me-3"><i class="fa-solid fa-circle-xmark text-danger"></i> <?php echo (int)$as['faltas']; ?> faltas</span>
                                            <span><i class="fa-solid fa-file-circle-check text-info"></i> <?php echo (int)$as['justificadas']; ?> justificadas</span>
                                        </div>
                                        <div class="text-muted mt-1" style="font-size:.75rem;">Las faltas justificadas no bajan tu porcentaje.</div>
                                    </div>
                                <?php else: ?>
                                    <div class="text-muted">
                                        <h6 class="fw-bold mb-1"><i class="fa-solid fa-calendar-check me-2"></i>Mi asistencia</h6>
                                        <span class="small">Todavía no hay asistencias registradas en esta materia.</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <a href="calificaciones.php" class="card border-0 shadow-sm h-100 text-decoration-none hover-shadow transition-all">
                            <div class="card-body p-4 d-flex align-items-center gap-3">
                                <div class="rounded-circle bg-<?php echo $c; ?> bg-opacity-10 text-<?php echo $c; ?> d-flex align-items-center justify-content-center flex-shrink-0" style="width:52px;height:52px;">
                                    <i class="fa-solid fa-file-lines fa-lg"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark">Ver mi boleta completa</div>
                                    <div class="small text-muted">Todas tus materias y trimestres</div>
                                </div>
                                <i class="fa-solid fa-chevron-right ms-auto text-muted"></i>
                            </div>
                        </a>
                    </div>
                </div>

                <?php if ($hay_tareas): ?>
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white border-bottom py-3 d-flex align-items-center">
                            <div class="bg-primary bg-opacity-10 p-2 rounded-circle me-2 text-primary">
                                <i class="fa-solid fa-award"></i>
                            </div>
                            <h5 class="mb-0 fw-bold">Tareas anteriores</h5>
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
                                    <?php foreach ($tareas_clase as $tarea): ?>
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
                <?php endif; ?>
            </div>
        <!-- MATERIAL DE CONSULTA DE LA MATERIA -->
            <div id="seccion-material" class="seccion-content d-none">
                <h5 class="mb-3 text-muted fw-bold text-uppercase small ls-1">Material de consulta</h5>
                <?php if (empty($material_clase)): ?>
                    <div class="text-center py-5">
                        <i class="fa-regular fa-folder-open fa-3x text-muted opacity-25 mb-3"></i>
                        <p class="text-muted">El profesor aún no sube material en esta materia.</p>
                    </div>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($material_clase as $mt):
                            $es_enlace = ($mt['tipo'] === 'enlace');
                            $href = $es_enlace ? $mt['url'] : '../../controller/ArchivoController.php?t=' . rawurlencode($mt['origen']) . '&id=' . (int)$mt['id'];
                            $ext = strtolower(pathinfo((string)$mt['archivo_nombre'], PATHINFO_EXTENSION));
                            $ico = $es_enlace ? 'fa-link' : ($ext === 'pdf' ? 'fa-file-pdf' : (in_array($ext, ['doc', 'docx']) ? 'fa-file-word' : (in_array($ext, ['xls', 'xlsx']) ? 'fa-file-excel' : (in_array($ext, ['ppt', 'pptx']) ? 'fa-file-powerpoint' : (in_array($ext, ['jpg', 'jpeg', 'png']) ? 'fa-file-image' : 'fa-file')))));
                        ?>
                            <div class="col-12">
                                <div class="card border-0 shadow-sm border-start border-4 border-<?php echo $c; ?>">
                                    <div class="card-body p-3 d-flex align-items-center gap-3">
                                        <i class="fa-solid <?php echo $ico; ?> fa-2x text-<?php echo $c; ?>"></i>
                                        <div class="flex-grow-1">
                                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($mt['titulo']); ?></div>
                                            <small class="text-muted">
                                                <?php echo $es_enlace ? htmlspecialchars(parse_url($mt['url'], PHP_URL_HOST) ?: 'Enlace') : htmlspecialchars($mt['archivo_nombre']) . (!empty($mt['archivo_tamano']) ? ' &bull; ' . Archivos::formatoTamano($mt['archivo_tamano']) : ''); ?>
                                                &bull; <?php echo date('d M Y', strtotime($mt['fecha_publicacion'])); ?>
                                            </small>
                                        </div>
                                        <a href="<?php echo htmlspecialchars($href, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-<?php echo $c === 'warning' ? 'dark' : $c; ?> rounded-pill px-3">
                                            <?php echo $es_enlace ? 'Abrir enlace' : 'Abrir'; ?>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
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
                                <div class="card border-0 shadow-sm border-start border-4 border-<?php echo $c; ?>">
                                    <div class="card-body p-4">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h5 class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($aviso['titulo']); ?></h5>
                                            <small class="text-muted"><?php echo date('d M, h:i A', strtotime($aviso['fecha_publicacion'])); ?></small>
                                        </div>
                                        <p class="text-secondary mb-0 mt-2" style="white-space: pre-line;">
                                            <?php echo htmlspecialchars($aviso['descripcion']); ?>
                                        </p>
                                        <?php if (!empty($aviso['aviso_archivo'])): ?>
                                            <a href="../../controller/ArchivoController.php?t=aviso&id=<?php echo (int)$aviso['id']; ?>" target="_blank"
                                                class="btn btn-sm btn-outline-primary rounded-pill px-3 mt-2">
                                                <i class="fa-solid fa-paperclip me-1"></i> <?php echo htmlspecialchars($aviso['aviso_archivo']); ?>
                                            </a>
                                            <?php if (!empty($aviso['es_material'])): ?><span class="badge bg-warning-subtle text-warning-emphasis rounded-pill ms-1">También en Material de consulta</span><?php endif; ?>
                                        <?php endif; ?>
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