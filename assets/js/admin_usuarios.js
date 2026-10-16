/* assets/js/admin_usuarios.js - FINAL */
/* Gestión integral de usuarios:
- Modal docente (Manual y Excel Masivo)
- Modal nuevos lugares (Manual estilo idéntico y Excel Masivo)
- Modal cambio de grupo con optgroup
- Acciones centradas en tablas
- Restablecimiento interactivo con CURP (SweetAlert2) */

let modalDocente;
let modalNuevosLugares;
let modalEditarGrupo;

document.addEventListener('DOMContentLoaded', function () {
    const modalDocEl = document.getElementById('modalAgregarUsuario');
    if (modalDocEl) modalDocente = new bootstrap.Modal(modalDocEl);

    const modalLugEl = document.getElementById('modalNuevosLugares');
    if (modalLugEl) modalNuevosLugares = new bootstrap.Modal(modalLugEl);

    const modalGrupoEl = document.getElementById('modalEditarGrupoAlumno');
    if (modalGrupoEl) modalEditarGrupo = new bootstrap.Modal(modalGrupoEl);

    if (document.getElementById('filtroTurno')) {
        actualizarSelectGrupos();
    }
});

// =========================================================================
// 1. MODAL AGREGAR DOCENTE (MANUAL / EXCEL)
// =========================================================================
function abrirModalAgregarDocente() {
    const formManual = document.getElementById('formNuevoUsuario');
    const formExcel = document.getElementById('form-excel-docente');
    if (formManual) formManual.reset();
    if (formExcel) formExcel.reset();
    
    document.getElementById('formAccion').value = 'crear';
    document.getElementById('formIdUsuario').value = '';
    document.getElementById('inputRol').value = '2'; // Fijo Docente
    
    const checkOrientador = document.getElementById('checkOrientador');
    if (checkOrientador) {
        checkOrientador.checked = false;
        checkOrientador.style.backgroundColor = '#cbd5e1';
        checkOrientador.style.borderColor = '#cbd5e1';
    }

    cambiarModoDocente('manual');
    if (modalDocente) modalDocente.show();
}

function cambiarModoDocente(modo) {
    const formManual = document.getElementById('formNuevoUsuario');
    const formExcel = document.getElementById('form-excel-docente');
    const btnManual = document.getElementById('btn-manual-docente');
    const btnExcel = document.getElementById('btn-excel-docente');

    if (modo === 'manual') {
        formManual.classList.remove('d-none');
        formManual.classList.add('d-block');
        formExcel.classList.add('d-none');
        formExcel.classList.remove('d-block');

        btnManual.classList.add('active', 'btn-primary');
        btnManual.classList.remove('btn-outline-primary');
        btnExcel.classList.remove('active', 'btn-primary');
        btnExcel.classList.add('btn-outline-primary');
    } else {
        formManual.classList.add('d-none');
        formManual.classList.remove('d-block');
        formExcel.classList.remove('d-none');
        formExcel.classList.add('d-block');

        btnManual.classList.remove('active', 'btn-primary');
        btnManual.classList.add('btn-outline-primary');
        btnExcel.classList.add('active', 'btn-primary');
        btnExcel.classList.remove('btn-outline-primary');
    }
}

function guardarUsuario() {
    const esManual = document.getElementById('btn-manual-docente').classList.contains('active');
    let form;

    if (esManual) {
        form = document.getElementById('formNuevoUsuario');
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }
    } else {
        form = document.getElementById('form-excel-docente');
        const fileInput = form.querySelector('input[type="file"]');
        if (fileInput.files.length === 0) {
            Swal.fire('Atención', 'Debes seleccionar un archivo CSV para continuar.', 'warning');
            return;
        }
    }

    Swal.fire({
        title: 'Procesando...',
        text: 'Guardando datos del docente',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    const formData = new FormData(form);

    fetch('../../controller/UsuarioAcciones.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            if (modalDocente) modalDocente.hide();
            Swal.fire({
                icon: 'success',
                title: '¡Operación Exitosa!',
                html: data.message || 'Docente(s) registrado(s) correctamente.',
                confirmButtonText: 'Aceptar'
            }).then(() => location.reload());
        } else {
            Swal.fire('Error', data.message || 'No se pudo guardar.', 'error');
        }
    })
    .catch(error => {
        console.error(error);
        Swal.fire('Error', 'Error de conexión con el servidor', 'error');
    });
}

// =========================================================================
// 2. MODAL NUEVOS LUGARES (MANUAL / EXCEL)
// =========================================================================
function abrirModalNuevosLugares() {
    const formManual = document.getElementById('formNuevoLugarAlumno');
    const formExcel = document.getElementById('form-excel-lugares');
    if (formManual) formManual.reset();
    if (formExcel) formExcel.reset();

    cambiarModoLugares('manual');
    if (modalNuevosLugares) modalNuevosLugares.show();
}

function cambiarModoLugares(modo) {
    const formManual = document.getElementById('formNuevoLugarAlumno');
    const formExcel = document.getElementById('form-excel-lugares');
    const btnManual = document.getElementById('btn-manual-lugares');
    const btnExcel = document.getElementById('btn-excel-lugares');

    if (modo === 'manual') {
        formManual.classList.remove('d-none');
        formManual.classList.add('d-block');
        formExcel.classList.add('d-none');
        formExcel.classList.remove('d-block');

        btnManual.classList.add('active', 'btn-primary');
        btnManual.classList.remove('btn-outline-primary');
        btnExcel.classList.remove('active', 'btn-primary');
        btnExcel.classList.add('btn-outline-primary');
    } else {
        formManual.classList.add('d-none');
        formManual.classList.remove('d-block');
        formExcel.classList.remove('d-none');
        formExcel.classList.add('d-block');

        btnManual.classList.remove('active', 'btn-primary');
        btnManual.classList.add('btn-outline-primary');
        btnExcel.classList.add('active', 'btn-primary');
        btnExcel.classList.remove('btn-outline-primary');
    }
}

function guardarNuevoLugar() {
    const esManual = document.getElementById('btn-manual-lugares').classList.contains('active');
    let form;

    if (esManual) {
        form = document.getElementById('formNuevoLugarAlumno');
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }
    } else {
        form = document.getElementById('form-excel-lugares');
        const fileInput = form.querySelector('input[type="file"]');
        if (fileInput.files.length === 0) {
            Swal.fire('Atención', 'Debes seleccionar un archivo CSV para continuar.', 'warning');
            return;
        }
    }

    const formData = new FormData(form);

    Swal.fire({
        title: 'Procesando registro...',
        text: 'Registrando al alumno...',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });

    fetch('../../controller/UsuarioAcciones.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            if (modalNuevosLugares) modalNuevosLugares.hide();
            Swal.fire({
                icon: 'success',
                title: '¡Operación Exitosa!',
                html: data.message || 'Alumno registrado correctamente.',
                timer: 1600,
                showConfirmButton: false
            }).then(() => {
                const selectGrupo = document.getElementById('filtroGrupo');
                if (selectGrupo && selectGrupo.value) {
                    cargarAlumnos();
                } else {
                    location.reload();
                }
            });
        } else {
            Swal.fire('Error', data.message || 'No se pudo registrar el alumno.', 'error');
        }
    })
    .catch(err => {
        console.error(err);
        Swal.fire('Error', 'Fallo de conexión al procesar el registro.', 'error');
    });
}

// =========================================================================
// 3. CARGA DE ALUMNOS (AJAX) CON ACCIONES CENTRADAS
// =========================================================================
function cargarAlumnos() {
    const idGrupo = document.getElementById('filtroGrupo').value;
    const contenedor = document.getElementById('contenedor-tabla-alumnos');
    const cardBuscador = document.getElementById('card-buscador-alumnos-usuarios');

    if (!idGrupo) {
        Swal.fire('Atención', 'Selecciona un grupo primero', 'warning');
        return;
    }

    contenedor.innerHTML = `
        <div class="text-center py-5">
            <div class="spinner-border text-primary mb-3" role="status"></div>
            <h6 class="text-muted">Cargando lista de alumnos...</h6>
        </div>`;

    const formData = new FormData();
    formData.append('accion', 'listar_por_grupo');
    formData.append('id_grupo', idGrupo);

    fetch('../../controller/UsuarioAcciones.php', {
        method: 'POST',
        body: formData
    })
        .then(response => response.json())
        .then(data => {
            if (data.length === 0) {
                if (cardBuscador) cardBuscador.classList.add('d-none');
                contenedor.innerHTML = `
                <div class="alert alert-info border-0 shadow-sm text-center py-4">
                    <i class="fa-solid fa-folder-open fa-2x mb-3 text-info"></i><br>
                    No hay alumnos registrados en este grupo.
                </div>`;
                return;
            }

            if (cardBuscador) {
                cardBuscador.classList.remove('d-none');
                const inputBuscador = document.getElementById('inputBuscarAlumnoEnGrupo');
                if (inputBuscador) inputBuscador.value = '';
                const btnLimpiar = document.getElementById('btnLimpiarFiltroAlumnos');
                if (btnLimpiar) btnLimpiar.classList.add('d-none');
            }

            let html = `
            <div class="table-responsive fade-in-anim">
                <table class="table table-hover align-middle border mb-0" id="tablaAlumnosGrupo">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4 py-3 text-muted small text-uppercase fw-bold">Alumno</th>
                            <th class="py-3 text-muted small text-uppercase fw-bold">Identificador (CURP)</th>
                            <th class="text-center py-3 text-muted small text-uppercase fw-bold" style="width: 160px;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>`;

            data.forEach(alumno => {
                const nombreCompleto = `${alumno.nombre} ${alumno.apellido_paterno} ${alumno.apellido_materno || ''}`.trim();
                const nombreEscapado = nombreCompleto.replace(/'/g, "\\'");
                const curpEscapada = (alumno.identificador || '').replace(/'/g, "\\'");
                const idGrupoActual = alumno.id_grupo || idGrupo;

                html += `
                <tr class="fila-alumno-grupo" id="fila-alumno-${alumno.id_usuario}">
                    <td class="ps-4">
                        <div class="d-flex align-items-center">
                            <div class="bg-primary bg-opacity-10 text-primary p-2 rounded-circle me-3">
                                <i class="fa-solid fa-user-graduate"></i>
                            </div>
                            <div class="fw-bold text-dark alumno-nombre">
                                ${nombreCompleto}
                            </div>
                        </div>
                    </td>
                    <td class="font-monospace text-secondary alumno-curp">${alumno.identificador}</td>
                    
                    <!-- ACCIONES CENTRADAS -->
                    <td class="text-center align-middle">
                        <div class="d-flex justify-content-center align-items-center gap-1">
                            <!-- ACCIÓN 1: EDITAR GRUPO -->
                            <button class="btn btn-outline-primary btn-sm rounded-circle shadow-sm" 
                                    onclick="abrirModalEditarGrupo(${alumno.id_usuario}, '${nombreEscapado}', '${idGrupoActual}')" 
                                    title="Cambiar de grupo" style="width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center;">
                                <i class="fa-solid fa-people-arrows"></i>
                            </button>

                            <!-- ACCIÓN 2: RESTABLECER CONTRASEÑA -->
                            <button class="btn btn-outline-warning btn-sm rounded-circle shadow-sm" 
                                    onclick="restablecerPasswordInteractivo(${alumno.id_usuario}, '${nombreEscapado}', '${curpEscapada}')" 
                                    title="Restablecer contraseña con CURP" style="width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center;">
                                <i class="fa-solid fa-key"></i>
                            </button>

                            <!-- ACCIÓN 3: ELIMINAR -->
                            <button class="btn btn-outline-danger btn-sm rounded-circle shadow-sm" 
                                    onclick="eliminarUsuario(${alumno.id_usuario}, '${nombreEscapado}')" 
                                    title="Eliminar alumno" style="width: 34px; height: 34px; display: inline-flex; align-items: center; justify-content: center;">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>`;
            });

            html += `</tbody></table></div>`;
            contenedor.innerHTML = html;
        })
        .catch(error => {
            console.error('Error:', error);
            contenedor.innerHTML = '<div class="alert alert-danger text-center">Error al cargar los datos. Intente de nuevo.</div>';
        });
}

// =========================================================================
// 4. FILTRADO EN TIEMPO REAL
// =========================================================================
function filtrarAlumnosEnGrupo() {
    const input = document.getElementById('inputBuscarAlumnoEnGrupo');
    const filtro = input.value.toLowerCase().trim();
    const btnLimpiar = document.getElementById('btnLimpiarFiltroAlumnos');
    const filas = document.querySelectorAll('#tablaAlumnosGrupo tbody tr.fila-alumno-grupo');

    if (btnLimpiar) {
        btnLimpiar.classList.toggle('d-none', filtro.length === 0);
    }

    let coincidencias = 0;

    filas.forEach(fila => {
        const nombre = fila.querySelector('.alumno-nombre')?.innerText.toLowerCase() || '';
        const curp = fila.querySelector('.alumno-curp')?.innerText.toLowerCase() || '';

        if (nombre.includes(filtro) || curp.includes(filtro)) {
            fila.style.display = '';
            coincidencias++;
        } else {
            fila.style.display = 'none';
        }
    });

    let alertaVacia = document.getElementById('alerta-sin-alumnos-busqueda');
    if (coincidencias === 0 && filas.length > 0) {
        if (!alertaVacia) {
            alertaVacia = document.createElement('div');
            alertaVacia.id = 'alerta-sin-alumnos-busqueda';
            alertaVacia.className = 'alert alert-light text-center border mt-3 text-muted';
            alertaVacia.innerHTML = `<i class="fa-solid fa-user-slash me-2"></i> No se encontraron alumnos con "<strong>${input.value}</strong>"`;
            document.getElementById('contenedor-tabla-alumnos').appendChild(alertaVacia);
        }
    } else if (alertaVacia) {
        alertaVacia.remove();
    }
}

function limpiarFiltroAlumnos() {
    const input = document.getElementById('inputBuscarAlumnoEnGrupo');
    if (input) {
        input.value = '';
        filtrarAlumnosEnGrupo();
        input.focus();
    }
}

// =========================================================================
// 5. CAMBIAR GRUPO (OPTGROUP)
// =========================================================================
function abrirModalEditarGrupo(idAlumno, nombreAlumno, idGrupoActual) {
    document.getElementById('modalGrupoIdAlumno').value = idAlumno;
    document.getElementById('modalGrupoNombreAlumno').innerText = nombreAlumno;
    document.getElementById('selectNuevoGrupo').value = idGrupoActual || '';
    
    if (modalEditarGrupo) modalEditarGrupo.show();
}

function guardarNuevoGrupo() {
    const idAlumno = document.getElementById('modalGrupoIdAlumno').value;
    const nuevoGrupo = document.getElementById('selectNuevoGrupo').value;

    Swal.fire({ 
        title: 'Actualizando grupo...', 
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading() 
    });

    const formData = new FormData();
    formData.append('accion', 'cambiar_grupo_alumno');
    formData.append('id_alumno', idAlumno);
    formData.append('id_grupo', nuevoGrupo);

    fetch('../../controller/UsuarioAcciones.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            if (modalEditarGrupo) modalEditarGrupo.hide();

            Swal.fire({
                icon: 'success',
                title: '¡Grupo Actualizado!',
                text: 'El alumno fue reasignado correctamente.',
                timer: 1400,
                showConfirmButton: false
            }).then(() => {
                cargarAlumnos();
            });
        } else {
            Swal.fire('Error', data.message || 'No se pudo actualizar el grupo.', 'error');
        }
    })
    .catch(() => Swal.fire('Error', 'Fallo de conexión con el servidor.', 'error'));
}

// =========================================================================
// 6. RESTABLECER CONTRASEÑA INTERACTIVO (2 PASOS)
// =========================================================================
function restablecerPasswordInteractivo(idUsuario, nombreUsuario, curp) {
    Swal.fire({
        title: '¿Estás seguro?',
        html: `¿Seguro que quieres restablecer la contraseña?<br><br>
               <strong>Usuario:</strong> ${nombreUsuario}<br>
               <strong>CURP / Clave:</strong> <span class="badge bg-secondary font-monospace">${curp}</span>`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#ffc107',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, continuar',
        cancelButtonText: 'Cancelar'
    }).then((res1) => {
        if (res1.isConfirmed) {
            Swal.fire({
                title: '¿Totalmente seguro?',
                html: `La contraseña se asignará al <strong>CURP / Identificador</strong>:<br>
                       <code class="fs-5 text-dark fw-bold">${curp}</code>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#0d6efd',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Sí, restablecer ahora',
                cancelButtonText: 'No, cancelar'
            }).then((res2) => {
                if (res2.isConfirmed) {
                    Swal.fire({
                        title: 'Restableciendo...',
                        text: 'Actualizando la contraseña con el CURP',
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });

                    const formData = new FormData();
                    formData.append('accion', 'restablecer_password_curp');
                    formData.append('id_usuario', idUsuario);
                    formData.append('curp', curp);

                    fetch('../../controller/UsuarioAcciones.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.status === 'success') {
                            Swal.fire({
                                icon: 'success',
                                title: '¡Restablecida!',
                                text: `La nueva contraseña es: ${curp}`,
                                timer: 2000,
                                showConfirmButton: false
                            });
                        } else {
                            Swal.fire('Error', data.message || 'No se pudo restablecer la contraseña.', 'error');
                        }
                    })
                    .catch(() => Swal.fire('Error', 'Fallo de conexión al restablecer.', 'error'));
                }
            });
        }
    });
}

// =========================================================================
// 7. ELIMINAR USUARIO
// =========================================================================
function eliminarUsuario(id, nombre = 'este usuario') {
    Swal.fire({
        title: '¿Estás seguro?',
        html: `¿Deseas eliminar a <strong>${nombre}</strong>?<br><small class="text-muted">Esta acción dará de baja la cuenta.</small>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: '<i class="fa-solid fa-trash me-1"></i> Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({ title: 'Eliminando...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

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
                        Swal.fire({
                            icon: 'success',
                            title: 'Eliminado',
                            text: 'El registro fue borrado correctamente.',
                            timer: 1400,
                            showConfirmButton: false
                        }).then(() => {
                            const selectGrupo = document.getElementById('filtroGrupo');
                            if (selectGrupo && selectGrupo.value) {
                                cargarAlumnos();
                            } else {
                                location.reload();
                            }
                        });
                    } else {
                        Swal.fire('Error', data.message || 'No se pudo eliminar.', 'error');
                    }
                })
                .catch(() => Swal.fire('Error', 'Fallo de conexión al eliminar.', 'error'));
        }
    });
}

// =========================================================================
// 8. SELECT DE GRUPOS POR TURNO
// =========================================================================
function actualizarSelectGrupos() {
    const turnoSeleccionado = document.getElementById('filtroTurno').value;
    const selectGrupo = document.getElementById('filtroGrupo');
    if (!selectGrupo) return;
    const opciones = selectGrupo.querySelectorAll('option');

    opciones.forEach(opcion => {
        if (opcion.value === "NULL" || opcion.value === "") {
            opcion.hidden = false;
            opcion.style.display = '';
            return;
        }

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

// =========================================================================
// 9. DESCARGA PLANTILLA CSV
// =========================================================================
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