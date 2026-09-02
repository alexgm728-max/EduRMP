/* assets/js/admin_dashboard.js */
/* 1. JS encargado del dashboard administrativo
incluye anuncios globales, calendario y reportes */

document.addEventListener('DOMContentLoaded', function () {
    console.log('Admin Dashboard JS Loaded');
});

// 1. ANUNCIOS GLOBALES
function crearAnuncioGlobal() {
    Swal.fire({
        title: 'Nuevo Aviso General',
        input: 'textarea',
        inputLabel: 'Mensaje para toda la escuela',
        inputPlaceholder: 'Escribe aquí el comunicado...',
        inputAttributes: {
            'aria-label': 'Escribe tu mensaje'
        },
        showCancelButton: true,
        confirmButtonText: 'Publicar',
        confirmButtonColor: '#0d6efd',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed && result.value) {
            Swal.fire('¡Publicado!', 'El aviso ha sido enviado a todos los usuarios.', 'success');
        }
    });
}

// 2. DETALLE DE GRUPO (Semáforo)
function verDetalleRiesgo(grupo, materia) {
    Swal.fire({
        title: `Reporte de Riesgo: ${grupo}`,
        html: `Materia: <strong>${materia}</strong><br>Se sugiere reunión con el docente para revisar estrategias de regularización.`,
        icon: 'info',
        confirmButtonText: 'Entendido'
    });
}

// 3. CALENDARIO (Visualización)
function abrirCalendario() {
    Swal.fire({
        title: 'Calendario Escolar',
        text: 'Aquí se mostraría la vista completa del mes.',
        icon: 'success',
        confirmButtonColor: '#0d6efd'
    });
}

// 4. NUEVO EVENTO (Agregar al calendario)
function agregarEvento() {
    Swal.fire({
        title: 'Nuevo Evento Escolar',
        html: `
            <div class="text-start">
                <div class="mb-3">
                    <label class="small fw-bold text-muted">Título del Evento</label>
                    <input type="text" id="evtTitulo" class="form-control" placeholder="Ej: Suspensión de Labores">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="small fw-bold text-muted">Fecha</label>
                        <input type="date" id="evtFecha" class="form-control">
                    </div>
                    <div class="col-6">
                        <label class="small fw-bold text-muted">Tipo</label>
                        <select id="evtTipo" class="form-select">
                            <option value="academico">Académico</option>
                            <option value="reunion">Reunión / Consejo</option>
                            <option value="festivo">Festivo / Suspensión</option>
                        </select>
                    </div>
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Agendar Evento',
        confirmButtonColor: '#0d6efd',
        cancelButtonText: 'Cancelar',
        preConfirm: () => {
            // Validación simple del lado del cliente
            const titulo = document.getElementById('evtTitulo').value;
            const fecha = document.getElementById('evtFecha').value;
            if (!titulo || !fecha) {
                Swal.showValidationMessage('Por favor completa los campos obligatorios');
            }
            return { titulo: titulo, fecha: fecha };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                icon: 'success',
                title: '¡Agendado!',
                text: `El evento "${result.value.titulo}" se ha añadido al calendario escolar.`,
                timer: 2000,
                showConfirmButton: false
            });
        }
    });
}

// 5. EXPORTAR EXCEL (Reportes)
function exportarExcel(nombreReporte) {
    Swal.fire({
        title: 'Generando Reporte...',
        html: `Procesando datos para: <b>${nombreReporte}</b>`,
        timer: 2000,
        timerProgressBar: true,
        didOpen: () => {
            Swal.showLoading();
        }
    }).then(() => {
        Swal.fire({
            icon: 'success',
            title: 'Descarga Lista',
            text: 'El archivo se ha guardado en tu carpeta de descargas.',
            showConfirmButton: false,
            timer: 1500
        });
    });
}
// assets/js/admin_dashboard.js
// assets/js/admin_dashboard.js

function crearAnuncioGlobal() {
    const modal = new bootstrap.Modal(document.getElementById('modalAnuncioGlobal'));
    modal.show();
}

function publicarAnuncio() {
    const form = document.getElementById('formAnuncio');
    const formData = new FormData(form);

    // Deshabilitar botón para evitar doble clic
    const btnSubmit = document.querySelector('#modalAnuncioGlobal .btn-primary');
    btnSubmit.disabled = true;
    btnSubmit.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Publicando...';

    fetch('../../controller/AnuncioAcciones.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        // Habilitar botón de nuevo por si hubo error
        btnSubmit.disabled = false;
        btnSubmit.innerHTML = 'Publicar';

        if (data.success) {
            // Cierra el modal primero
            const modalEl = document.getElementById('modalAnuncioGlobal');
            const modal = bootstrap.Modal.getInstance(modalEl);
            modal.hide();

            // ALERTA DE ÉXITO
            Swal.fire({
                icon: 'success',
                title: '¡Anuncio Publicado!',
                text: data.message, // "Anuncio publicado correctamente"
                showConfirmButton: false,
                timer: 1500
            }).then(() => {
                location.reload(); // Recargar para ver el nuevo anuncio en la lista (si la tienes)
            });
        } else {
            // ALERTA DE ERROR
            Swal.fire({
                icon: 'error',
                title: 'No se pudo publicar',
                text: data.message,
                confirmButtonColor: '#d33'
            });
        }
    })
    .catch(error => {
        console.error('Error:', error);
        btnSubmit.disabled = false;
        btnSubmit.innerHTML = 'Publicar';
        
        Swal.fire({
            icon: 'error',
            title: 'Error de conexión',
            text: 'Verifica tu conexión o intenta más tarde.'
        });
    });
}