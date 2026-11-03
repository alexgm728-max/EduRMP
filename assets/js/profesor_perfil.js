/* assets/js/profesor_perfil.js */
/* 1. JS encargado de la gestión del perfil del profesor
incluye cambio de foto y actualización de contraseña
(el cambio de contraseña va a PasswordController, igual que el perfil del alumno;
la foto sigue en ProfesorPerfilController) */

// 0. Cambio obligatorio: llegó redirigido desde el login (?cambiar_pass=1)

document.addEventListener('DOMContentLoaded', function () {
    const tarjeta = document.getElementById('tarjetaSeguridadCuenta');
    const inputNueva = document.getElementById('passNew');
    const inputConfirm = document.getElementById('passConfirm');
    const urlParams = new URLSearchParams(window.location.search);

    // 1. El modal solo sale si el SERVIDOR dice que el cambio sigue pendiente
    if (urlParams.get('cambiar_pass') === '1' && window.DEBE_CAMBIAR_PASSWORD === true) {
        Swal.fire({
            title: 'Actualización Requerida',
            html: `
                <div class="text-center py-2">
                    <div class="display-3 mb-3 text-warning">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>
                    <h5 class="fw-bold mb-2 text-dark">Seguridad de la Cuenta</h5>
                    <p class="text-muted small mb-0 px-2">
                        Por motivos de seguridad institucional, es necesario que actualices tu contraseña antes de continuar navegando.
                    </p>
                </div>
            `,
            icon: 'warning',
            confirmButtonText: 'Entendido, actualizar',
            confirmButtonColor: '#0d6efd',
            allowOutsideClick: false,
            allowEscapeKey: false
        }).then(() => {
            if (tarjeta) {
                tarjeta.scrollIntoView({ behavior: 'smooth', block: 'center' });
                tarjeta.classList.add('tarjeta-cambio-destacada');
            }
            if (inputNueva) inputNueva.focus();
        });
    } else if (urlParams.has('cambiar_pass')) {
        // Ya la cambió: se quita el parámetro para que recargar no vuelva a pedirla
        urlParams.delete('cambiar_pass');
        const qs = urlParams.toString();
        history.replaceState(null, '', window.location.pathname + (qs ? '?' + qs : ''));
    }

    // 2. Lista vertical de requisitos en tiempo real
    if (inputNueva) inputNueva.addEventListener('input', verificarPalomitasVerticales);
    if (inputConfirm) inputConfirm.addEventListener('input', verificarPalomitasVerticales);
});



// =========================================================================
// 1. EVALUACIÓN Y PALOMITAS VERTICALES EN VIVO
// =========================================================================
function verificarPalomitasVerticales() {
    const passNew = document.getElementById('passNew')?.value || '';
    const passConfirm = document.getElementById('passConfirm')?.value || '';

    const comunes = [
        '123456', '1234567', '12345678', '123456789', '654321', 
        '111111', '000000', 'password', 'contraseña', 'contrasena', 
        'qwerty', 'abc123', 'matamoros', 'escuela'
    ];

    const reglaLongitud = passNew.length >= 6 && passNew.length <= 72;
    const reglaEspacios = passNew.length > 0 && passNew === passNew.trim();
    const esRepetida = /^(.)\1+$/.test(passNew);
    const esComun = comunes.includes(passNew.toLowerCase());
    const reglaSegura = passNew.length >= 6 && !esRepetida && !esComun;
    const reglaCoinciden = passNew.length > 0 && passNew === passConfirm;

    actualizarItemVertical('req-longitud', reglaLongitud);
    actualizarItemVertical('req-espacios', reglaEspacios);
    actualizarItemVertical('req-segura', reglaSegura);
    actualizarItemVertical('req-coinciden', reglaCoinciden);
}

function actualizarItemVertical(idElemento, cumplido) {
    const elemento = document.getElementById(idElemento);
    if (!elemento) return;

    if (cumplido) {
        elemento.classList.remove('text-muted');
        elemento.classList.add('cumplido');
    } else {
        elemento.classList.remove('cumplido');
        elemento.classList.add('text-muted');
    }
}

// =========================================================================
// 2. FOTO DE PERFIL
// =========================================================================

    // 1. Función para activar el input de archivo oculto
    function cambiarFoto() {
        document.getElementById('inputFotoPerfil').click();
    }

    // 2. Subir foto automáticamente al seleccionar
    function previsualizarFoto(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            const formData = new FormData();
            formData.append('accion', 'subir_foto');
            formData.append('foto', file);

            // Mostrar carga
            Swal.fire({
                title: 'Subiendo foto...',
                text: 'Por favor espere',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            fetch('../../controller/ProfesorPerfilController.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        // 1. Obtener elementos
                        const img = document.getElementById('imgPerfilVista');
                        const divInicial = document.getElementById('divInicialVista');

                        // 2. Si existe el div de la letra, ocultarlo
                        if (divInicial) {
                            divInicial.style.display = 'none'; // O usar classList.add('d-none')
                        }

                        // 3. Mostrar la imagen y forzar recarga
                        img.classList.remove('d-none');
                        img.src = data.url + '?t=' + new Date().getTime();

                        Swal.fire({
                            icon: 'success',
                            title: '¡Foto Actualizada!',
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 3000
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
    }

    // 3. Guardar cambio de contraseña
    function guardarCambiosPerfil(e) {
        // El formulario tiene botón "submit": sin esto el navegador recarga la página
        // en cuanto sale el modal de confirmación, y por eso desaparecía al instante.
        if (e && typeof e.preventDefault === 'function') e.preventDefault();

        // En el cambio obligatorio no se pide la contraseña actual (el campo ni se muestra)
        const campoActual = document.getElementById('passCurrent');
        const passCurrent = campoActual ? campoActual.value : '';
        const passNew = document.getElementById('passNew').value;
        const passConfirm = document.getElementById('passConfirm').value;
        const btnGuardar = document.getElementById('btnGuardarPass');
        const textoBtn = btnGuardar ? btnGuardar.innerHTML : '';

        // Validaciones básicas
        if ((campoActual && !passCurrent) || !passNew || !passConfirm) {
            Swal.fire('Atención', 'Por favor completa todos los campos de contraseña', 'warning');
            return;
        }

        if (passNew !== passConfirm) {
            Swal.fire('Error', 'Las contraseñas nuevas no coinciden', 'error');
            return;
        }

        if (passNew.length < 6) {
            Swal.fire('Atención', 'La nueva contraseña debe tener al menos 6 caracteres', 'warning');
            return;
        }

        // Confirmación
        Swal.fire({
            title: '¿Cambiar contraseña?',
            text: 'Deberás usar la nueva contraseña en tu próximo inicio de sesión.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#0d6efd',
            confirmButtonText: 'Sí, cambiar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (!result.isConfirmed) return;

            if (btnGuardar) {
                btnGuardar.disabled = true;
                btnGuardar.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Guardando...';
            }

            const formData = new FormData();
            formData.append('accion', 'cambiar_password');
            if (campoActual) formData.append('pass_actual', passCurrent);
            formData.append('pass_nueva', passNew);
            formData.append('pass_confirmar', passConfirm);

            fetch('../../controller/PasswordController.php', {
                method: 'POST',
                body: formData
            })
                .then(r => r.json())
                .then(data => {
                    if (btnGuardar) {
                        btnGuardar.disabled = false;
                        btnGuardar.innerHTML = textoBtn;
                    }

                    if (data.status === 'success') {
                        // Limpiar campos y quitar el resalte
                        if (campoActual) campoActual.value = '';
                        document.getElementById('passNew').value = '';
                        document.getElementById('passConfirm').value = '';
                        const tarjeta = document.getElementById('tarjetaSeguridadCuenta');
                        if (tarjeta) tarjeta.classList.remove('tarjeta-cambio-destacada');

                        Swal.fire({
                            icon: 'success',
                            title: '¡Listo!',
                            text: data.message,
                            confirmButtonText: 'Continuar',
                            allowOutsideClick: false
                        }).then(() => {
                            const urlParams = new URLSearchParams(window.location.search);
                            if (urlParams.get('cambiar_pass') === '1') {
                                window.location.href = data.redirect || 'dashboard.php';
                            }
                        });
                    } else {
                        Swal.fire('Error', data.message || 'No se pudo cambiar la contraseña.', 'error');
                    }
                })
                .catch(error => {
                    console.error(error);
                    if (btnGuardar) {
                        btnGuardar.disabled = false;
                        btnGuardar.innerHTML = textoBtn;
                    }
                    Swal.fire('Error', 'No se pudo conectar con el servidor', 'error');
                });
        });
    }