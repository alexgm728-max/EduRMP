<?php
require_once __DIR__ . '/../../config/seguridad.php';
// views/alumnos/wizard_reinscripcion.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../controller/SecurityReinscripcion.php';
verificarReinscripcion();

// 1. CONEXIÓN ÚNICA A LA BASE DE DATOS
require_once '../../config/db.php';
$db = new Database();
$conn = $db->getConnection();

$id_alumno = $_SESSION['id_usuario'];

// 2. OBTENER CICLO ACTUAL
$stmtCiclo = $conn->prepare("SELECT valor FROM configuracion_sistema WHERE parametro = 'ciclo_actual'");
$stmtCiclo->execute();
$ciclo_actual = $stmtCiclo->fetchColumn();

// 3. OBTENER DATOS BÁSICOS DEL ALUMNO Y SU ESTADO REAL
$stmtUser = $conn->prepare("
    SELECT u.nombre, u.apellido_paterno, u.apellido_materno, u.identificador AS curp, u.id_grupo, u.anio_ingreso, g.nombre_grado, gr.nombre_grupo, u.estado_inscripcion 
    FROM usuarios u
    LEFT JOIN grupos gr ON u.id_grupo = gr.id_grupo
    LEFT JOIN grados g ON gr.id_grado = g.id_grado
    WHERE u.id_usuario = :id
");
$stmtUser->execute([':id' => $id_alumno]);
$alumnoDB = $stmtUser->fetch(PDO::FETCH_ASSOC);

// Obtenemos el año en curso
$anio_actual = date('Y');

// Si el año en el que ingresó a la plataforma es igual al año en curso, es Nuevo Ingreso.
$es_nuevo_ingreso = ($alumnoDB['anio_ingreso'] == $anio_actual);

// Sincronizamos la sesión con la BD para que tus pruebas manuales funcionen
$_SESSION['estado_inscripcion'] = $alumnoDB['estado_inscripcion'];

// 4. BUSCAR SI YA TIENE UN REGISTRO PREVIO
$stmtReinscripcion = $conn->prepare("
    SELECT id_reinscripcion FROM reinscripciones 
    WHERE id_alumno = :id AND ciclo_escolar = :ciclo 
    ORDER BY id_reinscripcion DESC LIMIT 1
");
$stmtReinscripcion->execute([':id' => $id_alumno, ':ciclo' => $ciclo_actual]);
$reinscripcionDB = $stmtReinscripcion->fetch(PDO::FETCH_ASSOC);

// =========================================================================
// CORRECCIÓN DEL BUCLE INFINITO
// =========================================================================
// Solo lo mandamos de regreso al Dashboard si TIENE registro Y su estado es ACTIVO.
// Si lo pusiste en 'Pausado', el if se ignora y le permite ver el formulario.
if ($reinscripcionDB && $_SESSION['estado_inscripcion'] === 'Activo') {
    header("Location: dashboard.php?estado=ya_inscrito");
    exit();
}

// =========================================================================
// DIBUJAMOS LA PÁGINA
// =========================================================================
include '../layouts/header.php';
include '../layouts/sidebar.php';
include '../layouts/navbar.php';
?>
<style>
    /* Estilos enfocados en Accesibilidad y Gerontotecnología */
    .step {
        display: none;
    }

    .is-invalid {
        border: 2px solid #dc3545 !important;
    }

    .is-valid {
        border: 2px solid #198754 !important;
    }

    .step.active {
        display: block;
        animation: fadeIn 0.4s ease-in-out;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Textos muy claros y legibles */
    .form-label {
        font-weight: 800;
        font-size: 1.25rem;
        color: #1a1a1a;
        margin-bottom: 0.5rem;
    }

    .form-control-lg,
    .form-select-lg {
        font-size: 1.25rem;
        padding: 0.8rem 1rem;
        border: 2px solid #adb5bd;
        /* Borde más oscuro y visible */
        border-radius: 10px;
        color: #000;
    }

    .form-control-lg:focus,
    .form-select-lg:focus {
        border-color: #0d6efd;
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
    }

    /* Botones y Checkboxes grandes para fácil toque en móviles */
    .btn-wizard {
        font-size: 1.4rem;
        padding: 1rem 2rem;
        border-radius: 12px;
        font-weight: bold;
    }

    .check-lg {
        transform: scale(2);
        margin-right: 15px;
        cursor: pointer;
        accent-color: #0d6efd;
    }

    .form-check-label {
        font-size: 1.3rem;
        color: #1a1a1a;
        cursor: pointer;
        margin-top: 5px;
    }

    .card-paso {
        border-top: 6px solid #0d6efd;
        border-radius: 20px;
    }

    /* Cajas del resumen final */
    .resumen-caja {
        background: #f8f9fa;
        border-radius: 15px;
        padding: 20px;
        border: 2px solid #e9ecef;
        margin-bottom: 20px;
        font-size: 1.2rem;
        color: #333;
    }

    .resumen-titulo {
        font-size: 1.5rem;
        color: #0d6efd;
        font-weight: 800;
        border-bottom: 3px solid #0d6efd;
        padding-bottom: 10px;
        margin-bottom: 15px;
    }

    .resumen-dato {
        margin-bottom: 8px;
    }

    .titulo-responsivo {
        font-size: clamp(1.8rem, 5vw, 2.5rem);
        line-height: 1.2;
    }
</style>

<div class="container mt-4 mb-5">

    <?php if ($reinscripcionDB): ?>
        <!-- PANTALLA / CARD DE ALUMNO YA INSCRITO -->
        <div class="card shadow-lg p-4 p-md-5 text-center card-paso fade-in-anim position-relative">
            <!-- Botón de cerrar (tache) en la esquina superior derecha -->
            <a href="dashboard.php" class="btn-close position-absolute top-0 end-0 m-4" style="font-size: 1.3rem;" aria-label="Cerrar"></a>

            <i class="fas fa-check-circle text-success mb-3" style="font-size: 5.5rem;"></i>
            <h1 class="fw-bold text-success mb-2" style="font-size: 2.3rem;">¡Registro Completado!</h1>
            <p class="text-muted mb-4" style="font-size: 1.25rem;">
                Tu proceso de inscripción para el ciclo escolar ha sido guardado con éxito.
            </p>

            <!-- Card con las indicaciones y el botón de imprimir integrado -->
            <div class="resumen-caja text-start mx-auto p-4 mb-3" style="max-width: 720px; border-left: 8px solid #0d6efd;">
                <div class="resumen-titulo mb-3">
                    <i class="fas fa-print me-2"></i> Indicaciones de Entrega
                </div>
                <p class="mb-3" style="font-size: 1.2rem; color: #2c3e50; line-height: 1.6;">
                    Por favor, imprime tu solicitud y entrégala directamente en las instalaciones de la secundaria el
                    <strong class="text-primary text-uppercase">27 o 28 de agosto de 2026</strong>.
                </p>
                <div class="text-center pt-2">
                    <a href="../../controller/GenerarPdfController.php" target="_blank" class="btn btn-primary btn-wizard shadow-sm w-100 w-md-auto">
                        <i class="fas fa-print me-2"></i> Imprimir Solicitud
                    </a>
                </div>
            </div>
        </div>
    <?php else: ?>

        <div id="pantallaAviso" class="card shadow-lg p-4 p-md-5 text-center card-paso">
            <i class="fas fa-file-signature text-primary mb-3" style="font-size: 5rem;"></i>
            <h1 class="mb-4 fw-bold titulo-responsivo" style="color: #2c3e50;">
                <span class="d-block d-md-inline">Reinscripción</span>
                <span class="d-none d-md-inline">-</span>
                <span class="d-block d-md-inline">Inscripción</span>
                <br class="d-none d-md-block">
                <span class="d-block d-md-inline">Ciclo</span>
                <span class="d-block d-md-inline">2026-2027</span>
            </h1>
            <p class="lead" style="font-size: 1.4rem;">Para continuar con tu proceso educativo, necesitamos actualizar tu expediente.</p>

            <div class="alert alert-warning text-start mt-4 mb-5 p-4" style="font-size: 1.3rem; border-radius: 15px; border-left: 8px solid #ffc107;">
                <strong class="d-block mb-3" style="font-size: 1.5rem;"><i class="fas fa-info-circle"></i> Ten a la mano:</strong>
                <ul class="mb-0 lh-lg">
                    <li>CURP del alumno y de los tutores.</li>
                    <li>Datos médicos (tipo de sangre, alergias).</li>
                    <li>Comprobante de domicilio reciente.</li>
                </ul>
            </div>

            <button class="btn btn-primary btn-wizard w-100 w-md-auto" onclick="iniciarReinscripcion()">
                Comenzar Llenado <i class="fas fa-arrow-right ms-2"></i>
            </button>
        </div>

        <div id="formularioReinscripcion" class="card shadow-lg p-4 p-md-5 card-paso" style="display: none;">
            <h2 class="text-center fw-bold mb-4" style="font-size: 2rem;">Formato de Inscripción</h2>

            <div class="progress mb-5" style="height: 35px; border-radius: 20px; background-color: #e9ecef;">
                <div id="progressBar" class="progress-bar bg-success fw-bold" style="width: 16.6%; font-size: 1.2rem;">Paso 1 de 6</div>
            </div>

            <form id="formWizard">

                <!-- PASO 1: DATOS DEL ALUMNO Y SALUD -->
                <div id="paso1" class="step active">
                    <h3 class="text-primary border-bottom pb-3 mb-4 fw-bold"><i class="fas fa-user-graduate"></i> 1. Datos del Alumno y Salud</h3>
                    <div class="row g-4">
                        <div class="col-md-4">
                            <label class="form-label">Primer Apellido:</label>
                            <input type="text" class="form-control form-control-lg bg-light" value="<?= $alumnoDB['apellido_paterno'] ?>" readonly>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Segundo Apellido:</label>
                            <input type="text" class="form-control form-control-lg bg-light" value="<?= $alumnoDB['apellido_materno'] ?>" readonly>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nombre(s):</label>
                            <input type="text" class="form-control form-control-lg bg-light" value="<?= $alumnoDB['nombre'] ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">CURP:</label>
                            <input type="text" class="form-control form-control-lg bg-light" value="<?= $alumnoDB['curp'] ?>" readonly>
                        </div>
                        <div class="col-md-4 col-sm-6">
                            <label class="form-label">Fecha de Nacimiento:</label>
                            <input type="date" name="fecha_nacimiento" class="form-control form-control-lg" required>
                        </div>
                        <div class="col-md-4 col-sm-6">
                            <label class="form-label">Sexo:</label>
                            <select name="sexo" class="form-select form-select-lg" required>
                                <option value="">Seleccione...</option>
                                <option value="Masculino">Masculino</option>
                                <option value="Femenino">Femenino</option>
                            </select>
                        </div>
                        <div class="col-md-4 col-sm-6">
                            <label class="form-label">Personas en casa:</label>
                            <input type="number" name="personas_casa" class="form-control form-control-lg" required min="1" max="30" oninput="if(this.value.length > 2) this.value = this.value.slice(0,2);">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Entidad de Nacimiento:</label>
                            <input type="text" name="entidad_nacimiento" class="form-control form-control-lg" placeholder="Ej. Estado de México" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Escuela de Procedencia:</label>
                            <input type="text" name="escuela_procedencia" class="form-control form-control-lg" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Correo para Avisos:</label>
                            <input type="email" name="correo_avisos" class="form-control form-control-lg" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Sostén Económico:</label>
                            <input type="text" name="sosten_economico" class="form-control form-control-lg" placeholder="¿Quién aporta el dinero?" required>
                        </div>
                        <div class="col-md-4 col-sm-6">
                            <label class="form-label text-danger">Tipo Sangre:</label>
                            <select name="tipo_sangre" class="form-select form-select-lg" required>
                                <option value="" disabled selected>Selecciona el tipo...</option>
                                <option value="O+">O+</option>
                                <option value="O-">O-</option>
                                <option value="A+">A+</option>
                                <option value="A-">A-</option>
                                <option value="B+">B+</option>
                                <option value="B-">B-</option>
                                <option value="AB+">AB+</option>
                                <option value="AB-">AB-</option>
                                <option value="Se desconoce">Se desconoce</option>
                            </select>
                        </div>
                        <div class="col-md-4 col-sm-6">
                            <label class="form-label text-danger">Peso (kg):</label>
                            <input type="number" step="0.1" name="peso" class="form-control form-control-lg" required>
                        </div>
                        <div class="col-md-4 col-sm-6">
                            <label class="form-label text-danger">Estatura (m):</label>
                            <input type="text" inputmode="decimal" name="estatura" id="estatura" class="form-control form-control-lg" placeholder="Ej. 1.65" required onblur="corregirEstatura(this)">
                            <small class="text-muted" style="font-size: 0.8rem;">Se ajustará automáticamente si usas centímetros.</small>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label">Vive con:</label>
                            <select name="vive_con" class="form-select form-select-lg" required>
                                <option value="">Seleccione...</option>
                                <option value="Ambos">Ambos padres</option>
                                <option value="Madre">Solo Madre</option>
                                <option value="Padre">Solo Padre</option>
                                <option value="Otros">Otros</option>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label">¿Usa lentes?</label>
                            <select name="usa_lentes" class="form-select form-select-lg" required>
                                <option value="0">NO</option>
                                <option value="1">SÍ</option>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label">¿Zapatos ortopédicos?</label>
                            <select name="zapatos_ortopedicos" class="form-select form-select-lg" required>
                                <option value="0">NO</option>
                                <option value="1">SÍ</option>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label text-danger">¿Alergias?</label>
                            <select name="alergia_si" class="form-select form-select-lg" onchange="toggleVisibilidad('desc_alergia_container', this.value)" required>
                                <option value="0">NO</option>
                                <option value="1">SÍ</option>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6 mt-3">
                            <label class="form-label text-danger">¿Enf. Crónica?</label>
                            <select name="enfermedad_si" class="form-select form-select-lg" onchange="toggleVisibilidad('desc_enfermedad_container', this.value)" required>
                                <option value="0">NO</option>
                                <option value="1">SÍ</option>
                            </select>
                        </div>

                        <div class="col-md-9 mt-3" id="desc_alergia_container" style="display:none;">
                            <label class="form-label text-danger">Especifique alergia:</label>
                            <input type="text" name="alergia_desc" class="form-control form-control-lg">
                        </div>
                        <div class="col-md-12 mt-3" id="desc_enfermedad_container" style="display:none;">
                            <label class="form-label text-danger">Especifique enfermedad:</label>
                            <input type="text" name="enfermedad_desc" class="form-control form-control-lg">
                        </div>

                        <!-- NUEVO INGRESO -->
                        <?php if ($es_nuevo_ingreso): ?>
                            <div class="col-12 mt-4">
                                <div class="p-3 mb-2 bg-success text-white rounded" style="font-size: 1.2rem;">
                                    <i class="fas fa-star"></i> <strong>Datos Exclusivos para Nuevo Ingreso (1er Grado)</strong>
                                </div>
                                <div class="row g-4 bg-light p-3 border rounded shadow-sm">
                                    <div class="col-md-6">
                                        <label class="form-label text-success">Folio de Asignación SAID:</label>
                                        <input type="text" name="folio_said" class="form-control form-control-lg border-success" placeholder="Ej. SS0000......" value="<?= $reinscripcionDB['folio_said'] ?? '' ?>" required>
                                    </div>
                                    <div class="col-md-4 col-sm-6">
                                        <label class="form-label text-danger">Promedio de Primaria:</label>
                                        <input type="text" inputmode="decimal" name="promedio_primaria" id="promedio_primaria" class="form-control form-control-lg" placeholder="Ej. 8.5" required onblur="corregirPromedio(this)">
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Datos Extranjeros -->
                        <div class="col-12 mt-4">
                            <div class="form-check bg-light p-4 border rounded shadow-sm d-flex align-items-center">
                                <input class="form-check-input check-lg ms-1" type="checkbox" id="check_extranjero" onchange="toggleVisibilidad('datos_extranjero', this.checked ? '1' : '0')">
                                <label class="form-check-label fw-bold ms-3 text-secondary" for="check_extranjero">
                                    Marcar solo si el alumno nació en el extranjero
                                </label>
                            </div>
                        </div>
                        <div class="col-12" id="datos_extranjero" style="display:none;">
                            <div class="row g-3 bg-light p-3 border rounded mt-1">
                                <div class="col-md-4"><label class="form-label">País:</label><input type="text" name="extranjero_pais" class="form-control form-control-lg"></div>
                                <div class="col-md-4"><label class="form-label">Estado:</label><input type="text" name="extranjero_estado" class="form-control form-control-lg"></div>
                                <div class="col-md-4"><label class="form-label">Condado:</label><input type="text" name="extranjero_condado" class="form-control form-control-lg"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PASO 2: DOMICILIO -->
                <div id="paso2" class="step">
                    <h3 class="text-primary border-bottom pb-3 mb-4 fw-bold"><i class="fas fa-home"></i> 2. Domicilio Actual</h3>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label">Calle:</label>
                            <input type="text" name="calle" class="form-control form-control-lg" required>
                        </div>
                        <div class="col-md-3 col-6">
                            <label class="form-label">Núm. Exterior:</label>
                            <input type="text" name="num_ext" class="form-control form-control-lg" required>
                        </div>
                        <div class="col-md-3 col-6">
                            <label class="form-label">Núm. Interior:</label>
                            <input type="text" name="num_int" class="form-control form-control-lg" placeholder="Opcional">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Código Postal:</label>
                            <input type="text" name="cp" class="form-control form-control-lg" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Colonia:</label>
                            <select name="colonia" class="form-select form-select-lg" required>
                                <option value="">Primero ingresa el C.P...</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Municipio/Delegación:</label>
                            <input type="text" name="municipio" class="form-control form-control-lg" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Entidad Federativa:</label>
                            <input type="text" name="entidad_federativa" class="form-control form-control-lg" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Entre Calles:</label>
                            <input type="text" name="entre_calles" class="form-control form-control-lg" placeholder="Ej. Entre Benito Juárez y Morelos" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Referencia del domicilio:</label>
                            <textarea name="referencia" class="form-control form-control-lg" rows="3" placeholder="Ej. Casa de dos pisos color verde, portón blanco..." required></textarea>
                        </div>
                    </div>
                </div>

                <!-- PASO 3: TUTOR 1 -->
                <div id="paso3" class="step">
                    <h3 class="text-primary border-bottom pb-3 mb-4 fw-bold"><i class="fas fa-user-shield"></i> 3. Datos del Tutor 1 (Principal)</h3>
                    <div class="row g-4">
                        <div class="col-md-4"><label class="form-label">Primer Apellido:</label><input type="text" name="t1_apellido1" class="form-control form-control-lg" required></div>
                        <div class="col-md-4"><label class="form-label">Segundo Apellido:</label><input type="text" name="t1_apellido2" class="form-control form-control-lg"></div>
                        <div class="col-md-4"><label class="form-label">Nombre(s):</label><input type="text" name="t1_nombre" class="form-control form-control-lg" required></div>

                        <div class="col-md-4"><label class="form-label">Parentesco:</label><input type="text" name="t1_parentesco" class="form-control form-control-lg" required></div>
                        <div class="col-md-4"><label class="form-label">Fecha Nacimiento:</label><input type="date" name="t1_fecha_nacimiento" class="form-control form-control-lg" required></div>
                        <div class="col-md-4"><label class="form-label">CURP:</label><input type="text" name="t1_curp" maxlength="18" class="form-control form-control-lg" required></div>

                        <div class="col-md-4"><label class="form-label">Nacionalidad:</label><input type="text" name="t1_nacionalidad" class="form-control form-control-lg" required></div>
                        <div class="col-md-4"><label class="form-label">Nivel de Estudios:</label><input type="text" name="t1_nivel_estudios" class="form-control form-control-lg" required></div>
                        <div class="col-md-4"><label class="form-label">Ocupación:</label><input type="text" name="t1_ocupacion" class="form-control form-control-lg" required></div>

                        <div class="col-md-4"><label class="form-label">Estado Civil:</label><input type="text" name="t1_estado_civil" class="form-control form-control-lg" required></div>
                        <div class="col-md-4"><label class="form-label">Teléfono Celular:</label><input type="tel" maxlength="10" name="t1_telefono" class="form-control form-control-lg" required></div>
                        <div class="col-md-4"><label class="form-label">Correo Electrónico:</label><input type="email" name="t1_correo" class="form-control form-control-lg" required></div>

                        <div class="col-12 mt-4">
                            <div class="row g-3 bg-light p-3 border rounded">
                                <div class="col-md-4">
                                    <label class="form-label">¿Mismo domicilio del alumno?</label>
                                    <select name="t1_mismo_domicilio" class="form-select form-select-lg" required>
                                        <option value="1">SÍ</option>
                                        <option value="0">NO</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">¿Responsable del menor?</label>
                                    <select name="t1_es_responsable" class="form-select form-select-lg" required>
                                        <option value="1">SÍ</option>
                                        <option value="0">NO</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">¿Recoge al menor?</label>
                                    <select name="t1_recoge_menor" class="form-select form-select-lg" required>
                                        <option value="1">SÍ</option>
                                        <option value="0">NO</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PASO 4: TUTOR 2 -->
                <div id="paso4" class="step">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center border-bottom pb-3 mb-4">
                        <h3 class="text-primary fw-bold mb-3 mb-md-0"><i class="fas fa-user-friends"></i> 4. Datos del Segundo Tutor</h3>
                    </div>

                    <div class="row g-4" id="tutor2_fields">
                        <div class="col-md-4">
                            <label class="form-label">Primer Apellido:</label>
                            <input type="text" name="t2_apellido1" class="form-control form-control-lg" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Segundo Apellido:</label>
                            <input type="text" name="t2_apellido2" class="form-control form-control-lg"> <!-- El 2do apellido suele no ser requerido por si no lo tienen -->
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nombre(s):</label>
                            <input type="text" name="t2_nombre" class="form-control form-control-lg" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Parentesco:</label>
                            <input type="text" name="t2_parentesco" class="form-control form-control-lg" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Fecha Nacimiento:</label>
                            <input type="date" name="t2_fecha_nacimiento" class="form-control form-control-lg" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">CURP:</label>
                            <input type="text" name="t2_curp" maxlength="18" class="form-control form-control-lg text-uppercase" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Nacionalidad:</label>
                            <input type="text" name="t2_nacionalidad" class="form-control form-control-lg" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nivel de Estudios:</label>
                            <input type="text" name="t2_nivel_estudios" class="form-control form-control-lg" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Ocupación:</label>
                            <input type="text" name="t2_ocupacion" class="form-control form-control-lg" required>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Estado Civil:</label>
                            <input type="text" name="t2_estado_civil" class="form-control form-control-lg" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Teléfono Celular:</label>
                            <input type="tel" name="t2_telefono" class="form-control form-control-lg" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Otro Teléfono:</label>
                            <input type="tel" name="t2_telefono_alt" class="form-control form-control-lg">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Correo Electrónico:</label>
                            <input type="email" name="t2_correo" class="form-control form-control-lg">
                        </div>

                        <div class="col-12 mt-4">
                            <div class="row g-3 bg-light p-3 border rounded">
                                <div class="col-md-4">
                                    <label class="form-label">¿Mismo domicilio del alumno?</label>
                                    <select name="t2_mismo_domicilio" class="form-select form-select-lg" required>
                                        <option value="1">SÍ</option>
                                        <option value="0">NO</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">¿Responsable del menor?</label>
                                    <select name="t2_es_responsable" class="form-select form-select-lg" required>
                                        <option value="0">NO</option>
                                        <option value="1">SÍ</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">¿Recoge al menor?</label>
                                    <select name="t2_recoge_menor" class="form-select form-select-lg" required>
                                        <option value="0">NO</option>
                                        <option value="1">SÍ</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PASO 5: RECURSOS Y BARRERAS -->
                <div id="paso5" class="step">
                    <h3 class="text-primary border-bottom pb-3 mb-4 fw-bold"><i class="fas fa-laptop-house"></i> 5. Tecnología y Barreras</h3>

                    <h4 class="fw-bold mb-4">Marque lo que tenga en casa para estudiar:</h4>
                    <div class="row g-4 bg-light p-4 rounded mb-5 border shadow-sm">
                        <div class="col-md-6 form-check d-flex align-items-center"><input type="checkbox" name="rec_pc" value="1" id="c1" class="form-check-input check-lg"><label for="c1" class="form-check-label fw-bold">Computadora/Laptop</label></div>
                        <div class="col-md-6 form-check d-flex align-items-center"><input type="checkbox" name="rec_tablet" value="1" id="c2" class="form-check-input check-lg"><label for="c2" class="form-check-label fw-bold">Tablet</label></div>
                        <div class="col-md-6 form-check d-flex align-items-center"><input type="checkbox" name="rec_internet_casa" value="1" id="c3" class="form-check-input check-lg"><label for="c3" class="form-check-label fw-bold">Internet fijo en casa</label></div>
                        <div class="col-md-6 form-check d-flex align-items-center"><input type="checkbox" name="rec_internet_celular" value="1" id="c4" class="form-check-input check-lg"><label for="c4" class="form-check-label fw-bold">Internet en celular (Datos)</label></div>
                        <div class="col-md-6 form-check d-flex align-items-center"><input type="checkbox" name="rec_tv_paga" value="1" id="c5" class="form-check-input check-lg"><label for="c5" class="form-check-label fw-bold">TV de paga</label></div>
                        <div class="col-md-6 form-check d-flex align-items-center"><input type="checkbox" name="rec_tv_abierta" value="1" id="c6" class="form-check-input check-lg"><label for="c6" class="form-check-label fw-bold">TV abierta</label></div>
                        <div class="col-md-6 form-check d-flex align-items-center"><input type="checkbox" name="rec_radio" value="1" id="c7" class="form-check-input check-lg"><label for="c7" class="form-check-label fw-bold">Radio</label></div>
                    </div>

                    <h4 class="fw-bold mb-3">Barreras del Aprendizaje:</h4>
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label">Seleccione una opción:</label>
                            <select name="barrera_aprendizaje" class="form-select form-select-lg" onchange="toggleVisibilidad('desc_barrera_container', this.value === 'Otra' ? '1' : '0')" required>
                                <option value="Sin discapacidad">Sin discapacidad</option>
                                <option value="Capacidad y aptitudes sobresalientes">Capacidad y aptitudes sobresalientes</option>
                                <option value="Discapacidad física">Discapacidad física</option>
                                <option value="Discapacidad sensorial">Discapacidad sensorial</option>
                                <option value="Discapacidad intelectual">Discapacidad intelectual</option>
                                <option value="Discapacidad mental">Discapacidad mental</option>
                                <option value="Discapacidad múltiple">Discapacidad múltiple</option>
                                <option value="Otra">Otra (Especificar)</option>
                            </select>
                        </div>
                        <div class="col-md-6" id="desc_barrera_container" style="display:none;">
                            <label class="form-label text-danger">Especifique cuál:</label>
                            <input type="text" name="barrera_especificar" class="form-control form-control-lg border-danger">
                        </div>
                    </div>
                </div>

                <!-- ========================================== -->
                <!-- PASO 6: RESUMEN FINAL Y AVISO LEGAL -->
                <!-- ========================================== -->
                <div id="paso6" class="step">
                    <h3 class="text-success border-bottom pb-3 mb-4 fw-bold">
                        <i class="fas fa-search-plus"></i> 6. Revisión Final
                    </h3>

                    <div class="alert alert-warning mb-4" style="font-size: 1.3rem; border-left: 8px solid #ffc107;">
                        <strong><i class="fas fa-exclamation-triangle"></i> ¡Casi terminamos!</strong> Por favor, lee la información de abajo. Si todo es correcto, acepta el Aviso de Privacidad y presiona el botón verde al final de la página. Si te equivocaste en algo, presiona el botón "Atrás".
                    </div>

                    <!-- Contenedor donde JS inyecta las tarjetas de resumen -->
                    <div id="contenedorResumen" class="mb-4">
                        <!-- Aquí JS insertará las tarjetas de resumen -->
                    </div>

                    <!-- SECCIÓN DE CONSENTIMIENTO (El Checkbox) -->
                    <div class="card bg-light border-primary mb-5 shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title text-primary fw-bold mb-3">
                                <i class="fas fa-file-contract"></i> Términos Legales
                            </h5>
                            <div class="form-check d-flex align-items-center">
                                <!-- Checkbox obligatorio -->
                                <input class="form-check-input mt-0" type="checkbox" name="acepto_aviso_privacidad" value="1" id="checkAvisoPrivacidad" style="width: 25px; height: 25px; cursor: pointer;">

                                <label class="form-check-label ms-3 fw-bold text-dark" for="checkAvisoPrivacidad" style="font-size: 1.1rem; cursor: pointer;">
                                    He leído y acepto el
                                    <!-- Este enlace es el "gatillo" que dispara el modal -->
                                    <a href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#modalAvisoPrivacidad" class="text-decoration-underline text-primary">
                                        Aviso de Privacidad
                                    </a>
                                    y autorizo el tratamiento de los datos escolares y médicos del menor.
                                </label>
                            </div>
                        </div>
                    </div>
                </div> <!-- Cierra Paso 6 -->

                <!-- CONTROLES DE NAVEGACIÓN -->
                <div class="d-flex flex-column flex-md-row justify-content-between mt-4 pt-4 border-top">
                    <button type="button" class="btn btn-secondary btn-wizard mb-3 mb-md-0" id="btnAtras" onclick="moverPaso(-1)" style="display:none;">
                        <i class="fas fa-arrow-left ms-2"></i> Atrás (Corregir)
                    </button>

                    <button type="button" class="btn btn-primary btn-wizard w-100 w-md-auto ms-auto" id="btnSiguiente" onclick="moverPaso(1)">
                        Revisar y Continuar <i class="fas fa-arrow-right ms-2"></i>
                    </button>

                    <button type="button" class="btn btn-success btn-wizard w-100 w-md-auto" id="btnFinalizar" onclick="confirmarEnvio()" style="display:none; font-size: 1.5rem;">
                        <i class="fas fa-check-circle me-2"></i> Confirmar Reinscripción
                    </button>
                </div>

                <!-- ========================================== -->
                <!-- MODAL INTERACTIVO DEL AVISO DE PRIVACIDAD -->
                <!-- ========================================== -->
                <div class="modal fade" id="modalAvisoPrivacidad" tabindex="-1" aria-labelledby="modalAvisoLabel" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-scrollable modal-lg">
                        <div class="modal-content shadow-lg">
                            <!-- Encabezado del Modal -->
                            <div class="modal-header bg-primary text-white">
                                <h5 class="modal-title fw-bold" id="modalAvisoLabel">
                                    <i class="fas fa-shield-alt me-2"></i> Aviso de Privacidad Integral
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                            </div>

                            <!-- Cuerpo del Modal (Con Scroll) -->
                            <div class="modal-body text-dark px-4 py-4" style="font-size: 1rem; line-height: 1.6; text-align: justify;">

                                <h6 class="fw-bold text-center mb-4">Escuela Secundaria Oficial No. 1062 "Mariano Matamoros"</h6>

                                <p>La <strong>Escuela Secundaria Oficial No. 1062 "Mariano Matamoros"</strong> (Turno Matutino), con C.C.T. 15EES1593Z y domicilio en Av. ANT NEXTLALPAN MANZANA 22, Ex-Hacienda Santa Inés, C.P. 55796, Estado de México, es el sujeto obligado y responsable del tratamiento de los datos personales de los alumnos y sus tutores, los cuales serán protegidos conforme a lo dispuesto por la <em>Ley de Protección de Datos Personales en Posesión de Sujetos Obligados del Estado de México y Municipios</em>, y demás normatividad que resulte aplicable.</p>

                                <h6 class="fw-bold mt-4 text-primary">FINALIDADES DEL TRATAMIENTO DE DATOS</h6>
                                <p>Los datos personales recabados a través de la plataforma escolar <strong>EDU RMP</strong> serán utilizados exclusivamente para las siguientes finalidades esenciales para la prestación del servicio educativo:</p>
                                <ul class="mb-3">
                                    <li>Realizar el proceso de inscripción y reinscripción al Ciclo Escolar.</li>
                                    <li>Integrar y actualizar el expediente académico y administrativo del alumno.</li>
                                    <li>Dar cumplimiento a los requerimientos de información de la Secretaría de Educación Pública (SEP) y el sistema SAID.</li>
                                    <li>Contactar a los padres o tutores para reportes académicos, avisos institucionales o situaciones de emergencia.</li>
                                    <li>Generar estadísticas e indicadores educativos (de manera disociada y anónima).</li>
                                </ul>

                                <h6 class="fw-bold mt-4 text-primary">DATOS PERSONALES RECABADOS</h6>
                                <p>Para llevar a cabo las finalidades descritas, recabaremos las siguientes categorías de datos:</p>
                                <ul class="mb-3">
                                    <li><strong>Datos de Identificación y Contacto:</strong> Nombre completo del alumno y tutores, CURP, fecha y lugar de nacimiento, domicilio completo, correo electrónico y números telefónicos.</li>
                                    <li><strong>Datos Académicos:</strong> Escuela de procedencia, promedio de primaria y folio de asignación SAID.</li>
                                    <li><strong>Datos Socioeconómicos:</strong> Personas que habitan en el domicilio, sostén económico de la familia y recursos tecnológicos disponibles en casa.</li>
                                </ul>

                                <h6 class="fw-bold mt-4 text-primary">DATOS PERSONALES SENSIBLES</h6>
                                <p>Además de los datos anteriores, se recabarán y tratarán los siguientes datos sensibles, los cuales requieren especial protección y serán utilizados única y exclusivamente para salvaguardar la integridad física del menor y adaptar las estrategias pedagógicas:</p>
                                <ul class="mb-3">
                                    <li><strong>Datos de Salud y Físicos:</strong> Tipo de sangre, peso, estatura, uso de lentes o zapatos ortopédicos, alergias, enfermedades crónicas y barreras de aprendizaje o discapacidades.</li>
                                </ul>

                                <h6 class="fw-bold mt-4 text-primary">DERECHOS ARCO</h6>
                                <p>Usted tiene derecho a conocer qué datos personales tenemos registrados, para qué los utilizamos y las condiciones del uso que les damos (Acceso). Asimismo, es su derecho solicitar la corrección de su información personal si está desactualizada, sea inexacta o incompleta (Rectificación); que la eliminemos de nuestros registros o bases de datos (Cancelación); así como oponerse al uso de sus datos personales para fines específicos (Oposición).</p>
                                <p>Para el ejercicio de cualquiera de los derechos ARCO, el Padre, Madre o Tutor legal deberá presentar la solicitud respectiva de manera presencial en la Dirección de la Escuela, o bien, enviando un correo electrónico a: <strong>sec1062marianomatutino@gmail.com</strong>. La solicitud será atendida en un plazo máximo de 20 días hábiles.</p>

                                <h6 class="fw-bold mt-4 text-primary">DATOS RECABADOS POR EL SITIO WEB (EDU RMP)</h6>
                                <p>Le informamos que nuestra plataforma educativa recaba automáticamente identificadores de sesión, fechas y horas de acceso para mantener la seguridad de su cuenta y garantizar el correcto funcionamiento del portal. No utilizamos cookies para rastreo publicitario.</p>

                                <h6 class="fw-bold mt-4 text-primary">CAMBIOS AL AVISO DE PRIVACIDAD</h6>
                                <p>El presente aviso de privacidad puede sufrir modificaciones, cambios o actualizaciones derivadas de nuevos requerimientos legales o de nuestras propias necesidades operativas. Nos comprometemos a mantenerlo informado sobre los cambios a través de nuestro sitio web: <strong>https://marianomatamoros.online/</strong></p>

                                <p class="text-muted mt-4 small"><strong>Última actualización:</strong> 27 de Julio de 2026.</p>
                            </div>

                            <!-- Pie del Modal -->
                            <div class="modal-footer bg-light">
                                <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Cerrar</button>
                            </div>
                        </div>
                    </div>
                </div>

            </form>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    let pasoActual = 1;
    const totalPasos = 6; // Aumentamos a 6 por el paso de Resumen

    function iniciarReinscripcion() {
        document.getElementById('pantallaAviso').style.display = 'none';
        document.getElementById('formularioReinscripcion').style.display = 'block';
    }

    function toggleVisibilidad(id, valor) {
        document.getElementById(id).style.display = (valor === '1' || valor === 'SÍ') ? 'block' : 'none';
    }

    function validarPaso(paso) {
        let div = document.getElementById('paso' + paso);
        let valid = true;
        // Buscamos todos los campos que tengan reglas: required o que tengan validación personalizada
        let inputs = div.querySelectorAll('input, select, textarea');

        inputs.forEach(input => {
            // 1. Validar si está vacío siendo requerido
            // 2. Validar si el navegador detecta una invalidez (ej. CURP < 18 o Telefono < 10)
            if (!input.checkValidity()) {
                input.classList.add('is-invalid');
                valid = false;
            } else {
                input.classList.remove('is-invalid');
            }
        });

        if (!valid) {
            Swal.fire({
                icon: 'warning',
                title: 'Revisa los datos',
                text: 'Hay campos vacíos o con formato incorrecto (ej. CURP o Teléfono incompleto).',
                confirmButtonColor: '#0d6efd'
            });
        }
        return valid;
    }

    function saltarPaso(direccion) {
        let inputs = document.getElementById('tutor2_fields').querySelectorAll('input, select');
        inputs.forEach(i => {
            i.value = '';
            i.classList.remove('is-invalid');
        });
        moverPaso(direccion);
    }

    function generarResumen() {
        const f = document.getElementById('formWizard').elements;
        const html = `
            <div class="resumen-caja shadow-sm">
                <div class="resumen-titulo"><i class="fas fa-user"></i> Alumno y Salud</div>
                <div class="resumen-dato"><b>Fecha Nacimiento:</b> ${f.fecha_nacimiento.value}</div>
                <div class="resumen-dato"><b>Escuela de Procedencia:</b> ${f.escuela_procedencia.value} | <b>Vive con:</b> ${f.vive_con.value}</div>
                <div class="resumen-dato"><b>Tipo de Sangre:</b> <span class="text-danger fw-bold">${f.tipo_sangre.value}</span> | <b>Alergias:</b> ${f.alergia_si.value === '1' ? f.alergia_desc.value : 'Ninguna'}</div>
                <div class="resumen-dato"><b>Enf. Crónica:</b> ${f.enfermedad_si.value === '1' ? f.enfermedad_desc.value : 'Ninguna'}</div>
            </div>

            <div class="resumen-caja shadow-sm">
                <div class="resumen-titulo"><i class="fas fa-map-marker-alt"></i> Domicilio</div>
                <div class="resumen-dato"><b>Dirección:</b> ${f.calle.value} #${f.num_ext.value} ${f.num_int.value ? 'Int '+f.num_int.value : ''}, Col. ${f.colonia.value}</div>
                <div class="resumen-dato"><b>Código Postal:</b> ${f.cp.value} | <b>Municipio:</b> ${f.municipio.value}</div>
                <div class="resumen-dato"><b>Referencia:</b> ${f.referencia.value}</div>
            </div>

            <div class="resumen-caja shadow-sm">
                <div class="resumen-titulo"><i class="fas fa-user-shield"></i> Tutor Principal</div>
                <div class="resumen-dato"><b>Nombre:</b> ${f.t1_nombre.value} ${f.t1_apellido1.value} ${f.t1_apellido2.value}</div>
                <div class="resumen-dato"><b>Parentesco:</b> ${f.t1_parentesco.value} | <b>Teléfono:</b> ${f.t1_telefono.value}</div>
                <div class="resumen-dato"><b>CURP:</b> ${f.t1_curp.value.toUpperCase()}</div>
            </div>
        `;
        document.getElementById('contenedorResumen').innerHTML = html;
    }

    function moverPaso(direccion) {
        if (direccion === 1 && !validarPaso(pasoActual)) return;

        document.getElementById('paso' + pasoActual).classList.remove('active');
        pasoActual += direccion;

        // Si llegamos al paso 6, generamos el resumen
        if (pasoActual === 6) {
            generarResumen();
        }

        document.getElementById('paso' + pasoActual).classList.add('active');

        let porcentaje = (pasoActual / totalPasos) * 100;
        document.getElementById('progressBar').style.width = porcentaje + '%';
        document.getElementById('progressBar').innerText = 'Paso ' + pasoActual + ' de ' + totalPasos;

        // Control de botones
        document.getElementById('btnAtras').style.display = (pasoActual === 1) ? 'none' : 'block';

        if (pasoActual === totalPasos) {
            document.getElementById('btnSiguiente').style.display = 'none';
            document.getElementById('btnFinalizar').style.display = 'block';
        } else {
            document.getElementById('btnSiguiente').style.display = 'block';
            document.getElementById('btnFinalizar').style.display = 'none';
        }

        // Regresar la pantalla arriba suavemente
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    }

    function confirmarEnvio() {
        // NUEVO: Validación estricta del Aviso de Privacidad
        const checkPrivacidad = document.getElementById('checkAvisoPrivacidad');
        if (!checkPrivacidad) {
            console.error("No se encontró el checkbox del aviso de privacidad.");
            return;
        }

        if (!checkPrivacidad.checked) {
            Swal.fire({
                icon: 'warning',
                title: 'AVISO DE PRIVACIDAD',
                text: 'Debes marcar la casilla aceptando el Aviso de Privacidad para poder guardar tu reinscripción.',
                confirmButtonColor: '#0d6efd'
            });
            return; // Detiene la ejecución si la casilla no está marcada
        }

        // Si ya aceptó, mostramos la confirmación normal
        Swal.fire({
            title: '¿Confirmar Datos?',
            text: "Al continuar, tu registro será guardado, verifica que todo este correcto.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#198754',
            cancelButtonColor: '#dc3545',
            confirmButtonText: 'Sí, guardar y terminar',
            cancelButtonText: 'No, quiero revisar otra vez'
        }).then((result) => {
            if (result.isConfirmed) {
                enviarFormulario();
            }
        });
    }

    function enviarFormulario() {
        // 1. En lugar de solo agarrar el formulario por ID, aseguramos capturar todos los inputs del wizard
        let formElement = document.getElementById('formWizard');
        let formData = new FormData(formElement);

        // 2. Por seguridad, si hay campos select o inputs que quedaron bailando por las modificaciones, los metemos manualmente:
        let camposDireccion = ['calle', 'num_ext', 'num_int', 'cp', 'colonia', 'municipio', 'entidad_federativa', 'entre_calles', 'referencia'];

        camposDireccion.forEach(campo => {
            let elemento = formElement.querySelector(`[name="${campo}"]`);
            if (elemento) {
                formData.set(campo, elemento.value);
            }
        });

        Swal.fire({
            title: 'Procesando Reinscripción...',
            text: 'Por favor no cierres esta ventana',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        fetch('../../controller/AlumnoReinscripcionController.php', {
                method: 'POST',
                body: formData
            })
            .then(res => {
                // Validamos primero que el servidor responda un JSON válido
                if (!res.ok) {
                    throw new Error("Respuesta de red no OK");
                }
                return res.json();
            })
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: '¡Felicidades!',
                        text: 'Tu reinscripción ha sido exitosa.',
                        showConfirmButton: false,
                        timer: 2000
                    }).then(() => {
                        window.location.href = 'dashboard.php?registro=exito';
                    });
                } else {
                    // Si el controlador PHP responde un error controlado
                    Swal.fire('Error de Registro', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error de Sistema', 'Ocurrió un problema al procesar los datos. Revisa los logs o la consola.', 'error');
            });
    }

    document.addEventListener('input', function(e) {
        // 1. Convertir a MAYÚSCULAS en tiempo real
        if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') {
            e.target.value = e.target.value.toUpperCase();
        }

        const input = e.target;

        // Validar CURP (debe tener 18 caracteres)
        if (input.name.includes('curp') && !input.hasAttribute('readonly')) {
            if (input.value.length > 0 && input.value.length !== 18) {
                input.classList.add('is-invalid');
            } else {
                input.classList.remove('is-invalid');
            }
        }

        // Validar Teléfono (debe tener 10 números)
        if (input.name.includes('telefono')) {
            // Permitimos solo números para el teléfono
            input.value = input.value.replace(/[^0-9]/g, '');

            if (input.value.length > 0 && input.value.length !== 10) {
                input.classList.add('is-invalid');
            } else {
                input.classList.remove('is-invalid');
            }
        }
    });
    document.querySelector('input[name="cp"]').addEventListener('blur', function() {
        let cp = this.value;
        let selectColonia = document.querySelector('select[name="colonia"]'); // <--- DEFINIMOS LA VARIABLE AQUÍ

        if (cp.length === 5) {
            fetch('../../controller/buscar_cp.php?cp=' + cp)
                .then(res => res.json())
                .then(res => {
                    if (res.status === 'success') {
                        // Llenamos Municipio y Estado con el primer resultado (asumiendo que todos tienen el mismo municipio/estado)
                        document.querySelector('input[name="municipio"]').value = res.data[0].municipio;
                        document.querySelector('input[name="entidad_federativa"]').value = res.data[0].estado;

                        // Llenamos el select de colonias
                        selectColonia.innerHTML = '<option value="">Selecciona una colonia...</option>';
                        res.data.forEach(item => {
                            let option = document.createElement('option');
                            option.value = item.colonia;
                            option.text = item.colonia;
                            selectColonia.appendChild(option);
                        });
                    } else {
                        alert('Código Postal no encontrado');
                    }
                });
        }
    });
    // ==========================================
    // FORMATEO INTELIGENTE DE ESTATURA Y PROMEDIO
    // ==========================================

    function corregirEstatura(input) {
        // 1. Cambiamos comas por puntos por si se equivocan al teclear
        let valor = input.value.replace(',', '.');
        let num = parseFloat(valor);

        // Si dejaron vacío o escribieron letras, limpiamos
        if (isNaN(num)) {
            input.value = '';
            return;
        }

        // 2. Si escribieron más de 3 (ej. 145), asumimos que son centímetros y lo pasamos a metros
        if (num > 3) {
            num = num / 100;
        }

        // 3. Forzamos a que siempre tenga 2 decimales (ej. 1.45)
        input.value = num.toFixed(2);
    }

    function corregirPromedio(input) {
        let valor = input.value.replace(',', '.');
        let num = parseFloat(valor);

        if (isNaN(num)) {
            input.value = '';
            return;
        }

        // Si pusieron "85" en lugar de "8.5"
        if (num > 10 && num <= 100) {
            num = num / 10;
        }

        // Nos aseguramos de que el promedio no pase de 10 ni baje de 5
        if (num > 10) num = 10.0;
        if (num < 5) num = 5.0;

        // Forzamos a que tenga 1 decimal (ej. 8.5)
        input.value = num.toFixed(1);
    }
</script>

<?php require_once '../layouts/footer.php'; ?>