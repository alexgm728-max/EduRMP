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
    // El modal no es un <form>: se leen los campos por su id
    const idClase = document.getElementById('idClaseActual').value;
    const titulo = document.getElementById('tituloAviso').value.trim();
    const mensaje = document.getElementById('mensajeAviso').value.trim();
    const especificos = document.getElementById('switchEspecificos').checked;
    const btn = document.getElementById('btnPublicarAviso');

    if (!titulo || !mensaje) {
        Swal.fire('Atención', 'Escribe el título y el mensaje del aviso.', 'warning');
        return;
    }

    // Tipo 1: todo el grupo. Tipo 2: solo los alumnos marcados
    let idsAlumnos = [];
    if (especificos) {
        idsAlumnos = Array.from(document.querySelectorAll('.check-alumno-aviso:checked')).map(c => c.value);
        if (idsAlumnos.length === 0) {
            Swal.fire('Atención', 'Marca al menos un alumno, o desactiva "alumnos específicos" para enviarlo a todo el grupo.', 'warning');
            return;
        }
    }

    // Archivo adjunto opcional (ej. el dosificador) y opción de dejarlo como material de consulta
    const inputArchivo = document.getElementById('archivoAviso');
    const archivo = (inputArchivo && inputArchivo.files && inputArchivo.files.length) ? inputArchivo.files[0] : null;
    const esMaterial = !!(document.getElementById('chkEsMaterial') && document.getElementById('chkEsMaterial').checked);

    if (archivo) {
        const maxMb = parseInt(inputArchivo.dataset.maxMb || '5', 10);
        if (archivo.size > maxMb * 1024 * 1024) {
            Swal.fire('Archivo muy pesado', `El archivo pesa ${(archivo.size / 1048576).toFixed(1)} MB y el máximo es ${maxMb} MB. Si es un video, pega mejor un enlace en Material de consulta.`, 'warning');
            return;
        }
    }
    if (esMaterial && !archivo) {
        Swal.fire('Atención', 'Para dejarlo como material de consulta adjunta un archivo.', 'warning');
        return;
    }
    if (esMaterial && especificos) {
        Swal.fire('Atención', 'Un aviso para alumnos específicos no puede quedar como material de consulta.', 'warning');
        return;
    }

    const formData = new FormData();
    formData.append('accion', 'crear');
    formData.append('id_clase', idClase);
    formData.append('titulo', titulo);
    formData.append('mensaje', mensaje);
    formData.append('alcance', especificos ? 'alumnos' : 'grupo');
    if (especificos) formData.append('ids_alumnos', JSON.stringify(idsAlumnos));
    if (archivo) {
        formData.append('archivo', archivo);
        const nom = document.getElementById('nombreArchivoAviso');
        if (nom && nom.value.trim()) formData.append('nombre_archivo', nom.value.trim());
    }
    formData.append('es_material', esMaterial ? '1' : '0');

    const textoBtn = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Publicando...';
    }
    const restaurarBtn = () => {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = textoBtn;
        }
    };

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
                    recargarEnSeccion('anuncios');
                });
            } else {
                restaurarBtn();
                Swal.fire('Error', data.message || 'No se pudo publicar el aviso.', 'error');
            }
        })
        .catch(error => {
            console.error(error);
            restaurarBtn();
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
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (!result.isConfirmed) return;

        const formData = new FormData();
        formData.append('accion', 'eliminar');
        formData.append('id_clase', document.getElementById('idClaseActual').value);
        formData.append('id_anuncio', id);

        fetch('../../controller/AnuncioClaseAcciones.php', {
            method: 'POST',
            body: formData
        })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire({ icon: 'success', title: 'Eliminado', text: data.message, showConfirmButton: false, timer: 1200 })
                        .then(() => recargarEnSeccion('anuncios'));
                } else {
                    Swal.fire('Error', data.message || 'No se pudo eliminar el aviso.', 'error');
                }
            })
            .catch(error => {
                console.error(error);
                Swal.fire('Error', 'Hubo un problema de conexión', 'error');
            });
    });
}

// Recarga la página y vuelve a abrir la misma sección (si no, regresaría a la primera)
function recargarEnSeccion(seccion) {
    try { sessionStorage.setItem('seccionAlRecargar', seccion); } catch (e) { /* sin storage: solo recarga */ }
    location.reload();
}

document.addEventListener('DOMContentLoaded', function () {
    let seccion = null;
    try {
        seccion = sessionStorage.getItem('seccionAlRecargar');
        sessionStorage.removeItem('seccionAlRecargar');
    } catch (e) { /* sin storage */ }

    if (seccion && typeof mostrarSeccion === 'function') {
        mostrarSeccion(seccion);
    }
});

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

// Si en tu JS tienes una lista fija de secciones, asegúrate de que incluya 'trimestres':
function mostrarSeccion(seccion) {
    // 1. Ocultar todas las secciones
    const secciones = document.querySelectorAll('.seccion-contenido');
    secciones.forEach(sec => sec.classList.add('d-none'));

    // 2. Quitar clase active a todos los botones del menú
    const botones = document.querySelectorAll('.list-group-item-action');
    botones.forEach(btn => {
        btn.classList.remove('active');
        btn.classList.remove('border-start', 'border-5');
    });

    // 3. Mostrar la sección seleccionada y activar su botón
    const seccionActiva = document.getElementById(`sec-${seccion}`);
    const botonActivo = document.getElementById(`btn-${seccion}`);

    if (seccionActiva) seccionActiva.classList.remove('d-none');
    if (botonActivo) {
        botonActivo.classList.add('active');
        botonActivo.classList.add('border-start', 'border-5');
    }
}

// =========================================================================
// MÉTODOS DE LA NUEVA SECCIÓN TRIMESTRES DENTRO DEL GRUPO
// =========================================================================

// Recalcular promedio dinámico de la fila
function calcularPromedioFilaInterna(idAlumno) {
    const t1 = parseFloat(document.getElementById(`t1-${idAlumno}`)?.value) || 0;
    const t2 = parseFloat(document.getElementById(`t2-${idAlumno}`)?.value) || 0;
    const t3 = parseFloat(document.getElementById(`t3-${idAlumno}`)?.value) || 0;

    let contador = 0;
    let suma = 0;
    [document.getElementById(`t1-${idAlumno}`), document.getElementById(`t2-${idAlumno}`), document.getElementById(`t3-${idAlumno}`)].forEach(input => {
        if (input && input.value !== '' && !isNaN(input.value)) {
            let val = parseFloat(input.value);
            if (val > 10) { val = 10; input.value = 10; }
            if (val < 0) { val = 0; input.value = 0; }
            suma += val;
            contador++;
        }
    });

    const promedio = contador > 0 ? (suma / contador).toFixed(1) : '-';
    const esAprobado = promedio !== '-' && parseFloat(promedio) >= 6.0;
    const color = (parseFloat(promedio) >= 9.0) ? 'success' : (esAprobado ? 'primary' : 'danger');

    const txtProm = document.getElementById(`prom-${idAlumno}`);
    const badge = document.getElementById(`badge-${idAlumno}`);

    if (txtProm) {
        txtProm.innerText = promedio;
        txtProm.className = `fw-bold fs-6 prom-val-txt text-${color}`;
    }

    if (badge) {
        badge.className = `badge bg-${color} bg-opacity-10 text-${color} border border-${color} rounded-pill px-3 py-1`;
        badge.innerText = esAprobado ? 'Aprobado' : 'En Riesgo';
    }
}

// Buscador de alumnos en la tabla
function filtrarAlumnosTrimestres(query) {
    const filtro = query.toLowerCase().trim();
    document.querySelectorAll('.fila-trimestre-alumno').forEach(fila => {
        const nombre = fila.querySelector('.alumno-nombre-txt')?.innerText.toLowerCase() || '';
        const matricula = fila.querySelector('.font-monospace')?.innerText.toLowerCase() || '';
        if (nombre.includes(filtro) || matricula.includes(filtro)) {
            fila.style.display = '';
        } else {
            fila.style.display = 'none';
        }
    });
}

// Guardar fila individual
function guardarFilaTrimestre(idAlumno) {
    const idClase = document.getElementById('idClaseActual').value;
    const t1 = document.getElementById(`t1-${idAlumno}`)?.value || '';
    const t2 = document.getElementById(`t2-${idAlumno}`)?.value || '';
    const t3 = document.getElementById(`t3-${idAlumno}`)?.value || '';

    const payload = new FormData();
    payload.append('accion', 'guardar_calificacion_trimestral_individual');
    payload.append('id_clase', idClase);
    payload.append('id_alumno', idAlumno);
    payload.append('trimestre_1', t1);
    payload.append('trimestre_2', t2);
    payload.append('trimestre_3', t3);

    fetch('../../controller/ProfesorCalificacionesTrimestralesController.php', {
        method: 'POST',
        body: payload
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: '¡Guardado!',
                text: 'Calificación actualizada con éxito.',
                toast: true,
                position: 'top-end',
                timer: 1800,
                showConfirmButton: false
            });
        } else {
            Swal.fire('Error', data.message || 'No se pudo guardar.', 'error');
        }
    })
    .catch(() => Swal.fire('Error', 'Fallo de conexión.', 'error'));
}

// Guardar todo el grupo
function guardarTodoTrimestres() {
    const idClase = document.getElementById('idClaseActual').value;
    const filas = document.querySelectorAll('.fila-trimestre-alumno');
    let paquete = [];

    filas.forEach(f => {
        const id = f.getAttribute('data-id');
        paquete.push({
            id_alumno: id,
            trimestre_1: document.getElementById(`t1-${id}`)?.value || '',
            trimestre_2: document.getElementById(`t2-${id}`)?.value || '',
            trimestre_3: document.getElementById(`t3-${id}`)?.value || ''
        });
    });

    const payload = new FormData();
    payload.append('accion', 'guardar_calificaciones_masivas');
    payload.append('id_clase', idClase);
    payload.append('calificaciones', JSON.stringify(paquete));

    fetch('../../controller/ProfesorCalificacionesTrimestralesController.php', {
        method: 'POST',
        body: payload
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            Swal.fire('¡Éxito!', 'Todas las calificaciones trimestrales fueron guardadas.', 'success');
        } else {
            Swal.fire('Error', data.message || 'Error al guardar.', 'error');
        }
    })
    .catch(() => Swal.fire('Error', 'Error de conexión con el servidor.', 'error'));
}

// Exportar a Excel
function exportarExcelTrimestres() {
    let csvContent = '\uFEFFMatrícula,Alumno,1er Trimestre,2do Trimestre,3er Trimestre,Promedio,Estatus\r\n';
    document.querySelectorAll('.fila-trimestre-alumno').forEach(f => {
        const id = f.getAttribute('data-id');
        const nombre = f.querySelector('.alumno-nombre-txt')?.innerText.replace(/"/g, '""') || '';
        const matricula = f.querySelector('.font-monospace')?.innerText.trim() || '';
        const t1 = document.getElementById(`t1-${id}`)?.value || '';
        const t2 = document.getElementById(`t2-${id}`)?.value || '';
        const t3 = document.getElementById(`t3-${id}`)?.value || '';
        const prom = document.getElementById(`prom-${id}`)?.innerText || '';
        const estatus = (parseFloat(prom) >= 6.0) ? 'Aprobado' : 'En Riesgo';

        csvContent += `"${matricula}","${nombre}","${t1}","${t2}","${t3}","${prom}","${estatus}"\r\n`;
    });

    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `Boleta_Trimestral_${new Date().toISOString().slice(0, 10)}.csv`;
    a.click();
    URL.revokeObjectURL(url);
}

// Reporte Visual
function generarReporteVisualTrimestres() {
    const tablaOriginal = document.getElementById('tablaTrimestresInterna');
    if (!tablaOriginal) { 
        Swal.fire('Error', 'No hay datos para generar el reporte', 'error'); 
        return; 
    }

    if (window.chartTrimestral1) window.chartTrimestral1.destroy();
    if (window.chartTrimestral2) window.chartTrimestral2.destroy();

    const filas = tablaOriginal.querySelectorAll('tbody tr');
    let nombres = [];
    let promedios = [];
    let aprobados = 0;
    let reprobados = 0;
    let sumaPromedios = 0;
    let mejorAlumno = { nombre: 'N/A', calif: 0 };

    const theadOriginal = tablaOriginal.querySelector('thead tr');
    const tbodyPreview = document.getElementById('tbody-trimestral-clone');
    const theadPreview = document.getElementById('thead-trimestral-clone');

    // Clonar encabezados excluyendo la última columna de acción
    theadPreview.innerHTML = theadOriginal.innerHTML;
    if (theadPreview.lastElementChild) {
        theadPreview.removeChild(theadPreview.lastElementChild);
    }
    tbodyPreview.innerHTML = '';

    filas.forEach(fila => {
        // Ignorar fila de aviso si no hay alumnos
        if (fila.children.length <= 1) return;

        const nuevaFila = document.createElement('tr');
        const celdas = fila.querySelectorAll('td');
        let nombreAlumno = '';
        let promedioValor = 0;

        celdas.forEach((celda, index) => {
            // Omitir la última columna (botón guardar)
            if (index === celdas.length - 1) return;

            const nuevaCelda = document.createElement('td');
            const input = celda.querySelector('input');

            if (input) {
                nuevaCelda.innerText = input.value !== '' ? input.value : '-';
            } else {
                nuevaCelda.innerText = celda.innerText.trim();

                // Extraer nombre en la primera celda
                if (index === 0) {
                    const txtNombre = celda.querySelector('.alumno-nombre-txt') || celda;
                    nombreAlumno = txtNombre.innerText.trim().split(' ')[0];
                }

                // Extraer promedio de la celda correspondiente
                const promElem = celda.querySelector('.prom-val-txt');
                if (promElem) {
                    promedioValor = parseFloat(promElem.innerText.trim());
                    if (promedioValor < 6) nuevaCelda.classList.add('text-danger', 'fw-bold');
                }
            }
            nuevaFila.appendChild(nuevaCelda);
        });

        tbodyPreview.appendChild(nuevaFila);

        if (!isNaN(promedioValor) && promedioValor > 0) {
            nombres.push(nombreAlumno);
            promedios.push(promedioValor);
            sumaPromedios += promedioValor;

            if (promedioValor >= 6) aprobados++; else reprobados++;

            if (promedioValor > mejorAlumno.calif) {
                const nombreCompleto = fila.querySelector('.alumno-nombre-txt')?.innerText.trim() || nombreAlumno;
                mejorAlumno = { nombre: nombreCompleto, calif: promedioValor };
            }
        }
    });

    // Calcular y actualizar valores de las 3 tarjetas superiores
    const totalConNota = nombres.length;
    const promGrupal = totalConNota > 0 ? (sumaPromedios / totalConNota).toFixed(1) : '0.0';
    const pctAprob = totalConNota > 0 ? Math.round((aprobados / totalConNota) * 100) : 0;

    document.getElementById('repPromedioGrupal').innerText = promGrupal;
    document.getElementById('repPorcentajeAprobados').innerText = `${pctAprob}%`;
    document.getElementById('repAlumnosAprobadosTxt').innerText = `${aprobados} de ${totalConNota} alumnos`;
    document.getElementById('repMejorAlumno').innerText = mejorAlumno.nombre;
    document.getElementById('repMejorNota').innerText = `Promedio: ${mejorAlumno.calif.toFixed(1)}`;

    // Construcción de Gráficas Chart.js
    const ctx1 = document.getElementById('chartPromediosTrimestral').getContext('2d');
    window.chartTrimestral1 = new Chart(ctx1, {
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

    const ctx2 = document.getElementById('chartAprobacionTrimestral').getContext('2d');
    window.chartTrimestral2 = new Chart(ctx2, {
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

    const modalReporte = new bootstrap.Modal(document.getElementById('modalReporteTrimestral'));
    modalReporte.show();
}

function descargarPDFTrimestralModal() {
    const elemento = document.getElementById('area-impresion-trimestral');

    const opt = {
        margin: 0.3,
        filename: 'Reporte_Trimestral_Completo.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2 },
        jsPDF: { unit: 'in', format: 'letter', orientation: 'landscape' }
    };

    const btn = document.querySelector('#modalReporteTrimestral .btn-primary');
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
    }).catch(err => {
        console.error(err);
        btn.innerHTML = textoOriginal;
        btn.disabled = false;
        Swal.fire('Error', 'No se pudo generar el PDF', 'error');
    });
}

// Alternar entre modo "Todo el grupo" y "Alumnos específicos"
function toggleAlcanceAviso(esEspecifico) {
    const panel = document.getElementById('panelListaAlumnos');
    const txt = document.getElementById('txtAlcanceAviso');

    if (esEspecifico) {
        panel.classList.remove('d-none');
        txt.innerText = 'Selecciona quiénes recibirán el aviso:';
        txt.classList.add('text-primary');
    } else {
        panel.classList.add('d-none');
        txt.innerText = 'Se enviará a todos los alumnos';
        txt.classList.remove('text-primary');
        marcarTodosAlumnosAviso(false);
    }
}

// Filtro en vivo por nombre o CURP
function filtrarListaAlumnosAviso(filtro) {
    const query = filtro.toLowerCase().trim();
    const items = document.querySelectorAll('.item-check-alumno');

    items.forEach(item => {
        const nombre = item.querySelector('.nombre-alumno-label')?.innerText.toLowerCase() || '';
        const matricula = item.querySelector('.badge-curp-alumno')?.innerText.toLowerCase() || '';

        if (nombre.includes(query) || matricula.includes(query)) {
            item.style.setProperty('display', 'flex', 'important');
        } else {
            item.style.setProperty('display', 'none', 'important');
        }
    });
}

// Marcar / Desmarcar todos los visibles
function marcarTodosAlumnosAviso(marcar) {
    document.querySelectorAll('.check-alumno-aviso').forEach(chk => {
        const contenedor = chk.closest('.item-check-alumno');
        if (contenedor && contenedor.style.display !== 'none') {
            chk.checked = marcar;
        }
    });
}
// Alternar entre modo "Todo el grupo" y "Alumnos específicos"
function toggleAlcanceAviso(esEspecifico) {
    const panel = document.getElementById('panelListaAlumnos');
    const txt = document.getElementById('txtAlcanceAviso');

    if (esEspecifico) {
        panel.classList.remove('d-none');
        txt.innerText = 'Selecciona quiénes recibirán el aviso:';
        txt.classList.add('text-primary');
    } else {
        panel.classList.add('d-none');
        txt.innerText = 'Se enviará a todos los alumnos';
        txt.classList.remove('text-primary');
        marcarTodosAlumnosAviso(false);
    }
}

// Filtro en vivo por nombre o CURP
function filtrarListaAlumnosAviso(filtro) {
    const query = filtro.toLowerCase().trim();
    const items = document.querySelectorAll('.item-check-alumno');

    items.forEach(item => {
        const nombre = item.querySelector('.nombre-alumno-label')?.innerText.toLowerCase() || '';
        const matricula = item.querySelector('.badge-curp-alumno')?.innerText.toLowerCase() || '';

        if (nombre.includes(query) || matricula.includes(query)) {
            item.style.setProperty('display', 'flex', 'important');
        } else {
            item.style.setProperty('display', 'none', 'important');
        }
    });
}

// Marcar / Desmarcar todos los visibles
function marcarTodosAlumnosAviso(marcar) {
    document.querySelectorAll('.check-alumno-aviso').forEach(chk => {
        const contenedor = chk.closest('.item-check-alumno');
        if (contenedor && contenedor.style.display !== 'none') {
            chk.checked = marcar;
        }
    });
}


// ============================================================
// AVISOS: control de "quién ya lo vio" y MATERIAL DE CONSULTA
// ============================================================

// Nombre para mostrar: al elegir un archivo se propone su nombre (sin extensión) para que el profesor lo cambie
function proponerNombreArchivo(input, wrap, campo, extSpan) {
    if (!input || !input.files || !input.files.length) { if (wrap) wrap.classList.add('d-none'); return; }
    const nombre = input.files[0].name;
    const punto = nombre.lastIndexOf('.');
    const base = (punto > 0 ? nombre.slice(0, punto) : nombre).replace(/[_]+/g, ' ').trim();
    campo.value = base.slice(0, 100);
    if (extSpan) extSpan.textContent = punto > 0 ? nombre.slice(punto).toLowerCase() : '';
    wrap.classList.remove('d-none');
}

document.addEventListener('DOMContentLoaded', function () {
    const inA = document.getElementById('archivoAviso');
    if (inA) {
        inA.addEventListener('change', function () {
            proponerNombreArchivo(inA, document.getElementById('wrapNombreArchivoAviso'),
                document.getElementById('nombreArchivoAviso'), document.getElementById('extNombreArchivoAviso'));
        });
    }
});

// Un aviso personal no puede ser material de consulta: se desactiva la casilla al elegir alumnos específicos
document.addEventListener('DOMContentLoaded', function () {
    const sw = document.getElementById('switchEspecificos');
    const chk = document.getElementById('chkEsMaterial');
    if (!sw || !chk) return;
    sw.addEventListener('change', function () {
        chk.disabled = sw.checked;
        if (sw.checked) chk.checked = false;
    });
});

// Lista de destinatarios del aviso con la fecha en que lo vieron (los que NO lo han visto, primero)
function verVistosAnuncio(idAnuncio) {
    const formData = new FormData();
    formData.append('accion', 'vistos');
    formData.append('id_clase', document.getElementById('idClaseActual').value);
    formData.append('id_anuncio', idAnuncio);

    Swal.fire({ title: 'Cargando...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

    fetch('../../controller/AnuncioClaseAcciones.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.status !== 'success') {
                Swal.fire('Error', data.message || 'No se pudo consultar.', 'error');
                return;
            }
            const filas = data.alumnos.map(a => {
                const estado = a.visto
                    ? `<span class="text-success"><i class="fa-solid fa-circle-check me-1"></i>${escaparHtml(a.fecha_visto)}</span>`
                    : '<span class="text-danger"><i class="fa-solid fa-circle-xmark me-1"></i>No lo ha visto</span>';
                const archivo = a.fecha_descarga
                    ? `<div class="small text-muted">Abrió el archivo: ${escaparHtml(a.fecha_descarga)}</div>` : '';
                return `<tr><td class="text-start">${escaparHtml(a.nombre)}</td><td class="text-start">${estado}${archivo}</td></tr>`;
            }).join('');

            Swal.fire({
                title: `Visto por ${data.vistos} de ${data.total}`,
                html: `<div style="max-height:55vh;overflow:auto">
                         <table class="table table-sm align-middle mb-0" style="font-size:.9rem">
                           <thead><tr><th class="text-start">Alumno</th><th class="text-start">Estado</th></tr></thead>
                           <tbody>${filas || '<tr><td colspan="2" class="text-muted">Sin destinatarios</td></tr>'}</tbody>
                         </table>
                       </div>`,
                width: 640,
                confirmButtonText: 'Cerrar'
            });
        })
        .catch(error => {
            console.error(error);
            Swal.fire('Error', 'Hubo un problema de conexión', 'error');
        });
}

// Formulario de material: archivo (con límite de tamaño) o enlace (videos, Drive, páginas...)
function abrirModalMaterial() {
    const seccion = document.getElementById('sec-materiales');
    const maxMb = parseInt((seccion && seccion.dataset.maxMb) || '5', 10);

    Swal.fire({
        title: 'Nuevo material de consulta',
        width: 560,
        showCancelButton: true,
        confirmButtonText: 'Publicar',
        cancelButtonText: 'Cancelar',
        html: `
          <div class="text-start">
            <label class="form-label small fw-bold mb-1">Título</label>
            <input id="mat-titulo" class="form-control mb-2" maxlength="150" placeholder="Ej. Libro de texto, Video de la clase...">
            <label class="form-label small fw-bold mb-1">Descripción <span class="text-muted fw-normal">(opcional)</span></label>
            <textarea id="mat-desc" class="form-control mb-2" rows="2" maxlength="2000"></textarea>
            <label class="form-label small fw-bold mb-1">¿Qué vas a compartir?</label>
            <select id="mat-tipo" class="form-select mb-2">
              <option value="archivo">Un archivo</option>
              <option value="enlace">Un enlace (video, Drive, página web...)</option>
            </select>
            <div id="mat-wrap-archivo">
              <input type="file" id="mat-archivo" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png">
              <small class="text-muted">PDF, Word, Excel, PowerPoint o imagen. Máximo ${maxMb} MB. Para videos u otros archivos pesados usa un enlace.</small>
              <div id="mat-wrap-nombre" class="mt-2 d-none">
                <label class="form-label small fw-bold mb-1">Nombre del archivo para los alumnos</label>
                <div class="input-group input-group-sm">
                  <input id="mat-nombre-archivo" class="form-control" maxlength="100" placeholder="Ej. Libro de texto, unidad 2">
                  <span class="input-group-text" id="mat-ext-archivo"></span>
                </div>
              </div>
            </div>
            <div id="mat-wrap-enlace" style="display:none">
              <input type="url" id="mat-url" class="form-control" maxlength="500" placeholder="https://...">
            </div>
          </div>`,
        didOpen: () => {
            const tipo = document.getElementById('mat-tipo');
            const inArch = document.getElementById('mat-archivo');
            inArch.addEventListener('change', () => proponerNombreArchivo(inArch,
                document.getElementById('mat-wrap-nombre'), document.getElementById('mat-nombre-archivo'), document.getElementById('mat-ext-archivo')));
            tipo.addEventListener('change', () => {
                const esEnlace = tipo.value === 'enlace';
                document.getElementById('mat-wrap-archivo').style.display = esEnlace ? 'none' : '';
                document.getElementById('mat-wrap-enlace').style.display = esEnlace ? '' : 'none';
            });
        },
        preConfirm: () => {
            const titulo = document.getElementById('mat-titulo').value.trim();
            const tipo = document.getElementById('mat-tipo').value;
            if (!titulo) { Swal.showValidationMessage('Escribe un título'); return false; }

            const fd = new FormData();
            fd.append('accion', 'crear');
            fd.append('id_clase', document.getElementById('idClaseActual').value);
            fd.append('titulo', titulo);
            fd.append('descripcion', document.getElementById('mat-desc').value.trim());
            fd.append('tipo', tipo);

            if (tipo === 'enlace') {
                const url = document.getElementById('mat-url').value.trim();
                if (!/^https?:\/\//i.test(url)) { Swal.showValidationMessage('El enlace debe empezar con http:// o https://'); return false; }
                fd.append('url', url);
            } else {
                const input = document.getElementById('mat-archivo');
                if (!input.files.length) { Swal.showValidationMessage('Selecciona el archivo'); return false; }
                if (input.files[0].size > maxMb * 1024 * 1024) {
                    Swal.showValidationMessage(`El archivo pesa ${(input.files[0].size / 1048576).toFixed(1)} MB y el máximo es ${maxMb} MB. Si es un video, usa un enlace.`);
                    return false;
                }
                fd.append('archivo', input.files[0]);
                const nom = document.getElementById('mat-nombre-archivo').value.trim();
                if (nom) fd.append('nombre_archivo', nom);
            }

            return fetch('../../controller/MaterialAcciones.php', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(data => {
                    if (data.status !== 'success') {
                        Swal.showValidationMessage(data.message || 'No se pudo publicar');
                        return false;
                    }
                    return data;
                })
                .catch(() => { Swal.showValidationMessage('Hubo un problema de conexión'); return false; });
        }
    }).then(result => {
        if (result.isConfirmed && result.value) {
            Swal.fire({ icon: 'success', title: 'Publicado', text: result.value.message, showConfirmButton: false, timer: 1200 })
                .then(() => recargarEnSeccion('materiales'));
        }
    });
}

function eliminarMaterial(idMaterial) {
    Swal.fire({
        title: '¿Eliminar material?',
        text: 'Los alumnos dejarán de verlo. No podrás revertir esto.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then(result => {
        if (!result.isConfirmed) return;
        const fd = new FormData();
        fd.append('accion', 'eliminar');
        fd.append('id_clase', document.getElementById('idClaseActual').value);
        fd.append('id_material', idMaterial);

        fetch('../../controller/MaterialAcciones.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire({ icon: 'success', title: 'Eliminado', text: data.message, showConfirmButton: false, timer: 1200 })
                        .then(() => recargarEnSeccion('materiales'));
                } else {
                    Swal.fire('Error', data.message || 'No se pudo eliminar.', 'error');
                }
            })
            .catch(() => Swal.fire('Error', 'Hubo un problema de conexión', 'error'));
    });
}
