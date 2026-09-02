<?php
// views/admin/reinscripciones.php
require_once '../../controller/AdminUsuariosController.php';
include '../layouts/header.php';
include '../layouts/sidebar.php';
include '../layouts/navbar.php';
?>

<div class="container-fluid  fade-in-anim">

<div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="fw-bold mb-0">Gestión de Reinscripciones</h2>
            <p class="text-muted mb-0">Asigna materias, grupos y docentes.</p>
        </div>
    </div>
    
    <!-- PANELES DE CONTROL ADMINISTRATIVO -->
    <div class="row g-4 mb-4">

        <!-- CONTROL DE CICLO ESCOLAR -->
        <div class="col-md-6">
            <div class="card shadow-sm h-100 border-top border-0 bg-white overflow-hidden">
                <div class="card-body">
                    <h5 class="fw-bold text-danger mb-3"><i class="fa-sharp fa-solid fa-school" style="color: rgb(220, 53, 69);"></i> Ciclo Escolar Actual</h5>
                    <!-- Este span se llenará con JS -->
                    <h3 class="fw-bold text-muted text-center mb-4" id="lblCicloActual">Cargando...</h3>

                    <button class="btn btn-danger btn-lg w-100" onclick="abrirModalCiclo()">
                        <i class="fas fa-calendar-times me-2"></i> Gestionar / Cerrar Ciclo
                    </button>
                </div>
            </div>
        </div>

        <!-- GENERADOR DE EXCEL MASIVO -->
        <div class="col-md-6">
            <div class="card shadow-sm h-100 border-top border-0 bg-white overflow-hidden">
                <div class="card-body">
                    <h5 class="fw-bold text-success mb-3"><i class="fas fa-file-excel"></i> Exportación de Datos</h5>
                    <p class="text-muted small">Genera la matriz de datos de los alumnos inscritos para el área administrativa.</p>

                    <button class="btn btn-success btn-lg w-100 mb-3" onclick="exportarExcel('masivo')">
                        <i class="fas fa-download me-2"></i> Descargar Excel Masivo (Todos)
                    </button>

                    <div class="input-group">
                        <select id="selectGrupoExportar" class="form-select">
                            <option value="">Selecciona un grupo específico...</option>
                            <!-- JS llenará los grupos -->
                        </select>
                        <button class="btn btn-outline-success px-4" onclick="exportarExcel('grupo')">
                            <i class="fas fa-filter"></i> Exportar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

<!-- BARRA DE FILTROS -->
 <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-bold text-secondary small"><i class="fa-solid fa-user" style="color: rgb(108, 117, 125);"></i> Buscar Alumno:</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control" id="filtroBuscar" placeholder="Nombre, apellido o CURP..." onkeyup="if(event.keyCode === 13) cargarTablaAlumnos()">
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold text-secondary small"><i class="fa-regular fa-clock me-1"></i> Turno:</label>
                    <select class="form-select" id="filtroTurno" onchange="cambiarTurno()">
                        <option value="">Ambos turnos</option>
                        <option value="Matutino">Matutino</option>
                        <option value="Vespertino">Vespertino</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold text-secondary small"><i class="fa-solid fa-layer-group me-1"></i>Grado y Grupo:</label>
                    <select class="form-select" id="filtroGrupo" onchange="cargarTablaAlumnos()">
                        <option value="">Todos los grupos</option>
                        <!-- JS llenará esto -->
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary w-100" onclick="cargarTablaAlumnos()">
                        <i class="fas fa-filter me-1"></i> Filtrar
                    </button>
                </div>
            </div>
        </div>
 </div>

    <!-- SÁBANA DE ALUMNOS -->
    <div class="card shadow-sm border-top border-0 bg-white overflow-hidden">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
            <h5 class="fw-bold m-0"><i class="fas fa-users text-primary"></i>  Sábana de Alumnos</h5>
            <button class="btn btn-sm btn-primary" onclick="cargarTablaAlumnos()"><i class="fas fa-sync-alt"></i> Actualizar</button>
        </div>
        <div class="card-body">
            

            <!-- TABLA -->
            <div class="table-responsive ">
                <table class="table table-hover align-middle" id="tablaReinscripciones">
                    <thead class="bg-light">
                        <tr>
                            <th class="text-center">CURP</th>
                            <th class="text-center">Nombre Completo</th>
                            <th class="text-center">Grado y Grupo</th>
                            <th class="text-center">Estado</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="bodyTablaAlumnos" class="text-center bg-white">
                        <tr>
                            <td colspan="5" class="text-center">Cargando datos...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../assets/js/admin_reinscripciones.js"></script>

<?php include '../layouts/footer.php'; ?>