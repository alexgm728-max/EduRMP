document.addEventListener('DOMContentLoaded', function () {
    cargarCicloActual();
    cargarTablaAlumnos();
});
// ==========================================
// 1. GESTIÓN DEL CICLO ESCOLAR (CONECTADO A PHP)
// ==========================================
let cicloGlobal = "";

// Función para consultar la BD y pintar el ciclo actual
function cargarCicloActual() {
    fetch('../../controller/AdminCicloController.php')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                cicloGlobal = data.ciclo;
                document.getElementById('lblCicloActual').innerText = cicloGlobal;
            } else {
                document.getElementById('lblCicloActual').innerText = "Error al cargar";
                console.error(data.message);
            }
        })
        .catch(error => {
            document.getElementById('lblCicloActual').innerText = "Error de conexión";
            console.error('Fetch error:', error);
        });
}

function calcularSiguienteCiclo(cicloActual) {
    if (!cicloActual || !cicloActual.includes('-')) return "";
    let partes = cicloActual.split('-');
    let anio1 = parseInt(partes[0]) + 1;
    let anio2 = parseInt(partes[1]) + 1;
    return `${anio1}-${anio2}`;
}

function abrirModalCiclo() {
    let cicloSugerido = calcularSiguienteCiclo(cicloGlobal);

    Swal.fire({
        title: 'Cierre y Configuración de Ciclo',
        html: `
            <p class="text-danger fw-bold mb-3">¡Atención! Esto preparará el sistema y abrirá el periodo para las inscripciones.</p>
            <div class="text-start mt-2">
                <label class="form-label fw-bold">Nuevo Ciclo Escolar:</label>
                <input type="text" id="inputNuevoCiclo" class="form-control mb-3 text-center" value="${cicloSugerido}" placeholder="Ej. 2026-2027">
                
                <label class="form-label fw-bold">Fecha de Inicio de Reinscripciones:</label>
                <input type="date" id="inputFechaInicio" class="form-control mb-3">
                
                <label class="form-label fw-bold">Fecha Límite (Fin):</label>
                <input type="date" id="inputFechaFin" class="form-control">
            </div>
        `,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, Guardar y Actualizar',
        cancelButtonText: 'Cancelar',
        showLoaderOnConfirm: true,
        preConfirm: () => {
            const nuevoCiclo = document.getElementById('inputNuevoCiclo').value;
            const fechaInicio = document.getElementById('inputFechaInicio').value;
            const fechaFin = document.getElementById('inputFechaFin').value;

            if (!nuevoCiclo || !fechaInicio || !fechaFin) {
                Swal.showValidationMessage('Todos los campos son obligatorios');
                return false;
            }

            let formData = new FormData();
            formData.append('nuevo_ciclo', nuevoCiclo);
            formData.append('fecha_inicio', fechaInicio);
            formData.append('fecha_fin', fechaFin);

            return fetch('../../controller/AdminCicloController.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) throw new Error(response.statusText);
                return response.json();
            })
            .catch(error => {
                Swal.showValidationMessage(`Falló la petición: ${error}`);
            });
        },
        allowOutsideClick: () => !Swal.isLoading()
    }).then((result) => {
        if (result.isConfirmed) {
            if (result.value.status === 'success') {
                Swal.fire('¡Configuración Guardada!', result.value.message, 'success');
                cargarCicloActual(); 
            } else {
                Swal.fire('Error', result.value.message, 'error');
            }
        }
    });
}

// ==========================================
// 2. LLENADO DE LA SÁBANA DE ALUMNOS Y GRUPOS
// ==========================================
// ==========================================
// 2. LLENADO DE LA SÁBANA DE ALUMNOS Y GRUPOS
// ==========================================
window.gruposCache = []; // Memoria temporal para los grupos

// Se ejecuta al cambiar el select de Turno
function cambiarTurno() {
    actualizarSelectGrupos();
   // cargarTablaAlumnos();
}

// Actualiza las opciones de Grupo dependiendo del Turno seleccionado
function actualizarSelectGrupos() {
    const selectTurno = document.getElementById('filtroTurno') ? document.getElementById('filtroTurno').value : '';
    const selectFiltroGrupo = document.getElementById('filtroGrupo');
    const selectGruposExcel = document.getElementById('selectGrupoExportar');

    if (!selectFiltroGrupo) return;

    let valorActual = selectFiltroGrupo.value; // Guardamos lo que había seleccionado el usuario

    let opcionesFiltro = '<option value="">Todos los grupos</option>';
    opcionesFiltro += '<option value="sin_asignar" class="fw-bold text-primary">➡ Nuevos (Sin asignar)</option>';

    let opcionesExcel = '<option value="">Selecciona un grupo específico...</option>';
    opcionesExcel += '<option value="sin_asignar" class="fw-bold text-primary">➡ Nuevos (Sin asignar)</option>';

    // Filtramos los grupos según el turno
    window.gruposCache.forEach(grupo => {
        if (selectTurno === '' || grupo.turno === selectTurno) {
            let opt = `<option value="${grupo.id_grupo}">${grupo.nombre_grado}° ${grupo.nombre_grupo} - ${grupo.turno}</option>`;
            opcionesFiltro += opt;
            opcionesExcel += opt;
        }
    });

    selectFiltroGrupo.innerHTML = opcionesFiltro;
    if (selectGruposExcel) selectGruposExcel.innerHTML = opcionesExcel;

    // Restauramos su selección si aún existe en la lista filtrada
    selectFiltroGrupo.value = valorActual;
}

function cargarTablaAlumnos() {
    const tbody = document.getElementById('bodyTablaAlumnos');
    const buscar = document.getElementById('filtroBuscar') ? document.getElementById('filtroBuscar').value : '';
    const turno = document.getElementById('filtroTurno') ? document.getElementById('filtroTurno').value : '';
    const idGrupo = document.getElementById('filtroGrupo') ? document.getElementById('filtroGrupo').value : '';

    tbody.innerHTML = '<tr><td colspan="5" class="text-center bg-white py-4"><i class="fas fa-spinner fa-spin me-2"></i> Cargando información...</td></tr>';

    const url = `../../controller/AdminTablaAlumnosController.php?buscar=${encodeURIComponent(buscar)}&turno=${encodeURIComponent(turno)}&id_grupo=${encodeURIComponent(idGrupo)}`;

    fetch(url)
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {

                // Si es la primera vez que carga, guardamos los grupos y pintamos los selects
                if (window.gruposCache.length === 0) {
                    window.gruposCache = data.grupos;
                    actualizarSelectGrupos();
                }

                tbody.innerHTML = '';

                // Si no buscó nada (estado inicial)
                if (!data.filtro_activo) {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="5" class="text-center bg-white py-5">
                                <div class="py-3">
                                    <i class="fas fa-search fa-3x mb-3 text-secondary opacity-50"></i><br>
                                    <strong class="fs-5 text-secondary">Usa los filtros de arriba para buscar alumnos.</strong><br>
                                    <small class="text-muted">Por rendimiento, la tabla no mostrará los 1000 registros al mismo tiempo.</small>
                                </div>
                            </td>
                        </tr>`; return;
                }

                // Si filtró pero no hay resultados
                if (data.alumnos.length === 0) {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="5" class="bg-white p-3 text-center">
                                <div class="alert alert-warning text-center w-100 m-0 border-0 shadow-sm" role="alert">
                                    No se encontraron alumnos con esos criterios.
                                </div>
                            </td>
                        </tr>`; return;
                }

                // Pintar los alumnos encontrados
                data.alumnos.forEach(alumno => {
                    let gradoGrupo = alumno.nombre_grado ? `${alumno.nombre_grado}° ${alumno.nombre_grupo} (${alumno.turno})` : '<span class="text-muted fw-bold"><i>Sin asignar</i></span>';

                    let badgeClass = 'bg-secondary';
                    if (alumno.estado_inscripcion === 'Activo') badgeClass = 'bg-success';
                    if (alumno.estado_inscripcion === 'Pausado') badgeClass = 'bg-warning text-dark';
                    if (alumno.estado_inscripcion === 'Egresado') badgeClass = 'bg-info text-dark';

                    let disabledBtn = alumno.estado_inscripcion !== 'Activo' ? 'disabled' : '';

                    tbody.innerHTML += `
                        <tr style="background-color: #c8dff9;">
                            <td class="fw-bold text-uppercase align-middle text-center">${alumno.curp}</td>
                            <td class="text-uppercase align-middle text-center">${alumno.nombre_completo}</td>
                            <td class="align-middle text-center">${gradoGrupo}</td>
                            <td class="align-middle text-center"><span class="badge ${badgeClass} px-3 py-2">${alumno.estado_inscripcion}</span></td>
                            <td class="text-center align-middle">
                                <button class="btn btn-sm btn-outline-danger" onclick="descargarPDFAdmin(${alumno.id_usuario})" title="Descargar Solicitud PDF" ${disabledBtn}>
                                    <i class="fas fa-file-pdf"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-dark" onclick="eliminarRegistroInscripcion(${alumno.id_usuario}, '${alumno.nombre_completo}')" title="Borrar Reinscripción" ${disabledBtn}>
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    `;
                });
            } else {
                tbody.innerHTML = `<tr><td colspan="5" class="text-center text-danger">Error: ${data.message}</td></tr>`;
            }
        })
        .catch(error => {
            console.error('Error fetching data:', error);
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-danger">Error de conexión al cargar los datos.</td></tr>';
        });
}

// ==========================================
// ELIMINAR REINSCRIPCIÓN (RETORNAR A PAUSADO)
// ==========================================
function eliminarRegistroInscripcion(idAlumno, nombre) {
    Swal.fire({
        title: '¿Eliminar registro de inscripción?',
        html: `Estás a punto de borrar los datos de reinscripción de:<br><strong class="fs-5 text-danger">${nombre}</strong><br><br>Su estado volverá a "Pausado" y tendrá que llenar el formulario de nuevo.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar',
        showLoaderOnConfirm: true,
        preConfirm: () => {
            // Preparamos el ID del alumno para enviarlo a PHP
            let formData = new FormData();
            formData.append('id_alumno', idAlumno);

            // Hacemos la petición al controlador que acabamos de crear
            return fetch('../../controller/AdminEliminarRegistroController.php', {
                method: 'POST',
                body: formData
            })
                .then(response => {
                    if (!response.ok) throw new Error(response.statusText);
                    return response.json();
                })
                .catch(error => {
                    Swal.showValidationMessage(`Falló la conexión al servidor: ${error}`);
                });
        },
        allowOutsideClick: () => !Swal.isLoading()
    }).then((result) => {
        if (result.isConfirmed) {
            if (result.value.status === 'success') {
                Swal.fire('¡Eliminado!', result.value.message, 'success');
                // Recargamos la tabla para ver el cambio a "Pausado" en tiempo real
                cargarTablaAlumnos();
            } else {
                Swal.fire('Error', result.value.message, 'error');
            }
        }
    });
}

function descargarPDFAdmin(idAlumno) {
    Swal.fire({
        title: 'Generando PDF...',
        text: 'Extrayendo solicitud del alumno.',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
            // Mismo truco de fetch que usamos para el alumno, pero enviando el ID
            fetch(`../../controller/GenerarPdfAdminController.php?id=${idAlumno}`)
                .then(res => res.blob())
                .then(blob => {
                    const url = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.style.display = 'none';
                    a.href = url;
                    a.download = `Solicitud_Admin_${idAlumno}.pdf`;
                    document.body.appendChild(a);
                    a.click();
                    window.URL.revokeObjectURL(url);
                    Swal.close();
                });
        }
    });
}

// ==========================================
// 3. EXPORTACIÓN A EXCEL (CON FILTRO DE TURNO)
// ==========================================
function exportarExcel(tipo) {
    let grupo = "";
    // Capturamos el turno directamente del filtro de la pantalla
    let turno = document.getElementById('filtroTurno') ? document.getElementById('filtroTurno').value : '';

    if (tipo === 'grupo') {
        grupo = document.getElementById('selectGrupoExportar').value;
        if (!grupo) {
            Swal.fire('Atención', 'Selecciona un grupo específico primero', 'warning');
            return;
        }
    }

    Swal.fire({
        title: 'Construyendo Excel...',
        html: 'Procesando matrículas y separando por pestañas.<br>Esto puede tomar unos segundos...',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();

            // Le enviamos el tipo, el grupo y el TURNO al controlador
            fetch(`../../controller/ExportarExcelController.php?tipo=${tipo}&grupo=${grupo}&turno=${turno}`)
                .then(res => {
                    if (!res.ok) throw new Error("Error generando Excel");
                    return res.blob();
                })
                .then(blob => {
                    const url = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.style.display = 'none';
                    a.href = url;

                    // Nombramos el archivo dependiendo de lo que pidió
                    let nombreArchivo = 'Matricula_';
                    nombreArchivo += turno ? turno : 'Completa';
                    if (tipo === 'grupo') nombreArchivo = `Grupo_${grupo}`;
                    nombreArchivo += '.xlsx';

                    a.download = nombreArchivo;
                    document.body.appendChild(a);
                    a.click();
                    window.URL.revokeObjectURL(url);

                    Swal.close();
                    Swal.fire('¡Excel Listo!', 'La descarga ha comenzado.', 'success');
                })
                .catch(err => {
                    Swal.fire('Error', 'No se pudo generar el documento.', 'error');
                });
        }
    });
}