/* assets/js/admin_enlaces_whatsapp.js - DISEÑO, FILTRADO Y VALIDACIONES VISUALES */

let modalEditarEnlaceObj;

document.addEventListener('DOMContentLoaded', function () {
    const el = document.getElementById('modalEditarEnlace');
    if (el) modalEditarEnlaceObj = new bootstrap.Modal(el);

    // Ajuste de colores iniciales de pestañas
    ajustarEstiloTabs('matutino');
});

// =========================================================================
// 1. AJUSTE DINÁMICO DE PESTAÑAS (AMARILLO MATUTINO / AZUL CON LUNA BLANCA)
// =========================================================================
function ajustarEstiloTabs(turno) {
    const tabMat = document.getElementById('tab-matutino');
    const tabVesp = document.getElementById('tab-vespertino');
    const iconoSol = document.getElementById('iconoSol');
    const iconoLuna = document.getElementById('iconoLuna');

    if (!tabMat || !tabVesp) return;

    if (turno === 'matutino') {
        // Matutino Activo: Fondo Amarillo, Texto Blanco, Sol Blanco
        tabMat.style.backgroundColor = '#eab308';
        tabMat.style.borderColor = '#eab308';
        tabMat.style.color = '#ffffff';
        if (iconoSol) {
            iconoSol.className = 'fa-solid fa-sun me-2 text-white';
        }

        // Vespertino Inactivo: Fondo transparente, Texto Secundario, Luna Azul
        tabVesp.style.backgroundColor = 'transparent';
        tabVesp.style.borderColor = '#dee2e6';
        tabVesp.style.color = '#6c757d';
        if (iconoLuna) {
            iconoLuna.className = 'fa-solid fa-moon me-2 text-primary';
        }
    } else {
        // Vespertino Activo: Fondo Azul, Texto Blanco, LUNA BLANCA
        tabVesp.style.backgroundColor = '#0d6efd';
        tabVesp.style.borderColor = '#0d6efd';
        tabVesp.style.color = '#ffffff';
        if (iconoLuna) {
            iconoLuna.className = 'fa-solid fa-moon me-2 text-white';
        }

        // Matutino Inactivo: Fondo transparente, Texto Secundario, Sol Amarillo
        tabMat.style.backgroundColor = 'transparent';
        tabMat.style.borderColor = '#dee2e6';
        tabMat.style.color = '#6c757d';
        if (iconoSol) {
            iconoSol.className = 'fa-solid fa-sun me-2 text-warning';
        }
    }
}

// =========================================================================
// 2. ABRIR MODAL PARA MODIFICAR ENLACE DESDE LA FILA (ORIGINAL)
// =========================================================================
function abrirModalEditar(idGrupo, nombreGrupo, turno, urlActual) {
    document.getElementById('modalIdGrupo').value = idGrupo;
    document.getElementById('modalDetalleGrupo').innerText = `${nombreGrupo} (${turno})`;
    document.getElementById('inputUrlWhatsapp').value = urlActual || '';

    // Muestra la tarjeta del grupo y oculta los filtros de selección
    document.getElementById('contenedorDetalleFila').classList.remove('d-none');
    document.getElementById('contenedorDetalleFila').classList.add('d-flex');
    document.getElementById('contenedorFiltrosNuevo').classList.add('d-none');

    const titulo = document.getElementById('modalEnlaceTitulo');
    if (titulo) {
        titulo.innerHTML = '<i class="fa-solid fa-pen-to-square text-success me-2"></i> Modificar Enlace';
    }

    if (modalEditarEnlaceObj) modalEditarEnlaceObj.show();
}

// =========================================================================
// 3. ABRIR MODAL DESDE EL BOTÓN SUPERIOR "ASIGNAR ENLACE" (CON FILTROS)
// =========================================================================
function abrirModalNuevoEnlace() {
    document.getElementById('modalIdGrupo').value = '';
    document.getElementById('modalSelectTurno').value = '';
    document.getElementById('modalSelectGrado').value = '';
    document.getElementById('modalSelectGrupo').value = '';
    document.getElementById('inputUrlWhatsapp').value = '';

    // Oculta la tarjeta directa y muestra los selectores de Turno, Grado y Grupo
    document.getElementById('contenedorDetalleFila').classList.add('d-none');
    document.getElementById('contenedorDetalleFila').classList.remove('d-flex');
    document.getElementById('contenedorFiltrosNuevo').classList.remove('d-none');

    const titulo = document.getElementById('modalEnlaceTitulo');
    if (titulo) {
        titulo.innerHTML = '<i class="fa-solid fa-plus text-success me-2"></i> Asignar Enlace de WhatsApp';
    }

    if (modalEditarEnlaceObj) modalEditarEnlaceObj.show();
}

// =========================================================================
// 4. PROBAR ENLACE EN OTRA PESTAÑA
// =========================================================================
function probarEnlace(url) {
    if (!url || !url.startsWith('http')) {
        Swal.fire({
            icon: 'warning',
            title: 'Enlace no asignado',
            text: 'Este grupo todavía no tiene configurado un enlace de WhatsApp.',
            confirmButtonColor: '#0d6efd'
        });
        return;
    }
    window.open(url, '_blank');
}
// =========================================================================
// 5. GUARDAR ENLACE (CONEXIÓN AL BACKEND)
// =========================================================================
function guardarEnlace() {
    const idGrupo = document.getElementById('modalIdGrupo').value;
    const inputUrl = document.getElementById('inputUrlWhatsapp');
    const url = inputUrl.value.trim();
    
    let turno = '', grado = '', grupo = '';

    if (!idGrupo) {
        turno = document.getElementById('modalSelectTurno').value;
        grado = document.getElementById('modalSelectGrado').value;
        grupo = document.getElementById('modalSelectGrupo').value;

        if (!turno || !grado || !grupo) {
            Swal.fire({ icon: 'error', title: 'Selección Incompleta', text: 'Debes seleccionar el turno, grado y grupo.', confirmButtonColor: '#dc3545' });
            return;
        }
    }

    if (!url) {
        Swal.fire({ icon: 'error', title: 'Campo Requerido', text: 'Por favor, ingresa el enlace.', confirmButtonColor: '#dc3545' });
        inputUrl.focus();
        return;
    }

    if (!url.startsWith('https://chat.whatsapp.com/')) {
        Swal.fire({ icon: 'warning', title: 'Formato no válido', html: 'El enlace debe iniciar con:<br><code class="text-success fw-bold">https://chat.whatsapp.com/...</code>', confirmButtonColor: '#ffc107' });
        return;
    }

    Swal.fire({ title: 'Guardando enlace...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

    const formData = new FormData();
    formData.append('accion', 'guardar_enlace');
    formData.append('url_whatsapp', url);
    if (idGrupo) formData.append('id_grupo', idGrupo);
    else {
        formData.append('turno', turno);
        formData.append('grado', grado);
        formData.append('grupo', grupo);
    }

    // Asegúrate de que la ruta apunte correctamente a tu controlador
    fetch('../../controller/EnlacesWhatsappAcciones.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            if (modalEditarEnlaceObj) modalEditarEnlaceObj.hide();
            Swal.fire({ icon: 'success', title: '¡Enlace Actualizado!', text: data.message, timer: 1600, showConfirmButton: false })
            .then(() => location.reload()); 
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: data.message });
        }
    })
    .catch(error => {
        Swal.fire({ icon: 'error', title: 'Error del servidor', text: 'No se pudo procesar la solicitud.' });
    });
}

// =========================================================================
// 6. ELIMINAR ENLACE (CONEXIÓN AL BACKEND)
// =========================================================================
function confirmarEliminarEnlace(idGrupo, nombreGrupo) {
    Swal.fire({
        title: '¿Quitar enlace?',
        html: `¿Estás seguro de que deseas eliminar el enlace de WhatsApp para el grupo <strong>${nombreGrupo}</strong>?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: '<i class="fa-solid fa-trash me-1"></i> Sí, quitar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({ title: 'Eliminando...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

            const formData = new FormData();
            formData.append('accion', 'eliminar_enlace');
            formData.append('id_grupo', idGrupo);

            fetch('../../controller/EnlacesWhatsappAcciones.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire({ icon: 'success', title: 'Enlace Removido', text: data.message, timer: 1500, showConfirmButton: false })
                    .then(() => location.reload());
                } else {
                    Swal.fire({ icon: 'error', title: 'Error', text: data.message });
                }
            })
            .catch(error => {
                Swal.fire({ icon: 'error', title: 'Error del servidor', text: 'No se pudo procesar la solicitud.' });
            });
        }
    });
}