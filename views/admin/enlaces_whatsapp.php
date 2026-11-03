<?php
// views/admin/enlaces_whatsapp.php
require_once '../../controller/AdminEnlacesWhatsappController.php';

include '../layouts/header.php';
include '../layouts/sidebar.php';
include '../layouts/navbar.php';
?>


<div class="container-fluid p-4 fade-in-anim">

    <!-- Encabezado Principal y Botón de Acción -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-0 titulo-modulo">
                <i class="fa-solid fa-link text-success me-2"></i> Enlaces de Grupos de WhatsApp
            </h2>
            <p class="text-secondary mb-0">Gestiona y actualiza los canales y grupos oficiales de comunicación por turno.</p>
        </div>

        <div class="d-flex gap-2">
            <button class="btn btn-success rounded-pill px-4 py-2 shadow-sm fw-semibold d-inline-flex align-items-center" onclick="abrirModalNuevoEnlace()">
                <i class="fa-solid fa-plus me-2"></i> Asignar Enlace
            </button>
        </div>
    </div>

    <!-- Pestañas Tipo Píldora para Matutino (Amarillo) y Vespertino (Azul) -->
    <div class="card border-0 shadow-sm mb-4 bg-transparent">
        <div class="card-header bg-transparent border-0 pt-3 px-3">
            <ul class="nav nav-pills card-header-pills gap-2" id="turnosTab" role="tablist">
                <!-- Pestaña Matutino -->
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-bold border rounded-pill px-4 btn-tab-matutino" 
                            id="tab-matutino" 
                            data-bs-toggle="tab" 
                            data-bs-target="#panel-matutino" 
                            type="button" 
                            role="tab" 
                            aria-selected="true"
                            onclick="ajustarEstiloTabs('matutino')">
                        <i class="fa-solid fa-sun me-2" id="iconoSol"></i> Turno Matutino
                    </button>
                </li>
                <!-- Pestaña Vespertino -->
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold border rounded-pill px-4 btn-tab-vespertino" 
                            id="tab-vespertino" 
                            data-bs-toggle="tab" 
                            data-bs-target="#panel-vespertino" 
                            type="button" 
                            role="tab" 
                            aria-selected="false"
                            onclick="ajustarEstiloTabs('vespertino')">
                        <i class="fa-solid fa-moon me-2 text-primary" id="iconoLuna"></i> Turno Vespertino
                    </button>
                </li>
            </ul>
        </div>
    </div>

    <!-- Contenido de Turnos -->
    <div class="tab-content" id="turnosTabContent">

        <!-- ================= PANEL 1: TURNO MATUTINO ================= -->
        <div class="tab-pane fade show active" id="panel-matutino" role="tabpanel">
            <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                <div class="card-body p-4">

                    <!-- Filtros con estilo Amarillo / Dorado - Matutino -->
                    <div class="row g-2 mb-3 align-items-center justify-content-end">
                        <div class="col-12 col-sm-6 col-md-3">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text border-end-0" style="background-color: #fef9c3; border-color: #facc15; color: #ca8a04;">
                                    <i class="fa-solid fa-graduation-cap"></i>
                                </span>
                                <select class="form-select border-start-0 shadow-none" 
                                        id="filtroGradoMatutino" 
                                        style="border-color: #facc15; background-color: #fefce8; color: #713f12;" 
                                        onchange="filtrarPorOpciones('tablaMatutino', 'filtroGradoMatutino', 'filtroGrupoMatutino')">
                                    <option value="">Todos los Grados</option>
                                    <option value="1°">1° Grado</option>
                                    <option value="2°">2° Grado</option>
                                    <option value="3°">3° Grado</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text border-end-0" style="background-color: #fef9c3; border-color: #facc15; color: #ca8a04;">
                                    <i class="fa-solid fa-layer-group"></i>
                                </span>
                                <select class="form-select border-start-0 shadow-none" 
                                        id="filtroGrupoMatutino" 
                                        style="border-color: #facc15; background-color: #fefce8; color: #713f12;" 
                                        onchange="filtrarPorOpciones('tablaMatutino', 'filtroGradoMatutino', 'filtroGrupoMatutino')">
                                    <option value="">Todos los Grupos</option>
                                    <option value="A">Grupo A</option>
                                    <option value="B">Grupo B</option>
                                    <option value="C">Grupo C</option>
                                    <option value="D">Grupo D</option>
                                    <option value="E">Grupo E</option>
                                    <option value="F">Grupo F</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="tablaMatutino">
                            <thead class="cabecera-tabla-enlaces">
                                <tr>
                                    <th class="ps-4 py-3 small text-uppercase fw-bold">Grado y Grupo</th>
                                    <th class="py-3 small text-uppercase fw-bold">Enlace del Grupo</th>
                                    <th class="text-center py-3 small text-uppercase fw-bold" style="width: 140px;">Estado</th>
                                    <th class="text-center py-3 small text-uppercase fw-bold" style="width: 150px;">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($grupos_matutino)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-secondary py-4">
                                            <?php echo $error_enlaces ? 'No se pudieron cargar los grupos. Revisa que se haya corrido la migración.' : 'No hay grupos registrados en este turno.'; ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>

                                <?php foreach ($grupos_matutino as $g):
                                    $tiene_enlace = !empty($g['enlace_whatsapp']);
                                    $nombre_corto = $g['nombre_grado'] . '° ' . $g['nombre_grupo'];
                                    $js_nombre = htmlspecialchars(json_encode($nombre_corto, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                    $js_turno = htmlspecialchars(json_encode($g['turno']), ENT_QUOTES, 'UTF-8');
                                    $js_url = htmlspecialchars(json_encode((string)$g['enlace_whatsapp']), ENT_QUOTES, 'UTF-8');
                                ?>
                                <tr class="fila-grupo">
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center">
                                            <?php if ($tiene_enlace): ?>
                                                <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px; background-color: #fef9c3; color: #ca8a04;">
                                                    <i class="fa-solid fa-users"></i>
                                                </div>
                                            <?php else: ?>
                                                <div class="bg-secondary bg-opacity-10 text-secondary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                                    <i class="fa-solid fa-users"></i>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <span class="fw-bold nombre-grupo-texto d-block nombre-grupo"><?php echo htmlspecialchars($g['nombre_grado']); ?>° "<?php echo htmlspecialchars($g['nombre_grupo']); ?>"</span>
                                                <small class="text-secondary">Turno <?php echo htmlspecialchars($g['turno']); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($tiene_enlace): ?>
                                            <div class="d-flex align-items-center text-truncate" style="max-width: 380px;">
                                                <i class="fa-brands fa-whatsapp text-success fs-5 me-2"></i>
                                                <a href="<?php echo htmlspecialchars($g['enlace_whatsapp']); ?>" target="_blank" rel="noopener noreferrer" class="text-decoration-none font-monospace small enlace-whatsapp-texto enlace-texto">
                                                    <?php echo htmlspecialchars($g['enlace_whatsapp']); ?>
                                                </a>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-secondary small fst-italic">
                                                <i class="fa-solid fa-link-slash me-1"></i> Sin enlace registrado
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($tiene_enlace): ?>
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success rounded-pill px-3 py-1">
                                                <i class="fa-solid fa-circle-check me-1"></i> Asignado
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary border rounded-pill px-3 py-1">
                                                Pendiente
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center align-middle">
                                        <div class="d-flex justify-content-center align-items-center gap-1">
                                            <?php if ($tiene_enlace): ?>
                                                <button class="btn btn-light text-primary btn-sm rounded-circle shadow-sm" 
                                                        onclick="abrirModalEditar(<?php echo (int)$g['id_grupo']; ?>, <?php echo $js_nombre; ?>, <?php echo $js_turno; ?>, <?php echo $js_url; ?>)" 
                                                        title="Modificar Enlace" style="width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center;">
                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                </button>
                                                <button class="btn btn-light text-success btn-sm rounded-circle shadow-sm" 
                                                        onclick="probarEnlace(<?php echo $js_url; ?>)" 
                                                        title="Probar / Abrir Link" style="width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center;">
                                                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                                </button>
                                                <button class="btn btn-light text-danger btn-sm rounded-circle shadow-sm" 
                                                        onclick="confirmarEliminarEnlace(<?php echo (int)$g['id_grupo']; ?>, <?php echo $js_nombre; ?>)" 
                                                        title="Quitar Enlace" style="width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center;">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-warning text-dark btn-sm rounded-pill px-3 shadow-sm fw-semibold" 
                                                        onclick="abrirModalEditar(<?php echo (int)$g['id_grupo']; ?>, <?php echo $js_nombre; ?>, <?php echo $js_turno; ?>, '')" 
                                                        style="font-size: 0.78rem;">
                                                    <i class="fa-solid fa-plus me-1"></i> Asignar
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>

        <!-- ================= PANEL 2: TURNO VESPERTINO ================= -->
        <div class="tab-pane fade" id="panel-vespertino" role="tabpanel">
            <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                <div class="card-body p-4">

                    <!-- Filtros con estilo Azul Institucional - Vespertino -->
                    <div class="row g-2 mb-3 align-items-center justify-content-end">
                        <div class="col-12 col-sm-6 col-md-3">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text border-end-0" style="background-color: #e0f2fe; border-color: #38bdf8; color: #0284c7;">
                                    <i class="fa-solid fa-graduation-cap"></i>
                                </span>
                                <select class="form-select border-start-0 shadow-none" 
                                        id="filtroGradoVespertino" 
                                        style="border-color: #38bdf8; background-color: #f0f9ff; color: #0369a1;" 
                                        onchange="filtrarPorOpciones('tablaVespertino', 'filtroGradoVespertino', 'filtroGrupoVespertino')">
                                    <option value="">Todos los Grados</option>
                                    <option value="1°">1° Grado</option>
                                    <option value="2°">2° Grado</option>
                                    <option value="3°">3° Grado</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text border-end-0" style="background-color: #e0f2fe; border-color: #38bdf8; color: #0284c7;">
                                    <i class="fa-solid fa-layer-group"></i>
                                </span>
                                <select class="form-select border-start-0 shadow-none" 
                                        id="filtroGrupoVespertino" 
                                        style="border-color: #38bdf8; background-color: #f0f9ff; color: #0369a1;" 
                                        onchange="filtrarPorOpciones('tablaVespertino', 'filtroGradoVespertino', 'filtroGrupoVespertino')">
                                    <option value="">Todos los Grupos</option>
                                    <option value="A">Grupo A</option>
                                    <option value="B">Grupo B</option>
                                    <option value="C">Grupo C</option>
                                    <option value="D">Grupo D</option>
                                    <option value="E">Grupo E</option>
                                    <option value="F">Grupo F</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="tablaVespertino">
                            <thead class="cabecera-tabla-enlaces">
                                <tr>
                                    <th class="ps-4 py-3 small text-uppercase fw-bold">Grado y Grupo</th>
                                    <th class="py-3 small text-uppercase fw-bold">Enlace del Grupo</th>
                                    <th class="text-center py-3 small text-uppercase fw-bold" style="width: 140px;">Estado</th>
                                    <th class="text-center py-3 small text-uppercase fw-bold" style="width: 150px;">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($grupos_vespertino)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-secondary py-4">
                                            <?php echo $error_enlaces ? 'No se pudieron cargar los grupos. Revisa que se haya corrido la migración.' : 'No hay grupos registrados en este turno.'; ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>

                                <?php foreach ($grupos_vespertino as $g):
                                    $tiene_enlace = !empty($g['enlace_whatsapp']);
                                    $nombre_corto = $g['nombre_grado'] . '° ' . $g['nombre_grupo'];
                                    $js_nombre = htmlspecialchars(json_encode($nombre_corto, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                    $js_turno = htmlspecialchars(json_encode($g['turno']), ENT_QUOTES, 'UTF-8');
                                    $js_url = htmlspecialchars(json_encode((string)$g['enlace_whatsapp']), ENT_QUOTES, 'UTF-8');
                                ?>
                                <tr class="fila-grupo">
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center">
                                            <?php if ($tiene_enlace): ?>
                                                <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                                    <i class="fa-solid fa-users"></i>
                                                </div>
                                            <?php else: ?>
                                                <div class="bg-secondary bg-opacity-10 text-secondary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                                    <i class="fa-solid fa-users"></i>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <span class="fw-bold nombre-grupo-texto d-block nombre-grupo"><?php echo htmlspecialchars($g['nombre_grado']); ?>° "<?php echo htmlspecialchars($g['nombre_grupo']); ?>"</span>
                                                <small class="text-secondary">Turno <?php echo htmlspecialchars($g['turno']); ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($tiene_enlace): ?>
                                            <div class="d-flex align-items-center text-truncate" style="max-width: 380px;">
                                                <i class="fa-brands fa-whatsapp text-success fs-5 me-2"></i>
                                                <a href="<?php echo htmlspecialchars($g['enlace_whatsapp']); ?>" target="_blank" rel="noopener noreferrer" class="text-decoration-none font-monospace small enlace-whatsapp-texto enlace-texto">
                                                    <?php echo htmlspecialchars($g['enlace_whatsapp']); ?>
                                                </a>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-secondary small fst-italic">
                                                <i class="fa-solid fa-link-slash me-1"></i> Sin enlace registrado
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($tiene_enlace): ?>
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success rounded-pill px-3 py-1">
                                                <i class="fa-solid fa-circle-check me-1"></i> Asignado
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary border rounded-pill px-3 py-1">
                                                Pendiente
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center align-middle">
                                        <div class="d-flex justify-content-center align-items-center gap-1">
                                            <?php if ($tiene_enlace): ?>
                                                <button class="btn btn-light text-primary btn-sm rounded-circle shadow-sm" 
                                                        onclick="abrirModalEditar(<?php echo (int)$g['id_grupo']; ?>, <?php echo $js_nombre; ?>, <?php echo $js_turno; ?>, <?php echo $js_url; ?>)" 
                                                        title="Modificar Enlace" style="width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center;">
                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                </button>
                                                <button class="btn btn-light text-success btn-sm rounded-circle shadow-sm" 
                                                        onclick="probarEnlace(<?php echo $js_url; ?>)" 
                                                        title="Probar / Abrir Link" style="width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center;">
                                                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                                </button>
                                                <button class="btn btn-light text-danger btn-sm rounded-circle shadow-sm" 
                                                        onclick="confirmarEliminarEnlace(<?php echo (int)$g['id_grupo']; ?>, <?php echo $js_nombre; ?>)" 
                                                        title="Quitar Enlace" style="width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center;">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-warning text-dark btn-sm rounded-pill px-3 shadow-sm fw-semibold" 
                                                        onclick="abrirModalEditar(<?php echo (int)$g['id_grupo']; ?>, <?php echo $js_nombre; ?>, <?php echo $js_turno; ?>, '')" 
                                                        style="font-size: 0.78rem;">
                                                    <i class="fa-solid fa-plus me-1"></i> Asignar
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>

    </div>

</div>

<!-- ========================================================================= -->
<!-- MODAL: ASIGNAR / MODIFICAR ENLACE                                         -->
<!-- ========================================================================= -->
<div class="modal fade" id="modalEditarEnlace" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 18px;">
            
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold titulo-modulo" id="modalEnlaceTitulo">
                    <i class="fa-solid fa-link text-success me-2"></i> Enlace de WhatsApp
                </h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body p-4">
                <form id="formEnlaceWhatsApp">
                    <input type="hidden" id="modalIdGrupo" name="id_grupo">

                    <!-- VISTA 1: TARJETA DE GRUPO (CUANDO SE EDITA DESDE ACCIONES DE LA FILA) -->
                    <div id="contenedorDetalleFila" class="p-3 rounded-4 border d-flex align-items-center mb-3" style="background: linear-gradient(135deg, rgba(25, 135, 84, 0.05) 0%, rgba(13, 202, 240, 0.08) 100%); border-color: rgba(25, 135, 84, 0.2) !important;">
                        <div class="rounded-circle d-flex align-items-center justify-content-center me-3 shadow-sm flex-shrink-0" style="width: 44px; height: 44px; background: #ffffff; color: #198754;">
                            <i class="fa-solid fa-users fa-lg"></i>
                        </div>
                        <div>
                            <span class="text-secondary small d-block">Grupo a configurar:</span>
                            <h6 class="fw-bold mb-0 nombre-grupo-texto" id="modalDetalleGrupo">1° "A" (Matutino)</h6>
                        </div>
                    </div>

                    <!-- VISTA 2: SELECTORES DE DESTINO (SOLO CUANDO SE DA AL BOTÓN 'ASIGNAR ENLACE') -->
                    <div id="contenedorFiltrosNuevo" class="p-3 rounded-4 border mb-3 bg-light d-none">
                        <label class="small fw-bold text-secondary text-uppercase d-block mb-2">
                            <i class="fa-solid fa-school text-primary me-1"></i> Seleccionar Destino
                        </label>
                        <div class="row g-2">
                            <div class="col-12 col-md-4">
                                <label class="form-label small text-secondary mb-1">Turno *</label>
                                <select class="form-select form-select-sm shadow-none" id="modalSelectTurno" name="turno">
                                    <option value="" disabled selected>Elegir...</option>
                                    <option value="Matutino">Matutino</option>
                                    <option value="Vespertino">Vespertino</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-4">
                                <label class="form-label small text-secondary mb-1">Grado *</label>
                                <select class="form-select form-select-sm shadow-none" id="modalSelectGrado" name="grado">
                                    <option value="" disabled selected>Elegir...</option>
                                    <option value="1°">1° Grado</option>
                                    <option value="2°">2° Grado</option>
                                    <option value="3°">3° Grado</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-4">
                                <label class="form-label small text-secondary mb-1">Grupo *</label>
                                <select class="form-select form-select-sm shadow-none" id="modalSelectGrupo" name="grupo">
                                    <option value="" disabled selected>Elegir...</option>
                                    <option value="A">Grupo A</option>
                                    <option value="B">Grupo B</option>
                                    <option value="C">Grupo C</option>
                                    <option value="D">Grupo D</option>
                                    <option value="E">Grupo E</option>
                                    <option value="F">Grupo F</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Input para URL -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary mb-1">
                            <i class="fa-brands fa-whatsapp text-success me-1"></i> Enlace de Invitación de WhatsApp *
                        </label>
                        <div class="input-group">
                            <span class="input-group-text border-end-0">
                                <i class="fa-solid fa-link"></i>
                            </span>
                            <input type="url" 
                                   class="form-control border-start-0 ps-0 shadow-none font-monospace enlace-whatsapp-texto" 
                                   id="inputUrlWhatsapp" 
                                   name="url_whatsapp" 
                                   placeholder="https://chat.whatsapp.com/..." 
                                   required 
                                   autocomplete="off">
                        </div>
                        <small class="text-secondary d-block mt-1" style="font-size: 0.78rem;">
                            Copia el enlace completo de invitación desde la información del grupo en WhatsApp.
                        </small>
                    </div>
                </form>
            </div>

            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-success rounded-pill px-4 shadow-sm fw-bold" onclick="guardarEnlace()">
                    <i class="fa-solid fa-save me-2"></i> Guardar Enlace
                </button>
            </div>

        </div>
    </div>
</div>

<!-- ARCHIVO JS EXTERNO -->
<script src="../../assets/js/enlaces_whatsapp.js"></script>

<?php include '../layouts/footer.php'; ?>