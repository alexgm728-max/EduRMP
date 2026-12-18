/* assets/js/profesor_dashboard.js */
/* 1. JS encargado del dashboard del profesor
incluye creación de tareas rápidas y personalización de clases */

let modalGlobalInstance;
let modalPersonalizarInstance;

// Las tareas ya no existen: se explica y se lleva al profesor a crear avisos (ver config/funciones.php)
function avisoTareasNoDisponible() {
    Swal.fire({
        icon: 'info',
        title: 'Las tareas ya no se usan',
        html: 'Ahora se comunican con sus alumnos por <b>Avisos</b>: texto, un PDF adjunto (como el dosificador) y, si quieren, también como <b>Material de consulta</b>.<br><br>Entra a uno de tus grupos y abre la sección <b>Avisos</b>.',
        confirmButtonText: 'Entendido'
    });
}

// --- 1. TAREA RÁPIDA (CON ARCHIVO) ---
function abrirCrearTareaGlobal() {
    document.getElementById('formTareaGlobal').reset();
    const modalEl = document.getElementById('modalTareaGlobal');
    modalGlobalInstance = new bootstrap.Modal(modalEl);
    modalGlobalInstance.show();
}

function guardarTareaGlobal() {
    const grupo = document.getElementById('globalGrupoDestino').value;
    const titulo = document.getElementById('globalTitulo').value;
    const fecha = document.getElementById('globalFecha').value;
    const archivoInput = document.getElementById('globalArchivo');

    if (grupo === "" || titulo === "" || fecha === "") {
        Swal.fire('Atención', 'Completa los campos obligatorios.', 'warning');
        return;
    }

    const formData = new FormData();
    formData.append('accion', 'crear_tarea');
    formData.append('id_clase', grupo);
    formData.append('titulo', titulo);
    formData.append('fecha_vencimiento', fecha);
    formData.append('periodo', document.getElementById('globalPeriodo').value);
    formData.append('descripcion', document.getElementById('globalDesc').value);

    // Adjuntar archivo si existe
    if (archivoInput.files.length > 0) {
        formData.append('archivo_adjunto', archivoInput.files[0]);
    }

    Swal.fire({
        title: 'Publicando...',
        didOpen: () => Swal.showLoading()
    });

    fetch('../../controller/TareaAcciones.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            Swal.fire('¡Éxito!', 'Tarea publicada.', 'success').then(() => {
                modalGlobalInstance.hide();
            });
        } else {
            Swal.fire('Error', data.message, 'error');
        }
    })
    .catch(error => console.error(error));
}

// --- 2. PERSONALIZACIÓN (COLOR E ICONO) ---

function abrirPersonalizar(id, nombre, colorActual, iconoActual) {
    document.getElementById('selectedGroupId').value = id;
    document.getElementById('preview-title').innerText = nombre;
    
    // Cargar lo actual
    setPreviewColor(colorActual || 'primary');
    setPreviewIcon(iconoActual || 'fa-chalkboard');
    
    const modalEl = document.getElementById('modalPersonalizar');
    modalPersonalizarInstance = new bootstrap.Modal(modalEl);
    modalPersonalizarInstance.show();
}

function setPreviewColor(color) {
    document.getElementById('selectedColor').value = color;

    // Actualizar visualmente el modal
    const linea = document.getElementById('preview-line');
    const iconoBg = document.getElementById('preview-icon-bg');
    const icono = document.getElementById('preview-icon');

    // Limpiar clases anteriores
    const colores = ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'dark', 'purple', 'pink', 'orange'];
    colores.forEach(c => {
        linea.classList.remove(`bg-${c}`);
        iconoBg.classList.remove(`bg-${c}`, `text-${c}`);
        icono.classList.remove(`text-${c}`);
    });

    // Poner nuevas
    linea.classList.add(`bg-${color}`);
    iconoBg.classList.add(`bg-${color}`, 'bg-opacity-10', `text-${color}`);
    icono.classList.add(`text-${color}`);
}

function setPreviewIcon(iconClass) {
    document.getElementById('selectedIcon').value = iconClass; 

    const icono = document.getElementById('preview-icon');
    
    const clases = icono.className.split(" ");
    const nuevas = clases.filter(c => !c.startsWith("fa-") || c === "fa-solid" || c === "fa-lg");
    
    icono.className = nuevas.join(" ");
    icono.classList.add(iconClass);
}

function guardarPersonalizacion() {
    const id = document.getElementById('selectedGroupId').value;
    const color = document.getElementById('selectedColor').value;
    const icono = document.getElementById('selectedIcon').value;

    const formData = new FormData();
    formData.append('accion', 'actualizar_estilo');
    formData.append('id_clase', id);
    formData.append('color', color);
    formData.append('icono', icono);

    fetch('../../controller/EstiloAcciones.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: 'Actualizado',
                showConfirmButton: false,
                timer: 1000
            }).then(() => {
                modalPersonalizarInstance.hide();
                actualizarTarjetaEnVivo(id, color, icono);
            });
        } else {
            Swal.fire('Error', 'No se pudo guardar', 'error');
        }
    });
}

function actualizarTarjetaEnVivo(id, color, icono) {
    const linea = document.getElementById(`linea-${id}`);
    const iconoBg = document.getElementById(`icono-bg-${id}`);
    const iconoEl = document.getElementById(`icono-icon-${id}`);
    
    if(linea && iconoBg && iconoEl) {
        linea.className = `card-header-line bg-${color}`;
        iconoBg.className = `icon-container bg-${color} bg-opacity-10 rounded-circle text-${color} me-3`;
        
        iconoEl.className = `fa-solid ${icono} fa-2x`;
    }
}