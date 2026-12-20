<?php
require_once __DIR__ . '/../../config/seguridad.php';
session_start();

// ======================================================================
// REVISIÓN DE PERMISOS DE ACCESO (SOLO ADMINISTRADORES)
// ======================================================================
if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 1) {
    header("Location: ../../login.php");
    exit();
}
// ======================================================================

require_once '../../config/db.php';

$db = new Database();
$conn = $db->getConnection();

$mensaje = "";

// 1. PROCESAR EL FORMULARIO CUANDO SE ENVÍA
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Sanitización básica
    $nombre = strtoupper(trim($_POST['nombre']));
    $ap_paterno = strtoupper(trim($_POST['paterno']));
    $ap_materno = strtoupper(trim($_POST['materno']));
    $curp = strtoupper(trim($_POST['curp']));
    $folio = strtoupper(trim($_POST['folio_said']));
    $anio_ingreso = $_POST['anio_ingreso'];
    $id_grupo = $_POST['id_grupo'];

    // Lógica de contraseña: Si hay folio usa el folio, si no, usa la CURP
    $texto_password = !empty($folio) ? $folio : $curp;

    // ¡CRÍTICO!: Encriptamos la contraseña para que tu login la acepte
    $password_hash = password_hash($texto_password, PASSWORD_DEFAULT);

    try {
        // Agregamos todas las columnas necesarias que usa tu modelo Usuario.php
        $sql = "INSERT INTO usuarios 
                (nombre, apellido_paterno, apellido_materno, identificador, password, id_rol, estado_inscripcion, anio_ingreso, id_grupo) 
                VALUES 
                (:nombre, :paterno, :materno, :identificador, :password, '3', 'Pausado', :anio, :grupo)";

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':nombre'        => $nombre,
            ':paterno'       => $ap_paterno,
            ':materno'       => $ap_materno,
            ':identificador' => $curp, // Asumiendo que tu sistema usa la CURP para iniciar sesión
            ':password'      => $password_hash, // Se guarda encriptada
            ':anio'          => $anio_ingreso,
            ':grupo'         => $id_grupo
        ]);

        $nombre_completo = "$nombre $ap_paterno $ap_materno";
        $mensaje = "<div class='alert alert-success alert-dismissible fade show shadow-sm border-0 fw-bold' role='alert'>
                        <i class='fa-solid fa-check-circle fs-5 me-2 align-middle'></i> 
                        ¡Alumno <strong>$nombre_completo</strong> registrado con éxito! Ya puede iniciar sesión.
                        <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                    </div>";
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            $mensaje = "<div class='alert alert-danger alert-dismissible fade show shadow-sm border-0' role='alert'>
                            <i class='fa-solid fa-triangle-exclamation fs-5 me-2 align-middle'></i> 
                            <strong>Error:</strong> La CURP o el Folio ya existen en el sistema.
                            <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                        </div>";
        } else {
            $mensaje = "<div class='alert alert-danger shadow-sm border-0'><i class='fa-solid fa-bug me-2'></i>Error de BD: " . $e->getMessage() . "</div>";
        }
    }
}

// 2. OBTENER LOS GRUPOS PARA EL SELECT
$stmtGrupos = $conn->query("
    SELECT g.id_grupo, gr.nombre_grado, g.nombre_grupo, g.turno 
    FROM grupos g 
    JOIN grados gr ON g.id_grado = gr.id_grado 
    ORDER BY gr.nombre_grado, g.nombre_grupo, g.turno
");
$grupos = $stmtGrupos->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Registro Express - Alumnos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>

<style>
    body {
        background: linear-gradient(135deg, #bbdef4 0%, #d9b8f3 100%);
        font-family: 'Inter', sans-serif;
        min-height: 100vh;
        display: flex;
        align-items: center;
    }

    .form-control,
    .form-select {
        padding: 0.75rem 1rem;
        border-radius: 0.5rem;
        border: 1px solid #454646;
        background-color: #f8f9fa;
        transition: all 0.3s ease;
    }

    .form-control:focus,
    .form-select:focus {
        background-color: #ffffff;
        border-color: #0d6efd;
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.15);
    }

    .form-label {
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #495057;
        margin-bottom: 0.3rem;
    }

    .card {
        backdrop-filter: blur(10px);
        background-color: rgba(255, 255, 255, 0.95);
    }

    .btn-custom-hover {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .btn-custom-hover:hover {
        transform: translateY(-2px);
        box-shadow: 0 .5rem 1rem rgba(0, 0, 0, .15) !important;
    }

    .header-gradient {
        background: linear-gradient(90deg, #0d6efd 0%, #0a58ca 100%);
    }

    .fade-in-up {
        animation: fadeInUp 0.6s ease-out forwards;
    }

    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>

<body class="py-5">

    <div class="container fade-in-up" style="max-width: 850px;">
        <div class="card shadow-lg border-0 rounded-4 overflow-hidden">
            <div class="card-header header-gradient text-white text-center py-4 border-0">
                <h4 class="mb-1 fw-bold"><i class="fa-solid fa-bolt text-warning me-2"></i> Registro Rápido (1 a 1)</h4>
                <small>Nuevos ingresos o lugares</small>
            </div>
            <div class="card-body p-4 p-md-5">

                <?php echo $mensaje; ?>

                <h5 class="text-primary border-bottom pb-2 mb-4">
                    <i class="fa-regular fa-id-card me-2"></i> Datos Personales
                </h5>

                <form method="POST" action="">
                    <div class="row g-4 mb-4">
                        <!-- DATOS PERSONALES -->
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Nombre(s)</label>
                            <input type="text" name="nombre" class="form-control text-uppercase" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Paterno</label>
                            <input type="text" name="paterno" class="form-control text-uppercase" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Materno</label>
                            <input type="text" name="materno" class="form-control text-uppercase" required>
                        </div>

                        <!-- IDENTIFICADORES -->
                        <div class="row g-4 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-bold"><i class="fa-solid fa-fingerprint text-muted me-1"></i>CURP (Usuario)</label>
                                <input type="text" name="curp" class="form-control text-uppercase" maxlength="18" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold"><i class="fa-solid fa-key text-muted me-1"></i>Folio SAID o CURP (Contraseña, DEJAR VACIO SI ES CURP)</label>
                                <input type="text" name="folio_said" class="form-control text-uppercase">
                            </div>
                        </div>

                        <!-- LÓGICA DE CONTROL ESCOLAR -->
                        <h5 class="text-primary border-bottom pb-2 mb-4 mt-5">
                            <i class="fa-solid fa-school me-2"></i> Asignación Escolar
                        </h5>
                        <div class="row g-4">
                            <div class="col-md-7">
                                <label class="form-label fw-bold text-primary">Asignar Grupo Definitivo</label>
                                <select name="id_grupo" class="form-select" required>
                                    <option value="" disabled selected>Selecciona un grado y grupo...</option>

                                    <?php foreach ($grupos as $g): ?>
                                        <!-- El 'value' manda el ID numérico a la BD, pero en pantalla ves el texto bonito -->
                                        <option value="<?php echo $g['id_grupo']; ?>">
                                            <?php echo $g['nombre_grado']; ?>° "<?php echo $g['nombre_grupo']; ?>" - <?php echo $g['turno']; ?>
                                        </option>
                                    <?php endforeach; ?>

                                </select>

                                <small class="text-muted">El alumno será colocado directamente en este grupo.</small>
                            </div>

                            <div class="col-md-5">
                                <label class="form-label fw-bold text-primary">Ciclo escolar</label>
                                <select name="anio_ingreso" class="form-select" required>
                                    <option value="2026" selected>2026</option>
                                    <option value="2025">2025</option>
                                </select>
                                <small class="text-muted">Déjalo en 2026 para alumnos nuevos de cualquier grado.</small>
                            </div>
                        </div>

                        <hr class="my-5 border-secondary opacity-25">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                            <button type="submit" class="btn btn-primary rounded-pill px-5 py-2 shadow btn-custom-hover w-100 w-md-auto fw-bold fw-semibold">
                                <i class="fa-solid fa-save me-2"></i> Registrar Alumno
                            </button>
                            <button class="btn btn-info rounded-pill px-5 py-2 shadow btn-custom-hover w-100 w-md-auto fw-bold" onclick="window.location.href='../admin/usuarios.php'">
                                <i class="fa-solid fa-arrow-left"></i> REGRESAR
                            </button>

                        </div>
                </form>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>