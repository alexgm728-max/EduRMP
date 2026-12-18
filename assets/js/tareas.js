/* assets/js/tareas.js */
/* 1. JS encargado de la gestión del área de tareas para alumnos
incluye vista de detalle, subida de archivos y estado de entregas */

let archivoSeleccionadoFile = null;
let enModoEdicion = false; 
let borrarEntregaPendiente = false; 

// --- 1. LÓGICA DE FILTRADO Y NAVEGACIÓN ---
function filtrarMuro(filtro) {
    document.querySelectorAll('.seccion-content').forEach(el => el.classList.add('d-none'));
    resetBotones();

    if (filtro === 'anuncio') {
        const secAnuncios = document.getElementById('seccion-anuncios-lista');
        if (secAnuncios) secAnuncios.classList.remove('d-none');
        document.getElementById('btn-anuncios').classList.add('active');
    } else {
        document.getElementById('seccion-muro').classList.remove('d-none');
        if (filtro === 'todo') {
            document.getElementById('btn-muro').classList.add('active');
            document.getElementById('titulo-seccion').innerText = "Publicaciones Recientes";
        } else if (filtro === 'tarea') {
            document.getElementById('btn-tareas').classList.add('active');
            document.getElementById('titulo-seccion').innerText = "Tareas Pendientes";
        }

        const items = document.querySelectorAll('.item-muro');
        let visibles = 0;
        items.forEach(item => {
            const tipo = item.getAttribute('data-tipo');
            if (filtro === 'todo' || tipo === filtro) {
                item.classList.remove('d-none');
                visibles++;
            } else {
                item.classList.add('d-none');
            }
        });

        const emptyMsg = document.getElementById('empty-message');
        if (emptyMsg) {
            if (visibles === 0) emptyMsg.classList.remove('d-none');
            else emptyMsg.classList.add('d-none');
        }
    }
}

function mostrarCalificaciones() {
    document.querySelectorAll('.seccion-content').forEach(el => el.classList.add('d-none'));
    document.getElementById('seccion-calificaciones').classList.remove('d-none');
    resetBotones();
    document.getElementById('btn-calificaciones').classList.add('active');
}

function mostrarMaterial() {
    document.querySelectorAll('.seccion-content').forEach(el => el.classList.add('d-none'));
    document.getElementById('seccion-material').classList.remove('d-none');
    resetBotones();
    document.getElementById('btn-material').classList.add('active');
}

function resetBotones() {
    document.querySelectorAll('.list-group-item').forEach(el => el.classList.remove('active'));
}

function volverAlMuro() {
    filtrarMuro('todo');
}

// --- 2. DETALLE DE TAREA (MODIFICADO PARA EDICIÓN) ---
function verDetalleTarea(id) {
    const tarea = tareasData.find(t => t.id == id);
    if (!tarea) return;

    // Resetear estados
    archivoSeleccionadoFile = null;
    borrarEntregaPendiente = false;
    enModoEdicion = false;
    document.getElementById('inputArchivoReal').value = '';

    // Llenar info básica
    document.getElementById('detalle-titulo').innerText = tarea.titulo;
    document.getElementById('detalle-desc').innerText = tarea.descripcion;
    document.getElementById('detalle-vencimiento').innerText = 'Vence: ' + tarea.vencimiento;
    document.getElementById('idTareaActual').value = tarea.id;

    // --- 2.1 ARCHIVO ADJUNTO DEL PROFESOR ---
    const divAdjunto = document.getElementById('detalle-adjunto-profe');
    const linkAdjunto = document.getElementById('link-adjunto-profe');
    const previewBox = document.getElementById('preview-adjunto');

    if (tarea.archivo_adjunto && tarea.archivo_adjunto !== '') {
        divAdjunto.classList.remove('d-none');
        linkAdjunto.href = '../../' + tarea.archivo_adjunto;
        const ext = tarea.archivo_adjunto.split('.').pop().toLowerCase();
        previewBox.innerHTML = '';
        if (['jpg', 'jpeg', 'png', 'gif'].includes(ext)) {
            previewBox.classList.remove('d-none');
            previewBox.innerHTML = `<img src="../../${tarea.archivo_adjunto}" class="img-fluid rounded" style="max-height: 300px;">`;
        } else {
            previewBox.classList.add('d-none');
        }
    } else {
        divAdjunto.classList.add('d-none');
    }

    // --- 2.2 ZONA DE ENTREGA ---
    if (tarea.estado === 'calificada') {
        configurarUIEntregada(true, "¡Tarea Calificada!", "Ya tienes una calificación. No puedes modificarla.");
    } else if (tarea.estado === 'entregada') {
        configurarUIEntregada(false, "Archivo Entregado", "Tienes un archivo enviado. Si deseas cambiarlo, elimínalo primero.");
    } else {
        resetUIUpload();
    }

    document.querySelectorAll('.seccion-content').forEach(el => el.classList.add('d-none'));
    document.getElementById('seccion-detalle').classList.remove('d-none');
    resetBotones();
}

// Función auxiliar para resetear la zona de carga
function resetUIUpload() {
    const dropzone = document.getElementById('dropzone');
    const btnEntregar = document.getElementById('btn-entregar');
    const uploadTitle = document.getElementById('upload-title');
    const uploadDesc = document.getElementById('upload-desc');
    const uploadIcon = document.getElementById('upload-icon');
    const uploadBtn = document.getElementById('upload-btn');

    uploadTitle.innerHTML = "Tu Trabajo";
    uploadTitle.className = "fw-bold text-dark";
    
    uploadIcon.className = "fa-solid fa-cloud-arrow-up fa-3x text-primary opacity-50";
    uploadDesc.innerText = "Haz clic para adjuntar tu archivo";
    
    uploadBtn.classList.remove('d-none');
    uploadBtn.innerText = "Seleccionar Archivo";
    uploadBtn.className = "btn btn-outline-primary btn-sm rounded-pill px-4";
    
    // Habilitar zona de carga
    dropzone.style.pointerEvents = 'auto';
    dropzone.classList.remove('border-success', 'bg-success', 'bg-opacity-10');
    dropzone.classList.add('border-dashed', 'bg-body-tertiary');

    btnEntregar.disabled = true;
    btnEntregar.innerHTML = '<i class="fa-solid fa-paper-plane me-2"></i> Entregar Tarea';
    btnEntregar.className = "btn btn-secondary px-4 py-2 shadow-sm fw-bold";
}

// Función auxiliar para configurar UI de tarea entregada/calificada
function configurarUIEntregada(bloqueado, titulo, desc) {
    const dropzone = document.getElementById('dropzone');
    const btnEntregar = document.getElementById('btn-entregar');
    const uploadTitle = document.getElementById('upload-title');
    const uploadIcon = document.getElementById('upload-icon');
    const uploadDesc = document.getElementById('upload-desc');
    const uploadBtn = document.getElementById('upload-btn');

    if (bloqueado) {
        uploadTitle.innerText = titulo;
        uploadTitle.className = "fw-bold text-success";
    } else {
        // --- AQUÍ ESTÁ LA MAGIA CORREGIDA ---
        // Usamos un div flex para alinear
        // Y lo más importante: pointer-events: auto en el botón para que reaccione
        uploadTitle.innerHTML = `
            <div class="d-flex justify-content-center align-items-center gap-2">
                <span class="text-success">${titulo}</span> 
                <button class="btn btn-sm btn-outline-danger rounded-circle d-flex align-items-center justify-content-center" 
                        style="width: 35px; height: 35px; pointer-events: auto; cursor: pointer; z-index: 100;" 
                        onclick="solicitarQuitarArchivo(event)" 
                        title="Quitar archivo actual">
                    <i class="fa-solid fa-trash"></i>
                </button>
            </div>
        `;
        uploadTitle.className = "fw-bold";
    }

    uploadIcon.className = "fa-solid fa-file-circle-check fa-3x text-success";
    uploadDesc.innerText = desc;
    uploadBtn.classList.add('d-none');
    
    // Bloqueamos el dropzone, PERO el botón de adentro funcionará gracias al estilo inline
    dropzone.style.pointerEvents = 'none';
    dropzone.classList.remove('border-dashed');
    dropzone.classList.add('border-success', 'bg-success', 'bg-opacity-10');
    
    if (bloqueado) {
        btnEntregar.disabled = true;
        btnEntregar.innerHTML = '<i class="fa-solid fa-lock me-2"></i> Cerrado';
        btnEntregar.className = "btn btn-secondary px-4 py-2 shadow-sm fw-bold";
    } else {
        btnEntregar.disabled = true;
        btnEntregar.innerHTML = '<i class="fa-solid fa-check me-2"></i> Entrega Vigente';
        btnEntregar.className = "btn btn-outline-success px-4 py-2 shadow-sm fw-bold";
    }
}

// --- 3. ACCIONES DE USUARIO ---

function abrirSelectorArchivo() {
    document.getElementById('inputArchivoReal').click();
}

function solicitarQuitarArchivo(e) {
    // Detenemos la propagación para que no intente abrir el selector de archivos
    e.stopPropagation(); 
    
    resetUIUpload();
    
    borrarEntregaPendiente = true;
    archivoSeleccionadoFile = null;

    const btn = document.getElementById('btn-entregar');
    btn.disabled = false;
    btn.innerHTML = '<i class="fa-solid fa-floppy-disk me-2"></i> Guardar Cambios (Eliminar)';
    btn.className = "btn btn-warning px-4 py-2 shadow-sm fw-bold text-white";
}

function archivoSeleccionado() {
    const input = document.getElementById('inputArchivoReal');
    if (input.files.length > 0) {
        archivoSeleccionadoFile = input.files[0];
        borrarEntregaPendiente = false;

        const dropzone = document.getElementById('dropzone');
        const uploadTitle = document.getElementById('upload-title');
        const uploadIcon = document.getElementById('upload-icon');
        const uploadBtn = document.getElementById('upload-btn');
        const btnEntregar = document.getElementById('btn-entregar');

        uploadTitle.innerText = archivoSeleccionadoFile.name;
        uploadTitle.className = "fw-bold text-success text-break";
        
        uploadIcon.className = 'fa-solid fa-file-lines fa-3x text-success mb-3';
        uploadBtn.innerText = "Cambiar archivo";
        
        dropzone.classList.remove('border-dashed');
        dropzone.classList.add('border-success', 'bg-success', 'bg-opacity-10');

        btnEntregar.disabled = false;
        btnEntregar.innerHTML = '<i class="fa-solid fa-paper-plane me-2"></i> Entregar / Guardar';
        btnEntregar.className = "btn btn-success px-4 py-2 shadow-sm fw-bold";
    }
}

// --- 4. ENTREGAR O GUARDAR ---
function entregarTarea() {
    const idTarea = document.getElementById('idTareaActual').value;
    const formData = new FormData();
    formData.append('id_tarea', idTarea);

    // ESCENARIO 1: ELIMINAR ENTREGA
    if (borrarEntregaPendiente && !archivoSeleccionadoFile) {
        Swal.fire({
            title: '¿Eliminar entrega?',
            text: "Tu tarea volverá al estado 'Pendiente'.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Sí, eliminar'
        }).then((result) => {
            if (result.isConfirmed) {
                formData.append('accion', 'eliminar_entrega');
                enviarPeticionEntrega(formData);
            }
        });
        return;
    }

    // ESCENARIO 2: SUBIR ARCHIVO
    if (archivoSeleccionadoFile) {
        formData.append('accion', 'subir_tarea');
        formData.append('archivo', archivoSeleccionadoFile);
        
        Swal.fire({
            title: '¿Confirmar envío?',
            text: "Se guardará tu archivo: " + archivoSeleccionadoFile.name,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sí, enviar'
        }).then((result) => {
            if (result.isConfirmed) enviarPeticionEntrega(formData);
        });
        return;
    }
    
    if (!archivoSeleccionadoFile) {
        Swal.fire('Atención', 'Debes adjuntar un archivo primero', 'warning');
    }
}

function enviarPeticionEntrega(formData) {
    Swal.fire({ title: 'Procesando...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

    fetch('../../controller/AlumnoEntregaAcciones.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: '¡Éxito!',
                text: data.message,
                timer: 2000,
                showConfirmButton: false
            }).then(() => location.reload());
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    })
    .catch(error => {
        console.error(error);
        Swal.fire('Error', 'Error de conexión con el servidor', 'error');
    });
}

// --- 5. EXTRAS ---
function verComentarioProfesor(tarea, mensaje) {
    Swal.fire({
        title: 'Retroalimentación del Profesor',
        html: `
            <div class="text-start bg-light p-3 rounded border">
                <small class="text-muted text-uppercase fw-bold mb-2 d-block">${tarea}</small>
                <p class="mb-0 fs-5" style="color: #444;">
                    <i class="fa-solid fa-quote-left text-primary opacity-25 me-2"></i>
                    ${mensaje}
                </p>
            </div>
        `,
        icon: 'info',
        confirmButtonText: 'Entendido',
        confirmButtonColor: '#0d6efd'
    });
}

document.addEventListener("DOMContentLoaded", function () {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});