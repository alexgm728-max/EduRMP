/* assets/js/admin_usuarios.js */
/* 1. JS encargado de la gestión de usuarios
abre modals, cambia modos y guarda datos */

let modalUsuario;

document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('modalAgregarUsuario');
    if (modalEl) {
        modalUsuario = new bootstrap.Modal(modalEl);
    }
});

// 1. ABRIR MODAL
function abrirModalAgregar() {
    document.getElementById('formNuevoUsuario').reset();
    cambiarModoRegistro('manual');
    toggleGrupo();
    modalUsuario.show();
}

// 2. MODO MANUAL O EXCEL
function cambiarModoRegistro(modo) {
    const formManual = document.getElementById('formNuevoUsuario');
    const formExcel = document.getElementById('form-excel');
    const btnManual = document.getElementById('btn-manual');
    const btnExcel = document.getElementById('btn-excel');

    if (modo === 'manual') {
        formManual.classList.remove('d-none');
        formManual.classList.add('d-block');
        formExcel.classList.add('d-none');
        formExcel.classList.remove('d-block');

        btnManual.classList.add('active', 'btn-primary');
        btnManual.classList.remove('btn-outline-primary');
        btnExcel.classList.remove('active', 'btn-success');
        btnExcel.classList.add('btn-outline-success');
    } else {
        formManual.classList.add('d-none');
        formManual.classList.remove('d-block');
        formExcel.classList.remove('d-none');
        formExcel.classList.add('d-block');

        btnManual.classList.remove('active', 'btn-primary');
        btnManual.classList.add('btn-outline-primary');
        btnExcel.classList.add('active', 'btn-success');
        btnExcel.classList.remove('btn-outline-success');
    }
}

function cargarAlumnos() {
    const idGrupo = document.getElementById('filtroGrupo').value;
    const contenedor = document.getElementById('contenedor-tabla-alumnos');

    if (!idGrupo) {
        Swal.fire('Atención', 'Selecciona un grupo primero', 'warning');
        return;
    }

    // 1. Loader
    contenedor.innerHTML = `
        <div class="text-center py-5">
            <div class="spinner-border text-primary mb-3" role="status"></div>
            <h6 class="text-muted">Cargando lista de alumnos...</h6>
        </div>`;

    // 2. Petición al Controlador (UsuarioAcciones.php)
    const formData = new FormData();
    formData.append('accion', 'listar_por_grupo');
    formData.append('id_grupo', idGrupo);

    fetch('../../controller/UsuarioAcciones.php', {
        method: 'POST',
        body: formData
    })
        .then(response => response.json())
        .then(data => {
            // 3. Construir Tabla
            if (data.length === 0) {
                contenedor.innerHTML = `
                <div class="alert alert-info border-0 shadow-sm text-center py-4">
                    <i class="fa-solid fa-folder-open fa-2x mb-3 text-info"></i><br>
                    No hay alumnos registrados en este grupo.
                </div>`;
                return;
            }

            let html = `
            <div class="table-responsive fade-in-anim">
                <table class="table table-hover align-middle border">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Alumno</th>
                            <th>Identificador (CURP)</th>
                            <th class="text-end pe-4">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>`;

            data.forEach(alumno => {
                html += `
                <tr>
                    <td class="ps-4">
                        <div class="d-flex align-items-center">
                            <div class="bg-primary bg-opacity-10 text-primary p-2 rounded-circle me-3">
                                <i class="fa-solid fa-user-graduate"></i>
                            </div>
                            <div class="fw-bold text-dark">
                                ${alumno.nombre} ${alumno.apellido_paterno} ${alumno.apellido_materno || ''}
                            </div>
                        </div>
                    </td>
                    <td class="font-monospace text-secondary">${alumno.identificador}</td>
                    <td class="text-end pe-4">
                         <button class="btn btn-outline-danger btn-sm rounded-circle border-0" 
                                onclick="eliminarUsuario(${alumno.id_usuario})">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </td>
                </tr>`;
            });

            html += `</tbody></table></div>`;
            contenedor.innerHTML = html;
        })
        .catch(error => {
            console.error('Error:', error);
            contenedor.innerHTML = '<div class="alert alert-danger">Error al cargar los datos. Intente de nuevo.</div>';
        });
}

// 4. GUARDAR USUARIO
function guardarUsuario() {
    const form = document.getElementById('formNuevoUsuario');

    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }

    const formData = new FormData(form);

    Swal.fire({
        title: 'Guardando...',
        text: 'Por favor espere',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    fetch('../../controller/UsuarioAcciones.php', {
        method: 'POST',
        body: formData
    })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: '¡Éxito!',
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
            console.error('Error:', error);
            Swal.fire('Error', 'Error de conexión', 'error');
        });
}

// 5. ELIMINAR USUARIO
function eliminarUsuario(id) {
    Swal.fire({
        title: '¿Estás seguro?',
        text: "No podrás revertir esto.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('accion', 'eliminar');
            formData.append('id', id);

            fetch('../../controller/UsuarioAcciones.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        Swal.fire('Eliminado', 'Registro borrado.', 'success')
                            .then(() => location.reload());
                    } else {
                        Swal.fire('Error', 'No se pudo eliminar.', 'error');
                    }
                });
        }
    });
}

// 6. TOGGLE VISUALIZACIÓN (Grupo y Orientador)
function toggleGrupo() {
    const rol = document.getElementById('inputRol').value;
    const grupoSelect = document.getElementById('inputGrupo');
    const divCheckOrientador = document.getElementById('divCheckOrientador'); // El bloque amarillo nuevo
    // CASO 1: ALUMNO (3)
    if (rol == 3) {
        grupoSelect.disabled = false;
        grupoSelect.required = true;
        divCheckOrientador.classList.add('d-none');
        document.getElementById('checkOrientador').checked = false;
    }
    // CASO 2: PROFESOR (2)
    else if (rol == 2) {
        grupoSelect.value = "";
        grupoSelect.disabled = true;
        grupoSelect.required = false;
        divCheckOrientador.classList.remove('d-none');
    }
    // CASO 3: ADMIN (1) o DIRECTIVO (4)
    else {
        grupoSelect.value = "";
        grupoSelect.disabled = true;
        grupoSelect.required = false;
        divCheckOrientador.classList.add('d-none'); // Ocultar check
        document.getElementById('checkOrientador').checked = false;
    }
}

// 7. FILTRAR SELECT DE GRUPOS POR TURNO (Lógica Inteligente)
function actualizarSelectGrupos() {
    const turnoSeleccionado = document.getElementById('filtroTurno').value;
    const selectGrupo = document.getElementById('filtroGrupo');
    const opciones = selectGrupo.querySelectorAll('option');

    opciones.forEach(opcion => {
        // SI ES LA OPCIÓN DE PENDIENTE (que no tiene data-turno o tiene valor NULL), la dejamos SIEMPRE visible
        if (opcion.value === "NULL" || opcion.value === "") {
            opcion.hidden = false;
            opcion.style.display = '';
            return; // Saltamos a la siguiente
        }

        // Comprobamos el turno del grupo y lo comparamos con el turno seleccionado
        const turnoGrupo = opcion.getAttribute('data-turno');
        if (turnoGrupo === turnoSeleccionado) {
            opcion.hidden = false;
            opcion.style.display = '';
        } else {
            opcion.hidden = true;
            opcion.style.display = 'none';
        }
    });
    selectGrupo.value = "";
}

// Inicializar el filtro al cargar la página por primera vez
document.addEventListener('DOMContentLoaded', function () {
    if (document.getElementById('filtroTurno')) {
        actualizarSelectGrupos();
    }
});

// 5. GUARDAR (Backend - Soporta Manual y Excel)
function guardarUsuario() {
    let form;
    if (!document.getElementById('formNuevoUsuario').classList.contains('d-none')) {
        form = document.getElementById('formNuevoUsuario');
        if (!form.checkValidity()) { form.reportValidity(); return; }
    } else {
        form = document.getElementById('form-excel');
        const fileInput = form.querySelector('input[type="file"]');
        if (fileInput.files.length === 0) {
            Swal.fire('Atención', 'Debes seleccionar un archivo CSV.', 'warning');
            return;
        }
    }

    const formData = new FormData(form);

    Swal.fire({
        title: 'Procesando...',
        text: 'Esto puede tardar unos segundos',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    fetch('../../controller/UsuarioAcciones.php', {
        method: 'POST',
        body: formData
    })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: '¡Operación Completada!',
                    html: data.message,
                    confirmButtonText: 'Aceptar'
                }).then(() => {
                    location.reload();
                });
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire('Error', 'Error de conexión con el servidor', 'error');
        });
}
// 8. DESCARGAR PLANTILLA CSV
function descargarPlantilla() {
    const filas = [
        [
            "Nombre",
            "Paterno",
            "Materno",
            "CURP",
            "Folio SAID (Password Nuevos)",
            "Rol (1=Admin / 2=Profe / 3=Alumno)",
            "Grado (1-3)",
            "Grupo (Letra)",
            "Turno (M / V)"
        ],
        ["EjemploJuan", "Perez", "Lopez", "CURP123456", "SAID987654321", "3", "1", "A", "M"]
    ];

    let csvContent = "data:text/csv;charset=utf-8,";

    filas.forEach(function (filaArray) {
        let fila = filaArray.join(",");
        csvContent += fila + "\r\n";
    });

    const encodedUri = encodeURI(csvContent);
    const link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", "plantilla_alumnos_2026.csv");
    document.body.appendChild(link);

    link.click();
    document.body.removeChild(link);
}