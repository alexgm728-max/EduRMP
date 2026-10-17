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
// 5. GUARDAR ENLACE (VALIDACIÓN Y MENSAJES DE ERROR / ÉXITO)
// =========================================================================
function guardarEnlace() {
    const idGrupo = document.getElementById('modalIdGrupo').value;
    const inputUrl = document.getElementById('inputUrlWhatsapp');
    const url = inputUrl.value.trim();

    // Si viene del botón superior (no tiene idGrupo aún), validamos que haya seleccionado los filtros
    if (!idGrupo) {
        const turno = document.getElementById('modalSelectTurno').value;
        const grado = document.getElementById('modalSelectGrado').value;
        const grupo = document.getElementById('modalSelectGrupo').value;

        if (!turno || !grado || !grupo) {
            Swal.fire({
                icon: 'error',
                title: 'Selección Incompleta',
                text: 'Debes seleccionar el turno, grado y grupo correspondiente.',
                confirmButtonColor: '#dc3545'
            });
            return;
        }
    }

    // ERROR 1: CAMPO VACÍO
    if (!url) {
        Swal.fire({
            icon: 'error',
            title: 'Campo Requerido',
            text: 'Por favor, ingresa el enlace de invitación de WhatsApp.',
            confirmButtonColor: '#dc3545'
        });
        inputUrl.focus();
        return;
    }

    // ERROR 2: FORMATO INCORRECTO
    if (!url.startsWith('https://chat.whatsapp.com/')) {
        Swal.fire({
            icon: 'warning',
            title: 'Formato no válido',
            html: 'El enlace debe iniciar con:<br><code class="text-success fw-bold">https://chat.whatsapp.com/...</code>',
            confirmButtonColor: '#ffc107'
        });
        return;
    }

    // MENSAJE DE PROCESO
    Swal.fire({
        title: 'Guardando enlace...',
        text: 'Actualizando información del grupo escolar',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });

    // SIMULACIÓN DE FEEDBACK VISUAL
    setTimeout(() => {
        if (modalEditarEnlaceObj) modalEditarEnlaceObj.hide();

        Swal.fire({
            icon: 'success',
            title: '¡Enlace Actualizado!',
            text: 'El enlace del grupo se configuró correctamente.',
            timer: 1600,
            showConfirmButton: false
        });
    }, 700);
}

// =========================================================================
// 6. ELIMINAR ENLACE (CONFIRMACIÓN DOBLE VISUAL)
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
            Swal.fire({
                title: 'Eliminando...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            setTimeout(() => {
                Swal.fire({
                    icon: 'success',
                    title: 'Enlace Removido',
                    text: 'El grupo ahora figura sin enlace asignado.',
                    timer: 1500,
                    showConfirmButton: false
                });
            }, 600);
        }
    });
}

// =========================================================================
// 7. FILTRAR TABLA POR SELECTOR DE GRADO Y GRUPO
// =========================================================================
function filtrarPorOpciones(idTabla, idSelectGrado, idSelectGrupo) {
    const gradoSeleccionado = document.getElementById(idSelectGrado).value.trim();
    const grupoSeleccionado = document.getElementById(idSelectGrupo).value.trim();
    const filas = document.querySelectorAll(`#${idTabla} tbody tr.fila-grupo`);

    filas.forEach(fila => {
        const textoNombre = fila.querySelector('.nombre-grupo')?.innerText || '';

        const coincideGrado = !gradoSeleccionado || textoNombre.includes(gradoSeleccionado);
        const coincideGrupo = !grupoSeleccionado || textoNombre.includes(`"${grupoSeleccionado}"`) || textoNombre.includes(` ${grupoSeleccionado}`);

        if (coincideGrado && coincideGrupo) {
            fila.style.display = '';
        } else {
            fila.style.display = 'none';
        }
    });
}