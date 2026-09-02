<?php
// views/alumnos/perfil.php
$rol = 'alumno';
require_once '../../controller/AlumnoPerfilController.php';

include '../layouts/header.php';
include '../layouts/sidebar.php';
include '../layouts/navbar.php';
?>

<div class="container-fluid fade-in-anim">

    <div class="d-flex align-items-center mb-4">
        <div class="bg-primary bg-opacity-10 p-3 rounded-circle me-3 text-primary">
            <i class="fa-regular fa-user fa-2x"></i>
        </div>
        <div>
            <h2 class="fw-bold mb-0">Mi Información</h2>
            <p class="text-muted mb-0">Datos escolares y resumen de logros.</p>
        </div>
    </div>

    <div class="row g-4 justify-content-center">

        <div class="col-md-5 col-lg-4">
            <div class="id-card-container shadow-lg h-100 text-center border bg-white">
                <div class="profile-header-bg d-flex align-items-start justify-content-center pt-3">
                    <span class="badge bg-white bg-opacity-25 text-white border border-white border-opacity-50 backdrop-blur">
                        <i class="fa-solid fa-school me-1"></i> Secundaria Mariano Matamoros
                    </span>
                </div>

                <div class="card-body px-4 pb-5">

                    <input type="file" id="inputFotoPerfil" class="d-none" accept="image/png, image/jpeg, image/jpg" onchange="subirFotoPerfil()">

                    <div class="position-relative d-inline-block mb-3">

                        <?php if (!empty($alumno['foto'])): ?>
                            <img src="<?php echo $alumno['foto']; ?>" id="imgPerfilVisual" alt="Perfil"
                                class="rounded-circle shadow-sm profile-avatar"
                                style="width: 130px; height: 130px; object-fit: cover;">
                        <?php else: ?>
                            <?php $inicial = mb_substr($datos_user['nombre'], 0, 1, "UTF-8"); ?>
                            <div id="divInicialVisual" class="rounded-circle shadow-sm profile-avatar bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold display-4 border border-white border-4"
                                style="width: 130px; height: 130px;">
                                <?php echo $inicial; ?>
                            </div>
                            <img src="" id="imgPerfilVisual" class="rounded-circle shadow-sm profile-avatar d-none"
                                style="width: 130px; height: 130px; object-fit: cover;" alt="Perfil Nuevo">
                        <?php endif; ?>

                        <button onclick="document.getElementById('inputFotoPerfil').click()"
                            class="btn btn-primary btn-sm rounded-circle position-absolute bottom-0 end-0 border-white border-2 shadow-sm"
                            style="width: 35px; height: 35px;"
                            data-bs-toggle="tooltip"
                            title="Cambiar Foto">
                            <i class="fa-solid fa-camera"></i>
                        </button>
                    </div>

                    <h3 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($alumno['nombre']); ?></h3>
                    <p class="text-muted small mb-4">Estudiante Activo</p>

                    <div class="bg-light p-4 rounded border">
                        <div class="row g-3">
                            <div class="col-6 border-end">
                                <small class="text-muted text-uppercase fw-bold d-block mb-1" style="font-size: 0.7rem;">Grado / Grupo</small>
                                <span class="fw-bold fs-4 text-primary"><?php echo htmlspecialchars($alumno['grado']); ?> "<?php echo htmlspecialchars($alumno['grupo']); ?>"</span>
                            </div>
                            <div class="col-6">
                                <small class="text-muted text-uppercase fw-bold d-block mb-1" style="font-size: 0.7rem;">Matrícula</small>
                                <span class="fw-bold fs-4 text-dark"><?php echo htmlspecialchars($alumno['matricula']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-7 col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-bottom py-3 d-flex align-items-center">
                    <i class="fa-solid fa-trophy text-warning me-2 fs-5"></i>
                    <h5 class="mb-0 fw-bold">Mis Logros Acumulados</h5>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-sm-12 col-xl-4">
                            <div class="achievement-card p-3 rounded bg-warning bg-opacity-10 border-warning h-100 d-flex align-items-center">
                                <div class="bg-white p-3 rounded-circle shadow-sm me-3 display-6">🏆</div>
                                <div>
                                    <h2 class="fw-bold mb-0 text-warning"><?php echo $logros['excelente']; ?></h2>
                                    <small class="text-muted fw-bold text-uppercase">Excelencia</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-12 col-xl-4">
                            <div class="achievement-card p-3 rounded bg-info bg-opacity-10 border-info h-100 d-flex align-items-center">
                                <div class="bg-white p-3 rounded-circle shadow-sm me-3 display-6">📚</div>
                                <div>
                                    <h2 class="fw-bold mb-0 text-info"><?php echo $logros['bien']; ?></h2>
                                    <small class="text-muted fw-bold text-uppercase">Buen Avance</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-12 col-xl-4">
                            <div class="achievement-card p-3 rounded bg-primary bg-opacity-10 border-primary h-100 d-flex align-items-center">
                                <div class="bg-white p-3 rounded-circle shadow-sm me-3 display-6">💪</div>
                                <div>
                                    <h2 class="fw-bold mb-0 text-primary"><?php echo $logros['esfuerzo']; ?></h2>
                                    <small class="text-muted fw-bold text-uppercase">Esfuerzo</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-light border mt-4 mb-0 d-flex align-items-center" role="alert">
                        <i class="fa-solid fa-circle-info text-primary me-3 fa-lg"></i>
                        <div>
                            <strong>¿Cómo funciona?</strong>
                            <div class="small text-muted">Cada tarea calificada te otorga una insignia según tu desempeño. ¡Sigue así!</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="mb-0 fw-bold"><i class="fa-regular fa-id-card me-2 text-primary"></i> Información de Cuenta</h5>
                </div>
                <div class="card-body p-4">
                    <form>
                        <div class="mb-4">
                            <label class="form-label text-muted small fw-bold text-uppercase">Nombre Completo</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="fa-regular fa-user text-muted"></i></span>
                                <input type="text" class="form-control bg-light border-start-0 ps-0" value="<?php echo htmlspecialchars($datos_user['nombre'] . ' ' . $datos_user['apellido_paterno'] . ' ' . $datos_user['apellido_materno']); ?>" readonly>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label text-muted small fw-bold text-uppercase">Contraseña</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-lock text-muted"></i></span>
                                <input type="password" class="form-control bg-light border-start-0 ps-0" value="********" readonly>
                            </div>
                            <div class="form-text text-muted mt-2">
                                <i class="fa-solid fa-circle-info me-1"></i> Por seguridad, la contraseña no puede ser modificada por el alumno. Si necesitas recuperarla, contacta a la administración.
                            </div>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    // Tooltips
    document.addEventListener("DOMContentLoaded", function() {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    });

    // Función de Subida
    function subirFotoPerfil() {
        const input = document.getElementById('inputFotoPerfil');
        if (!input.files || !input.files[0]) return;

        const formData = new FormData();
        formData.append('accion', 'subir_foto');
        formData.append('foto', input.files[0]);

        // Alerta de Carga
        Swal.fire({
            title: 'Subiendo foto...',
            text: 'Estamos guardando tu nueva imagen.',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        // Petición al Controlador
        fetch('../../controller/AlumnoPerfilController.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'success') {

                    // Actualizar imagen visualmente sin recargar
                    const img = document.getElementById('imgPerfilVisual');
                    const divInicial = document.getElementById('divInicialVisual');

                    // Si había inicial, la ocultamos y mostramos la imagen
                    if (divInicial) divInicial.classList.add('d-none');

                    img.classList.remove('d-none');
                    // Truco del timestamp para forzar que el navegador refresque la imagen
                    img.src = data.url + '?t=' + new Date().getTime();

                    Swal.fire({
                        icon: 'success',
                        title: '¡Foto Actualizada!',
                        text: 'Te ves genial.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error(error);
                Swal.fire('Error', 'No se pudo conectar con el servidor', 'error');
            });

        // Limpiar input
        input.value = '';
    }
</script>

<?php include '../layouts/footer.php'; ?>