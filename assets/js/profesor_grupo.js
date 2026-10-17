/* assets/js/profesor_grupo.js */
/* 1. JS encargado de la gestión del grupo por parte del profesor  
incluye tareas, asistencia, historial y calificaciones */
document.addEventListener('DOMContentLoaded', function () {
    if (document.querySelector('.switch-asistencia')) {
        cargarAsistenciaFecha(true); // true = carga silenciosa, sin Swal
    }
});
let ultimaConsulta = 0;

function mostrarSeccion(seccion) {
    document.querySelectorAll('.seccion-contenido').forEach(el => el.classList.add('d-none'));
    document.querySelectorAll('.list-group-item-action').forEach(btn => {
        btn.classList.remove('active', 'border-start', 'border-5', 'border-primary');
    });

    const sec = document.getElementById('sec-' + seccion);
    if (sec) sec.classList.remove('d-none');

    const btnActivo = document.getElementById('btn-' + seccion);
    if (btnActivo) btnActivo.classList.add('active', 'border-start', 'border-5', 'border-primary');
}

let modalTareaInstance;
function abrirModalTarea() {
    document.getElementById('formTarea').reset();
    document.getElementById('fileNameDisplay').innerText = '';
    const modalEl = document.getElementById('modalTarea');
    modalTareaInstance = new bootstrap.Modal(modalEl);
    modalTareaInstance.show();
}

function guardarTareaGrupo() {
    const idClase = document.getElementById('idClaseActual').value;
    const titulo = document.getElementById('tareaTitulo').value;
    const fecha = document.getElementById('tareaFecha').value;
    const periodo = document.getElementById('tareaPeriodo').value;
    const desc = document.getElementById('tareaInstrucciones').value;
    const archivoInput = document.getElementById('fileTarea');

    if (!titulo || !fecha) {
        Swal.fire('Atención', 'Título y fecha obligatorios.', 'warning');
        return;
    }

    const formData = new FormData();
    formData.append('accion', 'crear');
    formData.append('id_grupo', idClase);
    formData.append('titulo', titulo);
    formData.append('fecha_entrega', fecha);
    formData.append('periodo', periodo);
    formData.append('descripcion', desc);
    if (archivoInput.files.length > 0) formData.append('archivo', archivoInput.files[0]);

    Swal.fire({ title: 'Publicando...', didOpen: () => Swal.showLoading() });

    fetch('../../controller/TareaAcciones.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'success') {
                Swal.fire('¡Éxito!', 'Tarea agregada.', 'success').then(() => location.reload());
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        })
        .catch(err => Swal.fire('Error', 'Error de red o servidor', 'error'));
}

function eliminarTarea(id) {
    Swal.fire({
        title: '¿Eliminar tarea?',
        text: "Se borrarán todas las entregas asociadas.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'Sí, eliminar'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('accion', 'eliminar');
            formData.append('id_tarea', id);

            fetch('../../controller/TareaAcciones.php', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'success') {
                        Swal.fire('Eliminado', 'La tarea ha sido eliminada.', 'success').then(() => location.reload());
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                });
        }
    });
}

function exportarDetalleTarea(idTarea, tituloTarea) {
    Swal.fire({ title: 'Generando reporte...', didOpen: () => Swal.showLoading() });

    const formData = new FormData();
    formData.append('accion', 'obtener_entregas');
    formData.append('id_tarea', idTarea);

    fetch('../../controller/TareaAcciones.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            Swal.close();
            if (data.status === 'success' && data.data.length > 0) {
                let csv = ['"Alumno","Fecha Entrega","Calificación","Comentarios"'];
                data.data.forEach(e => {
                    const nombre = `${e.nombre} ${e.apellido_paterno}`;
                    const fecha = e.fecha_entrega || 'No entregó';
                    const calif = e.calificacion || '-';
                    const coment = (e.comentarios || '').replace(/"/g, '""');
                    csv.push(`"${nombre}","${fecha}","${calif}","${coment}"`);
                });
                downloadCSV(csv.join("\n"), `Reporte - ${tituloTarea}.csv`);
            } else {
                Swal.fire('Info', 'No hay entregas para exportar.', 'info');
            }
        })
        .catch(err => {
            Swal.close();
            Swal.fire('Error', 'No se pudo conectar con el servidor.', 'error');
        });
}

function downloadCSV(csv, filename) {
    let csvFile = new Blob([csv], { type: "text/csv;charset=utf-8;" });
    let downloadLink = document.createElement("a");
    downloadLink.download = filename;
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = "none";
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}

function actualizarContadores() {
    const checkboxes = document.querySelectorAll('.switch-asistencia');
    let presentes = 0; let faltas = 0;
    checkboxes.forEach(chk => {
        const idParts = chk.id.split('-');
        if (idParts.length > 1) {
            const label = document.getElementById('label-' + idParts[1]);
            if (chk.checked) {
                presentes++;
                if (label) { label.innerText = 'Presente'; label.classList.replace('text-danger', 'text-success'); }
            } else {
                faltas++;
                if (label) { label.innerText = 'Falta'; label.classList.replace('text-success', 'text-danger'); }
            }
        }
    });
    const cPres = document.getElementById('count-presentes');
    const cFalt = document.getElementById('count-faltas');
    if (cPres) cPres.innerText = presentes;
    if (cFalt) cFalt.innerText = faltas;
}
function cargarAsistenciaFecha(silencioso = false) {
    // OJO: con onchange="cargarAsistenciaFecha()" no llega argumento, así que silencioso = false
    const idClase = document.getElementById('idClaseActual').value;
    const fecha = document.getElementById('fechaAsistencia').value;
    const labelFecha = document.getElementById('fecha-texto');

    const opcionesFecha = { weekday: 'long', year: 'numeric', month: 'short', day: 'numeric' };
    labelFecha.innerText = new Date(fecha + 'T00:00:00').toLocaleDateString('es-MX', opcionesFecha);

    if (!silencioso) Swal.fire({ title: 'Cargando...', timer: 500, didOpen: () => Swal.showLoading() });

    const miConsulta = ++ultimaConsulta; // evita que una respuesta vieja pise a una nueva

    const formData = new FormData();
    formData.append('accion', 'consultar_fecha');
    formData.append('id_clase', idClase);
    formData.append('fecha', fecha);

    fetch('../../controller/AsistenciaAcciones.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (miConsulta !== ultimaConsulta) return;
            const registros = data.data || {};
            document.querySelectorAll('.switch-asistencia').forEach(chk => {
                const idAlumno = chk.id.split('-')[1];
                chk.checked = registros[idAlumno] ? registros[idAlumno] === 'Presente' : true;
            });
            actualizarContadores();
        })
        .catch(() => Swal.fire('Error', 'No se pudo cargar la asistencia.', 'error'));
}

function guardarAsistencia() {
    const idClase = document.getElementById('idClaseActual').value;
    const fecha = document.getElementById('fechaAsistencia').value;
    const filas = document.querySelectorAll('#tablaAsistencia tbody tr');
    let listaAsistencia = [];

    filas.forEach(fila => {
        const idAlumno = fila.getAttribute('data-id-alumno');
        const checkbox = fila.querySelector('.switch-asistencia');
        if (checkbox) {
            const estado = checkbox.checked ? 'Presente' : 'Falta';
            listaAsistencia.push({ id: idAlumno, estado: estado });
        }
    });

    const formData = new FormData();
    formData.append('accion', 'guardar_asistencia');
    formData.append('id_clase', idClase);
    formData.append('fecha', fecha);
    formData.append('datos', JSON.stringify(listaAsistencia));

    Swal.fire({ title: 'Guardando...', didOpen: () => Swal.showLoading() });

    fetch('../../controller/AsistenciaAcciones.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'success') Swal.fire({ icon: 'success', title: '¡Guardado!', timer: 1500, showConfirmButton: false });
            else Swal.fire('Error', data.message, 'error');
        });
}

// Esta función sigue existiendo por si se usa en otro lado, pero exportarExcel usa la nueva
function abrirModalAsistencia() {
    const modalEl = document.getElementById('modalRangoAsistencia');
    if(modalEl) new bootstrap.Modal(modalEl).show();
}

// Esta función era la antigua exportación de asistencia. Se mantiene por seguridad.
function generarReporteAsistencia() {
    const inicio = document.getElementById('fechaInicioRep').value;
    const fin = document.getElementById('fechaFinRep').value;
    const idClase = document.getElementById('idClaseActual').value;

    if (!inicio || !fin) { Swal.fire('Error', 'Selecciona fechas', 'warning'); return; }
    Swal.fire({ title: 'Generando...', didOpen: () => Swal.showLoading() });

    const formData = new FormData();
    formData.append('accion', 'reporte_rango');
    formData.append('id_clase', idClase);
    formData.append('fecha_inicio', inicio);
    formData.append('fecha_fin', fin);

    fetch('../../controller/AsistenciaAcciones.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'success') {
                const ws = XLSX.utils.json_to_sheet(data.data);
                const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, "Asistencia");
                XLSX.writeFile(wb, `Asistencia_${inicio}_al_${fin}.xlsx`);
                Swal.close();
            } else {
                Swal.fire('Info', data.message || 'Sin datos', 'info');
            }
        });
}

let alumnoSeleccionadoNombre = '';

function verHistorial(idAlumno, nombreAlumno) {
    const idClase = document.getElementById('idClaseActual').value;
    alumnoSeleccionadoNombre = nombreAlumno;

    document.getElementById('historial-nombre').innerText = nombreAlumno;
    document.getElementById('hist-asistencia').innerText = '...';
    document.getElementById('hist-faltas').innerText = '...';
    document.getElementById('hist-tareas').innerText = '...';
    document.getElementById('lista-hist-tareas').innerHTML = '<tr><td colspan="3" class="text-center">Cargando...</td></tr>';

    const modal = new bootstrap.Modal(document.getElementById('modalHistorial'));
    modal.show();

    const formData = new FormData();
    formData.append('accion', 'ver_historial');
    formData.append('id_clase', idClase);
    formData.append('id_alumno', idAlumno);

    fetch('../../controller/HistorialAcciones.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'success') {
                const d = data.data;
                document.getElementById('hist-asistencia').innerText = d.asistencia_porcentaje + '%';
                document.getElementById('hist-faltas').innerText = d.faltas + ' Faltas';
                document.getElementById('hist-tareas').innerText = d.total_tareas;

                const tbody = document.getElementById('lista-hist-tareas');
                tbody.innerHTML = '';
                if (d.tareas_lista.length > 0) {
                    d.tareas_lista.forEach(t => {
                        tbody.innerHTML += `<tr>
                        <td class="fw-bold">${t.titulo} <br> <small class="text-muted">${t.periodo}</small></td>
                        <td>${t.fecha_vencimiento}</td>
                        <td><span class="badge bg-secondary">Pendiente</span></td>
                    </tr>`;
                    });
                } else {
                    tbody.innerHTML = '<tr><td colspan="3" class="text-center text-muted">Sin tareas.</td></tr>';
                }
            }
        });
}

function exportarHistorialAlumno() {
    const elemento = document.querySelector('#modalHistorial .modal-content');
    const opt = {
        margin: 0.5,
        filename: `Historial_${alumnoSeleccionadoNombre.replace(/\s/g, '_')}.pdf`,
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2 },
        jsPDF: { unit: 'in', format: 'letter', orientation: 'portrait' }
    };

    Swal.fire({ title: 'Generando PDF...', didOpen: () => Swal.showLoading() });
    html2pdf().set(opt).from(elemento).save().then(() => Swal.close());
}

function guardarNotaCelda(input, idTarea, idAlumno) {
    const nota = input.value;
    if (nota !== '' && (nota < 0 || nota > 10)) {
        Swal.fire('Error', '0 a 10', 'error'); input.value = ''; return;
    }
    input.classList.add('bg-warning', 'bg-opacity-10');

    const formData = new FormData();
    formData.append('accion', 'guardar_nota_celda');
    formData.append('id_tarea', idTarea);
    formData.append('id_alumno', idAlumno);
    formData.append('calificacion', nota);

    fetch('../../controller/CalificarAcciones.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'success') {
                input.classList.remove('bg-warning', 'bg-opacity-10');
                input.classList.add('text-success');
                setTimeout(() => input.classList.remove('text-success'), 1000);
                recalcularPromedioFila(input.closest('tr'));
            } else {
                input.classList.add('bg-danger', 'text-white');
            }
        });
}

function recalcularPromedioFila(tr) {
    const inputs = tr.querySelectorAll('input');
    let suma = 0; let contador = 0;
    inputs.forEach(inp => {
        const val = parseFloat(inp.value);
        if (!isNaN(val)) { suma += val; contador++; }
    });
    const celdaProm = tr.querySelector('.cell-promedio');
    if (celdaProm) {
        if (contador > 0) {
            const promedio = (suma / contador).toFixed(1);
            celdaProm.innerText = promedio;
            celdaProm.classList.remove('text-danger', 'text-dark');
            celdaProm.classList.add(promedio < 6.0 ? 'text-danger' : 'text-dark');
        } else {
            celdaProm.innerText = '-';
        }
    }
}

function generarReporteDesempeno() {
    const tablaOriginal = document.getElementById('tablaSabana');
    if (!tablaOriginal) { Swal.fire('Error', 'No hay datos para generar el reporte', 'error'); return; }

    if (window.chartInstance1) window.chartInstance1.destroy();
    if (window.chartInstance2) window.chartInstance2.destroy();

    const filas = tablaOriginal.querySelectorAll('tbody tr');
    let nombres = [];
    let promedios = [];
    let aprobados = 0;
    let reprobados = 0;

    const theadOriginal = tablaOriginal.querySelector('thead tr');
    const tbodyPreview = document.getElementById('tbody-reporte-clone');
    const theadPreview = document.getElementById('thead-reporte-clone');

    theadPreview.innerHTML = theadOriginal.innerHTML;
    tbodyPreview.innerHTML = '';

    filas.forEach(fila => {
        const nuevaFila = document.createElement('tr');
        const celdas = fila.querySelectorAll('td');
        let nombreAlumno = '';
        let promedioValor = 0;

        celdas.forEach((celda, index) => {
            const nuevaCelda = document.createElement('td');
            const input = celda.querySelector('input');

            if (input) {
                nuevaCelda.innerText = input.value !== '' ? input.value : '-';
            } else {
                nuevaCelda.innerText = celda.innerText.trim();
                if (index === 0) nombreAlumno = celda.innerText.trim().split(' ')[0];
                if (celda.classList.contains('cell-promedio')) {
                    promedioValor = parseFloat(celda.innerText.trim());
                    if (promedioValor < 6) nuevaCelda.classList.add('text-danger', 'fw-bold');
                }
            }
            nuevaFila.appendChild(nuevaCelda);
        });
        tbodyPreview.appendChild(nuevaFila);

        if (!isNaN(promedioValor) && promedioValor > 0) {
            nombres.push(nombreAlumno);
            promedios.push(promedioValor);
            if (promedioValor >= 6) aprobados++; else reprobados++;
        }
    });

    const ctx1 = document.getElementById('chartPromediosModal').getContext('2d');
    window.chartInstance1 = new Chart(ctx1, {
        type: 'bar',
        data: {
            labels: nombres,
            datasets: [{
                label: 'Promedio',
                data: promedios,
                backgroundColor: '#0d6efd',
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, max: 10 } }
        }
    });

    const ctx2 = document.getElementById('chartAprobacionModal').getContext('2d');
    window.chartInstance2 = new Chart(ctx2, {
        type: 'doughnut',
        data: {
            labels: ['Aprobados', 'Reprobados'],
            datasets: [{
                data: [aprobados, reprobados],
                backgroundColor: ['#198754', '#dc3545']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });

    const modalReporte = new bootstrap.Modal(document.getElementById('modalReporteGrupal'));
    modalReporte.show();
}

function descargarPDFDesdeModal() {
    const elemento = document.getElementById('area-impresion-reporte');

    const opt = {
        margin: 0.3,
        filename: 'Reporte_Grupal_Completo.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2 },
        jsPDF: { unit: 'in', format: 'letter', orientation: 'landscape' }
    };

    const btn = document.querySelector('#modalReporteGrupal .btn-primary');
    const textoOriginal = btn.innerHTML;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Generando...';
    btn.disabled = true;

    html2pdf().set(opt).from(elemento).save().then(() => {
        btn.innerHTML = textoOriginal;
        btn.disabled = false;

        Swal.fire({
            icon: 'success',
            title: 'PDF Descargado',
            timer: 1500,
            showConfirmButton: false
        });
    });
}

function abrirModalAnuncio() {
    const modal = new bootstrap.Modal(document.getElementById('modalAnuncioClase'));
    modal.show();
}

function guardarAnuncioClase() {
    const form = document.getElementById('formAnuncioClase');
    const formData = new FormData(form);

    fetch('../../controller/AnuncioClaseAcciones.php', {
        method: 'POST',
        body: formData
    })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: '¡Publicado!',
                    text: data.message,
                    showConfirmButton: false,
                    timer: 1500
                }).then(() => {
                    location.reload(); 
                });
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        })
        .catch(error => {
            console.error(error);
            Swal.fire('Error', 'Hubo un problema de conexión', 'error');
        });
}

function eliminarAnuncio(id) {
    Swal.fire({
        title: '¿Eliminar aviso?',
        text: "No podrás revertir esto.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Sí, eliminar'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire('Eliminado', 'El aviso ha sido borrado.', 'success');
        }
    })
}

// ============================================
// FUNCIÓN UNIFICADA DE EXPORTACIÓN
// ============================================
function exportarExcel(tipo) {
    const idClase = document.getElementById('idClaseActual').value;

    if (tipo === 'Reporte de Asistencia') {
        Swal.fire({
            title: '📅 Exportar Asistencia',
            html: `
                <p class="text-muted small">Selecciona un rango de fechas o deja vacío para descargar todo el historial.</p>
                <div class="row g-2 mb-3">
                    <div class="col-6 text-start">
                        <label class="form-label fw-bold small">Desde:</label>
                        <input type="date" id="swal-inicio" class="form-control form-control-sm">
                    </div>
                    <div class="col-6 text-start">
                        <label class="form-label fw-bold small">Hasta:</label>
                        <input type="date" id="swal-fin" class="form-control form-control-sm">
                    </div>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: '<i class="fa-solid fa-download"></i> Descargar',
            confirmButtonColor: '#198754',
            cancelButtonText: 'Cancelar',
            preConfirm: () => {
                return [
                    document.getElementById('swal-inicio').value,
                    document.getElementById('swal-fin').value
                ]
            }
        }).then((result) => {
            if (result.isConfirmed) {
                const [inicio, fin] = result.value;
                let url = '../../controller/ExportarAsistencia.php?id_clase=' + idClase;

                if (inicio && fin) {
                    url += `&inicio=${inicio}&fin=${fin}`;
                } else if (inicio || fin) {
                    Swal.fire('Error', 'Debes seleccionar ambas fechas o ninguna.', 'warning');
                    return;
                }
                window.location.href = url;
            }
        });

    } else if (tipo === 'Lista de Alumnos') {
        const tabla = document.getElementById('tablaAlumnos');
        if(tabla) {
            const wb = XLSX.utils.table_to_book(tabla, { sheet: "Alumnos" });
            XLSX.writeFile(wb, "Lista_Alumnos.xlsx");
        }
    } else if (tipo === 'Lista de Tareas') {
        Swal.fire('Info', 'Usa los botones individuales de cada tarea.', 'info');
    } else if (tipo === 'Sábana de Calificaciones') {
        // LÓGICA DE EXPORTACIÓN REAL (PHP)
        const selectPeriodo = document.getElementById('selectPeriodo');
        let periodo = 'Trimestre 1';

        if (selectPeriodo) {
            periodo = selectPeriodo.value;
        }

        Swal.fire({
            title: 'Descargar Calificaciones',
            text: `¿Generar reporte Excel del ${periodo}?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: '<i class="fa-solid fa-download"></i> Sí, descargar',
            confirmButtonColor: '#198754',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `../../controller/ExportarSabana.php?id_clase=${idClase}&periodo=${encodeURIComponent(periodo)}`;
            }
        });
    }
}
/* assets/js/asistencia_rango.js
   Vista de asistencia "Por rango": ver varias fechas a la vez, corregir, imprimir y exportar.
   Requiere SweetAlert2 (Swal), #idClaseActual y la tabla #tablaAsistencia (para leer los alumnos).
   Incluir DESPUÉS de profesor_grupo.js */

const URL_ASISTENCIA = '../../controller/AsistenciaAcciones.php';
const URL_EXPORTAR_ASISTENCIA = '../../controller/ExportarAsistencia.php';

let rangoDatos = { fechas: [], mapa: {} };
let rangoCambios = {};          // { 'YYYY-MM-DD|idAlumno': 'Presente' | 'Falta' }
let rangoCargado = false;
let rangoInicioCargado = '';
let rangoFinCargado = '';

document.addEventListener('DOMContentLoaded', () => {
    const tabla = document.getElementById('tablaRango');
    if (!tabla) return;
    // Un solo listener para todas las celdas (aunque se vuelva a dibujar la tabla)
    tabla.addEventListener('click', e => {
        const td = e.target.closest('td.celda-asistencia');
        if (td) alternarCeldaRango(td);
    });
});

/* ---------- Utilidades ---------- */

function escaparHtml(texto) {
    return String(texto).replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));
}

function formatearFechaLarga(fecha) {
    return new Date(fecha + 'T00:00:00').toLocaleDateString('es-MX', { day: 'numeric', month: 'long', year: 'numeric' });
}

// Los alumnos se leen de la tabla de la vista "Por día" (ya viene renderizada por PHP)
function obtenerAlumnosPantalla() {
    return Array.from(document.querySelectorAll('#tablaAsistencia tbody tr[data-id-alumno]')).map(tr => {
        const nombreEl = tr.querySelector('.fw-bold.text-dark');
        return {
            id: tr.getAttribute('data-id-alumno'),
            nombre: nombreEl ? nombreEl.innerText.trim() : 'Alumno ' + tr.getAttribute('data-id-alumno')
        };
    });
}

/* ---------- Cambio de modo ---------- */

function cambiarModoAsistencia(modo) {
    document.getElementById('vistaDia').classList.toggle('d-none', modo !== 'dia');
    document.getElementById('vistaRango').classList.toggle('d-none', modo !== 'rango');
    if (modo === 'rango' && !rangoCargado) cargarRangoAsistencia();
}

/* ---------- Cargar y dibujar ---------- */

async function cargarRangoAsistencia() {
    const idClase = document.getElementById('idClaseActual').value;
    const inicio = document.getElementById('rangoInicio').value;
    const fin = document.getElementById('rangoFin').value;

    if (!inicio || !fin) {
        Swal.fire('Atención', 'Selecciona la fecha inicial y la final.', 'warning');
        return;
    }
    if (inicio > fin) {
        Swal.fire('Atención', 'La fecha inicial no puede ser mayor que la final.', 'warning');
        return;
    }

    if (Object.keys(rangoCambios).length > 0) {
        const r = await Swal.fire({
            title: 'Cambios sin guardar',
            text: 'Si cargas otro rango perderás los cambios que no has guardado. ¿Continuar?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, continuar',
            cancelButtonText: 'Cancelar'
        });
        if (!r.isConfirmed) return;
    }

    Swal.fire({ title: 'Cargando...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

    const fd = new FormData();
    fd.append('accion', 'consultar_rango');
    fd.append('id_clase', idClase);
    fd.append('fecha_inicio', inicio);
    fd.append('fecha_fin', fin);

    try {
        const resp = await fetch(URL_ASISTENCIA, { method: 'POST', body: fd });
        const data = await resp.json();

        if (data.status !== 'success') {
            Swal.fire('Error', data.message || 'No se pudo cargar la asistencia.', 'error');
            return;
        }

        rangoDatos = { fechas: data.data.fechas || [], mapa: Object.assign({}, data.data.mapa) };
        rangoCambios = {};
        rangoCargado = true;
        rangoInicioCargado = inicio;
        rangoFinCargado = fin;

        renderRangoAsistencia();
        Swal.close();
    } catch (err) {
        console.error(err);
        Swal.fire('Error', 'Error de red o del servidor.', 'error');
    }
}

function renderRangoAsistencia() {
    const alumnos = obtenerAlumnosPantalla();
    const { fechas, mapa } = rangoDatos;
    const thead = document.querySelector('#tablaRango thead');
    const tbody = document.querySelector('#tablaRango tbody');

    if (fechas.length === 0 || alumnos.length === 0) {
        thead.innerHTML = '';
        tbody.innerHTML = '<tr><td class="text-center text-muted py-5">' +
            (alumnos.length === 0
                ? 'No hay alumnos en este grupo.'
                : 'No hay asistencias registradas en este rango. Toma asistencia en la vista "Por día" y vuelve a consultar.') +
            '</td></tr>';
        actualizarBotonesRango();
        return;
    }

    let head = '<tr><th class="col-alumno text-start ps-3">Alumno</th>';
    fechas.forEach(f => {
        const d = new Date(f + 'T00:00:00');
        const dia = d.getDate();
        const mes = d.toLocaleDateString('es-MX', { month: 'short' }).replace('.', '');
        const titulo = d.toLocaleDateString('es-MX', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        head += `<th class="text-center" title="${escaparHtml(titulo)}">${dia}<div class="text-muted" style="font-size:.65rem;font-weight:normal">${escaparHtml(mes)}</div></th>`;
    });
    head += '<th class="text-center">A</th><th class="text-center">%</th></tr>';
    thead.innerHTML = head;

    let body = '';
    alumnos.forEach((al, i) => {
        body += `<tr data-id-alumno="${escaparHtml(al.id)}">` +
            `<td class="col-alumno text-start ps-3 fw-semibold">${i + 1}. ${escaparHtml(al.nombre)}</td>`;
        fechas.forEach(f => {
            const estado = (mapa[al.id] || {})[f] || '';
            body += `<td class="celda-asistencia" data-fecha="${escaparHtml(f)}" data-id="${escaparHtml(al.id)}" data-estado="${escaparHtml(estado)}"></td>`;
        });
        body += '<td class="cell-a fw-bold"></td><td class="cell-pct fw-bold"></td></tr>';
    });
    tbody.innerHTML = body;

    tbody.querySelectorAll('td.celda-asistencia').forEach(td => pintarCeldaRango(td, td.dataset.estado));
    tbody.querySelectorAll('tr').forEach(recalcularFilaRango);
    actualizarBotonesRango();
}

function pintarCeldaRango(td, estado) {
    td.dataset.estado = estado || '';
    if (estado === 'Presente') {
        td.innerHTML = '<i class="fa-solid fa-check text-success"></i>';
    } else if (estado === 'Falta') {
        td.innerHTML = '<i class="fa-solid fa-xmark text-danger"></i>';
    } else if (estado === 'Retardo') {
        td.innerHTML = '<span class="fw-bold text-warning">R</span>';
    } else {
        td.innerHTML = '<span class="text-muted">·</span>';
    }
}

/* ---------- Edición ---------- */

function alternarCeldaRango(td) {
    // Vacío o Falta -> Presente; Presente (o Retardo) -> Falta
    const nuevo = td.dataset.estado === 'Presente' ? 'Falta' : 'Presente';
    pintarCeldaRango(td, nuevo);

    const { fecha, id } = td.dataset;
    const original = (rangoDatos.mapa[id] || {})[fecha] || '';
    const clave = fecha + '|' + id;

    if (nuevo === original) delete rangoCambios[clave];
    else rangoCambios[clave] = nuevo;

    td.classList.toggle('celda-modificada', clave in rangoCambios);
    recalcularFilaRango(td.closest('tr'));
    actualizarBotonesRango();
}

// A = asistencias (Presente/Retardo). % = A sobre los días con registro de ese alumno
function recalcularFilaRango(tr) {
    let asistencias = 0;
    let registrados = 0;
    tr.querySelectorAll('td.celda-asistencia').forEach(td => {
        const e = td.dataset.estado;
        if (e) {
            registrados++;
            if (e === 'Presente' || e === 'Retardo') asistencias++;
        }
    });
    tr.querySelector('.cell-a').textContent = asistencias;
    tr.querySelector('.cell-pct').textContent = registrados ? Math.round((asistencias / registrados) * 100) : 0;
}

function actualizarBotonesRango() {
    const hayFechas = rangoDatos.fechas.length > 0;
    const nCambios = Object.keys(rangoCambios).length;

    document.getElementById('btnImprimirRango').disabled = !hayFechas;
    document.getElementById('btnExcelRango').disabled = !hayFechas;

    const btnGuardar = document.getElementById('btnGuardarRango');
    btnGuardar.disabled = nCambios === 0;
    btnGuardar.innerHTML = '<i class="fa-solid fa-save me-2"></i> Guardar cambios' + (nCambios ? ` (${nCambios})` : '');
}

async function guardarRango() {
    const idClase = document.getElementById('idClaseActual').value;
    const cambios = Object.entries(rangoCambios).map(([clave, estado]) => {
        const [fecha, id] = clave.split('|');
        return { fecha, id, estado };
    });
    if (cambios.length === 0) return;

    Swal.fire({ title: 'Guardando...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

    const fd = new FormData();
    fd.append('accion', 'guardar_rango');
    fd.append('id_clase', idClase);
    fd.append('cambios', JSON.stringify(cambios));

    try {
        const resp = await fetch(URL_ASISTENCIA, { method: 'POST', body: fd });
        const data = await resp.json();

        if (data.status !== 'success') {
            Swal.fire('Error', data.message || 'No se pudieron guardar los cambios.', 'error');
            return;
        }

        // Lo guardado pasa a ser el nuevo "original"
        cambios.forEach(c => {
            if (!rangoDatos.mapa[c.id]) rangoDatos.mapa[c.id] = {};
            rangoDatos.mapa[c.id][c.fecha] = c.estado;
        });
        rangoCambios = {};
        document.querySelectorAll('#tablaRango .celda-modificada').forEach(td => td.classList.remove('celda-modificada'));
        actualizarBotonesRango();

        Swal.fire({ icon: 'success', title: '¡Guardado!', timer: 1500, showConfirmButton: false });
    } catch (err) {
        console.error(err);
        Swal.fire('Error', 'Error de red o del servidor.', 'error');
    }
}

/* ---------- Excel e impresión ---------- */

function exportarExcelRango() {
    if (Object.keys(rangoCambios).length > 0) {
        Swal.fire('Guarda primero', 'El Excel se genera con lo que ya está guardado. Guarda tus cambios y vuelve a exportar.', 'info');
        return;
    }
    const idClase = document.getElementById('idClaseActual').value;
    window.location.href = `${URL_EXPORTAR_ASISTENCIA}?id_clase=${encodeURIComponent(idClase)}` +
        `&inicio=${rangoInicioCargado}&fin=${rangoFinCargado}`;
}

// Imprime lo que se ve en pantalla (incluye cambios sin guardar) en una ventana limpia, con 1 / 0
function imprimirRango() {
    const tabla = document.getElementById('tablaRango').cloneNode(true);
    tabla.removeAttribute('id');
    tabla.querySelectorAll('td.celda-asistencia').forEach(td => {
        const e = td.dataset.estado;
        td.textContent = (e === 'Presente' || e === 'Retardo') ? '1' : (e === 'Falta' ? '0' : '');
        td.className = 'dia';
    });

    const orientacion = rangoDatos.fechas.length > 12 ? 'landscape' : 'portrait';
    const periodo = `${formatearFechaLarga(rangoInicioCargado)} al ${formatearFechaLarga(rangoFinCargado)}`;
    const hoy = new Date().toLocaleDateString('es-MX', { day: 'numeric', month: 'long', year: 'numeric' });

    const w = window.open('', '_blank');
    if (!w) {
        Swal.fire('Aviso', 'Tu navegador bloqueó la ventana de impresión. Permite las ventanas emergentes e inténtalo de nuevo.', 'info');
        return;
    }

    w.document.write(`<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>Lista de asistencia</title>
<style>
  @page { size: letter ${orientacion}; margin: 10mm; }
  body { font-family: Arial, sans-serif; font-size: 11px; color: #000; }
  h2 { text-align: center; margin: 0 0 4px; font-size: 15px; }
  .sub { text-align: center; margin: 0 0 10px; }
  table { border-collapse: collapse; width: 100%; }
  th, td { border: 1px solid #000; padding: 3px 4px; text-align: center; }
  th.col-alumno, td.col-alumno { text-align: left; white-space: nowrap; }
  th div { font-size: 8px; font-weight: normal; }
  thead { display: table-header-group; }
  tr { page-break-inside: avoid; }
  .pie { margin-top: 8px; font-size: 9px; }
</style></head>
<body>
  <h2>LISTA DE ASISTENCIA</h2>
  <p class="sub">Periodo: ${escaparHtml(periodo)}</p>
  ${tabla.outerHTML}
  <p class="pie">1 = Presente / Retardo &nbsp;|&nbsp; 0 = Falta &nbsp;|&nbsp; Vacío = sin registro &nbsp;|&nbsp; Impreso el ${escaparHtml(hoy)}</p>
</body></html>`);
    w.document.close();
    w.focus();
    setTimeout(() => w.print(), 300);
}

