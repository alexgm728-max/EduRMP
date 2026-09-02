<?php
// views/admin/dashboard.php

// 1. INCLUIMOS EL CONTROLADOR (Él se encarga de la lógica, seguridad y BD)
require_once '../../controller/AdminDashboardController.php';
require_once '../../controller/AnunciosPageController.php';

?>

<?php include '../layouts/header.php'; ?>
<?php include '../layouts/sidebar.php'; ?>
<?php include '../layouts/navbar.php'; ?>

<div class="container-fluid p-4 fade-in-anim">

    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="fw-bold mb-0">Hola, <?php echo htmlspecialchars($nombre_usuario); ?> 👋</h2>
            <p class="text-muted mb-0">Panel de Control Administrativo</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary rounded-pill px-4 shadow-sm" onclick="crearAnuncioGlobal()">
                <i class="fa-solid fa-bullhorn me-2"></i> Crear Anuncio
            </button>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100 overflow-hidden bg-white">
                <div class="card-body d-flex align-items-center">
                    <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-circle me-3">
                        <i class="fa-solid fa-user-graduate fa-2x"></i>
                    </div>
                    <div>
                        <h2 class="fw-bold mb-0"><?php echo $total_alumnos; ?></h2>
                        <small class="text-muted text-uppercase fw-bold">Alumnos Inscritos</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100 overflow-hidden bg-white">
                <div class="card-body d-flex align-items-center">
                    <div class="bg-success bg-opacity-10 text-success p-3 rounded-circle me-3">
                        <i class="fa-solid fa-chalkboard-user fa-2x"></i>
                    </div>
                    <div>
                        <h2 class="fw-bold mb-0"><?php echo $total_profesores; ?></h2>
                        <small class="text-muted text-uppercase fw-bold">Docentes Activos</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100 overflow-hidden bg-white">
                <div class="card-body d-flex align-items-center">
                    <div class="bg-warning bg-opacity-10 text-warning p-3 rounded-circle me-3">
                        <i class="fa-solid fa-layer-group fa-2x"></i>
                    </div>
                    <div>
                        <h2 class="fw-bold mb-0"><?php echo $total_clases; ?></h2>
                        <small class="text-muted text-uppercase fw-bold">Grupos Abiertos</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i> Alerta Académica</h5>
                </div>
                <div class="card-body p-0">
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
            <div class="row g-3">
                <div class="col-12">
                    <div class="p-3 bg-white rounded border shadow-sm d-flex align-items-center cursor-pointer" onclick="location.href='usuarios.php'">
                        <div class="bg-primary text-white p-2 rounded me-3"><i class="fa-solid fa-user-plus"></i></div>
                        <div class="fw-bold text-dark">Registrar Alumno</div>
                    </div>
                </div>
                <div class="col-12">
                    <div class="p-3 bg-white rounded border shadow-sm d-flex align-items-center cursor-pointer" onclick="location.href='clases.php'">
                        <div class="bg-info text-white p-2 rounded me-3"><i class="fa-solid fa-chalkboard"></i></div>
                        <div class="fw-bold text-dark">Abrir Clase</div>
                    </div>
                </div>
                <div class="col-12">
                    <div class="p-3 bg-white rounded border shadow-sm d-flex align-items-center cursor-pointer" onclick="location.href='uniforme.php'">
                        <div class="bg-success text-white p-2 rounded me-3"><i class="fa-solid fa-shirt"></i></div>
                        <div class="fw-bold text-dark">Control de Uniforme</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row mt-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="fw-bold mb-0 text-primary">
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