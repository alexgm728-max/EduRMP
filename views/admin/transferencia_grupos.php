<?php
require_once __DIR__ . '/../../config/seguridad.php';
// views/admin/transferencia_grupos.php
session_start();

// Validar que sea administrador
if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 1) {
    header("Location: ../../login.php"); 
    exit();
}

// 1. CONEXIÓN ÚNICA A LA BASE DE DATOS
require_once '../../config/db.php';
$db = new Database();
$conn = $db->getConnection();

// Consulta para traer los grupos
$stmtGrupos = $conn->query("
    SELECT g.id_grupo, gr.nombre_grado, g.nombre_grupo, g.turno 
    FROM grupos g 
    JOIN grados gr ON g.id_grado = gr.id_grado 
    ORDER BY g.turno ASC, gr.nombre_grado ASC, g.nombre_grupo ASC
");
$grupos = $stmtGrupos->fetchAll(PDO::FETCH_ASSOC);

$grupos_matutino = [];
$grupos_vespertino = [];

foreach ($grupos as $g) {
    if (stripos($g['turno'], 'Matutino') !== false || stripos($g['turno'], 'M') === 0) {
        $grupos_matutino[] = $g;
    } else {
        $grupos_vespertino[] = $g;
    }
}

// INCLUIR LAYOUTS (Para que se vea integrado en tu panel)
include '../layouts/header.php';
include '../layouts/sidebar.php';
include '../layouts/navbar.php';
?>

<!-- Estilos extra para animaciones suaves -->
<style>
    .fade-in-box {
        animation: fadeIn 0.4s ease-in-out;
    }
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .custom-card-header {
        background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
    }
</style>

<div class="container-fluid px-4 py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-lg-8 col-xl-7">
            
            <div class="card shadow-lg border-0 rounded-4 overflow-hidden">
                <!-- ENCABEZADO ELEGANTE -->
                <div class="card-header custom-card-header text-white text-center py-4">
                    <h3 class="mb-1 fw-bold"><i class="fa-solid fa-people-arrows me-2"></i> Transferencia de Alumnos</h3>
                    <p class="mb-0 text-white-50 small">Módulo seguro para cambio de grupo y turno</p>
                </div>
                
                <div class="card-body p-5">
                    <form id="formTransferencia" method="POST" action="../../controller/TransferenciaController.php">
                        
                        <!-- SECCIÓN 1: BÚSQUEDA -->
                        <div class="mb-5">
                            <h5 class="fw-bold text-dark mb-3">
                                <span class="badge bg-primary rounded-pill me-2">1</span> Buscar Estudiante
                            </h5>
                            
                            <div class="input-group input-group-lg shadow-sm mb-3">
                                <span class="input-group-text bg-light border-end-0 text-muted">
                                    <i class="fa-solid fa-id-card"></i>
                                </span>
                                <input type="text" name="identificador_alumno" id="identificador_alumno" class="form-control border-start-0 text-uppercase" placeholder="Ingresa la CURP o Folio SAID..." required>
                                <button type="button" class="btn btn-primary px-4 fw-bold" id="btnBuscarAlumno">
                                    <i class="fa-solid fa-magnifying-glass me-1"></i> Verificar
                                </button>
                            </div>
                            
                            <!-- CAJA DE RESULTADO MAGICA -->
                            <div id="infoAlumnoInfo" class="alert d-none p-3 mb-0 rounded-3 border-0 shadow-sm fade-in-box">
                                <div class="d-flex align-items-center">
                                    <div class="fs-1 me-3" id="icono_resultado"></div>
                                    <div>
                                        <h5 class="mb-1 fw-bold" id="nombre_alumno_res">---</h5>
                                        <p class="mb-0 text-muted" id="grupo_actual_res">---</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr class="text-muted opacity-25 mb-4">

                        <!-- SECCIÓN 2: DESTINO -->
                        <div class="mb-4">
                            <h5 class="fw-bold text-dark mb-3">
                                <span class="badge bg-success rounded-pill me-2">2</span> Nuevo Destino
                            </h5>
                            <select name="id_nuevo_grupo" class="form-select form-select-lg shadow-sm border-0 bg-light" required>
                                <option value="" disabled selected>Selecciona el nuevo grado, grupo y turno...</option>
                                
                                <optgroup label="☀️ TURNO MATUTINO">
                                    <?php foreach($grupos_matutino as $g): ?>
                                        <option value="<?php echo $g['id_grupo']; ?>">
                                            <?php echo $g['nombre_grado']; ?>° "<?php echo $g['nombre_grupo']; ?>"
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>

                                <optgroup label="🌙 TURNO VESPERTINO">
                                    <?php foreach($grupos_vespertino as $g): ?>
                                        <option value="<?php echo $g['id_grupo']; ?>">
                                            <?php echo $g['nombre_grado']; ?>° "<?php echo $g['nombre_grupo']; ?>"
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            </select>
                        </div>

                        <!-- AVISO LEGAL / INFO -->
                        <div class="alert alert-warning bg-warning bg-opacity-10 border-warning border-start border-4 d-flex align-items-center p-3 mb-4">
                            <i class="fa-solid fa-triangle-exclamation text-warning fs-4 me-3"></i>
                            <div class="small text-dark">
                                Al ejecutar esta acción, el alumno será desvinculado inmediatamente de su grupo actual. Sus accesos y vistas se actualizarán al nuevo grupo.
                            </div>
                        </div>

                        <!-- BOTÓN DE ACCIÓN -->
                        <div class="text-end mt-4">
                            <button type="submit" class="btn btn-warning btn-lg px-5 fw-bold shadow-sm rounded-pill hover-shadow">
                                Ejecutar Transferencia <i class="fa-solid fa-arrow-right-arrow-left ms-2"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include '../layouts/footer.php'; ?>
<!-- SCRIPT MAGICO -->
<script>
document.getElementById('btnBuscarAlumno').addEventListener('click', function() {
    let identificador = document.getElementById('identificador_alumno').value;
    let cajaInfo = document.getElementById('infoAlumnoInfo');
    let iconoRes = document.getElementById('icono_resultado');
    
    if(identificador.trim() === '') {
        Swal.fire('Atención', 'Por favor ingresa una CURP o Folio SAID válida.', 'warning');
        return;
    }

    let originalBtnText = this.innerHTML;
    this.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Buscando...';
    this.disabled = true;

    let formData = new FormData();
    formData.append('identificador', identificador);

    // AQUÍ ESTÁ EL FETCH DE REGRESO (Sin la línea problemática)
    fetch('../../controller/buscar_alumno_ajax.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        this.innerHTML = originalBtnText;
        this.disabled = false;
        cajaInfo.classList.remove('d-none'); 

        // Limpiamos las clases de fondo primero
        cajaInfo.className = "alert p-3 mb-0 rounded-3 shadow-sm fade-in-box text-dark"; 

        if (data.status === 'success') {
            cajaInfo.classList.add('bg-success', 'bg-opacity-10', 'border-success', 'border-start', 'border-4');
            iconoRes.innerHTML = '<i class="fa-solid fa-circle-check text-success"></i>';
            document.getElementById('nombre_alumno_res').innerText = data.nombre;
            document.getElementById('grupo_actual_res').innerHTML = 'Grupo actual: <strong class="text-success">' + data.grupo_actual + '</strong>';
        } else {
            cajaInfo.classList.add('bg-danger', 'bg-opacity-10', 'border-danger', 'border-start', 'border-4');
            iconoRes.innerHTML = '<i class="fa-solid fa-circle-xmark text-danger"></i>';
            document.getElementById('nombre_alumno_res').innerText = "Alumno no encontrado";
            document.getElementById('grupo_actual_res').innerText = data.message;
        }
    })
    .catch(error => {
        console.error('Error crítico:', error);
        this.innerHTML = originalBtnText;
        this.disabled = false;
        Swal.fire('Error de conexión', 'No se pudo contactar al servidor. Revisa la consola.', 'error');
    });
});

// ESCUCHAR EL MENSAJE DE ÉXITO DESDE EL CONTROLADOR
<?php if(isset($_GET['status']) && $_GET['status'] == 'success' && isset($_GET['nombre'])): ?>
    document.addEventListener("DOMContentLoaded", function() {
        Swal.fire({
            icon: 'success',
            title: '¡Transferencia Exitosa!',
            html: 'El alumno <strong><?php echo htmlspecialchars($_GET['nombre']); ?></strong> ha sido asignado a su nuevo grupo correctamente.',
            confirmButtonColor: '#0d6efd',
            confirmButtonText: 'Entendido'
        });
        
        // Limpiar la URL para que no vuelva a salir la alerta si recargan la página
        window.history.replaceState(null, null, window.location.pathname);
    });
<?php endif; ?>
</script>