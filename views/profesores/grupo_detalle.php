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
                    <i class="fa-solid fa-book-open me-2 fa-fw"></i> Tareas y Actividades
                </button>
                <button onclick="mostrarSeccion('asistencia')" id="btn-asistencia" class="list-group-item list-group-item-action py-3">
                    <i class="fa-solid fa-user-check me-2 fa-fw"></i> Tomar Asistencia
                </button>
                <button onclick="mostrarSeccion('calificaciones')" id="btn-calificaciones" class="list-group-item list-group-item-action py-3">
                    <i class="fa-solid fa-chart-line me-2 fa-fw"></i> Calificaciones
                </button>
                <button onclick="mostrarSeccion('anuncios')" id="btn-anuncios" class="list-group-item list-group-item-action py-3">
                    <i class="fa-solid fa-bullhorn me-2 fa-fw"></i> Anuncios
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
            <!-- Seccion Alumnos -->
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
            <!-- Seccion Tareas -->
            <div id="sec-tareas" class="seccion-contenido d-none">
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
            </div>
            <!-- Seccion Asistencia -->
            <div id="sec-asistencia" class="seccion-contenido d-none">

                <!-- =====================================================
     SECCIÓN ASISTENCIA (reemplaza el bloque que pegaste en grupo_detalle.php)
     Desde la tarjeta "Registro de Asistencia" hasta el cierre de la tabla.
     ===================================================== -->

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
                </style>

                <!-- Selector de modo -->
                <div class="d-flex justify-content-end mb-3">
                    <div class="btn-group" role="group" aria-label="Modo de asistencia">
                        <input type="radio" class="btn-check" name="modoAsistencia" id="modoDia" autocomplete="off" checked onchange="cambiarModoAsistencia('dia')">
                        <label class="btn btn-outline-primary" for="modoDia"><i class="fa-regular fa-calendar me-1"></i> Por día</label>

                        <input type="radio" class="btn-check" name="modoAsistencia" id="modoRango" autocomplete="off" onchange="cambiarModoAsistencia('rango')">
                        <label class="btn btn-outline-primary" for="modoRango"><i class="fa-regular fa-calendar-days me-1"></i> Por rango</label>
                    </div>
                </div>

                <!-- ================= VISTA POR DÍA (tu bloque original, sin cambios) ================= -->
                <div id="vistaDia">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body p-3">
                            <div class="row align-items-center g-3">
                                <div class="col-md-4">
                                    <h5 class="fw-bold mb-0">Registro de Asistencia</h5>
                                    <small class="text-muted" id="fecha-texto">Hoy, <?php echo date('d M Y'); ?></small>
                                </div>

                                <div class="col-md-3">
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0"><i class="fa-regular fa-calendar text-primary"></i></span>
                                        <input type="date" id="fechaAsistencia" class="form-control border-start-0" value="<?php echo date('Y-m-d'); ?>" onchange="cargarAsistenciaFecha()">
                                    </div>
                                </div>

                                <div class="col-md-5 text-end">
                                    <button class="btn btn-success rounded-pill px-3 shadow-sm me-2" onclick="exportarExcel('Reporte de Asistencia')">
                                        <i class="fa-solid fa-file-excel me-2"></i> Excel
                                    </button>
                                    <button class="btn btn-primary rounded-pill px-4 shadow-sm" onclick="guardarAsistencia()">
                                        <i class="fa-solid fa-save me-2"></i> Guardar
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-6">
                            <div class="p-3 rounded bg-success bg-opacity-10 border border-success d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-success text-uppercase fw-bold">Presentes</small>
                                    <h3 class="mb-0 fw-bold text-success" id="count-presentes"><?php echo count($lista_alumnos); ?></h3>
                                </div>
                                <i class="fa-solid fa-user-check fa-2x text-success opacity-50"></i>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded bg-danger bg-opacity-10 border border-danger d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-danger text-uppercase fw-bold">Faltas</small>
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
                                        <th class="text-center pe-4" style="width: 200px;">Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($lista_alumnos)): ?>
                                        <?php foreach ($lista_alumnos as $alumno): ?>
                                            <tr data-id-alumno="<?php echo $alumno['id_usuario']; ?>">
                                                <td class="ps-4">
                                                    <div class="d-flex align-items-center">
                                                        <div class="bg-light rounded-circle border d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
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
                                                            style="width: 3.5rem; height: 1.7rem; cursor: pointer;"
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
                                            <td colspan="2" class="text-center py-5">No hay alumnos.</td>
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
                        <div class="card-body p-3">
                            <div class="row align-items-end g-3">
                                <div class="col-6 col-md-2">
                                    <label class="form-label small fw-bold mb-1" for="rangoInicio">Desde</label>
                                    <input type="date" id="rangoInicio" class="form-control" value="<?php echo date('Y-m-01'); ?>">
                                </div>
                                <div class="col-6 col-md-2">
                                    <label class="form-label small fw-bold mb-1" for="rangoFin">Hasta</label>
                                    <input type="date" id="rangoFin" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                                </div>
                                <div class="col-12 col-md-8 text-md-end">
                                    <button class="btn btn-outline-primary rounded-pill px-3 me-1" onclick="cargarRangoAsistencia()">
                                        <i class="fa-solid fa-magnifying-glass me-2"></i> Ver
                                    </button>
                                    <button id="btnImprimirRango" class="btn btn-outline-secondary rounded-pill px-3 me-1" onclick="imprimirRango()" disabled>
                                        <i class="fa-solid fa-print me-2"></i> Imprimir
                                    </button>
                                    <button id="btnExcelRango" class="btn btn-success rounded-pill px-3 me-1" onclick="exportarExcelRango()" disabled>
                                        <i class="fa-solid fa-file-excel me-2"></i> Excel
                                    </button>
                                    <button id="btnGuardarRango" class="btn btn-primary rounded-pill px-3" onclick="guardarRango()" disabled>
                                        <i class="fa-solid fa-save me-2"></i> Guardar cambios
                                    </button>
                                </div>
                            </div>
                            <div class="small text-muted mt-3">
                                <i class="fa-solid fa-circle-info me-1"></i>
                                Se muestran los días que tienen asistencia registrada. Haz clic en una celda para cambiarla entre
                                <i class="fa-solid fa-check text-success"></i> presente y <i class="fa-solid fa-xmark text-danger"></i> falta.
                                Para registrar un día nuevo usa la vista "Por día".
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

                <!-- Al final de grupo_detalle.php, justo después de profesor_grupo.js: -->
                <!-- <script src="../../assets/js/asistencia_rango.js"></script> -->

            </div>
            <!-- Seccion Calificaciones -->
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
            <!-- Seccion anuncios -->
            <div id="sec-anuncios" class="seccion-contenido d-none">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">Tablón de Anuncios</h5>
                    <button class="btn btn-info text-white rounded-pill px-4 shadow-sm" onclick="abrirModalAnuncio()">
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
                                                <button class="btn btn-link text-muted p-0" data-bs-toggle="dropdown">
                                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end border-0 shadow">
                                                    <li><a class="dropdown-item text-danger" href="#" onclick="eliminarAnuncio(<?php echo $anuncio['id']; ?>)">Eliminar</a></li>
                                                </ul>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mb-3">
                                            <i class="fa-regular fa-clock me-1"></i> Publicado: <?php echo date('d M Y, h:i A', strtotime($anuncio['fecha_publicacion'])); ?>
                                        </small>
                                        <p class="text-secondary mb-0" style="white-space: pre-line;">
                                            <?php echo htmlspecialchars($anuncio['descripcion']); ?>
                                        </p>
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
        </div>
    </div>
</div>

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

<div class="modal fade" id="modalAnuncioClase" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold text-info"><i class="fa-solid fa-bullhorn me-2"></i> Nuevo Aviso</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="formAnuncioClase">
                    <input type="hidden" name="accion" value="crear">
                    <input type="hidden" name="id_clase" value="<?php echo $id_clase; ?>">

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Título del Aviso</label>
                        <input type="text" class="form-control bg-light" name="titulo" placeholder="Ej. Material para mañana..." required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Mensaje</label>
                        <textarea class="form-control bg-light" name="mensaje" rows="4" placeholder="Escribe el mensaje para el grupo..." required></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-info text-white rounded-pill px-4 shadow-sm" onclick="guardarAnuncioClase()">
                    <i class="fa-solid fa-paper-plane me-2"></i> Publicar
                </button>
            </div>
        </div>
    </div>
</div>

<script src="../../assets/js/profesor_grupo.js"></script>
<?php include '../layouts/footer.php'; ?>