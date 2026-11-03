<?php
// views/alumnos/anuncios.php
require_once '../../controller/AnunciosPageController.php';

include '../layouts/header.php';
include '../layouts/sidebar.php';
include '../layouts/navbar.php';
?>

<div class="container-fluid p-4 fade-in-anim">

    <div class="row justify-content-center">
        <div class="col-lg-10">

            <div class="d-flex align-items-center justify-content-between mb-4">
                <div>
                    <h2 class="fw-bold mb-0 text-primary">
                        <i class="fa-solid fa-school me-2"></i> Comunicados Oficiales
                    </h2>
                    <p class="text-muted mb-0">Tablón de avisos de la Dirección y Administración.</p>
                </div>
            </div>

            <?php if (empty($globales)): ?>
                <div class="card border-0 shadow-sm p-5 text-center">
                    <div class="mb-3">
                        <div class="bg-light rounded-circle d-inline-flex p-4">
                            <i class="fa-regular fa-newspaper fa-3x text-muted opacity-50"></i>
                        </div>
                    </div>
                    <h5 class="text-muted fw-bold">Sin novedades</h5>
                    <p class="text-muted small">No hay comunicados oficiales recientes por parte de la institución.</p>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($globales as $g): ?>
                        <div class="col-12">
                            <div class="card border-0 shadow-sm hover-shadow transition-all border-start border-4 border-primary">
                                <div class="card-body p-4">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="bg-primary bg-opacity-10 text-primary rounded-circle p-3 me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                            <i class="fa-solid fa-bullhorn fa-lg"></i>
                                        </div>

                                        <div>
                                            <div class="d-flex align-items-center gap-2">
                                                <h5 class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($g['titulo']); ?></h5>
                                                <?php if (strtotime($g['fecha_publicacion']) > strtotime('-3 days')): ?>
                                                    <span class="badge bg-danger rounded-pill small">Nuevo</span>
                                                <?php endif; ?>
                                            </div>
                                            <small class="text-muted">
                                                Publicado por: <strong><?php echo htmlspecialchars($g['nombre'] . ' ' . $g['apellido_paterno']); ?></strong>
                                                &bull; <?php echo date('d M Y, h:i A', strtotime($g['fecha_publicacion'])); ?>
                                            </small>
                                        </div>
                                    </div>

                                    <div class="bg-light p-3 rounded border border-light">
                                        <p class="card-text text-secondary mb-0" style="white-space: pre-line; font-size: 1.05rem;">
                                            <?php echo htmlspecialchars($g['mensaje']); ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- // ==========================================
            // AVISOS DE CLASE (solo alumnos)
            // ========================================== -->

            <?php if (($_SESSION['id_rol'] ?? 0) == 3): ?>
                <div class="d-flex align-items-center justify-content-between mt-5 mb-4">
                    <div>
                        <h2 class="fw-bold mb-0 text-primary">
                            <i class="fa-solid fa-chalkboard-user me-2"></i> Avisos de mis clases
                        </h2>
                        <p class="text-muted mb-0">Mensajes de tus profesores para todo tu grupo o solo para ti.</p>
                    </div>
                </div>

                <?php if (empty($avisos_clase)): ?>
                    <div class="card border-0 shadow-sm p-5 text-center">
                        <div class="mb-3">
                            <div class="bg-light rounded-circle d-inline-flex p-4">
                                <i class="fa-regular fa-bell fa-3x text-muted opacity-50"></i>
                            </div>
                        </div>
                        <h5 class="text-muted fw-bold">Sin avisos</h5>
                        <p class="text-muted small">Tus profesores aún no han publicado avisos.</p>
                    </div>
                <?php else: ?>
                    <div class="row g-4">
                        <?php foreach ($avisos_clase as $a):
                            // Solo colores/íconos conocidos: vienen de la base de datos
                            $colores_ok = ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'dark'];
                            $color_aviso = in_array($a['color'] ?? '', $colores_ok, true) ? $a['color'] : 'info';
                            $icono_aviso = preg_replace('/[^a-z0-9-]/i', '', $a['icono'] ?? '') ?: 'fa-bullhorn';
                        ?>
                            <div class="col-12">
                                <div class="card border-0 shadow-sm hover-shadow transition-all border-start border-4 border-<?php echo $color_aviso; ?>">
                                    <div class="card-body p-4">
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="bg-<?php echo $color_aviso; ?> bg-opacity-10 text-<?php echo $color_aviso; ?> rounded-circle p-3 me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                                <i class="fa-solid <?php echo $icono_aviso; ?> fa-lg"></i>
                                            </div>

                                            <div>
                                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                                    <h5 class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($a['titulo']); ?></h5>
                                                    <?php if (strtotime($a['fecha_publicacion']) > strtotime('-3 days')): ?>
                                                        <span class="badge bg-danger rounded-pill small">Nuevo</span>
                                                    <?php endif; ?>
                                                    <?php if (($a['alcance'] ?? 'grupo') === 'alumnos'): ?>
                                                        <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill">
                                                            <i class="fa-solid fa-user me-1"></i> Para ti
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-success-subtle text-success-emphasis rounded-pill">
                                                            <i class="fa-solid fa-users me-1"></i> Todo el grupo
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($a['nombre_materia']); ?> &bull;
                                                    <strong><?php echo htmlspecialchars($a['profesor_nombre'] . ' ' . $a['profesor_apellido']); ?></strong>
                                                    &bull; <?php echo date('d M Y, h:i A', strtotime($a['fecha_publicacion'])); ?>
                                                </small>
                                            </div>
                                        </div>

                                        <div class="bg-light p-3 rounded border border-light">
                                            <p class="card-text text-secondary mb-0" style="white-space: pre-line; font-size: 1.05rem;">
                                                <?php echo htmlspecialchars($a['mensaje']); ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php include '../layouts/footer.php'; ?>