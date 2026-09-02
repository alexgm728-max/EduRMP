/* assets/js/profesor_grupo.js */
/* 1. JS encargado de la gestión del grupo por parte del profesor  
incluye tareas, asistencia, historial y calificaciones */

document.addEventListener('DOMContentLoaded', function () {
    if (document.querySelector('.switch-asistencia')) {
        actualizarContadores();
    }
});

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

function cargarAsistenciaFecha() {
    const idClase = document.getElementById('idClaseActual').value;
    const fecha = document.getElementById('fechaAsistencia').value;
    const labelFecha = document.getElementById('fecha-texto');

    const opcionesFecha = { weekday: 'long', year: 'numeric', month: 'short', day: 'numeric' };
    const fechaObj = new Date(fecha + 'T00:00:00');
    labelFecha.innerText = fechaObj.toLocaleDateString('es-MX', opcionesFecha);

    Swal.fire({ title: 'Cargando...', timer: 500, didOpen: () => Swal.showLoading() });

    const formData = new FormData();
    formData.append('accion', 'consultar_fecha');
    formData.append('id_clase', idClase);
    formData.append('fecha', fecha);

    fetch('../../controller/AsistenciaAcciones.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            const registros = data.data;
            const checkboxes = document.querySelectorAll('.switch-asistencia');
            checkboxes.forEach(chk => {
                const idAlumno = chk.id.split('-')[1];
                if (registros && registros[idAlumno]) {
                    chk.checked = (registros[idAlumno] === 'Presente');
                } else {
                    chk.checked = true;
                }
            });
            actualizarContadores();
        });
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