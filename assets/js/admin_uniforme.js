/* assets/js/admin_uniforme.js - FINAL */
/* 1. JS encargado de la gestión de uniformes
incluye carga de alumnos, reportes, PDF, buscador y responsividad */

let alumnoSeleccionado = null;

document.addEventListener('DOMContentLoaded', function () {
    if (typeof actualizarSelectGrupos !== 'function') {
        window.actualizarSelectGrupos = function () {
            const turno = document.getElementById('filtroTurno').value;
            const selectGrupo = document.getElementById('filtroGrupo');
            const opciones = selectGrupo.querySelectorAll('option');
            selectGrupo.value = "";
            opciones.forEach(opcion => {
                const turnoGrupo = opcion.getAttribute('data-turno');
                if (!turnoGrupo) return;
                opcion.hidden = (turnoGrupo !== turno);
                opcion.style.display = (turnoGrupo === turno) ? '' : 'none';
            });
        };
    }
    actualizarSelectGrupos();
});

// Cargar la lista de alumnos según el grupo y gestionar el buscador
function cargarAlumnosObservaciones(silencioso = false) {
    const idGrupo = document.getElementById('filtroGrupo').value;
    const contenedor = document.getElementById('contenedor-tabla-uniforme');
    const cardBuscador = document.getElementById('card-buscador-alumnos');

    if (!idGrupo) { 
        if (!silencioso) Swal.fire('Atención', 'Selecciona un grupo', 'warning'); 
        return; 
    }

    if (!silencioso) {
        contenedor.innerHTML = `<div class="text-center py-5"><div class="spinner-border text-info"></div><p class="mt-2 text-muted">Cargando alumnos...</p></div>`;
    }

    const formData = new FormData();
    formData.append('accion', 'cargar_alumnos_grupo');
    formData.append('id_grupo', idGrupo);

    fetch('../../controller/UniformeAcciones.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(resp => {
            if (resp.status === 'success') {
                const alumnos = resp.data;
                
                if (alumnos.length === 0) {
                    if (cardBuscador) cardBuscador.classList.add('d-none');
                    contenedor.innerHTML = `<div class="alert alert-warning text-center">No hay alumnos registrados en este grupo.</div>`;
                } else {
                    // Mostrar buscador y limpiar campo
                    if (cardBuscador) {
                        cardBuscador.classList.remove('d-none');
                        const inputBusqueda = document.getElementById('inputBuscarAlumno');
                        if (inputBusqueda) inputBusqueda.value = '';
                        const btnLimpiar = document.getElementById('btnLimpiarBusqueda');
                        if (btnLimpiar) btnLimpiar.classList.add('d-none');
                    }

                    let html = `<div class="list-group shadow-sm">`;
                    alumnos.forEach(alum => {
                        const nombre = `${alum.nombre} ${alum.apellido_paterno} ${alum.apellido_materno}`;
                        html += `
                        <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center p-3"
                            onclick="seleccionarAlumno(${alum.id_usuario}, '${nombre.replace(/'/g, "\\'")}')" id="fila-${alum.id_usuario}">
                            <div class="d-flex align-items-center">
                                <div class="bg-light rounded-circle border d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                    <i class="fa-solid fa-user text-secondary"></i>
                                </div>
                                <div class="fw-bold text-uppercase">${nombre}</div>
                            </div>
                            <i class="fa-solid fa-chevron-right text-muted opacity-50"></i>
                        </button>`;
                    });
                    html += `</div>`;
                    contenedor.innerHTML = html;
                }
                resetFormularioLateral();
            } else { 
                Swal.fire('Error', resp.message, 'error'); 
            }
        })
        .catch(err => {
            console.error(err);
            contenedor.innerHTML = `<div class="alert alert-danger text-center">Error al conectar con el servidor.</div>`;
        });
}

// Filtrar alumnos en tiempo real con el input buscador
function filtrarAlumnosEnLista() {
    const input = document.getElementById('inputBuscarAlumno');
    const filtro = input.value.toLowerCase().trim();
    const btnLimpiar = document.getElementById('btnLimpiarBusqueda');
    const items = document.querySelectorAll('#contenedor-tabla-uniforme .list-group-item');

    if (btnLimpiar) {
        btnLimpiar.classList.toggle('d-none', filtro.length === 0);
    }

    let coincidencias = 0;

    items.forEach(item => {
        const texto = item.innerText.toLowerCase();
        if (texto.includes(filtro)) {
            item.style.setProperty('display', 'flex', 'important');
            coincidencias++;
        } else {
            item.style.setProperty('display', 'none', 'important');
        }
    });

    let noCoincidencias = document.getElementById('msg-sin-coincidencias');
    if (coincidencias === 0 && items.length > 0) {
        if (!noCoincidencias) {
            const contenedor = document.getElementById('contenedor-tabla-uniforme');
            const alertDiv = document.createElement('div');
            alertDiv.id = 'msg-sin-coincidencias';
            alertDiv.className = 'alert alert-light text-center border mt-2 text-muted';
            alertDiv.innerHTML = `<i class="fa-solid fa-user-slash me-2"></i> No se encontró a ningún alumno con ese nombre.`;
            contenedor.appendChild(alertDiv);
        }
    } else if (noCoincidencias) {
        noCoincidencias.remove();
    }
}

function limpiarBuscadorAlumnos() {
    const input = document.getElementById('inputBuscarAlumno');
    if (input) {
        input.value = '';
        filtrarAlumnosEnLista();
        input.focus();
    }
}

// Seleccionar alumno: activa los campos y maneja la visibilidad en móviles
function seleccionarAlumno(id, nombre) {
    document.getElementById('formObservacionesUniforme').reset();
    
    const checklist = document.getElementById('form-checklist-container');
    if (checklist) checklist.classList.remove('opacity-50', 'pointer-event-none');

    document.getElementById('btn-guardar-obs').disabled = false;

    const btnHist = document.getElementById('btn-pdf-individual');
    if (btnHist) { 
        btnHist.disabled = false; 
        btnHist.classList.remove('opacity-50'); 
    }

    if (alumnoSeleccionado) {
        const filaAnt = document.getElementById('fila-' + alumnoSeleccionado);
        if (filaAnt) filaAnt.classList.remove('active', 'bg-info', 'text-white');
    }
    const filaNueva = document.getElementById('fila-' + id);
    if (filaNueva) filaNueva.classList.add('active', 'bg-info', 'text-white');

    alumnoSeleccionado = id;
    document.getElementById('obs-alumno-id').value = id;
    document.getElementById('obs-alumno-nombre').innerText = nombre;

    // Solo conmuta y reposiciona la vista en dispositivos móviles/tablets
    mostrarFormularioRegistro();
}

// Guardar observación: envía datos, avisa, vuelve a la lista y refresca
function guardarObservacionUniforme() {
    const idAlumno = document.getElementById('obs-alumno-id').value;
    const nombre = document.getElementById('obs-alumno-nombre').innerText;
    const form = document.getElementById('formObservacionesUniforme');
    const checkboxes = form.querySelectorAll('input[type="checkbox"]:checked');
    const comentarios = document.getElementById('obsComentarios').value;

    if (checkboxes.length === 0 && comentarios.trim() === '') {
        Swal.fire('Atención', 'Selecciona al menos una falta o escribe un comentario.', 'warning');
        return;
    }

    Swal.fire({ title: 'Guardando...', didOpen: () => Swal.showLoading() });
    
    const formData = new FormData(form);
    formData.append('accion', 'guardar_incidente');
    formData.append('id_alumno', idAlumno);

    fetch('../../controller/UniformeAcciones.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'success') {
                Swal.fire({ 
                    icon: 'success', 
                    title: '¡Guardado!', 
                    text: `Reporte registrado para ${nombre}`, 
                    timer: 1400, 
                    showConfirmButton: false 
                }).then(() => {
                    volverAListaAlumnos();
                    cargarAlumnosObservaciones(true);
                });
            } else { 
                Swal.fire('Error', data.message, 'error'); 
            }
        })
        .catch(err => {
            console.error(err);
            Swal.fire('Error', 'No se pudo guardar la incidencia.', 'error');
        });
}

// Adaptación de pantallas: Conmutar vistas en móviles/tablets sin encimarse al navbar
function mostrarFormularioRegistro() {
    if (window.innerWidth < 992) {
        const colLista = document.getElementById('columna-lista-alumnos');
        const colForm = document.getElementById('columna-formulario-registro');

        if (colLista && colForm) {
            colLista.classList.add('d-none');
            colForm.classList.remove('d-none');

            // Calcula la altura del navbar superior para posicionar la vista justo debajo
            const navbar = document.querySelector('.navbar');
            const alturaNavbar = navbar ? navbar.offsetHeight + 20 : 100;
            const posicionFormulario = colForm.getBoundingClientRect().top + window.pageYOffset - alturaNavbar;

            window.scrollTo({
                top: Math.max(0, posicionFormulario),
                behavior: 'smooth'
            });
        }
    }
}

function volverAListaAlumnos() {
    if (window.innerWidth < 992) {
        const colLista = document.getElementById('columna-lista-alumnos');
        const colForm = document.getElementById('columna-formulario-registro');

        if (colLista && colForm) {
            colForm.classList.add('d-none');
            colLista.classList.remove('d-none');
        }
    }
    resetFormularioLateral();
}

function resetFormularioLateral() {
    alumnoSeleccionado = null;
    const form = document.getElementById('formObservacionesUniforme');
    if (form) form.reset();
    
    const checkContainer = document.getElementById('form-checklist-container');
    if (checkContainer) checkContainer.classList.add('opacity-50', 'pointer-event-none');
    
    const btnGuardar = document.getElementById('btn-guardar-obs');
    if (btnGuardar) btnGuardar.disabled = true;

    const btnHist = document.getElementById('btn-pdf-individual');
    if (btnHist) btnHist.disabled = true;

    const lblNombre = document.getElementById('obs-alumno-nombre');
    if (lblNombre) lblNombre.innerText = "---";

    const idInput = document.getElementById('obs-alumno-id');
    if (idInput) idInput.value = '';

    document.querySelectorAll('.list-group-item').forEach(el => el.classList.remove('active', 'bg-info', 'text-white'));
}

// Estadísticas Globales
function verReporteGlobal() {
    Swal.fire({ title: 'Cargando...', didOpen: () => Swal.showLoading() });
    const formData = new FormData();
    formData.append('accion', 'reporte_global');

    fetch('../../controller/UniformeAcciones.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            Swal.close();
            if (data.status === 'success') mostrarModalEstadisticas(data.data);
            else Swal.fire('Info', 'Sin datos aún.', 'info');
        });
}

function mostrarModalEstadisticas(stats) {
    let htmlAlumnos = '<ul class="list-group mb-3">';
    stats.alumnos.forEach((a, i) => {
        htmlAlumnos += `<li class="list-group-item d-flex justify-content-between"><span>#${i + 1} ${a.nombre} (${a.nombre_grado}°${a.nombre_grupo})</span> <span class="badge bg-danger">${a.total_reportes}</span></li>`;
    });
    htmlAlumnos += '</ul>';
    let htmlPrendas = '<div class="d-flex flex-wrap gap-2">';
    stats.prendas.forEach(p => {
        htmlPrendas += `<span class="badge bg-secondary p-2">${p.prenda}: ${p.cantidad}</span>`;
    });
    htmlPrendas += '</div>';
    Swal.fire({ title: 'Estadísticas Globales', html: `<div class="text-start"><h6>Top Alumnos</h6>${htmlAlumnos}<h6>Faltas Comunes</h6>${htmlPrendas}</div>`, width: '600px' });
}

// Generar PDF individual
function generarPDFIndividual() {
    const idAlumno = document.getElementById('obs-alumno-id').value;
    const nombre = document.getElementById('obs-alumno-nombre').innerText;
    if (!idAlumno) return;

    Swal.fire({ title: 'Cargando historial...', didOpen: () => Swal.showLoading() });
    const formData = new FormData();
    formData.append('accion', 'ver_historial_alumno');
    formData.append('id_alumno', idAlumno);

    fetch('../../controller/UniformeAcciones.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            Swal.close();
            if (data.status === 'success') pintarReporteEnModal(nombre, data.data, 'individual');
            else Swal.fire('Error', 'Error al cargar historial', 'error');
        });
}

// Generar PDF grupal
function generarReporteGrupoPDF() {
    const idGrupo = document.getElementById('filtroGrupo').value;
    const select = document.getElementById('filtroGrupo');
    const textoGrupo = select.options[select.selectedIndex]?.text || '';
    if (!idGrupo) { Swal.fire('Error', 'Selecciona un grupo', 'warning'); return; }

    Swal.fire({ title: 'Generando reporte...', didOpen: () => Swal.showLoading() });
    const formData = new FormData();
    formData.append('accion', 'ver_reporte_grupo');
    formData.append('id_grupo', idGrupo);

    fetch('../../controller/UniformeAcciones.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            Swal.close();
            if (data.status === 'success') pintarReporteEnModal(textoGrupo, data.data, 'grupal');
            else Swal.fire('Error', 'Error al cargar reporte', 'error');
        });
}

// Renderizar reporte en modal para previsualizar/imprimir
function pintarReporteEnModal(titulo, datos, tipo) {
    const contenedor = document.getElementById('area-impresion-uniforme');
    const fecha = new Date().toLocaleDateString('es-MX', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
    let html = '';

    if (tipo === 'individual') {
        if (datos.length === 0) {
            html = `
                <div style="width: 100%; height: 100%; padding: 20px; box-sizing: border-box; display: flex; flex-direction: column; justify-content: center;">
                    <div style="border: 10px double #DAA520; border-radius: 15px; padding: 40px; text-align: center; height: 100%; display: flex; flex-direction: column; justify-content: center; align-items: center;">
                        <div class="mb-4">
                            <i class="fa-solid fa-award text-warning" style="font-size: 80px;"></i>
                        </div>
                        <h1 class="text-uppercase fw-bold text-dark mb-2" style="font-family: 'Times New Roman', serif; letter-spacing: 3px; font-size: 40px;">
                            Reconocimiento
                        </h1>
                        <div style="width: 150px; height: 2px; background-color: #DAA520; margin: 10px auto 30px auto;"></div>
                        <p class="fs-4 text-muted mb-2">Se otorga el presente a:</p>
                        <div class="px-5 py-2 mb-4" style="border-bottom: 2px solid #ccc; min-width: 60%;">
                            <h2 class="fw-bold text-dark m-0" style="font-family: 'Times New Roman', serif; font-size: 32px;">
                                ${titulo}
                            </h2>
                        </div>
                        <p class="fs-5 w-75 mx-auto text-secondary mb-5">
                            Por su excelente conducta y cumplimiento del <br> 
                            <strong>Reglamento de Uniforme Escolar</strong>.
                        </p>
                        <div class="mt-auto pt-4 text-muted">
                            <p class="mb-0 fw-bold text-uppercase small">Escuela Secundaria Mariano Matamoros</p>
                            <small class="text-capitalize">${fecha}</small>
                        </div>
                    </div>
                </div>`;
        } else {
            let filas = datos.map(d => `
                <tr>
                    <td style="width: 15%;">${d.fecha}</td>
                    <td class="text-danger fw-bold">${d.detalles}</td>
                    <td>${d.comentarios || '---'}</td>
                    <td style="width: 20%;"><small>${d.reporto}</small></td>
                </tr>`).join('');

            html = `
                <div class="text-center mb-5">
                    <h2 class="fw-bold text-dark">Reporte de Incidencias</h2>
                    <h4 class="text-muted border-bottom d-inline-block pb-2 px-4">${titulo}</h4>
                    <p class="small text-muted mt-2">${fecha}</p>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" style="font-size: 0.9rem;">
                        <thead class="table-dark text-center">
                            <tr>
                                <th>Fecha</th>
                                <th>Faltas</th>
                                <th>Observaciones</th>
                                <th>Reportó</th>
                            </tr>
                        </thead>
                        <tbody>${filas}</tbody>
                    </table>
                </div>
                <div class="row mt-5 pt-5 text-center">
                    <div class="col-6">
                        <br><hr class="w-50 mx-auto border-dark">
                        <small class="fw-bold">Firma del Tutor</small>
                    </div>
                    <div class="col-6">
                        <br><hr class="w-50 mx-auto border-dark">
                        <small class="fw-bold">Coordinación Académica</small>
                    </div>
                </div>`;
        }
    } else {
        let filas = '';
        datos.forEach((alum, i) => {
            let estado = alum.historial_legible.length > 0
                ? `<span class="text-danger fw-bold">${alum.historial_legible.length} Faltas</span>`
                : `<span class="text-success fw-bold">Excelente</span>`;

            let ultimas = alum.historial_legible.slice(0, 3).map(h => h.detalles).join(' | ');

            filas += `
                <tr>
                    <td>${i + 1}</td>
                    <td class="text-start fw-bold">${alum.nombre} ${alum.apellido_paterno}</td>
                    <td>${estado}</td>
                    <td class="small text-muted">${ultimas || 'Sin incidencias'}</td>
                </tr>`;
        });

        html = `
            <div class="text-center mb-4">
                <h3 class="fw-bold">Reporte General de Uniforme</h3>
                <h5 class="text-muted">Grupo: ${titulo}</h5>
                <small>${fecha}</small>
            </div>
            <table class="table table-sm table-bordered text-center align-middle">
                <thead class="bg-light">
                    <tr>
                        <th style="width: 5%;">#</th>
                        <th style="width: 35%;">Alumno</th>
                        <th style="width: 15%;">Estado</th>
                        <th>Últimas Faltas</th>
                    </tr>
                </thead>
                <tbody>${filas}</tbody>
            </table>`;
    }

    contenedor.innerHTML = html;
    new bootstrap.Modal(document.getElementById('modalReportePDF')).show();
}

// Descargar PDF con html2pdf
function descargarPDFUniforme() {
    const element = document.getElementById('area-impresion-uniforme');
    const btn = document.querySelector('#modalReportePDF .btn-danger');
    btn.innerHTML = 'Generando...'; 
    btn.disabled = true;
    
    const opt = { 
        margin: 0.5, 
        filename: 'Reporte_Uniforme.pdf', 
        image: { type: 'jpeg', quality: 0.98 }, 
        html2canvas: { scale: 2 }, 
        jsPDF: { unit: 'in', format: 'letter', orientation: 'portrait' } 
    };
    
    html2pdf().set(opt).from(element).save().then(() => {
        btn.innerHTML = '<i class="fa-solid fa-download me-2"></i> Descargar PDF'; 
        btn.disabled = false;
        Swal.close();
    });
}