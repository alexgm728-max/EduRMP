/* assets/js/profesor_perfil.js */
/* 1. JS encargado de la gestión del perfil del profesor
incluye cambio de foto y actualización de contraseña
(el cambio de contraseña va a PasswordController, igual que el perfil del alumno;
la foto sigue en ProfesorPerfilController) */

// 0. Cambio obligatorio: llegó redirigido desde el login (?cambiar_pass=1)
document.addEventListener('DOMContentLoaded', function () {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('cambiar_pass') === '1') {
        const tarjeta = document.getElementById('tarjetaSeguridadCuenta');
        const inputNueva = document.getElementById('passNew');

        if (tarjeta) {
            tarjeta.scrollIntoView({ behavior: 'smooth', block: 'center' });
            tarjeta.classList.add('tarjeta-cambio-destacada');
        }
        if (inputNueva) {
            inputNueva.focus();
        }
    }
});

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
function guardarCambiosPerfil() {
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

                    Swal.fire('¡Listo!', data.message, 'success').then(() => {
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