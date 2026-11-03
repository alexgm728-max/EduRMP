<?php
// views/profesores/perfil.php
$rol = 'profesor';
require_once '../../controller/ProfesorPerfilController.php'; 

include '../layouts/header.php';
include '../layouts/sidebar.php';
include '../layouts/navbar.php';

// ¿Llegó aquí obligado a cambiar su contraseña por defecto?
$debe_cambiar = !empty($_SESSION['debe_cambiar_password']);
?>


<div class="container-fluid fade-in-anim">
    
    <div class="d-flex align-items-center mb-4">
        <div class="bg-primary bg-opacity-10 p-3 rounded-circle me-3 text-primary">
            <i class="fa-solid fa-id-badge fa-2x"></i>
        </div>
        <div>
            <h2 class="fw-bold mb-0">Mi Perfil Docente</h2>
            <p class="text-muted mb-0">Gestiona tu información personal y seguridad.</p>
        </div>
    </div>

    <div class="row g-4">
        
        <div class="col-md-4">
            <div class="id-card-container shadow-lg h-100 text-center border bg-white position-relative">
                <div class="profile-header-bg d-flex align-items-start justify-content-center pt-3">
                    <span class="badge bg-white bg-opacity-25 text-white border border-white border-opacity-50 backdrop-blur">
                        <i class="fa-solid fa-chalkboard-user me-1"></i> Docente Certificado
                    </span>
                </div>
                
                <div class="card-body px-4 pb-5">
                    <div class="position-relative d-inline-block avatar-wrapper" style="margin-top: 15px;">
                        
                        <?php if (!empty($perfil_profesor['foto'])): ?>
                            <img src="<?php echo $perfil_profesor['foto']; ?>" id="imgPerfilVista"
                                 class="rounded-circle shadow-sm profile-avatar" 
                                 style="cursor: pointer; width: 130px; height: 130px; object-fit: cover;" 
                                 onclick="cambiarFoto()">
                        <?php else: ?>
                            <?php $inicial = mb_substr($perfil_profesor['nombre_corto'], 0, 1, "UTF-8"); ?>
                            <div id="divInicialVista" 
                                 class="rounded-circle shadow-sm profile-avatar bg-primary text-white d-flex align-items-center justify-content-center fw-bold display-4 border border-4 border-white" 
                                 style="cursor: pointer; width: 130px; height: 130px;"
                                 onclick="cambiarFoto()">
                                <?php echo $inicial; ?>
                            </div>
                            <img src="" id="imgPerfilVista" class="rounded-circle shadow-sm profile-avatar d-none" 
                                 style="cursor: pointer; width: 130px; height: 130px; object-fit: cover;" 
                                 onclick="cambiarFoto()">
                        <?php endif; ?>
                        <div class="camera-btn-overlay">
                            <button class="btn btn-primary rounded-circle shadow border-2 border-white d-flex align-items-center justify-content-center" 
                                    style="width: 35px; height: 35px;"
                                    onclick="cambiarFoto()" title="Cambiar Foto">
                                <i class="fa-solid fa-camera fa-xs"></i>
                            </button>
                        </div>
                        <input type="file" id="inputFotoPerfil" class="d-none" accept="image/png, image/jpeg, image/jpg" onchange="previsualizarFoto(this)">
                    </div>
                    
                    <h3 class="fw-bold text-dark mb-1 mt-2"><?php echo $perfil_profesor['nombre']; ?></h3>
                    <p class="text-primary fw-bold small mb-4"><?php echo $perfil_profesor['especialidad']; ?></p>
                    
                    <div class="bg-light p-4 rounded border text-start">
                        <div class="mb-0">
                            <small class="text-muted text-uppercase fw-bold d-block mb-1" style="font-size: 0.7rem;">ID Empleado</small>
                            <span class="fw-bold text-dark fs-5 font-monospace"><?php echo $perfil_profesor['id_empleado']; ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            
            <div class="row g-3 mb-4">
                <div class="col-sm-6"> 
                    <div class="p-4 rounded bg-primary bg-opacity-10 border border-primary h-100 text-center hover-shadow transition-all">
                        <div class="text-primary opacity-75 mb-2"><i class="fa-solid fa-layer-group fa-2x"></i></div>
                        <h2 class="fw-bold mb-0 text-primary"><?php echo $stats_profesor['total_grupos']; ?></h2>
                        <small class="text-muted text-uppercase fw-bold">Grupos Activos</small>
                    </div>
                </div>
                <div class="col-sm-6"> 
                    <div class="p-4 rounded bg-success bg-opacity-10 border border-success h-100 text-center hover-shadow transition-all">
                        <div class="text-success opacity-75 mb-2"><i class="fa-solid fa-users fa-2x"></i></div>
                        <h2 class="fw-bold mb-0 text-success"><?php echo $stats_profesor['total_alumnos']; ?></h2>
                        <small class="text-muted text-uppercase fw-bold">Alumnos Totales</small>
                    </div>
                </div>
            </div>

            <div class="card border shadow-sm" id="tarjetaSeguridadCuenta">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="mb-0 text-primary fw-bold"><i class="fa-solid fa-user-gear text-primary me-2"></i> Configuración de Cuenta</h5>
                </div>
                <div class="card-body p-4">
                    <form id="formPasswordProfesor" onsubmit="guardarCambiosPerfil(event)">
                        <?php if ($debe_cambiar): ?>
                            <div class="alert alert-info py-2 px-3 small rounded-3 mb-4 d-flex align-items-center" role="alert">
                                <i class="fa-solid fa-shield-halved fa-lg me-2"></i>
                                <div>Por seguridad, crea tu contraseña personal antes de continuar. No puede ser tu clave de trabajo.</div>
                            </div>
                        <?php endif; ?>
                        
                        <h6 class="fw-bold text-danger mb-3"><i class="fa-solid fa-lock me-2"></i> Cambiar Contraseña</h6>
                        
                        <div class="row g-3">
                            <?php if (!$debe_cambiar): ?>
                                <div class="col-md-4">
                                    <label class="form-label small text-muted">Contraseña Actual</label>
                                    <input type="password" id="passCurrent" class="form-control" placeholder="••••••••" autocomplete="current-password">
                                </div>
                            <?php endif; ?>
                            <div class="<?php echo $debe_cambiar ? 'col-md-6' : 'col-md-4'; ?>">
                                <label class="form-label small text-muted">Nueva Contraseña</label>
                                <input type="password" id="passNew" class="form-control" placeholder="Mínimo 6 caracteres" autocomplete="new-password">
                            </div>
                            <div class="<?php echo $debe_cambiar ? 'col-md-6' : 'col-md-4'; ?>">
                                <label class="form-label small text-muted">Confirmar Nueva</label>
                                <input type="password" id="passConfirm" class="form-control" placeholder="Confirmar Nueva" autocomplete="new-password">
                            </div>
                        </div>

                        <!-- LISTA VERTICAL LIMPIA (SIN CÍRCULOS, SOLO PALOMITA AL CUMPLIR) -->
                        <div class="contenedor-requisitos-vertical mt-3 pt-2">
                            <div class="item-requisito-vertical text-muted" id="req-longitud">
                                <i class="fa-solid fa-check text-success icono-check"></i>
                                <span>Mínimo 6 caracteres (máx. 72)</span>
                            </div>
                            <div class="item-requisito-vertical text-muted" id="req-espacios">
                                <i class="fa-solid fa-check text-success icono-check"></i>
                                <span>Sin espacios al inicio o al final</span>
                            </div>
                            <div class="item-requisito-vertical text-muted" id="req-segura">
                                <i class="fa-solid fa-check text-success icono-check"></i>
                                <span>No usar contraseñas obvias (ej. 123456, escuela)</span>
                            </div>
                            <div class="item-requisito-vertical text-muted" id="req-coinciden">
                                <i class="fa-solid fa-check text-success icono-check"></i>
                                <span>Las contraseñas deben coincidir</span>
                            </div>
                        </div>

                        <div class="text-end mt-4">
                            <button type="submit" id="btnGuardarPass" class="btn btn-primary px-5 rounded-pill shadow-sm">
                                <i class="fa-solid fa-save me-2"></i> Guardar Cambios
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    // Lo decide el servidor (no la URL): true solo si el cambio de contraseña sigue pendiente
    window.DEBE_CAMBIAR_PASSWORD = <?php echo $debe_cambiar ? 'true' : 'false'; ?>;
</script>
<script src="../../assets/js/profesor_perfil.js"></script>
<?php include '../layouts/footer.php'; ?>