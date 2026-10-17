/* assets/js/calificaciones.js */
/* JS de calificaciones:
   - Integración de foto de perfil real del alumno (o avatar con inicial)
   - Celebración interactiva al hacer clic en el promedio
   - Modal interactivo de asignaturas
   - Filtrado en tiempo real en la boleta */

let modalDetalleMateriaObj;

document.addEventListener("DOMContentLoaded", function () {
    // 1. Inicializar modal interactivo si existe en la vista
    const elModal = document.getElementById('modalDetalleMateria');
    if (elModal && typeof bootstrap !== 'undefined') {
        modalDetalleMateriaObj = new bootstrap.Modal(elModal);
    }

    // 2. Inicializar tooltips de Bootstrap
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // 3. Ejecutar filtros si existen selectores en la vista
    if (document.getElementById('filtroMateria') && document.getElementById('filtroTrimestre')) {
        aplicarFiltros();
    }
});

// =========================================================================
// 1. HELPER: GENERAR HTML DEL AVATAR (FOTO DE PERFIL O INICIAL)
// =========================================================================
function obtenerHtmlAvatarAlumno(colorBorde, iconoInsignia, tamano = 95) {
    const foto = typeof FOTO_PERFIL_ALUMNO !== 'undefined' ? FOTO_PERFIL_ALUMNO : null;
    const inicial = typeof INICIAL_ALUMNO !== 'undefined' && INICIAL_ALUMNO ? INICIAL_ALUMNO : 'A';

    if (foto) {
        return `
            <div class="position-relative d-inline-block">
                <img src="${foto}" 
                     alt="Foto de perfil" 
                     class="rounded-circle shadow-sm"
                     style="width: ${tamano}px; height: ${tamano}px; object-fit: cover; border: 4px solid ${colorBorde};">
                <span class="position-absolute bottom-0 end-0 bg-white rounded-circle shadow-sm p-1 fs-5" style="line-height: 1;">
                    ${iconoInsignia}
                </span>
            </div>
        `;
    } else {
        return `
            <div class="position-relative d-inline-block">
                <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold shadow-sm"
                     style="width: ${tamano}px; height: ${tamano}px; font-size: ${tamano * 0.42}px; background: linear-gradient(135deg, #0d6efd, #0b5ed7); border: 4px solid ${colorBorde};">
                    ${inicial}
                </div>
                <span class="position-absolute bottom-0 end-0 bg-white rounded-circle shadow-sm p-1 fs-5" style="line-height: 1;">
                    ${iconoInsignia}
                </span>
            </div>
        `;
    }
}

// =========================================================================
// 2. DETALLE DE ASIGNATURA CON LA FOTO DEL ALUMNO (MODAL)
// =========================================================================
function verDetalleMateria(item) {
    if (!item) return;

    const nombreEl = document.getElementById('modalNombreMateria');
    const promedioEl = document.getElementById('modalPromedioTexto');
    const containerAvatar = document.getElementById('modalAvatarAlumnoContainer');
    const mensajeEl = document.getElementById('modalMensajeNivel');
    const badgeEl = document.getElementById('modalBadgeNivel');
    const tareasEl = document.getElementById('modalTareasTexto');
    const barraEl = document.getElementById('modalBarraTareas');

    const prom = parseFloat(item.promedio) || 0;

    if (nombreEl) nombreEl.innerText = item.materia || 'Asignatura';
    if (promedioEl) promedioEl.innerText = item.promedio || '0.0';

    // Determinar color de marco e insignia según calificación
    let colorBorde = '#198754';
    let iconoInsignia = '🏆';

    if (prom < 6.0) {
        colorBorde = '#dc3545';
        iconoInsignia = '🚀';
    } else if (prom < 9.0) {
        colorBorde = '#0d6efd';
        iconoInsignia = '🎖️';
    }

    // Insertar el avatar del alumno
    if (containerAvatar) {
        containerAvatar.innerHTML = obtenerHtmlAvatarAlumno(colorBorde, iconoInsignia, 100);
    }

    if (item.nivel) {
        if (mensajeEl) mensajeEl.innerText = item.nivel.mensaje || 'Continúa con tu esfuerzo académico.';
        if (badgeEl) {
            badgeEl.innerText = item.nivel.titulo || 'Regular';
            badgeEl.className = `badge bg-${item.nivel.clase || 'primary'} bg-opacity-10 text-${item.nivel.clase || 'primary'} border border-${item.nivel.clase || 'primary'} rounded-pill px-3 py-2`;
        }
    }

    if (tareasEl) {
        tareasEl.innerText = item.tareas_entregadas || '0';
    }

    if (barraEl) {
        const porcentaje = item.porcentaje_cumplimiento || 0;
        barraEl.style.width = `${porcentaje}%`;
        barraEl.className = `progress-bar bg-${item.color || 'primary'}`;
    }

    if (modalDetalleMateriaObj) {
        modalDetalleMateriaObj.show();
    }
}

// =========================================================================
// FUNCIÓN DISPARADORA DE CONFETI ANIMADO
// =========================================================================
function lanzarConfetiCelebracion() {
    if (typeof confetti === 'function') {
        // Ráfaga doble izquierda y derecha
        const duracion = 2.5 * 1000;
        const fin = Date.now() + duracion;

        (function frame() {
            confetti({
                particleCount: 4,
                angle: 60,
                spread: 55,
                origin: { x: 0, y: 0.7 },
                colors: ['#22c55e', '#3b82f6', '#eab308', '#ec4899', '#8b5cf6']
            });
            confetti({
                particleCount: 4,
                angle: 120,
                spread: 55,
                origin: { x: 1, y: 0.7 },
                colors: ['#22c55e', '#3b82f6', '#eab308', '#ec4899', '#8b5cf6']
            });

            if (Date.now() < fin) {
                requestAnimationFrame(frame);
            }
        }());
    }
}

// =========================================================================
// 3. CELEBRACIÓN INTERACTIVA CON FOTO DE PERFIL Y CONFETI (SWEETALERT2)
// =========================================================================
function celebrarPromedio(nombreMateria, calificacion) {
    const calif = parseFloat(calificacion);

    let colorBorde = '#198754';
    let badgeClass = 'bg-success text-success border-success';
    let titulo = '¡Desempeño Sobresaliente!';
    let mensaje = '¡Felicidades por tu dedicación y constancia! Tu esfuerzo te coloca en el cuadro de honor.';
    let iconoInsignia = '🏆';
    let esAprobatorio = false;

    if (calif < 6.0) {
        colorBorde = '#dc3545';
        badgeClass = 'bg-danger text-danger border-danger';
        titulo = 'Área de Oportunidad';
        mensaje = 'No te desanimes. Consulta tus tareas pendientes y acércate a tu docente para reforzar temas.';
        iconoInsignia = '🚀';
    } else if (calif < 9.0) {
        colorBorde = '#0d6efd';
        badgeClass = 'bg-primary text-primary border-primary';
        titulo = '¡Materia Acreditada!';
        mensaje = '¡Buen trabajo! Vas por buen camino, mantén el ritmo para subir al siguiente nivel.';
        iconoInsignia = '🎖️';
        esAprobatorio = true;
    } else {
        esAprobatorio = true; // Calificación >= 9.0 (Sobresaliente)
    }

    const htmlAvatar = obtenerHtmlAvatarAlumno(colorBorde, iconoInsignia, 95);

    Swal.fire({
        title: titulo,
        html: `
            <div class="py-2 text-center">
                <div class="mb-3">
                    ${htmlAvatar}
                </div>
                <h5 class="fw-bold mb-1 text-body">${nombreMateria}</h5>
                <span class="badge bg-opacity-10 ${badgeClass} border rounded-pill px-4 py-2 fs-5 fw-bold mb-3 d-inline-block">
                    Promedio: ${calif}
                </span>
                <p class="text-secondary small mb-0 px-2">
                    ${mensaje}
                </p>
            </div>
        `,
        confirmButtonText: 'Continuar',
        confirmButtonColor: colorBorde,
        didOpen: () => {
            // Si el alumno aprobó (y especialmente en notas sobresalientes), ¡lluvia de confeti!
            if (esAprobatorio) {
                lanzarConfetiCelebracion();
            }
        }
    });
}

// =========================================================================
// 4. BUSCADOR EN VIVO DE MATERIAS EN LA BOLETA
// =========================================================================
function filtrarMaterias(query) {
    const filtro = query.toLowerCase().trim();
    const filasTabla = document.querySelectorAll('#tablaBoletaOficial tbody tr.fila-materia-calif');

    filasTabla.forEach(fila => {
        const nombre = fila.querySelector('.nombre-materia-celda')?.innerText.toLowerCase() || '';
        if (nombre.includes(filtro)) {
            fila.style.display = '';
        } else {
            fila.style.display = 'none';
        }
    });
}

// =========================================================================
// 5. FUNCIONES DE COMPATIBILIDAD ANTERIOR
// =========================================================================
function aplicarFiltros() {
    const selectMateria = document.getElementById('filtroMateria');
    const selectTrimestre = document.getElementById('filtroTrimestre');
    if (!selectMateria || !selectTrimestre) return;

    const materiaId = selectMateria.value;
    const trimestre = selectTrimestre.value;
    const filas = document.querySelectorAll('.fila-calificacion');
    let visibles = 0;

    filas.forEach(fila => {
        const mData = fila.getAttribute('data-materia');
        const tData = fila.getAttribute('data-trimestre');
        const coincideMateria = (materiaId === 'todas') || (mData === materiaId);
        const coincideTrimestre = (trimestre === 'todos') || (tData === trimestre);

        if (coincideMateria && coincideTrimestre) {
            fila.style.display = '';
            visibles++;
        } else {
            fila.style.display = 'none';
        }
    });

    const msg = document.getElementById('sinResultados');
    const tablaHeader = document.querySelector('table');
    if (msg) {
        if (visibles === 0) {
            msg.classList.remove('d-none');
            if (tablaHeader) tablaHeader.classList.add('opacity-25');
        } else {
            msg.classList.add('d-none');
            if (tablaHeader) tablaHeader.classList.remove('opacity-25');
        }
    }
}

function verComentarioProfesor(tarea, mensaje) {
    Swal.fire({
        title: 'Retroalimentación del Profesor',
        html: `
            <div class="text-start bg-light p-3 rounded-4 border">
                <small class="text-muted text-uppercase fw-bold mb-2 d-block">${tarea}</small>
                <p class="mb-0 fs-5" style="color: inherit;">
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