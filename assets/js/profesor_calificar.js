/* assets/js/profesor_calificar.js */
/* 1. JS encargado de la gestión de calificaciones por parte del profesor
incluye filtros, modals de feedback y guardado de notas */

let modalFeedbackInstance;

// FILTRAR TABLA
function filtrarEntregas(criterio) {
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.classList.remove('active', 'btn-secondary');
        btn.classList.add('btn-outline-secondary');
    });
    event.target.classList.remove('btn-outline-secondary');
    event.target.classList.add('active', 'btn-secondary');

    const filas = document.querySelectorAll('.fila-entrega');
    filas.forEach(fila => {
        const estado = fila.getAttribute('data-estado');
        if (criterio === 'todos' || (criterio === 'calificar' && estado === 'calificar') || (criterio === 'pendientes' && estado === 'pendientes')) {
            fila.style.display = '';
        } else {
            fila.style.display = 'none';
        }
    });
}

// FEEDBACK MODAL
function abrirFeedback(idAlumno, nombre) {
    document.getElementById('feedback-alumno-nombre').innerText = nombre;
    document.getElementById('feedback-alumno-id').value = idAlumno;
    document.getElementById('textoComentario').value = document.getElementById('comentario-' + idAlumno).value;

    const modalEl = document.getElementById('modalFeedback');
    modalFeedbackInstance = new bootstrap.Modal(modalEl);
    modalFeedbackInstance.show();
}

function insertarTexto(texto) {
    const area = document.getElementById('textoComentario');
    area.value += (area.value ? ' ' : '') + texto;
}

function guardarComentarioModal() {
    const idAlumno = document.getElementById('feedback-alumno-id').value;
    document.getElementById('comentario-' + idAlumno).value = document.getElementById('textoComentario').value;
    modalFeedbackInstance.hide();
}

// GUARDAR INDIVIDUAL (Botón de fila)
function guardarNota(idAlumno) {
    enviarDatos(idAlumno, true);
}

// GUARDAR TODO (Botón grande)
function guardarTodo() {
    const filas = document.querySelectorAll('.fila-entrega');
    
    Swal.fire({
        title: 'Guardando todo...',
        didOpen: () => Swal.showLoading()
    });

    let promesas = [];
    filas.forEach(fila => {
        const idAlumno = fila.getAttribute('data-id-alumno');
        const nota = document.getElementById('nota-' + idAlumno).value;
        const comentario = document.getElementById('comentario-' + idAlumno).value;
        
        if(nota || comentario) {
            promesas.push(enviarDatos(idAlumno, false));
        }
    });

    Promise.all(promesas).then(() => {
        Swal.fire('¡Éxito!', 'Todas las calificaciones se han guardado.', 'success');
    });
}

function enviarDatos(idAlumno, mostrarAlerta) {
    const idTarea = document.getElementById('idTareaActual').value;
    const nota = document.getElementById('nota-' + idAlumno).value;
    const comentario = document.getElementById('comentario-' + idAlumno).value;

    const formData = new FormData();
    formData.append('accion', 'guardar_individual');
    formData.append('id_tarea', idTarea);
    formData.append('id_alumno', idAlumno);
    formData.append('nota', nota);
    formData.append('feedback', comentario);

    return fetch('../../controller/CalificarAcciones.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (mostrarAlerta) {
            if (data.status === 'success') {
                const Toast = Swal.mixin({
                    toast: true, position: 'top-end', showConfirmButton: false, timer: 2000, timerProgressBar: true
                });
                Toast.fire({ icon: 'success', title: 'Guardado' });
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        }
    });
}

function verArchivo(url) {
    window.open('../../' + url, '_blank');
}