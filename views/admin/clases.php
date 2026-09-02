<?php
// views/admin/clases.php
require_once '../../controller/AdminUsuariosController.php';

// Modelos necesarios
require_once '../../models/Clase.php';
require_once '../../models/Usuario.php'; 

// 1. Instanciar Modelos
$claseModel = new Clase();
$usuarioModel = new Usuario();

// 2. Obtener Datos (CORREGIDO: Nombres de variables coinciden con el HTML)
$materias = $claseModel->obtenerMaterias(); 
$profesores = $usuarioModel->obtenerPorRol(2); 
$grupos = $usuarioModel->obtenerGrupos(); 

// 3. Obtener Clases Existentes
$admin_clases = $claseModel->obtenerTodas();

include '../layouts/header.php';
include '../layouts/sidebar.php';
include '../layouts/navbar.php';
?>

<div class="container-fluid fade-in-anim">

    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="fw-bold mb-0">Gestión de Clases</h2>
            <p class="text-muted mb-0">Asigna materias, grupos y docentes.</p>
        </div>
        <button class="btn btn-primary rounded-pill px-4 shadow-sm" onclick="abrirModalClase()">
            <i class="fa-solid fa-plus me-2"></i> Crear Clase
        </button>

    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <select class="form-select bg-white border-0 shadow-sm text-secondary" id="filtroGrado" onchange="filtrarClases()">
                <option value="">Todos los Grados</option>
                <option value="1">1° Grado</option>
                <option value="2">2° Grado</option>
                <option value="3">3° Grado</option>
            </select>
        </div>
        <div class="col-md-9">
            <div class="input-group shadow-sm">
                <span class="input-group-text bg-white border-0 ps-3"><i class="fa-solid fa-search text-muted"></i></span>
                <input type="text" class="form-control border-0" id="buscadorClases" onkeyup="filtrarClases()" placeholder="Buscar materia o profesor...">
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="tablaClases">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4">Materia</th>
                        <th>Grupo</th>
                        <th>Profesor Asignado</th>
                        <th class="text-center">Turno</th>
                        <th class="text-end pe-4">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($admin_clases)): ?>
                        <?php foreach ($admin_clases as $clase): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center">
                                        <div class="bg-primary bg-opacity-10 text-primary p-2 rounded me-3">
                                            <i class="fa-solid fa-book"></i>
                                        </div>
                                        <span class="fw-bold text-dark"><?php echo htmlspecialchars($clase['nombre_materia']); ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">
                                        <?php echo htmlspecialchars($clase['nombre_grado'] . '° "' . $clase['nombre_grupo'] . '"'); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <i class="fa-solid fa-user-tie text-muted me-2"></i>
                                        <?php echo htmlspecialchars($clase['nombre'] . ' ' . $clase['apellido_paterno']); ?>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge rounded-pill bg-secondary bg-opacity-10 text-secondary">
                                        <?php echo htmlspecialchars($clase['turno']); ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <button class="btn btn-outline-danger btn-sm rounded-circle border-0"
                                        onclick="eliminarClase(<?php echo $clase['id_clase']; ?>)">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <i class="fa-solid fa-chalkboard fa-3x text-muted opacity-25 mb-3"></i>
                                <p class="text-muted">No hay clases asignadas todavía.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalGestionClase" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold" id="modalTitulo">Asignar Clases</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">

                <div class="d-flex justify-content-center mb-4">
                    <div class="btn-group shadow-sm" role="group">
                        <button type="button" class="btn btn-outline-primary active px-4" id="btn-manual" onclick="cambiarModo('manual')">Manual</button>
                        <button type="button" class="btn btn-outline-success px-4" id="btn-excel" onclick="cambiarModo('excel')">Excel Masivo</button>
                    </div>
                </div>

                <form id="formClase" class="d-block">
                    <input type="hidden" name="accion" value="crear_manual">

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Materia</label>
                        <select class="form-select" name="id_materia" required>
                            <option value="">Seleccione una materia...</option>
                            <?php foreach ($materias as $m): ?>
                                <option value="<?php echo $m['id_materia']; ?>">
                                    <?php echo htmlspecialchars($m['nombre_materia']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Profesor Asignado</label>
                        <select class="form-select" name="id_profesor" required>
                            <option value="">Seleccione un profesor...</option>
                            <?php foreach ($profesores as $p): ?>
                                <option value="<?php echo $p['id_usuario']; ?>">
                                    <?php echo htmlspecialchars($p['nombre'] . ' ' . $p['apellido_paterno']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label class="form-label fw-bold small text-muted">Grupo</label>
                                <select class="form-select" name="id_grupo" required>
                                    <option value="">Seleccione grupo...</option>
                                    <?php foreach ($grupos as $g): ?>
                                        <option value="<?php echo $g['id_grupo']; ?>">
                                            <?php echo htmlspecialchars($g['nombre_grado'] . '° ' . $g['nombre_grupo'] . ' - ' . $g['turno']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label fw-bold small text-muted">Icono</label>
                                <select class="form-select" name="icono">
                                    <option value="fa-chalkboard">Pizarrón</option>
                                    <option value="fa-calculator">Calculadora</option>
                                    <option value="fa-flask">Matraz</option>
                                    <option value="fa-book">Libro</option>
                                    <option value="fa-globe">Mundo</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-muted">Color de Tarjeta</label>
                        <div class="d-flex gap-2">
                            <div class="form-check">
                                <input class="form-check-input bg-primary" type="radio" name="color" value="primary" checked>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input bg-success" type="radio" name="color" value="success">
                            </div>
                            <div class="form-check">
                                <input class="form-check-input bg-danger" type="radio" name="color" value="danger">
                            </div>
                            <div class="form-check">
                                <input class="form-check-input bg-warning" type="radio" name="color" value="warning">
                            </div>
                        </div>
                    </div>
                </form>

                <form id="form-excel-clases" class="d-none text-center" enctype="multipart/form-data">
                    <input type="hidden" name="accion" value="subir_excel_clases">

                    <div class="border-2 border-dashed border-success p-4 rounded bg-success bg-opacity-10 mb-3">
                        <i class="fa-solid fa-file-csv fa-3x text-success mb-2"></i>
                        <h6 class="fw-bold text-success">Carga Masiva de Clases</h6>
                        <p class="small text-muted mb-3">Asigna materias y grupos a tus profesores mediante CSV.</p>
                        <input type="file" name="archivo_csv" class="form-control" accept=".csv" required>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm dashed-border" onclick="descargarPlantillaClases()">
                            <i class="fa-solid fa-download me-2"></i> Descargar Plantilla
                        </button>
                    </div>
                </form>

            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary rounded-pill px-4 shadow-sm" onclick="guardarClase()">
                    <i class="fa-solid fa-save me-2"></i> Procesar
                </button>
            </div>
        </div>
    </div>
</div>

<script src="../../assets/js/admin_clases.js"></script>
<?php include '../layouts/footer.php'; ?>