/* assets/js/admin_clases.js */
/* 1. JS encargado de la gestión de clases
abre modals, descarga plantillas y guarda datos */

function abrirModalClase() {
    const modalEl = document.getElementById('modalGestionClase');
    const modal = new bootstrap.Modal(modalEl);
    cambiarModo('excel');
    modal.show();
}

function cambiarModo(modo) {
    const formManual = document.getElementById('formClase');
    const formExcel = document.getElementById('form-excel-clases');
    const btnManual = document.getElementById('btn-manual');
    const btnExcel = document.getElementById('btn-excel');

    if (modo === 'manual') {
        formManual.classList.remove('d-none');
        formExcel.classList.add('d-none');
        btnManual.classList.add('active', 'btn-primary');
        btnManual.classList.remove('btn-outline-primary');
        btnExcel.classList.remove('active', 'btn-success');
        btnExcel.classList.add('btn-outline-success');
    } else {
        formManual.classList.add('d-none');
        formExcel.classList.remove('d-none');
        btnManual.classList.remove('active', 'btn-primary');
        btnManual.classList.add('btn-outline-primary');
        btnExcel.classList.add('active', 'btn-success');
        btnExcel.classList.remove('btn-outline-success');
    }
}

function descargarPlantillaClases() {
    const filas = [
        ["Profesor (Clave o Nombre Completo)", "Materia", "Grado (1-3)", "Grupo (Letra)", "Turno (M/V)"],
        ["99887766", "Matemáticas I", "1", "A", "M"],
        ["Marcos Salinas", "Historia", "1", "A", "M"]
    ];

    let csvContent = "data:text/csv;charset=utf-8,";
    filas.forEach(fila => { csvContent += fila.join(",") + "\r\n"; });

    const encodedUri = encodeURI(csvContent);
    const link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", "plantilla_clases.csv");
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

function guardarClase() {
    if (!document.getElementById('formClase').classList.contains('d-none')) {
        Swal.fire('Aviso', 'Por favor utiliza la carga masiva por ahora.', 'info');
        return;
    }

    const form = document.getElementById('form-excel-clases');
    if (form.querySelector('input[type="file"]').files.length === 0) {
        Swal.fire('Atención', 'Selecciona un archivo CSV.', 'warning');
        return;
    }

    const formData = new FormData(form);

    Swal.fire({
        title: 'Asignando Clases...',
        text: 'Verificando profesores y materias',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    fetch('../../controller/ClaseAcciones.php', {
        method: 'POST',
        body: formData
    })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: '¡Operación Exitosa!',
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
            console.error(error);
            Swal.fire('Error', 'Error de conexión con el servidor', 'error');
        });
}

function eliminarClase(id) {
    Swal.fire({
        title: '¿Desvincular clase?',
        text: "El profesor dejará de tener acceso a este grupo.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'Sí, eliminar'
    }).then((result) => {
        if (result.isConfirmed) {
            const fd = new FormData();
            fd.append('accion', 'eliminar');
            fd.append('id', id);

            fetch('../../controller/ClaseAcciones.php', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(d => {
                    if (d.status === 'success') {
                        Swal.fire('Listo', 'Clase eliminada', 'success').then(() => location.reload());
                    } else {
                        Swal.fire('Error', 'No se pudo eliminar', 'error');
                    }
                });
        }
    });
}

function filtrarClases() {
    const texto = document.getElementById('buscadorClases').value.toLowerCase();
    const grado = document.getElementById('filtroGrado').value;

    const filas = document.querySelectorAll('#tablaClases tbody tr');

    filas.forEach(fila => {
        if (fila.cells.length < 3) return;

        const materia = fila.cells[0].innerText.toLowerCase();
        const grupo = fila.cells[1].innerText.toLowerCase();
        const profesor = fila.cells[2].innerText.toLowerCase();

        const coincideTexto = materia.includes(texto) || profesor.includes(texto);

        const coincideGrado = grado === "" || grupo.trim().startsWith(grado + "°");

        if (coincideTexto && coincideGrado) {
            fila.style.display = '';
        } else {
            fila.style.display = 'none';
        }
    });
}
// assets/js/admin_clases.js

function guardarClase() {
    const form = document.getElementById('formClase');
    const formData = new FormData(form);

    fetch('../../controller/ClaseAcciones.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Error en la red o servidor');
        }
        return response.json();
    })
    .then(data => {
        if (data.status === 'success') {
            // MENSAJE DE ÉXITO BONITO
            Swal.fire({
                icon: 'success',
                title: '¡Creado!',
                text: data.message,
                showConfirmButton: false,
                timer: 1500 // Se cierra solo después de 1.5 segundos
            }).then(() => {
                location.reload(); // Recarga la página para ver la nueva clase
            });
        } else {
            // MENSAJE DE ERROR BONITO
            Swal.fire({
                icon: 'error',
                title: 'Oops...',
                text: data.message,
                confirmButtonColor: '#d33', // Color rojo para error
                confirmButtonText: 'Entendido'
            });
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Error técnico',
            text: 'Hubo un problema de conexión. Revisa la consola.',
        });
    });
}