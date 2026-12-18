<?php
// views/profesores/grupo_detalle.php
$rol = 'profesor';

// 1. CONEXIÓN AL CONTROLADOR REAL (Adiós MockData)
require_once '../../controller/ProfesorGrupoController.php';

include '../layouts/header.php';
include '../layouts/sidebar.php';
include '../layouts/navbar.php';

// Definir tema visual basado en la BD
$tema = !empty($info_clase['color']) ? $info_clase['color'] : 'primary';
?>

<div class="container-fluid fade-in-anim">

    <input type="hidden" id="idClaseActual" value="<?php echo $id_clase; ?>">

    <div class="card border-0 shadow-sm mb-4 overflow-hidden position-relative">
        <div class="bg-<?php echo $tema; ?> p-4 text-white position-relative overflow-hidden" style="min-height: 140px;">
            <div class="position-absolute end-0 top-0 opacity-25 me-n3 mt-n3">
                <i class="fa-solid <?php echo $info_clase['icono']; ?>" style="font-size: 10rem;"></i>
            </div>

            <div class="d-flex align-items-center position-relative z-1 mt-3">
                <div class="bg-white p-3 rounded-circle shadow me-3 text-<?php echo $tema; ?>">
                    <i class="fa-solid <?php echo $info_clase['icono']; ?> fa-2x"></i>
                </div>
                <div>
                    <h2 class="fw-bold mb-0"><?php echo htmlspecialchars($info_clase['nombre_materia']); ?></h2>
                    <p class="mb-0 opacity-75 fs-5">
                        <?php echo $info_clase['nombre_grado']; ?>° "<?php echo $info_clase['nombre_grupo']; ?>"
                        <span class="mx-2">|</span>
                        <?php echo $info_clase['turno']; ?>
                    </p>
                </div>
            </div>
        </div>
        <div class="card-body bg-white py-2 px-4 border-top d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="text-muted small">
                <i class="fa-regular fa-clock me-1"></i> Ciclo Escolar Activo
            </div>
            <div class="d-flex gap-3">
                <span class="badge bg-light text-dark border">
                    <i class="fa-solid fa-users text-<?php echo $tema; ?> me-1"></i> <?php echo count($lista_alumnos); ?> Alumnos
                </span>
            </div>
        </div>
    </div>
    <!---------------------------------------------------------------
    ----------------------   MENU    --------------------------------
    ----------------------------------------------------------------->
    <div class="row g-4">
        <div class="col-lg-3">
            <div class="list-group shadow-sm sticky-top" style="top: 90px; z-index: 1;">
                <div class="list-group-item bg-light fw-bold text-uppercase small text-muted py-3">
                    Gestión del Curso
                </div>

                <button onclick="mostrarSeccion('alumnos')" id="btn-alumnos" class="list-group-item list-group-item-action py-3 active border-start border-5 border-<?php echo $tema; ?>">
                    <i class="fa-solid fa-users-rectangle me-2 fa-fw"></i> Lista de Alumnos
                </button>
                <button onclick="mostrarSeccion('tareas')" id="btn-tareas" class="list-group-item list-group-item-action py-3">
                    <i class="fa-solid fa-book-open me-2 fa-fw"></i> Tareas y Actividades<?php if (!Funciones::TAREAS_PROFESORES): ?> <span class="badge bg-secondary-subtle text-secondary-emphasis ms-1">Ya no se usa</span><?php endif; ?>
                </button>
                <button onclick="mostrarSeccion('asistencia')" id="btn-asistencia" class="list-group-item list-group-item-action py-3">
                    <i class="fa-solid fa-user-check me-2 fa-fw"></i> Tomar Asistencia
                </button>
                <button onclick="mostrarSeccion('calificaciones')" id="btn-calificaciones" class="list-group-item list-group-item-action py-3">
                    <i class="fa-solid fa-chart-line me-2 fa-fw"></i> Calificaciones
                </button>
                <button onclick="mostrarSeccion('trimestres')" id="btn-trimestres" class="list-group-item list-group-item-action py-3">
                    <i class="fa-solid fa-file-signature me-2 fa-fw"></i> Boleta Trimestral
                </button>

                <button onclick="mostrarSeccion('anuncios')" id="btn-anuncios" class="list-group-item list-group-item-action py-3">
                    <i class="fa-solid fa-bullhorn me-2 fa-fw"></i> Anuncios
                </button>
                <button onclick="mostrarSeccion('materiales')" id="btn-materiales" class="list-group-item list-group-item-action py-3">
                    <i class="fa-solid fa-book-bookmark me-2 fa-fw"></i> Material de consulta
                </button>
            </div>
            <div class="mt-4 text-center">
                <a href="dashboard.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                    <i class="fa-solid fa-arrow-left me-1"></i> Volver a Grupos
                </a>
            </div>
        </div>

        <div class="col-lg-9">
            <!-- Secciones -->
            <!---------------------------------------------------------------
    ----------------------LISTA DE ALUMNOS---------------------------
    ----------------------------------------------------------------->
            <div id="sec-alumnos" class="seccion-contenido">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 fw-bold">Directorio de Alumnos</h5>
                        <button class="btn btn-success btn-sm rounded-pill px-3 shadow-sm" onclick="exportarExcel('Lista de Alumnos')">
                            <i class="fa-solid fa-file-excel me-2"></i> Exportar Excel
                        </button>
                    </div>

                    <div class="card-body">
                        <div class="input-group mb-3">
                            <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-search text-muted"></i></span>
                            <input type="text" id="buscadorAlumnos" class="form-control border-start-0 bg-light" placeholder="Buscar alumno...">
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle" id="tablaAlumnos">
                                <thead class="bg-light">
                                    <tr>
                                        <th class="ps-4 py-3">Alumno</th>
                                        <th class="text-center py-3">Matrícula</th>
                                        <th class="text-center py-3">Historial</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($lista_alumnos)): ?>
                                        <?php foreach ($lista_alumnos as $alumno): ?>
                                            <tr>
                                                <td class="ps-4">
                                                    <div class="d-flex align-items-center">
                                                        <div class="bg-light rounded-circle border d-flex align-items-center justify-content-center me-3 shadow-sm" style="width: 40px; height: 40px;">
                                                            <i class="fa-solid fa-user text-secondary"></i>
                                                        </div>
                                                        <div class="text-start">
                                                            <div class="fw-bold text-dark"><?php echo htmlspecialchars($alumno['nombre'] . ' ' . $alumno['apellido_paterno']); ?></div>
                                                            <small class="text-muted">Activo</small>
                                                        </div>
                                                    </div>
                                                </td>

                                                <td class="text-center text-secondary font-monospace">
                                                    <?php echo htmlspecialchars($alumno['identificador']); ?>
                                                </td>

                                                <td class="text-center">
                                                    <button class="btn btn-outline-secondary btn-sm rounded-pill px-3 shadow-sm hover-scale"
                                                        title="Ver Historial Académico"
                                                        onclick="verHistorial(<?php echo $alumno['id_usuario']; ?>, '<?php echo $alumno['nombre'] . ' ' . $alumno['apellido_paterno']; ?>')">
                                                        <i class="fa-solid fa-clock-rotate-left me-2"></i> Ver Historial
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="3" class="text-center py-5 text-muted">
                                                <i class="fa-solid fa-users-slash fa-2x mb-3 opacity-25"></i>
                                                <p>No hay alumnos inscritos en este grupo.</p>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <!---------------------------------------------------------------
    ----------------------TAREAS Y ACTIVIDADES------------------------
    ----------------------------------------------------------------->
            <div id="sec-tareas" class="seccion-contenido d-none">
                <?php if (!Funciones::TAREAS_PROFESORES): ?>
                    <!-- Función retirada: el código de tareas se conserva (ver config/funciones.php) -->
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-4 p-md-5 text-center">
                            <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-warning bg-opacity-10 text-warning mb-3" style="width:84px;height:84px;">
                                <i class="fa-solid fa-ban fa-2x"></i>
                            </div>
                            <h4 class="fw-bold mb-2">Las tareas ya no forman parte del sistema</h4>
                            <p class="text-muted mx-auto mb-4" style="max-width: 560px;">
                                Ahora la comunicación con tus alumnos se hace por <strong>Avisos</strong>. Ahí puedes escribir el mensaje
                                (para todo el grupo o para alumnos específicos), adjuntar un PDF como el dosificador y, si quieres,
                                dejarlo también en el <strong>Material de consulta</strong>.
                            </p>
                            <div class="d-flex justify-content-center flex-wrap gap-2">
                                <button class="btn btn-primary rounded-pill px-4" onclick="mostrarSeccion('anuncios')"><i class="fa-solid fa-bullhorn me-2"></i> Crear un aviso</button>
                                <button class="btn btn-outline-secondary rounded-pill px-4" onclick="mostrarSeccion('materiales')"><i class="fa-solid fa-book-bookmark me-2"></i> Material de consulta</button>
                            </div>
                            <p class="small text-muted mt-4 mb-0">Las tareas que ya habías creado se conservan; tus alumnos ya no las ven.</p>
                        </div>
                    </div>
                <?php else: ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">Actividades Asignadas</h5>
                    <div>
                        <button class="btn btn-success btn-sm rounded-pill px-3 shadow-sm me-2" onclick="exportarExcel('Lista de Tareas')">
                            <i class="fa-solid fa-file-excel me-2"></i> Excel
                        </button>
                        <button class="btn btn-primary rounded-pill px-4 shadow-sm" onclick="abrirModalTarea()">
                            <i class="fa-solid fa-plus me-2"></i> Crear Tarea
                        </button>
                    </div>
                </div>

                <!-- Tareas Lista -->
                <div class="row g-3">
                    <?php if (!empty($lista_tareas)): ?>
                        <?php foreach ($lista_tareas as $tarea): ?>
                            <div class="col-12">
                                <div class="card border-0 shadow-sm hover-shadow transition-all">
                                    <div class="card-body p-4">
                                        <div class="row align-items-center">
                                            <div class="col-md-6 mb-3 mb-md-0">
                                                <div class="d-flex align-items-center">
                                                    <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-circle me-3">
                                                        <i class="fa-solid fa-book-open fa-lg"></i>
                                                    </div>
                                                    <div>
                                                        <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($tarea['titulo']); ?></h6>
                                                        <small class="text-muted">
                                                            <i class="fa-regular fa-calendar me-1"></i> Vence: <?php echo date('d M Y', strtotime($tarea['fecha_vencimiento'])); ?>
                                                        </small>
                                                        <?php if ($tarea['archivo_adjunto']): ?>
                                                            <div class="mt-1">
                                                                <a href="../../<?php echo $tarea['archivo_adjunto']; ?>" target="_blank" class="badge bg-light text-primary border text-decoration-none">
                                                                    <i class="fa-solid fa-paperclip me-1"></i> Ver Adjunto
                                                                </a>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- en progreso barra -->
                                            <div class="col-md-3 mb-3 mb-md-0">
                                                <div class="d-flex justify-content-between small mb-1">
                                                    <span class="text-muted">Avance</span>
                                                    <span class="fw-bold text-primary">
                                                        <?php echo $tarea['total_entregas']; ?>/<?php echo count($lista_alumnos); ?>
                                                    </span>
                                                </div>
                                                <?php
                                                $totalAlu = count($lista_alumnos);
                                                $porcentaje = ($totalAlu > 0) ? ($tarea['total_entregas'] / $totalAlu) * 100 : 0;
                                                ?>
                                                <div class="progress" style="height: 8px;">
                                                    <div class="progress-bar bg-primary" role="progressbar" style="width: <?php echo $porcentaje; ?>%"></div>
                                                </div>
                                            </div>
                                            <!-- botones acciones -->
                                            <div class="col-md-3 text-end">
                                                <div class="btn-group">
                                                    <!-- Exportar Detalle Tarea -->
                                                    <button class="btn btn-success btn-sm px-3"
                                                        onclick="exportarDetalleTarea(<?php echo $tarea['id_tarea']; ?>, '<?php echo $tarea['titulo']; ?>')">
                                                        <i class="fa-solid fa-file-excel"></i>
                                                    </button>
                                                    <!-- Calificar Tarea -->
                                                    <a href="calificar.php?id_tarea=<?php echo $tarea['id_tarea']; ?>" class="btn btn-primary btn-sm px-3 fw-bold">
                                                        Calificar <i class="fa-solid fa-arrow-right ms-1"></i>
                                                    </a>
                                                    <!-- Eliminar Tarea -->
                                                    <button class="btn btn-outline-danger btn-sm" onclick="eliminarTarea(<?php echo $tarea['id_tarea']; ?>)">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12 text-center py-5">
                            <i class="fa-solid fa-clipboard-question fa-3x text-muted opacity-25 mb-3"></i>
                            <h5 class="text-muted">Aún no hay tareas.</h5>
                            <p class="small text-muted">Crea la primera actividad para este grupo.</p>
                        </div>
                    <?php endif; ?>
                </div>
            
                <?php endif; ?>
            </div>
            <!---------------------------------------------------------------
    ----------------------ASISTENCIA---------------------------
    ----------------------------------------------------------------->
            <!-- ================= SECCIÓN ASISTENCIA RESPONSIVA ================= -->
            <div id="sec-asistencia" class="seccion-contenido d-none">

                <style>
                    /* Vista por rango */
                    #tablaRango .celda-asistencia {
                        cursor: pointer;
                        user-select: none;
                        min-width: 40px;
                        text-align: center;
                    }

                    #tablaRango .celda-asistencia:hover {
                        background-color: rgba(13, 110, 253, .08);
                    }

                    #tablaRango .celda-modificada {
                        outline: 2px solid #ffc107;
                        outline-offset: -2px;
                    }

                    #tablaRango .col-alumno {
                        min-width: 230px;
                        position: sticky;
                        left: 0;
                        background: #fff;
                        z-index: 1;
                    }

                    #tablaRango thead .col-alumno {
                        background: #f8f9fa;
                        z-index: 2;
                    }

                    /* Ajustes responsivos para botones */
                    @media (max-width: 767.98px) {
                        .btn-responsive-group {
                            display: flex;
                            flex-direction: column;
                            gap: 0.5rem;
                            width: 100%;
                        }

                        .btn-responsive-group .btn {
                            width: 100%;
                            justify-content: center;
                        }
                    }
                </style>

                <!-- Selector de modo (100% ancho en móvil, centrado/a la derecha en desktop) -->
                <div class="d-flex justify-content-center justify-content-md-end mb-3">
                    <div class="btn-group shadow-sm w-100 w-md-auto" role="group" aria-label="Modo de asistencia">
                        <input type="radio" class="btn-check" name="modoAsistencia" id="modoDia" autocomplete="off" checked onchange="cambiarModoAsistencia('dia')">
                        <label class="btn btn-outline-primary py-2 px-3 fw-semibold" for="modoDia">
                            <i class="fa-regular fa-calendar me-1"></i> Por día
                        </label>

                        <input type="radio" class="btn-check" name="modoAsistencia" id="modoRango" autocomplete="off" onchange="cambiarModoAsistencia('rango')">
                        <label class="btn btn-outline-primary py-2 px-3 fw-semibold" for="modoRango">
                            <i class="fa-regular fa-calendar-days me-1"></i> Por rango
                        </label>
                    </div>
                </div>

                <!-- ================= VISTA POR DÍA ================= -->
                <div id="vistaDia">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body p-3 p-md-4">
                            <div class="row align-items-center g-3">
                                <!-- Título -->
                                <div class="col-12 col-md-4 text-center text-md-start">
                                    <h5 class="fw-bold mb-0">Registro de Asistencia</h5>
                                    <small class="text-muted" id="fecha-texto">Hoy, <?php echo date('d M Y'); ?></small>
                                </div>

                                <!-- Input Fecha -->
                                <div class="col-12 col-md-3">
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0"><i class="fa-regular fa-calendar text-primary"></i></span>
                                        <input type="date" id="fechaAsistencia" class="form-control border-start-0" value="<?php echo date('Y-m-d'); ?>" onchange="cargarAsistenciaFecha()">
                                    </div>
                                </div>

                                <!-- Botones de Acción (Excel y Guardar) -->
                                <div class="col-12 col-md-5">
                                    <div class="d-flex flex-column flex-sm-row justify-content-md-end gap-2">
                                        <button class="btn btn-success text-white rounded-pill px-3 py-2 shadow-sm fw-semibold" onclick="exportarExcel('Reporte de Asistencia')">
                                            <i class="fa-solid fa-file-excel me-1 text-white"></i> Excel
                                        </button>
                                        <button class="btn btn-primary text-white rounded-pill px-4 py-2 shadow-sm fw-bold" onclick="guardarAsistencia()">
                                            <i class="fa-solid fa-save me-1 text-white"></i> Guardar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Indicadores Rápidos -->
                    <div class="row g-3 mb-4">
                        <div class="col-6">
                            <div class="p-3 rounded bg-success bg-opacity-10 border border-success d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-success text-uppercase fw-bold d-block" style="font-size: 0.72rem;">Presentes</small>
                                    <h3 class="mb-0 fw-bold text-success" id="count-presentes"><?php echo count($lista_alumnos); ?></h3>
                                </div>
                                <i class="fa-solid fa-user-check fa-2x text-success opacity-50"></i>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded bg-danger bg-opacity-10 border border-danger d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-danger text-uppercase fw-bold d-block" style="font-size: 0.72rem;">Faltas</small>
                                    <h3 class="mb-0 fw-bold text-danger" id="count-faltas">0</h3>
                                </div>
                                <i class="fa-solid fa-user-xmark fa-2x text-danger opacity-50"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Tabla Asistencia -->
                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" id="tablaAsistencia">
                                <thead class="bg-light">
                                    <tr>
                                        <th class="ps-4 py-3">Alumno</th>
                                        <th class="text-center pe-4" style="width: 180px;">Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($lista_alumnos)): ?>
                                        <?php foreach ($lista_alumnos as $alumno): ?>
                                            <tr data-id-alumno="<?php echo $alumno['id_usuario']; ?>">
                                                <td class="ps-4">
                                                    <div class="d-flex align-items-center">
                                                        <div class="bg-light rounded-circle border d-flex align-items-center justify-content-center me-3 shadow-sm" style="width: 38px; height: 38px;">
                                                            <i class="fa-solid fa-user text-secondary"></i>
                                                        </div>
                                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($alumno['nombre'] . ' ' . $alumno['apellido_paterno']); ?></div>
                                                    </div>
                                                </td>
                                                <td class="text-center pe-4">
                                                    <div class="form-check form-switch d-flex justify-content-center align-items-center gap-2">
                                                        <input class="form-check-input switch-asistencia"
                                                            type="checkbox"
                                                            id="asist-<?php echo $alumno['id_usuario']; ?>"
                                                            checked
                                                            style="width: 3.2rem; height: 1.6rem; cursor: pointer;"
                                                            onchange="actualizarContadores()">

                                                        <label class="form-check-label fw-bold small text-success ms-2"
                                                            for="asist-<?php echo $alumno['id_usuario']; ?>"
                                                            id="label-<?php echo $alumno['id_usuario']; ?>"
                                                            style="width: 60px; text-align: left;">
                                                            Presente
                                                        </label>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="2" class="text-center py-5 text-muted">No hay alumnos registrados.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- ================= VISTA POR RANGO ================= -->
                <div id="vistaRango" class="d-none">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body p-3 p-md-4">
                            <div class="row align-items-end g-3">
                                <div class="col-12 col-sm-6 col-lg-2">
                                    <label class="form-label small fw-bold mb-1" for="rangoInicio">Desde</label>
                                    <input type="date" id="rangoInicio" class="form-control" value="<?php echo date('Y-m-01'); ?>">
                                </div>
                                <div class="col-12 col-sm-6 col-lg-2">
                                    <label class="form-label small fw-bold mb-1" for="rangoFin">Hasta</label>
                                    <input type="date" id="rangoFin" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                                </div>

                                <!-- Botones de la vista rango -->
                                <div class="col-12 col-lg-8">
                                    <div class="d-flex flex-wrap gap-2 justify-content-start justify-content-lg-end">
                                        <button class="btn btn-outline-primary rounded-pill px-3 py-2 fw-semibold flex-fill flex-lg-grow-0" onclick="cargarRangoAsistencia()">
                                            <i class="fa-solid fa-magnifying-glass me-1"></i> Ver
                                        </button>
                                        <button id="btnImprimirRango" class="btn btn-secondary text-white rounded-pill px-3 py-2 fw-semibold flex-fill flex-lg-grow-0" onclick="imprimirRango()" disabled>
                                            <i class="fa-solid fa-print me-1 text-white"></i> Imprimir
                                        </button>
                                        <button id="btnExcelRango" class="btn btn-success text-white rounded-pill px-3 py-2 fw-semibold flex-fill flex-lg-grow-0" onclick="exportarExcelRango()" disabled>
                                            <i class="fa-solid fa-file-excel me-1 text-white"></i> Excel
                                        </button>
                                        <button id="btnGuardarRango" class="btn btn-primary text-white rounded-pill px-4 py-2 fw-bold flex-fill flex-lg-grow-0" onclick="guardarRango()" disabled>
                                            <i class="fa-solid fa-save me-1 text-white"></i> Guardar cambios
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="small text-muted mt-3">
                                <i class="fa-solid fa-circle-info me-1"></i>
                                Se muestran los días que tienen asistencia registrada. Haz clic en una celda para alternar entre
                                <i class="fa-solid fa-check text-success"></i> presente y <i class="fa-solid fa-xmark text-danger"></i> falta.
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm">
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm align-middle mb-0 text-center" id="tablaRango">
                                <thead class="bg-light"></thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
            <!---------------------------------------------------------------
    ----------------------CALIFICAIONES/TAREAS------------------------
    ----------------------------------------------------------------->
            <div id="sec-calificaciones" class="seccion-contenido d-none">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-3 d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="fw-bold mb-0">Concentrado de Notas</h5>
                            <small class="text-muted"><?php echo $periodo_actual; ?></small>
                        </div>
                        <div class="d-flex gap-2">
                            <select id="selectPeriodo" class="form-select border-0 bg-light fw-bold text-primary cursor-pointer" style="width: auto;" onchange="cargarSabana()">
                                <option>Trimestre 1</option>
                                <option>Trimestre 2</option>
                                <option>Trimestre 3</option>
                            </select>

                            <button class="btn btn-success rounded-pill px-3 shadow-sm" onclick="exportarExcel('Sábana de Calificaciones')">
                                <i class="fa-solid fa-table me-2"></i> Excel Simple
                            </button>

                            <button class="btn btn-primary rounded-pill px-3 shadow-sm" onclick="generarReporteDesempeno()">
                                <i class="fa-solid fa-chart-pie me-2"></i> Reporte Visual (PDF)
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0 text-center" id="tablaSabana">
                            <thead class="bg-light text-secondary small text-uppercase">
                                <tr>
                                    <th class="text-start ps-4" style="min-width: 250px;">Alumno</th>

                                    <?php if (!empty($sabana['tareas'])): ?>
                                        <?php foreach ($sabana['tareas'] as $t): ?>
                                            <th style="min-width: 80px;" title="<?php echo htmlspecialchars($t['titulo']); ?>">
                                                <div class="text-truncate" style="max-width: 80px;">
                                                    <?php echo htmlspecialchars($t['titulo']); ?>
                                                </div>
                                            </th>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <th class="text-muted fst-italic">Sin tareas</th>
                                    <?php endif; ?>

                                    <th class="bg-light border-start border-2 fw-bold text-dark" style="width: 80px;">Prom.</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($sabana['alumnos'])): ?>
                                    <?php foreach ($sabana['alumnos'] as $alum): ?>
                                        <tr>
                                            <td class="text-start ps-4">
                                                <div class="d-flex align-items-center">
                                                    <div class="bg-light rounded-circle border me-2 d-flex align-items-center justify-content-center" style="width: 30px; height: 30px; font-size: 0.7rem;">
                                                        <i class="fa-solid fa-user text-secondary"></i>
                                                    </div>
                                                    <span class="small fw-bold text-dark">
                                                        <?php echo htmlspecialchars($alum['nombre'] . ' ' . $alum['apellido_paterno']); ?>
                                                    </span>
                                                </div>
                                            </td>

                                            <?php
                                            $suma = 0;
                                            $cont = 0;
                                            if (!empty($sabana['tareas'])):
                                                foreach ($sabana['tareas'] as $t):
                                                    // Buscamos si ya tiene nota
                                                    $nota = $sabana['notas'][$alum['id_usuario']][$t['id_tarea']] ?? '';
                                                    if ($nota !== '') {
                                                        $suma += $nota;
                                                        $cont++;
                                                    }
                                            ?>
                                                    <td class="p-0">
                                                        <input type="number"
                                                            class="form-control form-control-sm text-center border-0 bg-transparent p-1 input-sabana fw-bold"
                                                            min="0" max="10" step="0.1"
                                                            placeholder="-"
                                                            value="<?php echo $nota; ?>"
                                                            onchange="guardarNotaCelda(this, <?php echo $t['id_tarea']; ?>, <?php echo $alum['id_usuario']; ?>)">
                                                    </td>
                                                <?php endforeach;
                                            else: ?>
                                                <td class="bg-light"></td>
                                            <?php endif; ?>

                                            <?php
                                            $prom = $cont > 0 ? number_format($suma / $cont, 1) : '-';
                                            $colorProm = ($prom != '-' && $prom < 6) ? 'text-danger' : 'text-dark';
                                            ?>
                                            <td class="bg-light border-start border-2 fw-bold cell-promedio <?php echo $colorProm; ?>">
                                                <?php echo $prom; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="10" class="py-5 text-muted">No hay alumnos inscritos.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer bg-white p-2 border-top">
                        <small class="text-muted ms-2"><i class="fa-solid fa-circle-info me-1"></i> Las calificaciones se guardan automáticamente al salir de la celda.</small>
                    </div>
                </div>
            </div>

            <!---------------------------------------------------------------
    ----------------------CALIFICACIONES/TRIMESTRALES-----------------
    ----------------------------------------------------------------->
            <div id="sec-trimestres" class="seccion-contenido d-none">

                <!-- Encabezado y Botones de la Sección -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h5 class="fw-bold mb-0">Evaluación Trimestral Oficial</h5>
                            <small class="text-muted">Captura de calificaciones por trimestre SEP</small>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button class="btn btn-danger btn-sm rounded-pill px-3 shadow-sm fw-semibold text-white" onclick="generarReporteVisualTrimestres()">
                                <i class="fa-solid fa-file-pdf me-1 text-white"></i> Reporte Visual
                            </button>

                            <button class="btn btn-success btn-sm rounded-pill px-3 shadow-sm fw-semibold text-white" onclick="exportarExcelTrimestres()">
                                <i class="fa-solid fa-file-excel me-1 text-white"></i> Excel
                            </button>

                            <button class="btn btn-primary btn-sm rounded-pill px-4 shadow-sm fw-bold text-white" onclick="guardarTodoTrimestres()">
                                <i class="fa-solid fa-floppy-disk me-1 text-white"></i> Guardar Todo
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Tabla de Captura Trimestral -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-3">
                        <div class="row align-items-center g-2">
                            <div class="col-md-6">
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                                    <input type="text" class="form-control bg-light border-start-0 ps-0 shadow-none"
                                        id="buscarAlumnoTrimestre"
                                        placeholder="Buscar por nombre o matrícula..."
                                        oninput="filtrarAlumnosTrimestres(this.value)">
                                </div>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <small class="text-muted"><i class="fa-solid fa-circle-info me-1"></i> Escala del 0 al 10 con un decimal.</small>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="tablaTrimestresInterna">
                            <thead class="bg-light text-secondary small text-uppercase">
                                <tr>
                                    <th class="ps-4 py-3">Alumno</th>
                                    <th class="text-center py-3" style="width: 105px;">1er Trim</th>
                                    <th class="text-center py-3" style="width: 105px;">2do Trim</th>
                                    <th class="text-center py-3" style="width: 105px;">3er Trim</th>
                                    <th class="text-center py-3" style="width: 100px;">Promedio</th>
                                    <th class="text-center py-3" style="width: 120px;">Estatus</th>
                                    <th class="text-end pe-4 py-3" style="width: 80px;">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($lista_alumnos)): ?>
                                    <?php foreach ($lista_alumnos as $alumno):
                                        $id_a = $alumno['id_usuario'];
                                        // Si tienes las notas guardadas en $sabana_trimestral o similar, las tomas aquí:
                                        $t1 = $sabana_trimestral[$id_a]['trimestre_1'] ?? '';
                                        $t2 = $sabana_trimestral[$id_a]['trimestre_2'] ?? '';
                                        $t3 = $sabana_trimestral[$id_a]['trimestre_3'] ?? '';

                                        // Calcular promedio inicial
                                        $vals = array_filter([$t1, $t2, $t3], fn($v) => $v !== '' && is_numeric($v));
                                        $prom_init = count($vals) > 0 ? round(array_sum($vals) / count($vals), 1) : 0;
                                        $es_aprobado = ($prom_init >= 6.0);
                                        $color_badge = ($prom_init >= 9.0) ? 'success' : ($es_aprobado ? 'primary' : 'danger');
                                    ?>
                                        <tr class="fila-trimestre-alumno" id="fila-trim-<?php echo $id_a; ?>" data-id="<?php echo $id_a; ?>">
                                            <td class="ps-4">
                                                <div class="d-flex align-items-center">
                                                    <div class="bg-light rounded-circle border d-flex align-items-center justify-content-center me-3 shadow-sm" style="width: 38px; height: 38px;">
                                                        <i class="fa-solid fa-user text-secondary"></i>
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold text-dark alumno-nombre-txt"><?php echo htmlspecialchars($alumno['nombre'] . ' ' . $alumno['apellido_paterno']); ?></div>
                                                        <small class="text-muted font-monospace"><?php echo htmlspecialchars($alumno['identificador']); ?></small>
                                                    </div>
                                                </div>
                                            </td>

                                            <td class="text-center">
                                                <input type="number" class="form-control form-control-sm text-center mx-auto input-trim"
                                                    id="t1-<?php echo $id_a; ?>" min="0" max="10" step="0.1" value="<?php echo $t1; ?>" placeholder="-"
                                                    oninput="calcularPromedioFilaInterna(<?php echo $id_a; ?>)">
                                            </td>
                                            <td class="text-center">
                                                <input type="number" class="form-control form-control-sm text-center mx-auto input-trim"
                                                    id="t2-<?php echo $id_a; ?>" min="0" max="10" step="0.1" value="<?php echo $t2; ?>" placeholder="-"
                                                    oninput="calcularPromedioFilaInterna(<?php echo $id_a; ?>)">
                                            </td>
                                            <td class="text-center">
                                                <input type="number" class="form-control form-control-sm text-center mx-auto input-trim"
                                                    id="t3-<?php echo $id_a; ?>" min="0" max="10" step="0.1" value="<?php echo $t3; ?>" placeholder="-"
                                                    oninput="calcularPromedioFilaInterna(<?php echo $id_a; ?>)">
                                            </td>

                                            <td class="text-center">
                                                <span class="fw-bold fs-6 prom-val-txt text-<?php echo $color_badge; ?>" id="prom-<?php echo $id_a; ?>">
                                                    <?php echo ($prom_init > 0) ? $prom_init : '-'; ?>
                                                </span>
                                            </td>

                                            <td class="text-center">
                                                <span class="badge bg-<?php echo $color_badge; ?> bg-opacity-10 text-<?php echo $color_badge; ?> border border-<?php echo $color_badge; ?> rounded-pill px-3 py-1" id="badge-<?php echo $id_a; ?>">
                                                    <?php echo $es_aprobado ? 'Aprobado' : 'En Riesgo'; ?>
                                                </span>
                                            </td>

                                            <td class="text-end pe-4">
                                                <button class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm" onclick="guardarFilaTrimestre(<?php echo $id_a; ?>)" title="Guardar calificación">
                                                    <i class="fa-solid fa-save"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted">No hay alumnos inscritos en este grupo.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
            <!---------------------------------------------------------------
    ----------------------ANUNCIOS-----------------------------------
    ----------------------------------------------------------------->
            <div id="sec-anuncios" class="seccion-contenido d-none">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">Tablón de Anuncios</h5>
                    <button class="btn btn-primary text-white rounded-pill px-4 shadow-sm" onclick="abrirModalAnuncio()">
                        <i class="fa-solid fa-plus me-2"></i> Nuevo Aviso
                    </button>
                </div>

                <div class="row g-3">
                    <?php if (!empty($lista_anuncios)): ?>
                        <?php foreach ($lista_anuncios as $anuncio): ?>
                            <div class="col-12">
                                <div class="card border-0 shadow-sm border-start border-4 border-info">
                                    <div class="card-body p-4">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h5 class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($anuncio['titulo']); ?></h5>
                                            <div class="dropdown">
                                                <!-- Botón de tres puntos estilizado con efecto sutil al pasar el cursor -->
                                                <button class="btn btn-sm btn-light text-muted rounded-circle d-flex align-items-center justify-content-center shadow-none border-0"
                                                    type="button"
                                                    data-bs-toggle="dropdown"
                                                    aria-expanded="false"
                                                    style="width: 32px; height: 32px; transition: background-color 0.2s ease;">
                                                    <i class="fa-solid fa-ellipsis-vertical fs-6"></i>
                                                </button>

                                                <!-- Menú flotante alineado a la derecha con sombra suave y bordes redondeados -->
                                                <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg p-2 rounded-4 animate-dropdown"
                                                    style="min-width: 170px; background: #ffffff;">

                                                    <li>
                                                        <button class="dropdown-item d-flex align-items-center gap-2 rounded-3 px-3 py-2 text-danger fw-semibold btn-opcion-eliminar"
                                                            type="button"
                                                            onclick="eliminarAnuncio(<?php echo $anuncio['id']; ?>)">
                                                            <i class="fa-regular fa-trash-can"></i>
                                                            <span style="font-size: 0.88rem;">Eliminar</span>
                                                        </button>
                                                    </li>

                                                </ul>
                                            </div>
                                            
                                        </div>
                                        <small class="text-muted d-block mb-3">
                                            <i class="fa-regular fa-clock me-1"></i> Publicado: <?php echo date('d M Y, h:i A', strtotime($anuncio['fecha_publicacion'])); ?>
                                            <?php if (($anuncio['alcance'] ?? 'grupo') === 'alumnos'): $n_dest = (int)($anuncio['total_destinatarios'] ?? 0); ?>
                                                <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill ms-2">
                                                    <i class="fa-solid fa-user-group me-1"></i> Para <?php echo $n_dest; ?> alumno<?php echo $n_dest === 1 ? '' : 's'; ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-success-subtle text-success-emphasis rounded-pill ms-2">
                                                    <i class="fa-solid fa-users me-1"></i> Todo el grupo
                                                </span>
                                            <?php endif; ?>
                                            <?php if (isset($anuncio['total_esperados'])): ?>
                                                <span class="badge bg-secondary-subtle text-secondary-emphasis rounded-pill ms-2" role="button" style="cursor: pointer;"
                                                    onclick="verVistosAnuncio(<?php echo (int)$anuncio['id']; ?>)" title="Ver quién ya lo vio">
                                                    <i class="fa-regular fa-eye me-1"></i> Visto por <?php echo (int)$anuncio['total_vistos']; ?>/<?php echo (int)$anuncio['total_esperados']; ?>
                                                </span>
                                            <?php endif; ?>
                                        </small>
                                        <p class="text-secondary mb-0" style="white-space: pre-line;">
                                            <?php echo htmlspecialchars($anuncio['descripcion']); ?>
                                        </p>
                                        <?php if (!empty($anuncio['archivo'])): ?>
                                            <div class="mt-3 d-flex align-items-center flex-wrap gap-2">
                                                <a href="../../controller/ArchivoController.php?t=aviso&id=<?php echo (int)$anuncio['id']; ?>" target="_blank"
                                                    class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                                    <i class="fa-solid fa-paperclip me-1"></i> <?php echo htmlspecialchars($anuncio['archivo_nombre'] ?: 'Archivo adjunto'); ?>
                                                    <?php if (!empty($anuncio['archivo_tamano'])): ?>
                                                        <span class="text-muted">(<?php echo Archivos::formatoTamano($anuncio['archivo_tamano']); ?>)</span>
                                                    <?php endif; ?>
                                                </a>
                                                <?php if (!empty($anuncio['es_material'])): ?>
                                                    <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill">
                                                        <i class="fa-solid fa-book-bookmark me-1"></i> También en Material de consulta
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fa-solid fa-bullhorn fa-3x text-muted opacity-25 mb-3"></i>
                            <p class="text-muted">No hay anuncios publicados en este grupo.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!---------------------------------------------------------------
    ----------------------MATERIAL DE CONSULTA-----------------------
    ----------------------------------------------------------------->
            <div id="sec-materiales" class="seccion-contenido d-none" data-max-mb="<?php echo (int)$limite_archivo_mb; ?>">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">Material de consulta</h5>
                    <button class="btn btn-primary text-white rounded-pill px-4 shadow-sm" onclick="abrirModalMaterial()">
                        <i class="fa-solid fa-plus me-2"></i> Nuevo material
                    </button>
                </div>

                <div class="row g-3">
                    <?php if (!empty($lista_materiales)): ?>
                        <?php foreach ($lista_materiales as $mat):
                            $es_enlace_mat = ($mat['tipo'] === 'enlace');
                            $href_mat = $es_enlace_mat
                                ? $mat['url']
                                : '../../controller/ArchivoController.php?t=' . rawurlencode($mat['origen']) . '&id=' . (int)$mat['id'];
                        ?>
                            <div class="col-12">
                                <div class="card border-0 shadow-sm border-start border-4 border-warning">
                                    <div class="card-body p-4">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h5 class="fw-bold mb-0 text-dark">
                                                <i class="fa-solid <?php echo $es_enlace_mat ? 'fa-link' : 'fa-file-lines'; ?> me-2 text-warning"></i>
                                                <?php echo htmlspecialchars($mat['titulo']); ?>
                                            </h5>
                                            <?php if ($mat['origen'] === 'material'): ?>
                                                <button class="btn btn-sm btn-light text-danger rounded-circle border-0" type="button" title="Eliminar"
                                                    onclick="eliminarMaterial(<?php echo (int)$mat['id']; ?>)">
                                                    <i class="fa-regular fa-trash-can"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                        <small class="text-muted d-block mb-2">
                                            <i class="fa-regular fa-clock me-1"></i> <?php echo date('d M Y', strtotime($mat['fecha_publicacion'])); ?>
                                            <?php if ($mat['origen'] === 'aviso'): ?>
                                                <span class="badge bg-info-subtle text-info-emphasis rounded-pill ms-2">Desde un aviso</span>
                                            <?php elseif ($mat['origen'] === 'tarea'): ?>
                                                <span class="badge bg-secondary-subtle text-secondary-emphasis rounded-pill ms-2">De una tarea anterior</span>
                                            <?php endif; ?>
                                        </small>
                                        <?php if (!empty($mat['descripcion'])): ?>
                                            <p class="text-secondary small mb-2" style="white-space: pre-line;"><?php echo htmlspecialchars($mat['descripcion']); ?></p>
                                        <?php endif; ?>
                                        <a href="<?php echo htmlspecialchars($href_mat, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer"
                                            class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                            <?php if ($es_enlace_mat): ?>
                                                <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Abrir enlace
                                            <?php else: ?>
                                                <i class="fa-solid fa-download me-1"></i> <?php echo htmlspecialchars($mat['archivo_nombre'] ?: 'Abrir archivo'); ?>
                                                <?php if (!empty($mat['archivo_tamano'])): ?>
                                                    <span class="text-muted">(<?php echo Archivos::formatoTamano($mat['archivo_tamano']); ?>)</span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fa-solid fa-book-bookmark fa-3x text-muted opacity-25 mb-3"></i>
                            <p class="text-muted">Aún no hay material de consulta en este grupo.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!---------------------------------------------------------------
    ----------------------MODALES---------------------------
    ----------------------------------------------------------------->

<!-- Modal de Historial Academico -->
<div class="modal fade" id="modalHistorial" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white border-0">
                <div class="d-flex align-items-center">
                    <div class="bg-white text-primary rounded-circle p-2 me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="fa-solid fa-user-graduate fa-lg"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold" id="historial-nombre">Alumno</h5>
                        <p class="mb-0 small opacity-75">Historial Académico Detallado</p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-light">
                <div class="row g-3 mb-4 text-center">
                    <div class="col-4">
                        <div class="card p-3 shadow-sm">
                            <h2 class="text-success mb-0" id="hist-asistencia">-%</h2><small>Asistencia</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="card p-3 shadow-sm">
                            <h2 class="text-danger mb-0" id="hist-faltas">0</h2><small>Faltas</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="card p-3 shadow-sm">
                            <h2 class="text-primary mb-0" id="hist-tareas">0</h2><small>Tareas</small>
                        </div>
                    </div>
                </div>
                <div class="card border-0 shadow-sm">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <tbody id="lista-hist-tareas"></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-success rounded-pill px-4 shadow-sm" onclick="exportarHistorialAlumno()">
                    <i class="fa-solid fa-file-excel me-2"></i> Exportar Historial
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Nuevas Traeas -->
<div class="modal fade" id="modalTarea" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-bottom-0">
                <h5 class="modal-title fw-bold">Nueva Actividad</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="formTarea" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label small text-muted fw-bold">Título de la Tarea</label>
                        <input type="text" class="form-control" id="tareaTitulo" placeholder="Ej: Ejercicios">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label small text-muted fw-bold">Fecha de Vencimiento</label>
                            <input type="date" class="form-control" id="tareaFecha">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label small text-muted fw-bold">Parcial</label>
                            <select class="form-select" id="tareaPeriodo">
                                <option>Trimestre 1</option>
                                <option>Trimestre 2</option>
                                <option>Trimestre 3</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-muted fw-bold">Instrucciones</label>
                        <textarea class="form-control" id="tareaInstrucciones" rows="3" placeholder="Descripción..."></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-muted fw-bold">Material de Apoyo</label>
                        <div class="border-2 border-dashed p-3 rounded text-center bg-light cursor-pointer" onclick="document.getElementById('fileTarea').click()">
                            <i class="fa-solid fa-paperclip text-muted me-2"></i>
                            <span class="text-primary small fw-bold" id="tareaArchivoTexto">Adjuntar archivo</span>
                            <input type="file" id="fileTarea" class="d-none">
                        </div>
                        <div id="fileNameDisplay" class="small text-success mt-2 text-center"></div>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary rounded-pill px-4 shadow-sm" onclick="guardarTareaGrupo()">
                    <i class="fa-solid fa-save me-2"></i> Publicar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Rango Fechas Reporte Asistencia -->
<div class="modal fade" id="modalRangoAsistencia" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Reporte de Asistencia</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="small text-muted fw-bold">Fecha Inicio</label>
                    <input type="date" id="fechaInicioRep" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="small text-muted fw-bold">Fecha Fin</label>
                    <input type="date" id="fechaFinRep" class="form-control">
                </div>
                <div class="d-grid">
                    <button class="btn btn-success btn-sm" onclick="generarReporteAsistencia()">
                        <i class="fa-solid fa-file-excel me-2"></i> Descargar Excel
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Modal De Reporte Calificacines/Tareas -->
<div class="modal fade" id="modalReporteGrupal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Vista Previa del Reporte</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body bg-light">
                <div id="area-impresion-reporte" class="bg-white p-4 shadow-sm mx-auto" style="max-width: 1000px;">

                    <h2 class="text-center fw-bold text-primary mb-4">Reporte de Desempeño Grupal</h2>

                    <div class="row mb-5">
                        <div class="col-md-7">
                            <h6 class="text-center text-secondary mb-3">Promedio por Alumno</h6>
                            <div style="height: 300px;">
                                <canvas id="chartPromediosModal"></canvas>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <h6 class="text-center text-secondary mb-3">Índice de Aprobación</h6>
                            <div style="height: 250px; width: 250px; margin: 0 auto;">
                                <canvas id="chartAprobacionModal"></canvas>
                            </div>
                        </div>
                    </div>
                    <!-- Detalle de Calificaciones -->
                    <div>
                        <h5 class="border-bottom pb-2 mb-3">Detalle de Calificaciones</h5>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered text-center align-middle" style="font-size: 0.85rem;">
                                <thead class="bg-light text-secondary">
                                    <tr id="thead-reporte-clone">
                                    </tr>
                                </thead>
                                <tbody id="tbody-reporte-clone">
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-primary" onclick="descargarPDFDesdeModal()">
                    <i class="fa-solid fa-download me-2"></i> Descargar PDF
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal De Reporte Calificaciones/Trimestrales -->
<div class="modal fade" id="modalReporteTrimestral" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">Vista Previa del Reporte Trimestral</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body bg-light pt-3">
                <div id="area-impresion-trimestral" class="bg-white p-4 shadow-sm mx-auto rounded-3" style="max-width: 1000px;">

                    <h2 class="text-center fw-bold text-primary mb-4">Reporte de Desempeño Trimestral</h2>

                    <!-- 3 TARJETAS SUPERIORES DE INDICADORES -->
                    <div class="row g-3 mb-4 text-center">
                        <div class="col-12 col-md-4">
                            <div class="p-3 rounded-4 bg-primary bg-opacity-10 border border-primary h-100">
                                <span class="text-muted small text-uppercase fw-bold d-block">Promedio Grupal</span>
                                <h2 class="fw-bold mb-0 text-primary" id="repPromedioGrupal">0.0</h2>
                                <small class="text-secondary">Escala oficial 0 - 10</small>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="p-3 rounded-4 bg-success bg-opacity-10 border border-success h-100">
                                <span class="text-muted small text-uppercase fw-bold d-block">Índice de Acreditación</span>
                                <h2 class="fw-bold mb-0 text-success" id="repPorcentajeAprobados">0%</h2>
                                <small class="text-secondary" id="repAlumnosAprobadosTxt">0 de 0 alumnos</small>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="p-3 rounded-4 bg-warning bg-opacity-10 border border-warning h-100">
                                <span class="text-muted small text-uppercase fw-bold d-block">Mejor Promedio</span>
                                <h3 class="fw-bold mb-0 text-warning text-truncate" id="repMejorAlumno">N/A</h3>
                                <small class="text-secondary" id="repMejorNota">Calificación: 0.0</small>
                            </div>
                        </div>
                    </div>

                    <!-- GRÁFICAS -->
                    <div class="row mb-5 align-items-center">
                        <div class="col-md-7">
                            <h6 class="text-center text-secondary mb-3 fw-bold">Promedio por Alumno</h6>
                            <div style="height: 300px;">
                                <canvas id="chartPromediosTrimestral"></canvas>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <h6 class="text-center text-secondary mb-3 fw-bold">Índice de Aprobación</h6>
                            <div style="height: 250px; width: 250px; margin: 0 auto;">
                                <canvas id="chartAprobacionTrimestral"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- DETALLE DE CALIFICACIONES -->
                    <div>
                        <h5 class="border-bottom pb-2 mb-3 fw-bold">Detalle de Calificaciones</h5>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered text-center align-middle" style="font-size: 0.85rem;">
                                <thead class="bg-light text-secondary">
                                    <tr id="thead-trimestral-clone">
                                        <th class="text-start ps-3 py-2">Alumno</th>
                                        <th>1° Trim</th>
                                        <th>2° Trim</th>
                                        <th>3° Trim</th>
                                        <th>Promedio</th>
                                        <th>Estatus</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-trimestral-clone">
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </div>

            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-primary rounded-pill px-4" onclick="descargarPDFTrimestralModal()">
                    <i class="fa-solid fa-download me-2"></i> Descargar PDF
                </button>
            </div>
        </div>
    </div>
</div>
<!-- Modal Nuevo Aviso -->

<div class="modal fade" id="modalAnuncioClase" tabindex="-1" aria-labelledby="modalAnuncioClaseLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 580px;">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

            <!-- Encabezado -->
            <div class="modal-header border-0 pb-0 pt-4 px-4 d-flex justify-content-between align-items-center">
                <h5 class="modal-title fw-bold text-primary d-flex align-items-center gap-2 mb-0 fs-5">
                    <i class="fa-solid fa-bullhorn"></i> Nuevo Aviso
                </h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- Cuerpo del Modal -->
            <div class="modal-body px-4 py-3">

                <!-- 1. Título del Aviso -->
                <div class="mb-3">
                    <label class="form-label fw-bold small text-dark mb-1">Título del Aviso</label>
                    <input type="text" class="form-control rounded-3 py-2 px-3 bg-light border-0 shadow-none"
                        id="tituloAviso" placeholder="Ej. Material para mañana..." style="font-size: 0.92rem;">
                </div>

                <!-- 2. Mensaje -->
                <div class="mb-3">
                    <label class="form-label fw-bold small text-dark mb-1">Mensaje</label>
                    <textarea class="form-control rounded-3 p-3 bg-light border-0 shadow-none"
                        id="mensajeAviso" rows="4" placeholder="Escribe el mensaje para el grupo..."
                        style="font-size: 0.92rem; resize: none;"></textarea>
                </div>

                <!-- 2.1 Archivo adjunto (opcional) y opción de dejarlo como material de consulta -->
                <div class="mb-3">
                    <label class="form-label fw-bold small text-dark mb-1">Archivo adjunto <span class="text-muted fw-normal">(opcional)</span></label>
                    <input type="file" class="form-control rounded-3 bg-light border-0 shadow-none" id="archivoAviso"
                        accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png"
                        data-max-mb="<?php echo (int)$limite_archivo_mb; ?>">
                    <small class="text-muted d-block mt-1" style="font-size: 0.78rem;">
                        PDF, Word, Excel, PowerPoint o imagen. Máximo <?php echo (int)$limite_archivo_mb; ?> MB. Para videos usa un enlace en Material de consulta.
                    </small>
                    <div class="mt-2 d-none" id="wrapNombreArchivoAviso">
                        <label class="form-label small fw-bold text-dark mb-1" for="nombreArchivoAviso">Nombre del archivo para los alumnos</label>
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control rounded-start-3 bg-light border-0 shadow-none" id="nombreArchivoAviso" maxlength="100" placeholder="Ej. Dosificador 1er trimestre">
                            <span class="input-group-text border-0" id="extNombreArchivoAviso">.pdf</span>
                        </div>
                        <small class="text-muted" style="font-size: 0.75rem;">Así lo verán tus alumnos. Puedes cambiarlo antes de publicar.</small>
                    </div>
                    <div class="form-check mt-2" id="wrapMaterialAviso">
                        <input class="form-check-input shadow-none" type="checkbox" id="chkEsMaterial">
                        <label class="form-check-label small" for="chkEsMaterial">Dejar también este archivo en el Material de consulta</label>
                    </div>
                </div>

                <!-- 3. Tarjeta de Destinatarios y Selección de Alumnos -->
                <div class=" rounded-4 p-3" style="background-color: #ecf3f9;">

                    <!-- Switch / Selector de alcance -->
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <span class="fw-bold small text-dark d-block">Destinatarios</span>
                            <small class="text-muted" id="txtAlcanceAviso" style="font-size: 0.78rem;">Se enviará a todos los alumnos</small>
                        </div>
                        <div class="form-check form-switch m-0">
                            <input class="form-check-input shadow-none" type="checkbox" id="switchEspecificos"
                                style="width: 2.8rem; height: 1.4rem; cursor: pointer;"
                                onchange="toggleAlcanceAviso(this.checked)">
                        </div>
                    </div>

                    <!-- Panel Desplegable de Selección de Alumnos (Oculto por defecto) -->
                    <div id="panelListaAlumnos" class="d-none mt-3 pt-3 border-top" style="border-color: #e2e8f0 !important;">

                        <!-- Buscador integrado con botones Todos y Ninguno -->
                        <div class="input-group mb-2 shadow-sm rounded-3 overflow-hidden border bg-white">
                            <span class="input-group-text bg-white border-0 text-muted ps-3 pe-2">
                                <i class="fa-solid fa-magnifying-glass small"></i>
                            </span>
                            <input type="text" class="form-control border-0 shadow-none ps-0"
                                id="buscarAlumnoAviso" placeholder="Filtrar por nombre o matrícula..."
                                oninput="filtrarListaAlumnosAviso(this.value)" style="font-size: 0.88rem;">

                            <button class="btn bg-primary-subtle text-primary-emphasis border-start  px-3 py-1 small fw-semibold"
                                type="button" onclick="marcarTodosAlumnosAviso(true)" style="font-size: 0.8rem;">
                                Todos
                            </button>
                            <button class="btn bg-success-subtle text-success-emphasis border-start  px-3 py-1 small fw-semibold"
                                type="button" onclick="marcarTodosAlumnosAviso(false)" style="font-size: 0.8rem;">
                                Ninguno
                            </button>
                        </div>

                        <span class="text-muted d-block mb-2" style="font-size: 0.75rem;">
                            Marca las casillas de los alumnos que recibirán esta notificación:
                        </span>

                        <!-- Lista scrolleable de alumnos -->
                        <div class="border rounded-3 bg-white p-2 shadow-sm lista-alumnos-scroll"
                            style="max-height: 200px; overflow-y: auto; overflow-x: hidden;">
                            <?php if (!empty($lista_alumnos)): ?>
                                <?php foreach ($lista_alumnos as $alumno):
                                    $id_al = $alumno['id_usuario'];
                                    $nombreCompleto = htmlspecialchars($alumno['nombre'] . ' ' . $alumno['apellido_paterno'] . ' ' . ($alumno['apellido_materno'] ?? ''));
                                    $curpMatricula = htmlspecialchars($alumno['curp'] ?? $alumno['identificador'] ?? 'MATRICULA');
                                ?>
                                    <div class="d-flex align-items-center justify-content-between p-2 px-3 border-bottom item-check-alumno"
                                        style="transition: background-color 0.15s ease;">
                                        <div class="d-flex align-items-center gap-2">
                                            <input class="form-check-input check-alumno-aviso m-0 shadow-none"
                                                type="checkbox" value="<?php echo $id_al; ?>"
                                                id="chk_al_<?php echo $id_al; ?>"
                                                style="cursor: pointer; width: 1.1rem; height: 1.1rem;">
                                            <label class="form-check-label fw-bold text-dark mb-0 ms-1 cursor-pointer nombre-alumno-label"
                                                for="chk_al_<?php echo $id_al; ?>"
                                                style="cursor: pointer; font-size: 0.88rem;">
                                                <?php echo $nombreCompleto; ?>
                                            </label>
                                        </div>

                                        <!-- Badge de Matrícula / CURP -->
                                        <span class="badge rounded-2 font-monospace px-2 py-1 badge-curp-alumno"
                                            style="background-color: #e0f2fe; color: #0369a1; font-size: 0.75rem; letter-spacing: 0.5px;">
                                            <?php echo $curpMatricula; ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center text-muted small py-3">No hay alumnos disponibles.</div>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>

            </div>

            <!-- Footer con Botones estilizados como en la captura -->
            <div class="modal-footer border-0 pt-0 pb-4 px-4 d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-light rounded-pill px-4 py-2 fw-semibold text-secondary"
                    data-bs-dismiss="modal" style="font-size: 0.9rem; background-color: #f1f5f9;">
                    Cancelar
                </button>
                <button type="button" class="btn btn-primary rounded-pill px-4 py-2 fw-bold shadow-sm d-flex align-items-center gap-2"
                    id="btnPublicarAviso" onclick="guardarAnuncioClase()" style="font-size: 0.9rem;">
                    <i class="fa-solid fa-paper-plane"></i> Publicar
                </button>
            </div>

        </div>
    </div>
</div>



<script src="../../assets/js/profesor_grupo.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Quita el foco activo antes de que el modal empiece a ocultarse
    document.addEventListener('hide.bs.modal', function() {
        if (document.activeElement && typeof document.activeElement.blur === 'function') {
            document.activeElement.blur();
        }
    });
</script>
<?php include '../layouts/footer.php'; ?>