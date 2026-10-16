<?php
// views/admin/usuarios.php
require_once '../../controller/AdminUsuariosController.php';
?>

<?php include '../layouts/header.php'; ?>
<?php include '../layouts/sidebar.php'; ?>
<?php include '../layouts/navbar.php'; ?>

<div class="container-fluid p-4 fade-in-anim">

    <!-- Encabezado y Accesos Directos -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-0 text-dark">
                <i class="fa-solid fa-users-gear text-primary me-2"></i> Directorio de Usuarios
            </h2>
            <p class="text-muted mb-0">Administración de cuentas escolares, docentes y alumnos.</p>
        </div>
        
       <div class="btn-group shadow-sm rounded-pill overflow-hidden" role="group" aria-label="Acciones de usuarios">
            <button type="button" class="btn btn-primary px-4 py-2 fw-semibold d-inline-flex align-items-center" onclick="abrirModalAgregarDocente()">
                <i class="fa-solid fa-user-plus me-2"></i> Nuevo Docente
            </button>
            <button type="button" class="btn btn-success px-4 py-2 fw-semibold d-inline-flex align-items-center" onclick="abrirModalNuevosLugares()">
                <i class="fa-solid fa-user-graduate me-2"></i> Nuevos Lugares
            </button>
        </div>
    </div>
    </div>

    <!-- Pestañas Principales -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
        <div class="card-header bg-white border-0 pt-3 px-3">
            <ul class="nav nav-pills card-header-pills gap-2" id="usersTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-bold  border rounded-pill px-3" id="tab-profesores" data-bs-toggle="tab" data-bs-target="#panel-profesores" type="button" role="tab" aria-selected="true">
                        <i class="fa-solid fa-chalkboard-user me-2 text-primary"></i> Plantilla Docente
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold border rounded-pill px-3" id="tab-alumnos" data-bs-toggle="tab" data-bs-target="#panel-alumnos" type="button" role="tab" aria-selected="false">
                        <i class="fa-solid fa-graduation-cap me-2 text-primary"></i> Alumnos por Grupo
                    </button>
                </li>
            </ul>
        </div>
    </div>

    <!-- Contenido de Pestañas -->
    <div class="tab-content" id="usersTabContent">

        <!-- ================= PANEL 1: DOCENTES ================= -->
        <div class="tab-pane fade show active" id="panel-profesores" role="tabpanel">
            <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                <div class="card-body p-4">

                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
                        <div class="alert alert-light border-start border-warning border-4 mb-0 py-2 px-3 text-muted">
                            <i class="fa-solid fa-circle-info text-warning me-2"></i>
                            Listado completo del personal docente activo.
                        </div>

                        <!-- Buscador Docentes -->
                        <div class="input-group" style="max-width: 320px;">
                            <span class="input-group-text bg-light border-end-0 text-muted">
                                <i class="fa-solid fa-magnifying-glass"></i>
                            </span>
                            <input type="text" class="form-control bg-light border-start-0 ps-0 shadow-none" 
                                   id="inputBuscarDocente" 
                                   placeholder="Buscar docente o clave..." 
                                   oninput="filtrarTablaDocentes()" 
                                   autocomplete="off">
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="tablaDocentes">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-3 py-3 text-muted small text-uppercase fw-bold">Docente</th>
                                    <th class="py-3 text-muted small text-uppercase fw-bold">Clave / Identificador</th>
                                    <th class="py-3 text-muted small text-uppercase fw-bold">Rol</th>
                                    <th class="text-center py-3 text-muted small text-uppercase fw-bold" style="width: 140px;">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($lista_profesores)): ?>
                                    <?php foreach ($lista_profesores as $profe): ?>
                                        <tr class="fila-docente">
                                            <td class="ps-3 py-3">
                                                <div class="d-flex align-items-center">
                                                    <div class="bg-warning bg-opacity-10 text-warning rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                                        <i class="fa-solid fa-user-tie"></i>
                                                    </div>
                                                    <div>
                                                        <span class="fw-bold text-dark d-block nombre-docente">
                                                            <?php echo htmlspecialchars($profe['nombre'] . ' ' . $profe['apellido_paterno'] . ' ' . ($profe['apellido_materno'] ?? '')); ?>
                                                        </span>
                                                        <small class="text-muted">Docente Activo</small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="font-monospace text-secondary clave-docente">
                                                <?php echo htmlspecialchars($profe['identificador']); ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning rounded-pill px-3 py-1">
                                                    Docente
                                                </span>
                                            </td>
                                            <!-- ACCIONES CENTRADAS -->
                                            <td class="text-center align-middle">
                                                <div class="d-flex justify-content-center align-items-center gap-1">
                                                    <button class="btn btn-light text-warning btn-sm rounded-circle shadow-sm" 
                                                            onclick="restablecerPasswordInteractivo(<?php echo $profe['id_usuario']; ?>, '<?php echo htmlspecialchars($profe['nombre'] . ' ' . $profe['apellido_paterno']); ?>', '<?php echo htmlspecialchars($profe['identificador']); ?>')" 
                                                            title="Restablecer Contraseña" style="width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center;">
                                                        <i class="fa-solid fa-key"></i>
                                                    </button>
                                                    <button class="btn btn-light text-danger btn-sm rounded-circle shadow-sm" 
                                                            onclick="eliminarUsuario(<?php echo $profe['id_usuario']; ?>, '<?php echo htmlspecialchars($profe['nombre'] . ' ' . $profe['apellido_paterno']); ?>')" 
                                                            title="Eliminar" style="width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center;">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-5 text-muted">
                                            <i class="fa-solid fa-chalkboard-user fa-3x opacity-25 mb-2 d-block"></i>
                                            No hay profesores registrados.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- ================= PANEL 2: ALUMNOS ================= -->
        <div class="tab-pane fade" id="panel-alumnos" role="tabpanel">
            <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                <div class="card-body p-4">

                    <!-- Filtros de Grupo -->
                    <div class="row g-3 mb-4 p-3 bg-light rounded-4 align-items-end border">
                        <div class="col-12 col-md-3">
                            <label class="form-label small fw-bold text-muted"><i class="fa-regular fa-clock me-1"></i> Turno</label>
                            <select class="form-select shadow-none" id="filtroTurno" onchange="actualizarSelectGrupos()">
                                <option value="Matutino" selected>Matutino</option>
                                <option value="Vespertino">Vespertino</option>
                            </select>
                        </div>

                        <div class="col-12 col-md-5">
                            <label class="form-label small fw-bold text-muted"><i class="fa-solid fa-layer-group me-1"></i> Selecciona el Grupo</label>
                            <select class="form-select shadow-none" id="filtroGrupo">
                                <option value="" selected disabled>-- Elige un grupo --</option>
                                <?php foreach ($lista_grupos as $g): ?>
                                    <option value="<?php echo $g['id_grupo']; ?>" data-turno="<?php echo $g['turno']; ?>">
                                        <?php echo $g['nombre_grado'] . ' "' . $g['nombre_grupo'] . '"'; ?>
                                    </option>
                                <?php endforeach; ?>
                                <option value="NULL">Pendiente de asignar</option>
                            </select>
                        </div>

                        <div class="col-12 col-md-4">
                            <button class="btn btn-primary w-100 shadow-sm fw-bold" onclick="cargarAlumnos()">
                                <i class="fa-solid fa-search me-2"></i> Buscar Alumnos
                            </button>
                        </div>
                    </div>

                    <!-- Buscador en tiempo real de alumnos -->
                    <div class="card border-0 shadow-sm mb-3 d-none" id="card-buscador-alumnos-usuarios" style="border-radius: 12px;">
                        <div class="card-body p-2">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-0 text-muted ps-3">
                                    <i class="fa-solid fa-magnifying-glass"></i>
                                </span>
                                <input type="text" 
                                       class="form-control border-0 shadow-none ps-2" 
                                       id="inputBuscarAlumnoEnGrupo" 
                                       placeholder="Buscar alumno por nombre o CURP..." 
                                       oninput="filtrarAlumnosEnGrupo()"
                                       autocomplete="off">
                                <button class="btn btn-link text-muted text-decoration-none pe-3 d-none" 
                                        type="button" 
                                        id="btnLimpiarFiltroAlumnos" 
                                        onclick="limpiarFiltroAlumnos()">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Contenedor dinámico de la tabla -->
                    <div id="contenedor-tabla-alumnos">
                        <div class="text-center py-5 text-muted">
                            <div class="mb-3">
                                <i class="fa-solid fa-users-viewfinder fa-4x opacity-25"></i>
                            </div>
                            <h6 class="fw-bold">Esperando búsqueda...</h6>
                            <p class="small mb-0">Selecciona turno y grupo para visualizar a los alumnos.</p>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div>

</div>

<!-- ========================================================================= -->
<!-- MODAL 1: REGISTRAR DOCENTE (MANUAL Y EXCEL EN VERDE)                      -->
<!-- ========================================================================= -->
<div class="modal fade" id="modalAgregarUsuario" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 18px;">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold text-dark" id="modalTitulo">Registrar Docente</h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
            </div>
            
            <div class="modal-body p-4">
                <!-- SWITCH MANUAL (AZUL) / EXCEL (VERDE) -->
                <div class="d-flex justify-content-center mb-4" id="modoSwitcherDocente">
                    <div class="btn-group shadow-sm rounded-pill overflow-hidden" role="group">
                        <button type="button" class="btn btn-primary active px-4 py-1" id="btn-manual-docente" onclick="cambiarModoDocente('manual')">
                            <i class="fa-solid fa-user-plus me-1"></i> Manual
                        </button>
                        <button type="button" class="btn btn-outline-success px-4 py-1" id="btn-excel-docente" onclick="cambiarModoDocente('excel')">
                            <i class="fa-solid fa-file-excel me-1"></i> Excel Masivo
                        </button>
                    </div>
                </div>

                <!-- 1. FORMULARIO MANUAL: PROFESORES -->
                <form id="formNuevoUsuario" class="d-block">
                    <input type="hidden" name="accion" id="formAccion" value="crear">
                    <input type="hidden" name="id_usuario" id="formIdUsuario" value="">
                    <input type="hidden" name="rol" id="inputRol" value="2"> <!-- ROL FIJO PROFESOR (2) -->

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="small fw-bold text-muted">Nombre(s) *</label>
                            <input type="text" name="nombre" id="inputNombre" class="form-control" required placeholder="Ej. Juan">
                        </div>
                        <div class="col-6">
                            <label class="small fw-bold text-muted">Apellido Paterno *</label>
                            <input type="text" name="paterno" id="inputPaterno" class="form-control" required placeholder="Ej. Pérez">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="small fw-bold text-muted">Apellido Materno</label>
                        <input type="text" name="materno" id="inputMaterno" class="form-control" placeholder="Ej. Gómez">
                    </div>

                    <div class="mb-3">
                        <label class="small fw-bold text-muted">Identificador (CURP / Clave) *</label>
                        <input type="text" name="identificador" id="inputIdentificador" class="form-control font-monospace text-uppercase" required placeholder="Clave de docente o CURP">
                    </div>

                    <!-- ASIGNACIÓN DIRECTA DE ORIENTADOR (SIN TONOS ROSADOS) -->
                    <div class="mb-2" id="divCheckOrientador">
                        <div class="p-3 rounded-4 border d-flex align-items-center justify-content-between" 
                             style="background: linear-gradient(135deg, rgba(13, 202, 240, 0.08) 0%, rgba(13, 110, 253, 0.08) 100%); border-color: rgba(13, 202, 240, 0.3) !important;">
                            
                            <div class="d-flex align-items-center me-3">
                                <div class="rounded-circle d-flex align-items-center justify-content-center me-3 shadow-sm flex-shrink-0" 
                                     style="width: 44px; height: 44px; background: #ffffff; color: #0891b2;">
                                    <i class="fa-solid fa-clipboard-user fa-lg"></i>
                                </div>
                                <div>
                                    <label class="form-check-label fw-bold d-block text-dark mb-0" for="checkOrientador" style="cursor: pointer; font-size: 0.95rem;">
                                        Rol de Orientador Escolar
                                    </label>
                                    <small class="text-muted d-block" style="font-size: 0.78rem; line-height: 1.25;">
                                        Acceso para reportar y gestionar incidencias.
                                    </small>
                                </div>
                            </div>

                            <div class="form-check form-switch m-0 ps-0">
                                <input class="form-check-input ms-0 shadow-none border-secondary-subtle" 
                                       type="checkbox" 
                                       name="es_orientador" 
                                       id="checkOrientador" 
                                       style="width: 2.9em; height: 1.5em; cursor: pointer; transition: all 0.2s ease-in-out; 
                                              background-color: #cbd5e1;
                                              background-image: url('data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'-4 -4 8 8\'><circle r=\'3\' fill=\'%23fff\'/></svg>');"
                                       onchange="this.style.backgroundColor = this.checked ? '#059669' : '#cbd5e1'; 
                                                 this.style.borderColor = this.checked ? '#059669' : '#cbd5e1';">
                            </div>
                        </div>
                    </div>
                </form>

                <!-- 2. FORMULARIO CSV / EXCEL EN VERDE -->
                <form id="form-excel-docente" class="d-none text-center py-2" enctype="multipart/form-data">
                    <input type="hidden" name="accion" value="subir_excel">
                    <input type="hidden" name="tipo_usuario" value="docente">

                    <div class="border-2 border-dashed border-success p-4 rounded-4 bg-success bg-opacity-10 mb-3">
                        <i class="fa-solid fa-file-csv fa-3x text-success mb-3"></i>
                        <h6 class="fw-bold text-success">Carga Masiva de Docentes</h6>
                        <p class="small text-muted mb-3">Selecciona un archivo CSV con la lista de profesores.</p>

                        <input type="file" name="archivo_csv" class="form-control rounded-pill p-2" accept=".csv" required>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="button" class="btn btn-outline-success btn-sm rounded-pill" onclick="descargarPlantilla()">
                            <i class="fa-solid fa-download me-2"></i> Descargar Plantilla Oficial
                        </button>
                    </div>
                </form>

            </div>
            
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary rounded-pill px-4 shadow-sm fw-bold" onclick="guardarUsuario()">
                    <i class="fa-solid fa-save me-2"></i> Guardar Docente
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL 2: NUEVOS LUGARES (MANUAL Y EXCEL EN VERDE)                         -->
<!-- ========================================================================= -->
<div class="modal fade" id="modalNuevosLugares" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 18px;">
            
            <!-- ENCABEZADO BLANCO LIMPIO -->
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold text-dark">
                    <i class="fa-solid fa-user-graduate text-primary me-2"></i> Registrar Alumno (Nuevos Lugares)
                </h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
            </div>
            
            <div class="modal-body p-4">
                <!-- SWITCH MANUAL (AZUL) / EXCEL (VERDE) -->
                <div class="d-flex justify-content-center mb-4" id="modoSwitcherLugares">
                    <div class="btn-group shadow-sm rounded-pill overflow-hidden" role="group">
                        <button type="button" class="btn btn-primary active px-4 py-1" id="btn-manual-lugares" onclick="cambiarModoLugares('manual')">
                            <i class="fa-solid fa-user-plus me-1"></i> Manual
                        </button>
                        <button type="button" class="btn btn-outline-success px-4 py-1" id="btn-excel-lugares" onclick="cambiarModoLugares('excel')">
                            <i class="fa-solid fa-file-excel me-1"></i> Excel Masivo
                        </button>
                    </div>
                </div>

                <!-- 1. FORMULARIO MANUAL CON TUS CAMPOS -->
                <form id="formNuevoLugarAlumno" class="d-block">
                    <input type="hidden" name="accion" value="crear">
                    <input type="hidden" name="rol" value="3"> <!-- Alumno -->

                    <!-- SECCIÓN: DATOS PERSONALES -->
                    <div class="d-flex align-items-center mb-3 pb-2 border-bottom">
                        <i class="fa-regular fa-id-card text-primary fs-5 me-2"></i>
                        <h6 class="fw-bold text-primary mb-0">Datos Personales</h6>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted mb-1">Nombre(s) *</label>
                            <input type="text" name="nombre" class="form-control" required placeholder="Ej. Juan">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted mb-1">Paterno *</label>
                            <input type="text" name="paterno" class="form-control" required placeholder="Ej. Pérez">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted mb-1">Materno</label>
                            <input type="text" name="materno" class="form-control" placeholder="Ej. Gómez">
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted mb-1">
                                <i class="fa-solid fa-globe text-secondary me-1"></i> CURP (Usuario) *
                            </label>
                            <input type="text" name="identificador" class="form-control font-monospace text-uppercase" required placeholder="18 dígitos CURP">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted mb-1">
                                <i class="fa-solid fa-key text-secondary me-1"></i> Folio SAID o CURP (Contraseña)
                            </label>
                            <input type="text" name="password" class="form-control" placeholder="Dejar vacío si es CURP">
                        </div>
                    </div>

                    <!-- SECCIÓN: ASIGNACIÓN ESCOLAR -->
                    <div class="d-flex align-items-center mb-3 pb-2 border-bottom">
                        <i class="fa-solid fa-school text-primary fs-5 me-2"></i>
                        <h6 class="fw-bold text-primary mb-0">Asignación Escolar</h6>
                    </div>

                    <div class="row g-3 mb-2">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted mb-1">Asignar Grupo Definitivo *</label>
                            <select class="form-select shadow-none" name="grupo" required>
                                <option value="" selected disabled>Selecciona un grado y grupo...</option>
                                <option value="">Pendiente de asignar</option>
                                <optgroup label="Turno Matutino">
                                    <?php foreach ($lista_grupos as $grupo): ?>
                                        <?php if ($grupo['turno'] === 'Matutino'): ?>
                                            <option value="<?php echo $grupo['id_grupo']; ?>">
                                                <?php echo $grupo['nombre_grado'] . ' "' . $grupo['nombre_grupo'] . '"'; ?>
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </optgroup>
                                <optgroup label="Turno Vespertino">
                                    <?php foreach ($lista_grupos as $grupo): ?>
                                        <?php if ($grupo['turno'] === 'Vespertino'): ?>
                                            <option value="<?php echo $grupo['id_grupo']; ?>">
                                                <?php echo $grupo['nombre_grado'] . ' "' . $grupo['nombre_grupo'] . '"'; ?>
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </optgroup>
                            </select>
                            <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">El alumno será colocado directamente en este grupo.</small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted mb-1">Ciclo Escolar</label>
                            <select class="form-select shadow-none" name="ciclo_escolar">
                                <option value="2026" selected>2026</option>
                                <option value="2025">2025</option>
                            </select>
                            <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">Déjalo en 2026 para alumnos nuevos de cualquier grado.</small>
                        </div>
                    </div>
                </form>

                <!-- 2. CARGA MASIVA EXCEL / CSV EN VERDE -->
                <form id="form-excel-lugares" class="d-none text-center py-2" enctype="multipart/form-data">
                    <input type="hidden" name="accion" value="subir_excel">

                    <div class="border-2 border-dashed border-success p-4 rounded-4 bg-success bg-opacity-10 mb-3">
                        <i class="fa-solid fa-file-csv fa-3x text-success mb-3"></i>
                        <h6 class="fw-bold text-success">Carga Masiva de Alumnos</h6>
                        <p class="small text-muted mb-3">Sube el archivo CSV con los datos de los nuevos alumnos.</p>

                        <input type="file" name="archivo_csv" class="form-control rounded-pill p-2" accept=".csv" required>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="button" class="btn btn-outline-success btn-sm rounded-pill" onclick="descargarPlantilla()">
                            <i class="fa-solid fa-download me-2"></i> Descargar Plantilla Oficial CSV
                        </button>
                    </div>
                </form>

            </div>
            
            <!-- BOTONERA INFERIOR -->
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary rounded-pill px-4 shadow-sm fw-bold" onclick="guardarNuevoLugar()">
                    <i class="fa-solid fa-save me-2"></i> Guardar Alumno
                </button>
            </div>

        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL 3: EDITAR GRUPO CON OPTGROUP POR TURNO                              -->
<!-- ========================================================================= -->
<div class="modal fade" id="modalEditarGrupoAlumno" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 18px;">
            <div class="modal-header bg-primary text-white" style="border-top-left-radius: 18px; border-top-right-radius: 18px;">
                <h5 class="modal-title fw-bold fs-6">
                    <i class="fa-solid fa-people-arrows me-2"></i> Cambiar Grupo del Alumno
                </h5>
                <button type="button" class="btn-close btn-close-white shadow-none" data-bs-dismiss="modal"></button>
            </div>
            
            <div class="modal-body p-4">
                <div class="alert alert-light border d-flex align-items-center mb-3">
                    <div class="bg-primary bg-opacity-10 text-primary p-2 rounded-circle me-3">
                        <i class="fa-solid fa-user-graduate"></i>
                    </div>
                    <div>
                        <small class="text-muted d-block">Alumno seleccionado:</small>
                        <strong id="modalGrupoNombreAlumno" class="text-dark">---</strong>
                    </div>
                </div>

                <form id="formCambiarGrupo">
                    <input type="hidden" id="modalGrupoIdAlumno" name="id_alumno">
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Seleccionar Nuevo Grupo</label>
                        <select class="form-select shadow-none" id="selectNuevoGrupo" name="nuevo_grupo" required>
                            <option value="">-- Pendiente de asignar --</option>
                            <optgroup label="Turno Matutino">
                                <?php foreach ($lista_grupos as $grupo): ?>
                                    <?php if ($grupo['turno'] === 'Matutino'): ?>
                                        <option value="<?php echo $grupo['id_grupo']; ?>">
                                            <?php echo $grupo['nombre_grado'] . ' "' . $grupo['nombre_grupo'] . '"'; ?>
                                        </option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </optgroup>
                            <optgroup label="Turno Vespertino">
                                <?php foreach ($lista_grupos as $grupo): ?>
                                    <?php if ($grupo['turno'] === 'Vespertino'): ?>
                                        <option value="<?php echo $grupo['id_grupo']; ?>">
                                            <?php echo $grupo['nombre_grado'] . ' "' . $grupo['nombre_grupo'] . '"'; ?>
                                        </option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </optgroup>
                        </select>
                    </div>
                </form>
            </div>
            
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary rounded-pill px-4 shadow-sm fw-bold" onclick="guardarNuevoGrupo()">
                    <i class="fa-solid fa-save me-1"></i> Actualizar Grupo
                </button>
            </div>
        </div>
    </div>
</div>

<script src="../../assets/js/admin_usuarios.js"></script>

<script>
function filtrarTablaDocentes() {
    const input = document.getElementById('inputBuscarDocente');
    const filtro = input.value.toLowerCase().trim();
    const filas = document.querySelectorAll('#tablaDocentes tbody tr.fila-docente');

    filas.forEach(fila => {
        const nombre = fila.querySelector('.nombre-docente')?.innerText.toLowerCase() || '';
        const clave = fila.querySelector('.clave-docente')?.innerText.toLowerCase() || '';
        
        if (nombre.includes(filtro) || clave.includes(filtro)) {
            fila.style.display = '';
        } else {
            fila.style.display = 'none';
        }
    });
}
</script>

<?php include '../layouts/footer.php'; ?>