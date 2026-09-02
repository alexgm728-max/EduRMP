/* assets/js/calificaciones.js */
/* 1. JS encargado de la gestión de calificaciones
incluye filtros y modals de retroalimentación */

document.addEventListener("DOMContentLoaded", function() {
    aplicarFiltros();
});

function aplicarFiltros() {
    // 1. Obtener valores de los selectores
    const materiaId = document.getElementById('filtroMateria').value;
    const trimestre = document.getElementById('filtroTrimestre').value;
    
    // 2. Obtener todas las filas de la tabla
    const filas = document.querySelectorAll('.fila-calificacion');
    let visibles = 0;

    // 3. Recorrer y comparar
    filas.forEach(fila => {
        const mData = fila.getAttribute('data-materia');
        const tData = fila.getAttribute('data-trimestre');

        const coincideMateria = (materiaId === 'todas') || (mData === materiaId);
        const coincideTrimestre = (trimestre === 'todos') || (tData === trimestre);

        if(coincideMateria && coincideTrimestre) {
            fila.style.display = ''; 
            visibles++;
        } else {
            fila.style.display = 'none'; 
        }
    });

    // 4. Manejo del estado vacío (Feedback visual)
    const msg = document.getElementById('sinResultados');
    const tablaHeader = document.querySelector('table'); 

    if(visibles === 0) {
        msg.classList.remove('d-none');
        if(tablaHeader) tablaHeader.classList.add('opacity-25'); 
    } else {
        msg.classList.add('d-none');
        if(tablaHeader) tablaHeader.classList.remove('opacity-25');
    }
}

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