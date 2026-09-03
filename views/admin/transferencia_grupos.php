<?php
// 1. CONEXIÓN ÚNICA A LA BASE DE DATOS
require_once '../../config/db.php';
$db = new Database();
$conn = $db->getConnection();

// Consulta para traer los grupos (Asegúrate de ejecutar esto antes del HTML)
$stmtGrupos = $conn->query("
    SELECT g.id_grupo, gr.nombre_grado, g.nombre_grupo, g.turno 
    FROM grupos g 
    JOIN grados gr ON g.id_grado = gr.id_grado 
    ORDER BY g.turno ASC, gr.nombre_grado ASC, g.nombre_grupo ASC
");
$grupos = $stmtGrupos->fetchAll(PDO::FETCH_ASSOC);

// Separamos los grupos por turno usando PHP para hacer el menú más limpio
$grupos_matutino = [];
$grupos_vespertino = [];

foreach ($grupos as $g) {
    if (stripos($g['turno'], 'Matutino') !== false || stripos($g['turno'], 'M') === 0) {
        $grupos_matutino[] = $g;
    } else {
        $grupos_vespertino[] = $g;
    }
}
?>

<div class="container mt-4" style="max-width: 800px;">
    <div class="card shadow-sm border-0 rounded-4">
        <div class="card-header bg-warning text-dark text-center py-3 rounded-top-4">
            <h4 class="mb-0"><i class="fa-solid fa-exchange-alt me-2"></i> Transferencia de Grupo y Turno</h4>
            <small>Mover a un alumno a un nuevo grupo o cambiarlo de turno de forma segura</small>
        </div>
        <div class="card-body p-4">
            <form id="formTransferencia" method="POST" action="../../controller/TransferenciaController.php">
                
                <div class="mb-4">
                    <label class="form-label fw-bold text-primary">1. Buscar Alumno (CURP o Folio SAID)</label>
                    <div class="input-group mb-2">
                        <span class="input-group-text"><i class="fa-solid fa-search"></i></span>
                        <input type="text" name="identificador_alumno" id="identificador_alumno" class="form-control text-uppercase" placeholder="Ingresa la CURP o Folio SAID" required>
                        <!-- NUEVO BOTÓN PARA VERIFICAR -->
                        <button type="button" class="btn btn-outline-primary" id="btnBuscarAlumno">Verificar</button>
                    </div>
                    
                    <!-- AQUÍ APARECERÁ EL NOMBRE DEL ALUMNO MÁGICAMENTE -->
                    <div id="infoAlumnoInfo" class="alert alert-secondary d-none p-2 mb-0">
                        <i class="fa-solid fa-user-graduate me-2"></i> 
                        Alumno: <strong id="nombre_alumno_res" class="text-dark">---</strong><br>
                        <small class="text-muted"><i class="fa-solid fa-school ms-1 me-1"></i> <span id="grupo_actual_res">---</span></small>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold text-success">2. Seleccionar Nuevo Destino (Grado, Grupo y Turno)</label>
                    <select name="id_nuevo_grupo" class="form-select form-select-lg" required>
                        <option value="" disabled selected>Elige el nuevo destino...</option>
                        
                        <!-- CATEGORÍA: TURNO MATUTINO -->
                        <optgroup label="☀️ TURNO MATUTINO">
                            <?php foreach($grupos_matutino as $g): ?>
                                <option value="<?php echo $g['id_grupo']; ?>">
                                    <?php echo $g['nombre_grado']; ?>° "<?php echo $g['nombre_grupo']; ?>"
                                </option>
                            <?php endforeach; ?>
                        </optgroup>

                        <!-- CATEGORÍA: TURNO VESPERTINO -->
                        <optgroup label="🌙 TURNO VESPERTINO">
                            <?php foreach($grupos_vespertino as $g): ?>
                                <option value="<?php echo $g['id_grupo']; ?>">
                                    <?php echo $g['nombre_grado']; ?>° "<?php echo $g['nombre_grupo']; ?>"
                                </option>
                            <?php endforeach; ?>
                        </optgroup>

                    </select>
                </div>

                <div class="alert alert-info small">
                    <i class="fa-solid fa-circle-info me-1"></i> Al transferir, el alumno conservará sus datos de reinscripción. Su "Dashboard" se actualizará automáticamente con su nuevo grupo y turno.
                </div>

                <div class="text-end mt-4">
                    <button type="submit" class="btn btn-warning btn-lg px-5 fw-bold">
                        <i class="fa-solid fa-random me-2"></i> Ejecutar Transferencia
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('btnBuscarAlumno').addEventListener('click', function() {
    let identificador = document.getElementById('identificador_alumno').value;
    let cajaInfo = document.getElementById('infoAlumnoInfo');
    
    if(identificador.trim() === '') {
        alert("Por favor escribe la CURP o Folio SAID");
        return;
    }

    // Le cambiamos el texto al botón para que sepa que está cargando
    this.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Buscando...';

    // Llamamos al archivo PHP que creaste
    let formData = new FormData();
    formData.append('identificador', identificador);

    fetch('../../controller/buscar_alumno_ajax.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        document.getElementById('btnBuscarAlumno').innerHTML = 'Verificar'; // Restauramos botón
        cajaInfo.classList.remove('d-none'); // Mostramos la caja

        if (data.status === 'success') {
            cajaInfo.classList.replace('alert-secondary', 'alert-success');
            cajaInfo.classList.replace('alert-danger', 'alert-success');
            document.getElementById('nombre_alumno_res').innerText = data.nombre;
            document.getElementById('grupo_actual_res').innerHTML = 'Grupo actual: <strong>' + data.grupo_actual + '</strong>';
        } else {
            cajaInfo.classList.replace('alert-secondary', 'alert-danger');
            cajaInfo.classList.replace('alert-success', 'alert-danger');
            document.getElementById('nombre_alumno_res').innerText = "❌ ERROR DE BÚSQUEDA";
            
            // MAGIA: Mostramos el mensaje de error REAL que nos manda PHP
            document.getElementById('grupo_actual_res').innerText = "Detalle: " + data.message;
        }
    })
    .catch(error => {
        console.error('Error crítico:', error);
        document.getElementById('btnBuscarAlumno').innerHTML = 'Verificar';
        alert("Error de conexión. Revisa la consola.");
    });
});
</script>