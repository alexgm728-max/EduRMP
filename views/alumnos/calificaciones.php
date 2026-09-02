<?php
// views/alumnos/calificaciones.php

$rol = 'alumno';
require_once '../../controller/AlumnoCalificacionesController.php';

require_once '../../controller/SecurityReinscripcion.php';
verificarReinscripcion();

include '../layouts/header.php';
include '../layouts/sidebar.php';
include '../layouts/navbar.php';
?>

<div class="container-fluid fade-in-anim">
    
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="fw-bold mb-0">Mis Calificaciones</h2>
            <p class="text-muted mb-0">Resumen de tu desempeño académico.</p>
        </div>
        
        <?php 
            $promedio_total = 0;
            $count = 0;
            foreach($boleta as $b) {
                if(is_numeric($b['promedio'])) {
                    $promedio_total += $b['promedio'];
                    $count++;
                }
            }
            $promedio_final = ($count > 0) ? round($promedio_total / $count, 1) : 0;
            $nivel_global = obtenerNivel($promedio_final); // Usamos la función del controlador (si la hacemos pública o la copiamos aquí visualmente)
        ?>
        <div class="card border-0 shadow-sm bg-primary text-white">
            <div class="card-body py-2 px-4 d-flex align-items-center">
                <div class="me-3">
                    <small class="d-block opacity-75">Promedio General</small>
                    <h3 class="mb-0 fw-bold"><?php echo $promedio_final; ?></h3>
                </div>
                <div class="fs-1 opacity-50">
                    <i class="fa-solid fa-chart-pie"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
        
        <?php if(empty($boleta)): ?>
            <div class="col-12 text-center py-5">
                <i class="fa-solid fa-clipboard-question fa-3x text-muted opacity-25 mb-3"></i>
                <p class="text-muted">Aún no tienes materias o calificaciones registradas.</p>
            </div>
        <?php else: ?>
            
            <?php foreach($boleta as $item): ?>
            <div class="col">
                <div class="card h-100 border-0 shadow-sm hover-scale transition-all overflow-hidden">
                    
                    <div class="bg-<?php echo $item['color']; ?> bg-opacity-10 p-3 border-bottom border-<?php echo $item['color']; ?> border-opacity-25 d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <div class="bg-white p-2 rounded-circle shadow-sm me-3 text-<?php echo $item['color']; ?>">
                                <i class="fa-solid <?php echo $item['icono']; ?>"></i>
                            </div>
                            <h5 class="fw-bold mb-0 text-dark"><?php echo $item['materia']; ?></h5>
                        </div>
                        
                        <div class="fs-2" data-bs-toggle="tooltip" title="<?php echo $item['nivel']['mensaje']; ?>">
                            <?php echo $item['nivel']['emoji']; ?>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        <div class="text-center mb-4">
                            <span class="badge bg-<?php echo $item['nivel']['clase']; ?> bg-opacity-10 text-<?php echo $item['nivel']['clase']; ?> border border-<?php echo $item['nivel']['clase']; ?> px-3 py-2 rounded-pill">
                                <?php echo $item['nivel']['titulo']; ?>
                            </span>
                            <div class="mt-2 text-muted small"><?php echo $item['nivel']['mensaje']; ?></div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">Tareas Entregadas</span>
                                <span class="fw-bold"><?php echo $item['tareas_entregadas']; ?></span>
                            </div>
                            <div class="progress" style="height: 6px;">
                                <div class="progress-bar bg-<?php echo $item['color']; ?>" 
                                     role="progressbar" 
                                     style="width: <?php echo $item['porcentaje_cumplimiento']; ?>%">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer bg-light border-0 py-3 d-flex justify-content-between align-items-center">
                        <small class="text-muted">Calificación Promedio:</small>
                        <span class="fw-bold fs-5 text-dark"><?php echo $item['promedio']; ?></span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

        <?php endif; ?>
    </div>
</div>

<script src="../../assets/js/calificaciones.js"></script>
<?php include '../layouts/footer.php'; ?>