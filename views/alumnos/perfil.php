<?php
// views/alumnos/perfil.php
$rol = 'alumno';
require_once '../../controller/AlumnoPerfilController.php';

include '../layouts/header.php';
include '../layouts/sidebar.php';
include '../layouts/navbar.php';

$nombre_completo = trim(($datos_user['nombre'] ?? '') . ' ' . ($datos_user['apellido_paterno'] ?? '') . ' ' . ($datos_user['apellido_materno'] ?? ''));
if (empty($nombre_completo)) {
    $nombre_completo = $alumno['nombre'] ?? 'Estudiante';
}
$inicial = mb_substr($nombre_completo, 0, 1, "UTF-8");
?>


<div class="container-fluid p-3 p-md-4 fade-in-anim">

    <!-- ENCABEZADO -->
    <div class="d-flex align-items-center mb-4">
        <div class="bg-primary bg-opacity-10 p-3 rounded-circle me-3 text-primary">
            <i class="fa-regular fa-user fa-2x"></i>
        </div>
        <div>
            <h2 class="fw-bold mb-0 texto-adaptable-primario">Mi Perfil</h2>
            <p class="texto-adaptable-secundario mb-0">Datos escolares, credencial digital y seguridad de cuenta.</p>
        </div>
    </div>

    <div class="row g-4 justify-content-center">

        <!-- ================= COLUMNA IZQUIERDA: GAFETE ESCOLAR ================= -->
        <div class="col-md-5 col-lg-4">
            <div class="id-card-container shadow-sm h-100 text-center border tarjeta-perfil-bg rounded-4 overflow-hidden">
                <div class="profile-header-bg d-flex align-items-start justify-content-center pt-3">
                    <span class="badge bg-white bg-opacity-25 text-white border border-white border-opacity-50 rounded-pill px-3 py-1">
                        <i class="fa-solid fa-school me-1"></i> Secundaria Mariano Matamoros
                    </span>
                </div>

                <div class="card-body px-4 pb-4">
                    <input type="file" id="inputFotoPerfil" class="d-none" accept="image/png, image/jpeg, image/jpg" onchange="subirFotoPerfil()">

                    <!-- AVATAR CON BOTÓN DE CÁMARA -->
                    <div class="position-relative d-inline-block mb-3" style="margin-top: -65px;">
                        <?php if (!empty($alumno['foto'])): ?>
                            <img src="<?php echo $alumno['foto']; ?>" id="imgPerfilVisual" alt="Perfil"
                                class="rounded-circle shadow profile-avatar"
                                style="width: 130px; height: 130px; object-fit: cover; border: 4px solid #fff;">
                        <?php else: ?>
                            <div id="divInicialVisual" class="rounded-circle shadow profile-avatar bg-primary text-white d-flex align-items-center justify-content-center fw-bold display-4"
                                style="width: 130px; height: 130px; border: 4px solid #fff;">
                                <?php echo $inicial; ?>
                            </div>
                            <img src="" id="imgPerfilVisual" class="rounded-circle shadow profile-avatar d-none"
                                style="width: 130px; height: 130px; object-fit: cover; border: 4px solid #fff;" alt="Perfil Nuevo">
                        <?php endif; ?>

                        <button onclick="document.getElementById('inputFotoPerfil').click()"
                            class="btn btn-primary btn-sm rounded-circle position-absolute bottom-0 end-0 border-white border-2 shadow"
                            style="width: 38px; height: 38px; display: flex; align-items: center; justify-content: center;"
                            data-bs-toggle="tooltip"
                            title="Cambiar Foto de Perfil">
                            <i class="fa-solid fa-camera"></i>
                        </button>
                    </div>

                    <h4 class="fw-bold texto-adaptable-primario mb-1"><?php echo htmlspecialchars($nombre_completo); ?></h4>
                    <span class="badge bg-success bg-opacity-10 text-success border border-success rounded-pill px-3 py-1 mb-4">
                        <i class="fa-solid fa-circle-check me-1"></i> Estudiante Activo
                    </span>

                    <div class="p-3 rounded-4 border bg-light">
                        <div class="row g-2 align-items-center">
                            <div class="col-6 border-end">
                                <small class="texto-adaptable-secundario text-uppercase fw-bold d-block mb-1" style="font-size: 0.72rem;">Grado / Grupo</small>
                                <span class="fw-bold fs-4 text-primary"><?php echo htmlspecialchars($alumno['grado'] ?? '-'); ?> "<?php echo htmlspecialchars($alumno['grupo'] ?? '-'); ?>"</span>
                            </div>
                            <div class="col-6">
                                <small class="texto-adaptable-secundario text-uppercase fw-bold d-block mb-1" style="font-size: 0.72rem;">Matrícula</small>
                                <span class="fw-bold fs-5 texto-adaptable-primario font-monospace"><?php echo htmlspecialchars($alumno['matricula'] ?? 'S/M'); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ================= COLUMNA DERECHA: LOGROS Y SEGURIDAD ================= -->
        <div class="col-md-7 col-lg-8">

            <!-- MIS LOGROS ACUMULADOS -->
            <div class="card border-0 shadow-sm mb-4 tarjeta-perfil-bg rounded-4">
                <div class="card-header bg-transparent border-bottom py-3 d-flex align-items-center">
                    <i class="fa-solid fa-trophy text-warning me-2 fs-5"></i>
                    <h5 class="mb-0 fw-bold texto-adaptable-primario">Mis Logros Acumulados</h5>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-12 col-sm-4">
                            <div class="achievement-card p-3 rounded-4 bg-warning bg-opacity-10 border border-warning h-100 d-flex align-items-center">
                                <div class="bg-white p-2 rounded-circle shadow-sm me-3 display-6">🏆</div>
                                <div>
                                    <h3 class="fw-bold mb-0 text-warning"><?php echo $logros['excelente'] ?? 0; ?></h3>
                                    <small class="texto-adaptable-secundario fw-bold text-uppercase" style="font-size: 0.75rem;">Excelencia</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-4">
                            <div class="achievement-card p-3 rounded-4 bg-info bg-opacity-10 border border-info h-100 d-flex align-items-center">
                                <div class="bg-white p-2 rounded-circle shadow-sm me-3 display-6">📚</div>
                                <div>
                                    <h3 class="fw-bold mb-0 text-info"><?php echo $logros['bien'] ?? 0; ?></h3>
                                    <small class="texto-adaptable-secundario fw-bold text-uppercase" style="font-size: 0.75rem;">Buen Avance</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-4">
                            <div class="achievement-card p-3 rounded-4 bg-primary bg-opacity-10 border border-primary h-100 d-flex align-items-center">
                                <div class="bg-white p-2 rounded-circle shadow-sm me-3 display-6">💪</div>
                                <div>
                                    <h3 class="fw-bold mb-0 text-primary"><?php echo $logros['esfuerzo'] ?? 0; ?></h3>
                                    <small class="texto-adaptable-secundario fw-bold text-uppercase" style="font-size: 0.75rem;">Esfuerzo</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TARJETA: SEGURIDAD Y CAMBIO DE CONTRASEÑA -->
            <div class="card border shadow-sm tarjeta-perfil-bg rounded-4" id="tarjetaSeguridadCuenta">
                <div class="card-header bg-transparent py-3 border-bottom d-flex align-items-center justify-content-between">
                    <h5 class="mb-0 fw-bold texto-adaptable-primario">
                        <i class="fa-solid fa-lock text-primary me-2"></i> Seguridad y Contraseña
                    </h5>
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary rounded-pill px-3 py-1">
                        Acceso de Alumno
                    </span>
                </div>
                <div class="card-body p-4">

                    <form id="formCambiarPass" onsubmit="guardarPassword(event)">
                        
                        <div class="alert alert-info py-2 px-3 small rounded-3 mb-4 d-flex align-items-center" role="alert">
                            <i class="fa-solid fa-shield-halved fa-lg me-2"></i>
                            <div>Crea una contraseña segura que recuerdes fácilmente para tus próximos accesos.</div>
                        </div>

                        <!-- Nueva Contraseña y Confirmación -->
                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label texto-adaptable-secundario small fw-bold text-uppercase">
                                    Nueva Contraseña *
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text border-end-0"><i class="fa-solid fa-lock text-muted"></i></span>
                                    <input type="password" class="form-control border-start-0 border-end-0 shadow-none ps-0" 
                                           id="passNueva" name="pass_nueva" placeholder="Escribe tu nueva contraseña" required autocomplete="new-password">
                                    <button class="btn btn-outline-secondary border-start-0" type="button" onclick="alternarVerPass('passNueva', this)">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label texto-adaptable-secundario small fw-bold text-uppercase">
                                    Confirmar Nueva Contraseña *
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text border-end-0"><i class="fa-solid fa-check-double text-muted"></i></span>
                                    <input type="password" class="form-control border-start-0 border-end-0 shadow-none ps-0" 
                                           id="passConfirmar" name="pass_confirmar" placeholder="Repite la contraseña" required autocomplete="new-password">
                                    <button class="btn btn-outline-secondary border-start-0" type="button" onclick="alternarVerPass('passConfirmar', this)">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- CHECKLIST DINÁMICO DE REQUISITOS (SINCRONIZADO CON CONTROLADOR) -->
                        <div class="caja-requisitos p-3 mb-4 bg-light border border-secondary-subtle">
                            <small class="fw-bold texto-adaptable-secundario text-uppercase d-block mb-2">
                                <i class="fa-solid fa-list-check text-primary me-1"></i> Requisitos de la contraseña:
                            </small>
                            <div class="row g-2">
                                <div class="col-12 col-md-6 item-requisito text-secondary" id="req-longitud">
                                    <i class="fa-regular fa-circle text-muted me-2"></i>
                                    <span class="texto-requisito">Mínimo 6 caracteres (máx. 72)</span>
                                </div>
                                <div class="col-12 col-md-6 item-requisito text-secondary" id="req-espacios">
                                    <i class="fa-regular fa-circle text-muted me-2"></i>
                                    <span class="texto-requisito">Sin espacios al inicio o al final</span>
                                </div>
                                <div class="col-12 col-md-6 item-requisito text-secondary" id="req-segura">
                                    <i class="fa-regular fa-circle text-muted me-2"></i>
                                    <span class="texto-requisito">No usar claves obvias (ej. 123456, escuela)</span>
                                </div>
                                <div class="col-12 col-md-6 item-requisito text-secondary" id="req-coinciden">
                                    <i class="fa-regular fa-circle text-muted me-2"></i>
                                    <span class="texto-requisito">Las contraseñas deben coincidir</span>
                                </div>
                            </div>
                        </div>

                        <!-- Botón de Guardar Contraseña -->
                        <div class="d-flex justify-content-end">
                            <button type="submit" id="btnGuardarPass" class="btn btn-primary rounded-pill px-4 py-2 fw-bold shadow-sm">
                                <i class="fa-solid fa-floppy-disk me-2"></i> Guardar Nueva Contraseña
                            </button>
                        </div>
                    </form>

                </div>
            </div>

        </div>
    </div>
</div>

<!-- ARCHIVO JAVASCRIPT EXTERNO -->
<script src="../../assets/js/perfil.js"></script>

<?php include '../layouts/footer.php'; ?>