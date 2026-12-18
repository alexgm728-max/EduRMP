<?php
// views/alumnos/calificaciones.php

$rol = 'alumno';
require_once '../../controller/AlumnoCalificacionesController.php';

require_once '../../controller/SecurityReinscripcion.php';
verificarReinscripcion();

include '../layouts/header.php';
include '../layouts/sidebar.php';
include '../layouts/navbar.php';

// Obtenemos los datos del alumno desde la sesión activa
$foto_alumno = $_SESSION['foto_perfil'] ?? ($_SESSION['usuario']['foto'] ?? null);
$nombre_alumno = $_SESSION['nombre'] ?? ($_SESSION['usuario']['nombre'] ?? 'Alumno');
$inicial_alumno = strtoupper(substr(trim($nombre_alumno), 0, 1));
?>



<div class="container-fluid p-3 p-md-4 fade-in-anim">
    
    <!-- ENCABEZADO Y TARJETA DE PROMEDIO GENERAL -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-0 texto-adaptable-primario">
                <i class="fa-solid fa-graduation-cap text-primary me-2"></i> Mis Calificaciones
            </h2>
            <p class="texto-adaptable-secundario mb-0">Resumen y boleta de desempeño académico trimestral.</p>
        </div>
        
        <?php 
            $promedio_total = 0;
            $count = 0;
            $aprobadas = 0;
            $reprobadas = 0;
            $mejor_materia = ['nombre' => 'N/A', 'calif' => 0];

            foreach($boleta as $b) {
                if(isset($b['promedio']) && is_numeric($b['promedio'])) {
                    $prom = floatval($b['promedio']);
                    $promedio_total += $prom;
                    $count++;

                    if ($prom >= 6.0) {
                        $aprobadas++;
                    } else {
                        $reprobadas++;
                    }

                    if ($prom > $mejor_materia['calif']) {
                        $mejor_materia = ['nombre' => $b['materia'], 'calif' => $prom];
                    }
                }
            }
            $promedio_final = ($count > 0) ? round($promedio_total / $count, 1) : 0;
        ?>

        <!-- Tarjeta Promedio General -->
        <div class="card border-0 shadow-sm bg-primary text-white" style="border-radius: 16px; min-width: 200px;">
            <div class="card-body py-2 px-4 d-flex align-items-center justify-content-between">
                <div>
                    <small class="d-block opacity-75 fw-bold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">Promedio General</small>
                    <h3 class="mb-0 fw-bold"><?php echo $promedio_final; ?></h3>
                </div>
                <div class="fs-1 opacity-50 ms-3">
                    <i class="fa-solid fa-chart-pie"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- TARJETAS DE INDICADORES RÁPIDOS -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 tarjeta-resumen-bg">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle d-flex align-items-center justify-content-center me-3 flex-shrink-0" 
                         style="width: 44px; height: 44px; background: rgba(34, 197, 94, 0.15); color: #16a34a;">
                        <i class="fa-solid fa-circle-check fa-lg"></i>
                    </div>
                    <div>
                        <span class="texto-adaptable-secundario small d-block">Acreditadas</span>
                        <h5 class="fw-bold mb-0 texto-adaptable-primario"><?php echo $aprobadas; ?> Materias</h5>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 tarjeta-resumen-bg">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle d-flex align-items-center justify-content-center me-3 flex-shrink-0" 
                         style="width: 44px; height: 44px; background: rgba(239, 68, 68, 0.15); color: #dc2626;">
                        <i class="fa-solid fa-triangle-exclamation fa-lg"></i>
                    </div>
                    <div>
                        <span class="texto-adaptable-secundario small d-block">En Riesgo</span>
                        <h5 class="fw-bold mb-0 texto-adaptable-primario"><?php echo $reprobadas; ?> Materias</h5>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 tarjeta-resumen-bg">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle d-flex align-items-center justify-content-center me-3 flex-shrink-0" 
                         style="width: 44px; height: 44px; background: rgba(234, 179, 8, 0.15); color: #ca8a04;">
                        <i class="fa-solid fa-award fa-lg"></i>
                    </div>
                    <div class="text-truncate">
                        <span class="texto-adaptable-secundario small d-block">Mejor Calificación</span>
                        <h5 class="fw-bold mb-0 texto-adaptable-primario text-truncate" title="<?php echo htmlspecialchars($mejor_materia['nombre']); ?>">
                            <?php echo htmlspecialchars($mejor_materia['nombre']); ?> (<?php echo $mejor_materia['calif']; ?>)
                        </h5>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- BARRA DEL BUSCADOR RÁPIDO (LIVIANO PARA MÓVILES) -->
    <div class="card border-0 shadow-sm mb-4 tarjeta-resumen-bg" style="border-radius: 14px;">
        <div class="card-body p-3">
            <div class="row align-items-center g-2">
                <div class="col-12 col-md-6">
                    <span class="fw-bold texto-adaptable-primario small text-uppercase">
                        <i class="fa-solid fa-table-list text-primary me-2"></i> Boleta de Calificaciones
                    </span>
                </div>
                <div class="col-12 col-md-6">
                    <div class="input-group">
                        <span class="input-group-text border-end-0 texto-adaptable-secundario" style="background: transparent;">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </span>
                        <input type="text" 
                               class="form-control border-start-0 ps-0 shadow-none texto-adaptable-primario" 
                               style="background: transparent;"
                               id="buscarMateriaInput" 
                               placeholder="Buscar materia en la boleta..." 
                               oninput="filtrarMaterias(this.value)"
                               autocomplete="off">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if(empty($boleta)): ?>
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center tarjeta-resumen-bg">
            <i class="fa-solid fa-clipboard-question fa-3x texto-adaptable-secundario opacity-50 mb-3"></i>
            <h5 class="fw-bold texto-adaptable-primario">Sin calificaciones registradas</h5>
            <p class="texto-adaptable-secundario mb-0">Aún no tienes materias o periodos evaluados en el sistema.</p>
        </div>
    <?php else: ?>

        <!-- ================= TABLA BOLETA OFICIAL ================= -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4 tarjeta-resumen-bg">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="tablaBoletaOficial">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4 py-3 texto-adaptable-secundario small text-uppercase fw-bold">Asignatura / Campo Formativo</th>
                            <th class="text-center py-3 texto-adaptable-secundario small text-uppercase fw-bold" style="width: 140px;">1er Trimestre</th>
                            <th class="text-center py-3 texto-adaptable-secundario small text-uppercase fw-bold" style="width: 140px;">2do Trimestre</th>
                            <th class="text-center py-3 texto-adaptable-secundario small text-uppercase fw-bold" style="width: 140px;">3er Trimestre</th>
                            <th class="text-center py-3 texto-adaptable-secundario small text-uppercase fw-bold" style="width: 160px;">Promedio</th>
                            <th class="text-center py-3 texto-adaptable-secundario small text-uppercase fw-bold" style="width: 140px;">Estatus</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($boleta as $item): 
                            $t1 = isset($item['trimestre_1']) ? $item['trimestre_1'] : (isset($item['parcial_1']) ? $item['parcial_1'] : '-');
                            $t2 = isset($item['trimestre_2']) ? $item['trimestre_2'] : (isset($item['parcial_2']) ? $item['parcial_2'] : '-');
                            $t3 = isset($item['trimestre_3']) ? $item['trimestre_3'] : (isset($item['parcial_3']) ? $item['parcial_3'] : '-');
                            $prom = is_numeric($item['promedio']) ? floatval($item['promedio']) : 0;
                            
                            $badge_color = ($prom >= 9.0) ? 'success' : (($prom >= 6.0) ? 'primary' : 'danger');
                            $estado_texto = ($prom >= 6.0) ? 'Aprobada' : 'No Aprobada';
                            $icono_premio = ($prom >= 9.0) ? 'fa-trophy' : (($prom >= 6.0) ? 'fa-medal' : 'fa-chart-line');
                            $json_materia = htmlspecialchars(json_encode($item), ENT_QUOTES, 'UTF-8');
                        ?>
                        <tr class="fila-materia-calif">
                            <!-- Al hacer clic en la materia, se abre el modal con la foto del alumno -->
                            <td class="ps-4 py-3 materia-clickeable" onclick="verDetalleMateria(<?php echo $json_materia; ?>)">
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center me-3 shadow-sm flex-shrink-0" 
                                         style="width: 42px; height: 42px; background: rgba(13, 110, 253, 0.1); color: var(--primary-color);">
                                        <i class="fa-solid <?php echo !empty($item['icono']) ? $item['icono'] : 'fa-book-bookmark'; ?>"></i>
                                    </div>
                                    <div>
                                        <span class="fw-bold texto-adaptable-primario d-block nombre-materia-celda">
                                            <?php echo htmlspecialchars($item['materia']); ?>
                                        </span>
                                        <small class="texto-adaptable-secundario">
                                            <?php echo htmlspecialchars($item['nivel']['titulo'] ?? 'Evaluación Regular'); ?> &bull; <span class="text-primary">Ver detalle</span>
                                        </small>
                                    </div>
                                </div>
                            </td>
                            
                            <!-- 1er Trimestre -->
                            <td class="text-center font-monospace fs-6">
                                <?php if($t1 !== '-' && is_numeric($t1)): ?>
                                    <span class="badge rounded-pill <?php echo ($t1 >= 6) ? 'bg-secondary bg-opacity-10 texto-adaptable-primario border border-secondary-subtle' : 'bg-danger bg-opacity-10 text-danger border border-danger'; ?> px-3 py-2">
                                        <?php echo $t1; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="texto-adaptable-secundario opacity-50">-</span>
                                <?php endif; ?>
                            </td>

                            <!-- 2do Trimestre -->
                            <td class="text-center font-monospace fs-6">
                                <?php if($t2 !== '-' && is_numeric($t2)): ?>
                                    <span class="badge rounded-pill <?php echo ($t2 >= 6) ? 'bg-secondary bg-opacity-10 texto-adaptable-primario border border-secondary-subtle' : 'bg-danger bg-opacity-10 text-danger border border-danger'; ?> px-3 py-2">
                                        <?php echo $t2; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="texto-adaptable-secundario opacity-50">-</span>
                                <?php endif; ?>
                            </td>

                            <!-- 3er Trimestre -->
                            <td class="text-center font-monospace fs-6">
                                <?php if($t3 !== '-' && is_numeric($t3)): ?>
                                    <span class="badge rounded-pill <?php echo ($t3 >= 6) ? 'bg-secondary bg-opacity-10 texto-adaptable-primario border border-secondary-subtle' : 'bg-danger bg-opacity-10 text-danger border border-danger'; ?> px-3 py-2">
                                        <?php echo $t3; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="texto-adaptable-secundario opacity-50">-</span>
                                <?php endif; ?>
                            </td>

                            <!-- Promedio Asignatura CON TROFEO AL CLIC Y HOVER -->
                            <td class="text-center">
                                <span class="badge-promedio-interactivo bg-<?php echo $badge_color; ?> bg-opacity-10 text-<?php echo $badge_color; ?> border border-<?php echo $badge_color; ?>"
                                      onclick="celebrarPromedio('<?php echo htmlspecialchars($item['materia'], ENT_QUOTES); ?>', <?php echo $prom; ?>)"
                                      data-bs-toggle="tooltip" 
                                      title="Haz clic para ver reconocimiento 🏆">
                                    <span class="fw-bold fs-6"><?php echo $item['promedio']; ?></span>
                                    <i class="fa-solid <?php echo $icono_premio; ?> icono-trofeo"></i>
                                </span>
                            </td>

                            <!-- Estatus Píldora -->
                            <td class="text-center">
                                <span class="badge bg-<?php echo $badge_color; ?> bg-opacity-10 text-<?php echo $badge_color; ?> border border-<?php echo $badge_color; ?> rounded-pill px-3 py-1">
                                    <i class="fa-solid <?php echo ($prom >= 6) ? 'fa-check' : 'fa-xmark'; ?> me-1"></i>
                                    <?php echo $estado_texto; ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php endif; ?>

</div>

<!-- ================= MODAL INTERACTIVO CON FOTO DEL ALUMNO ================= -->
<div class="modal fade" id="modalDetalleMateria" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold texto-adaptable-primario" id="modalDetalleTitulo">Desempeño en Asignatura</h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 text-center">
                
                <!-- CONTENEDOR DE LA FOTO / AVATAR DEL ALUMNO CON INSIGNIA FLOTANTE -->
                <div class="mb-3 d-flex justify-content-center align-items-center">
                    <div id="modalAvatarAlumnoContainer" class="position-relative d-inline-block">
                        <!-- Se llena dinámicamente con JS -->
                    </div>
                </div>

                <h4 id="modalNombreMateria" class="fw-bold texto-adaptable-primario mb-1">Materia</h4>
                <div class="mb-2">
                    <span id="modalBadgeNivel" class="badge rounded-pill px-3 py-2 fw-semibold">Nivel</span>
                </div>
                <p id="modalMensajeNivel" class="texto-adaptable-secundario small mb-4">
                    Retroalimentación sobre tu progreso.
                </p>

                <!-- Cumplimiento de tareas (oculto mientras las tareas estén apagadas en config/funciones.php) -->
                <div class="p-3 rounded-4 bg-light mb-3 border border-secondary-subtle text-start<?php echo Funciones::TAREAS_ALUMNOS ? '' : ' d-none'; ?>">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="texto-adaptable-secundario small fw-semibold">
                            <i class="fa-solid fa-list-check text-primary me-1"></i> Tareas Entregadas:
                        </span>
                        <strong id="modalTareasTexto" class="texto-adaptable-primario">0 / 0</strong>
                    </div>
                    <div class="progress" style="height: 8px;">
                        <div id="modalBarraTareas" class="progress-bar bg-primary" role="progressbar" style="width: 0%"></div>
                    </div>
                </div>

                <!-- Promedio Registrado -->
                <div class="d-flex justify-content-between align-items-center p-3 rounded-4 border bg-light">
                    <span class="texto-adaptable-secundario fw-semibold">
                        <i class="fa-solid fa-star text-warning me-1"></i> Promedio de la Materia:
                    </span>
                    <span id="modalPromedioTexto" class="fs-4 fw-bold text-primary">0.0</span>
                </div>

            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-primary rounded-pill px-4 w-100 fw-bold shadow-sm" data-bs-dismiss="modal">
                    Entendido
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Pasar datos de la sesión del alumno a JavaScript -->
<!-- Pasar datos de la sesión del alumno a JavaScript -->
<script>
    const FOTO_PERFIL_ALUMNO = <?php echo json_encode($foto_alumno); ?>;
    const INICIAL_ALUMNO = <?php echo json_encode($inicial_alumno); ?>;
    const NOMBRE_ALUMNO = <?php echo json_encode($nombre_alumno); ?>;
</script>

<!-- Librería ultra ligera para animación de Confeti Real -->
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.2/dist/confetti.browser.min.js"></script>

<script src="../../assets/js/calificaciones.js"></script>
<?php include '../layouts/footer.php'; ?>