<?php
// views/admin/usuarios.php
require_once '../../controller/AdminUsuariosController.php';
?>

<?php include '../layouts/header.php'; ?>
<?php include '../layouts/sidebar.php'; ?>
<?php include '../layouts/navbar.php'; ?>

<div class="container-fluid p-4 fade-in-anim">

    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="fw-bold mb-0">Directorio de Usuarios</h2>
            <p class="text-muted mb-0">Administración de cuentas escolares.</p>
        </div>
        <!-- Botón para abrir modal de registro -->
        <button class="btn btn-primary rounded-pill px-4 shadow-sm" onclick="abrirModalAgregar()">
            <i class="fa-solid fa-user-plus me-2"></i> Agregar Nuevo
        </button>
            <button class="btn btn-success rounded-pill px-4 shadow-sm" onclick="window.location.href='../admin/registro_improvisado.php'">
            <i class="fa-solid fa-file-import me-2"></i> Registro para nuevos lugares
        </button>
        </button>
            <button class="btn btn-success rounded-pill px-4 shadow-sm" onclick="window.location.href='../admin/transferencia_grupos.php'">
            <i class="fa-solid fa-file-import me-1"></i> Cambio de grupo y turno
        </button>
    </div>

    <!-- SISTEMA DE PESTAÑAS (TABS) -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-0 pt-3 px-3">
            <ul class="nav nav-pills card-header-pills" id="usersTab" role="tablist">
                <!-- TAB 1: DOCENTES (ACTIVO POR DEFECTO) -->
                <li class="nav-item me-2" role="presentation">
                    <button class="nav-link active fw-bold border" id="tab-profesores" data-bs-toggle="tab" data-bs-target="#panel-profesores" type="button" role="tab" aria-selected="true">
                        <i class="fa-solid fa-chalkboard-user me-2"></i> Plantilla Docente
                    </button>
                </li>
                <!-- TAB 2: ALUMNOS (INACTIVO, REQUIERE FILTROS) -->
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold border text-secondary" id="tab-alumnos" data-bs-toggle="tab" data-bs-target="#panel-alumnos" type="button" role="tab" aria-selected="false">
                        <i class="fa-solid fa-users me-2"></i> Alumnos por Grupo
                    </button>
                </li>
            </ul>
        </div>
    </div>

    <!-- CONTENIDO DE LAS PESTAÑAS -->
    <div class="tab-content" id="usersTabContent">

        <!-- PANEL 1: DOCENTES (CARGA INMEDIATA PHP) -->
        <div class="tab-pane fade show active" id="panel-profesores" role="tabpanel">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="alert alert-light border-start border-warning border-4 mb-3">
                        <i class="fa-solid fa-info-circle text-warning me-2"></i>
                        Listado completo del personal docente activo.
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Nombre del Docente</th>
                                    <th>Identificador / Clave</th>
                                    <th>Rol</th>
                                    <th class="text-end pe-4">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($lista_profesores)): ?>
                                    <?php foreach ($lista_profesores as $profe): ?>
                                        <tr>
                                            <td class="ps-4">
                                                <div class="d-flex align-items-center">
                                                    <div class="bg-warning bg-opacity-10 text-warning p-2 rounded-circle me-3">
                                                        <i class="fa-solid fa-user-tie"></i>
                                                    </div>
                                                    <div class="fw-bold text-dark">
                                                        <?php echo htmlspecialchars($profe['nombre'] . ' ' . $profe['apellido_paterno']); ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="font-monospace text-secondary">
                                                <?php echo htmlspecialchars($profe['identificador']); ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning rounded-pill px-3">
                                                    Docente
                                                </span>
                                            </td>
                                            <td class="text-end pe-4">
                                                <button class="btn btn-outline-primary btn-sm rounded-circle border-0 me-1" title="Editar">
                                                    <i class="fa-solid fa-pen"></i>
                                                </button>
                                                <button class="btn btn-outline-danger btn-sm rounded-circle border-0"
                                                    onclick="eliminarUsuario(<?php echo $profe['id_usuario']; ?>)" title="Eliminar">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">No hay profesores registrados.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- PANEL 2: ALUMNOS (FILTROS + CARGA AJAX) -->
        <div class="tab-pane fade" id="panel-alumnos" role="tabpanel">
            <div class="card border-0 shadow-sm">
                <div class="card-body">

                    <!-- ZONA DE FILTROS -->
                    <div class="row g-3 mb-4 p-3 bg-light rounded align-items-end border">
                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-muted"><i class="fa-regular fa-clock me-1"></i> Turno</label>
                            <select class="form-select" id="filtroTurno" onchange="actualizarSelectGrupos()">
                                <option value="Matutino" selected>Matutino</option>
                                <option value="Vespertino">Vespertino</option>
                            </select>
                        </div>
                        <!-- FILTRO DE GRUPO (SE ACTUALIZA CON AJAX SEGÚN EL TURNO SELECCIONADO) -->

                        <div class="col-md-5">
                            <label class="form-label small fw-bold text-muted"><i class="fa-solid fa-layer-group me-1"></i> Selecciona el Grupo</label>
                            <select class="form-select" id="filtroGrupo">
                                <option value="" selected disabled>-- Elige un grupo --</option>
                                <?php foreach ($lista_grupos as $g): ?>
                                    <option value="<?php echo $g['id_grupo']; ?>" data-turno="<?php echo $g['turno']; ?>">
                                        <?php echo $g['nombre_grado'] . ' "' . $g['nombre_grupo'] . '"'; ?>
                                    </option>
                                <?php endforeach; ?>
                                <option value="NULL">Pendiente de asignar</option>

                            </select>
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-primary w-100 shadow-sm" onclick="cargarAlumnos()">
                                <i class="fa-solid fa-search me-2"></i> Buscar Alumnos
                            </button>
                        </div>
                    </div>

                    <!-- CONTENEDOR DE LA TABLA (SE LLENA CON AJAX) -->
                    <div id="contenedor-tabla-alumnos">
                        <div class="text-center py-5 text-muted">
                            <div class="mb-3">
                                <i class="fa-solid fa-users-viewfinder fa-4x opacity-25"></i>
                            </div>
                            <h6 class="fw-bold">Esperando búsqueda...</h6>
                            <p class="small">Selecciona turno y grupo para visualizar a los alumnos.</p>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div> <!-- Fin tab-content -->

</div>



<!-- MODAL AGREGAR -->
<div class="modal fade" id="modalAgregarUsuario" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="modalTitulo">Registrar Usuarios</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">

                <div class="d-flex justify-content-center mb-4" id="modoSwitcher">
                    <div class="btn-group shadow-sm" role="group">
                        <button type="button" class="btn btn-outline-primary active px-4" id="btn-manual" onclick="cambiarModoRegistro('manual')">Manual</button>
                        <button type="button" class="btn btn-outline-success px-4" id="btn-excel" onclick="cambiarModoRegistro('excel')">Excel Masivo</button>
                    </div>
                </div>

                <form id="formNuevoUsuario" class="d-block">
                    <input type="hidden" name="accion" value="crear">

                    <div class="row mb-3">
                        <div class="col-6">
                            <label class="small fw-bold text-muted">Nombre</label>
                            <input type="text" name="nombre" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="small fw-bold text-muted">A. Paterno</label>
                            <input type="text" name="paterno" class="form-control" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="small fw-bold text-muted">A. Materno</label>
                        <input type="text" name="materno" class="form-control">
                    </div>

                    <div class="mb-3">
                        <label class="small fw-bold text-muted">Identificador (CURP/Clave)</label>
                        <input type="text" name="identificador" class="form-control" required>
                    </div>

                    <div class="row mb-3">
                        <div class="col-6">
                            <label class="small fw-bold text-muted">Rol</label>
                            <select class="form-select" id="inputRol" name="rol" onchange="toggleGrupo()">
                                <option value="3">Alumno</option>
                                <option value="2">Profesor</option>
                                <option value="4">Directivo</option>
                                <option value="1">Admin</option>
                            </select>
                        </div>

                        <div class="col-6" id="divGrupoSelect">
                            <label class="small fw-bold text-muted">Grado y Grupo</label>
                            <select class="form-select" id="inputGrupo" name="grupo">

                                <?php foreach ($lista_grupos as $grupo): ?>
                                    <option value="<?php echo $grupo['id_grupo']; ?>">
                                        <?php echo $grupo['nombre_grado'] . ' - ' . $grupo['nombre_grupo'] . ' (' . $grupo['turno'] . ')'; ?>
                                    </option>

                                <?php endforeach; ?>
                                <option value="">Pendiente de asignar</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3 d-none" id="divCheckOrientador">
                        <div class="form-check form-switch p-3 border rounded bg-warning bg-opacity-10">
                            <input class="form-check-input" type="checkbox" name="es_orientador" id="checkOrientador">
                            <label class="form-check-label fw-bold text-dark" for="checkOrientador">
                                <i class="fa-solid fa-id-badge me-2"></i> ¿Es Orientador?
                            </label>
                            <div class="form-text text-muted small mt-0">
                                Activa esto para darle acceso al módulo de Uniformes e Incidencias.
                            </div>
                        </div>
                    </div>
                </form>

                <form id="form-excel" class="d-none text-center" enctype="multipart/form-data">
                    <input type="hidden" name="accion" value="subir_excel">

                    <div class="border-2 border-dashed border-success p-4 rounded bg-success bg-opacity-10 mb-3">
                        <i class="fa-solid fa-file-csv fa-3x text-success mb-2"></i>
                        <h6 class="fw-bold text-success">Carga Masiva de Usuarios</h6>
                        <p class="small text-muted mb-3">Sube el archivo CSV con los datos llenos.</p>

                        <input type="file" name="archivo_csv" class="form-control" accept=".csv" required>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm dashed-border" onclick="descargarPlantilla()">
                            <i class="fa-solid fa-download me-2"></i> Descargar Plantilla de Ejemplo
                        </button>
                    </div>
                    <div class="text-muted small mt-2" style="font-size: 0.75rem;">
                        * El archivo descargado ya tiene la estructura correcta. Solo llénalo y súbelo.
                    </div>
                </form>

            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary rounded-pill px-4 shadow-sm" onclick="guardarUsuario()">
                    <i class="fa-solid fa-save me-2"></i> Guardar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- SCRIPTS -->
<script src="../../assets/js/admin_usuarios.js"></script>



<?php include '../layouts/footer.php'; ?>