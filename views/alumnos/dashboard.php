<?php
// views/alumnos/dashboard.php

// 1. CONEXIÓN AL CONTROLADOR REAL (MANTENEMOS TU ORDEN EXACTO)
require_once '../../controller/AlumnoDashboardController.php';

require_once '../../controller/SecurityReinscripcion.php';
verificarReinscripcion();

include '../layouts/header.php';
include '../layouts/sidebar.php';
include '../layouts/navbar.php';

// Asegúrate de tener tus requires de sesión y header aquí arriba...
require_once '../../config/db.php'; 

$database = new Database();
$conn = $database->getConnection();

// Consultar el ciclo escolar vigente desde la configuración global
$stmtCiclo = $conn->prepare("SELECT valor FROM configuracion_sistema WHERE parametro = 'ciclo_actual'");
$stmtCiclo->execute();
$ciclo_actual = $stmtCiclo->fetchColumn();

$id_alumno = $_SESSION['id_usuario'];

// ========================================================================
// 2. OBTENER GRADO, GRUPO Y TURNO PARA LÓGICA DE WHATSAPP
// ========================================================================
$stmtGrupo = $conn->prepare("
    SELECT gr.nombre_grado, g.nombre_grupo, g.turno 
    FROM usuarios u
    LEFT JOIN grupos g ON u.id_grupo = g.id_grupo
    LEFT JOIN grados gr ON g.id_grado = gr.id_grado
    WHERE u.id_usuario = :id
");
$stmtGrupo->execute([':id' => $id_alumno]);
$info_alumno = $stmtGrupo->fetch(PDO::FETCH_ASSOC);

$grado_alumno = $info_alumno['nombre_grado'] ?? null;
$grupo_alumno = strtoupper($info_alumno['nombre_grupo'] ?? '');
$turno_alumno = $info_alumno['turno'] ?? '';

$enlace_whatsapp = "";
$mostrar_whatsapp = false;

if ($grado_alumno == '1') {
    $turno_normalizado = (stripos($turno_alumno, 'Matutino') !== false || stripos($turno_alumno, 'M') === 0) ? 'Matutino' : 'Vespertino';

    $enlaces_whatsapp = [
        'Matutino' => [
            'A' => 'https://chat.whatsapp.com/FrPUUjMNk7c6OzippkKkIr',
            'B' => 'https://chat.whatsapp.com/DCuoDqAs5CBBw61HZBrSY5',
            'C' => 'https://chat.whatsapp.com/BeVTtgjG4u9CejwoYb0NR7',
            'D' => 'https://chat.whatsapp.com/CFMeB3MqdNEJHnk1EsFeSC'
        ],
        'Vespertino' => [
            'A' => 'https://chat.whatsapp.com/G5dVUVgWBQ8EUOAeN5L4t9',
            'B' => 'https://chat.whatsapp.com/FyIPGiqJeumKLoCwV5JOqh'
        ]
    ];

    if (isset($enlaces_whatsapp[$turno_normalizado][$grupo_alumno])) {
        $enlace_whatsapp = $enlaces_whatsapp[$turno_normalizado][$grupo_alumno];
        $mostrar_whatsapp = true;
    }
}
// ========================================================================

// 3. Verificamos si ya está inscrito
$stmtRe = $conn->prepare("SELECT id_reinscripcion FROM reinscripciones WHERE id_alumno = :id AND ciclo_escolar = :ciclo LIMIT 1");
$stmtRe->execute([':id' => $id_alumno, ':ciclo' => $ciclo_actual]);
$esta_inscrito = $stmtRe->fetch(PDO::FETCH_ASSOC);

// 4. TRAEMOS LAS FECHAS (UNIFICADO Y SEGURO USANDO TU BUCLE WHILE)
$stmtConf = $conn->prepare("SELECT parametro, valor FROM configuracion_sistema WHERE parametro IN ('fecha_inicio', 'fecha_fin')");
$stmtConf->execute();
$conf = [];
while ($row = $stmtConf->fetch(PDO::FETCH_ASSOC)) {
    $conf[$row['parametro']] = $row['valor'];
}

$fecha_inicio = $conf['fecha_inicio'] ?? '2026-01-01';
$fecha_fin = $conf['fecha_fin'] ?? '2026-12-31';

// Evaluamos si HOY estamos dentro del periodo vigente de la BD
$hoy = date('Y-m-d');
$periodo_vigente = ($hoy >= $fecha_inicio && $hoy <= $fecha_fin);

?>

<div class="container-fluid fade-in-anim">

    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="fw-bold mb-0">Mis Clases</h2>
            <p class="text-muted mb-0">Bienvenido a tu panel de estudiante.</p>
        </div>
        <div class="text-end">
            <span class="badge bg-light text-dark border p-2">
                <i class="fa-solid fa-calendar-day me-1"></i> <?php echo date('d M, Y'); ?>
            </span>
        </div>
    </div>

    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">

        <?php if (!empty($mis_clases)): ?>
            <?php foreach ($mis_clases as $clase): ?>
                <div class="col">
                    <div class="card h-100 group-card shadow-sm hover-shadow transition-all">

                        <div class="card-header-line bg-<?php echo $clase['color']; ?>"></div>

                        <div class="card-body p-4">
                            <a href="tareas.php?id_clase=<?php echo $clase['id']; ?>" class="text-decoration-none text-dark">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="icon-container bg-<?php echo $clase['color']; ?> bg-opacity-10 rounded-circle text-<?php echo $clase['color']; ?> me-3">
                                        <i class="fa-solid <?php echo $clase['icono']; ?> fa-2x"></i>
                                    </div>
                                    <div>
                                        <h4 class="card-title fw-bold mb-0"><?php echo htmlspecialchars($clase['materia']); ?></h4>
                                        <small class="text-muted">Prof. <?php echo htmlspecialchars($clase['profesor']); ?></small>
                                    </div>
                                </div>

                                <div class="mt-3">
                                    <?php if ($clase['tareas_pendientes'] > 0): ?>
                                        <div class="d-flex align-items-center text-danger fw-bold small animate-pulse">
                                            <div class="bg-danger rounded-circle me-2" style="width: 8px; height: 8px;"></div>
                                            <?php echo $clase['tareas_pendientes']; ?> Tareas pendientes
                                        </div>
                                    <?php else: ?>
                                        <div class="d-flex align-items-center text-success small">
                                            <i class="fa-solid fa-check-circle me-2"></i> Estás al día
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </a>
                        </div>

                        <div class="card-footer bg-white border-top-0 pt-0 pb-3 text-end">
                            <a href="tareas.php?id_clase=<?php echo $clase['id']; ?>" class="btn btn-sm btn-outline-<?php echo ($clase['color'] == 'dark' ? 'secondary' : $clase['color']); ?> rounded-pill px-3 fw-bold">
                                Ver Actividades <i class="fa-solid fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

        <?php else: ?>
            <div class="col-12 text-center py-5">
                <i class="fa-solid fa-school-circle-xmark fa-3x text-muted opacity-25 mb-3"></i>
                <h4>No tienes clases asignadas.</h4>
                <p class="text-muted">Parece que no estás inscrito en ningún grupo. Contacta a control escolar.</p>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php if ($esta_inscrito && $periodo_vigente): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            
            // Construimos el HTML base del SweetAlert
            let modalHtml = `
                Tu registro para el ciclo escolar 2026-2027 está guardado de forma segura.<br><br>
                Por favor, imprime tu solicitud y entrégala en la secundaria el<br> 
                <strong class="text-primary fs-5"> 27 O 28 DE AGOSTO DE 2026 </strong>.<br><br>
                
                <!-- CAJA DEL HISTORIAL MÉDICO -->
                <div class="p-3 rounded-3 text-start shadow-sm mb-3" style="background-color: #f8f9fa; border-left: 4px solid #0dcaf0;">
                    <h6 class="fw-bold text-dark mb-1"><i class="fa-solid fa-file-medical text-info me-2"></i>Historial Médico (Obligatorio)</h6>
                    <p class="text-muted small mb-3">Descarga, imprime y llena este documento a mano. Deberás entregarlo físicamente junto con tu solicitud principal.</p>
                    <div class="text-center">
                        <a href="../../uploads/formatos/HISTORIAL_MED.pdf" target="_blank" download class="btn btn-outline-info rounded-pill px-4 fw-bold w-100">
                            <i class="fa-solid fa-download me-1"></i> Descargar Historial Médico
                        </a>
                    </div>
                </div>
            `;

            // Si el alumno es de 1er Grado, le pegamos la caja de WhatsApp al HTML dinámicamente
            <?php if ($mostrar_whatsapp): ?>
                modalHtml += `
                    <div class="p-4 rounded-3 text-start shadow-sm mb-2" style="background-color: #f0fdf4; border: 1px dashed #25D366;">
                        <h5 class="fw-bold text-dark mb-1"><i class="fa-brands fa-whatsapp text-success fs-4 me-2"></i>¡Únete a tu grupo de avisos!</h5>
                        <p class="text-muted small mb-3">Exclusivo para alumnos y tutores de <strong>1° "<?php echo htmlspecialchars($grupo_alumno); ?>" <?php echo htmlspecialchars($turno_normalizado); ?></strong></p>
                        
                        <div class="text-center">
                            <a href="<?php echo htmlspecialchars($enlace_whatsapp); ?>" target="_blank" class="btn rounded-pill px-4 py-2 text-white shadow-sm fw-bold w-100" style="background-color: #25D366; border: none; font-size: 1.1rem;">
                                Unirme al Grupo Oficial
                            </a>
                        </div>
                    </div>
                `;
            <?php endif; ?>

            Swal.fire({
                title: '¡Inscripción Completada!',
                width: '600px', // Lo hacemos un poco más ancho
                html: modalHtml,
                icon: 'success',
                showCancelButton: true,
                confirmButtonText: '<i class="fas fa-print"></i> Imprimir Solicitud',
                cancelButtonText: 'Cerrar',
                confirmButtonColor: '#0d6efd', // Azul para el PDF principal
                cancelButtonColor: '#6c757d'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Generando PDF...',
                        text: 'Espera un momento, estamos preparando tu documento.',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();

                            fetch('../../controller/GenerarPdfController.php')
                                .then(response => {
                                    if (!response.ok) {
                                        throw new Error("Error en el servidor al generar el PDF");
                                    }

                                    let filename = "Solicitud.pdf"; 
                                    const disposition = response.headers.get('Content-Disposition');

                                    if (disposition && disposition.indexOf('filename=') !== -1) {
                                        let matches = /filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/.exec(disposition);
                                        if (matches != null && matches[1]) {
                                            filename = matches[1].replace(/['"]/g, '');
                                        }
                                    }

                                    return response.blob().then(blob => ({
                                        blob,
                                        filename
                                    }));
                                })
                                .then(({ blob, filename }) => {
                                    const url = window.URL.createObjectURL(blob);
                                    const a = document.createElement('a');
                                    a.style.display = 'none';
                                    a.href = url;
                                    a.download = filename; 

                                    document.body.appendChild(a);
                                    a.click();
                                    window.URL.revokeObjectURL(url);
                                    document.body.removeChild(a);

                                    Swal.close();
                                    Swal.fire({
                                        icon: 'success',
                                        title: '¡Descarga Completa!',
                                        text: 'Tu solicitud está lista.',
                                        timer: 2000,
                                        showConfirmButton: false
                                    });
                                })
                                .catch(error => {
                                    console.error('Error:', error);
                                    Swal.fire('Error', 'Hubo un problema al generar tu solicitud.', 'error');
                                });
                        }
                    });
                }
            });
        });
    </script>
<?php endif; ?>

<?php include '../layouts/footer.php'; ?>