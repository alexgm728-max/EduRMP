/* assets/js/perfil.js */
/* JS encargado de la gestión del perfil de usuario:
   - Subida y refresco de imagen de perfil vía AJAX
   - Conmutador de visibilidad de contraseñas (mostrar/ocultar)
   - Validación, confirmación y guardado de nueva contraseña vía AJAX
   - Detección de redirección forzada (?cambiar_pass=1) con scroll y resalte */

document.addEventListener("DOMContentLoaded", function () {
    // 1. Inicialización de Tooltips de Bootstrap
    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function (el) {
            return new bootstrap.Tooltip(el);
        });
    }

    // 2. Detección de parámetro para cambio obligatorio desde el Dashboard
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('cambiar_pass') === '1') {
        const tarjeta = document.getElementById('tarjetaSeguridadCuenta');
        const inputNueva = document.getElementById('passNueva') || document.getElementById('newPass');

        if (tarjeta) {
            tarjeta.scrollIntoView({ behavior: 'smooth', block: 'center' });
            tarjeta.classList.add('tarjeta-cambio-destacada');
        }

        if (inputNueva) {
            inputNueva.focus();
        }
    }
});

// =========================================================================
// 1. ALTERNAR VISIBILIDAD DE CONTRASEÑA (VER / OCULTAR)
// =========================================================================
function alternarVerPass(idInput, btn) {
    const input = document.getElementById(idInput);
    if (!input) return;

    const icono = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        if (icono) {
            icono.classList.remove('fa-eye');
            icono.classList.add('fa-eye-slash');
        }
    } else {
        input.type = 'password';
        if (icono) {
            icono.classList.remove('fa-eye-slash');
            icono.classList.add('fa-eye');
        }
    }
}

// =========================================================================
// 2. SUBIDA DE FOTO DE PERFIL VÍA AJAX
// =========================================================================
function subirFotoPerfil() {
    const input = document.getElementById('inputFotoPerfil');
    if (!input || !input.files || !input.files[0]) return;

    const formData = new FormData();
    formData.append('accion', 'subir_foto');
    formData.append('foto', input.files[0]);

    Swal.fire({
        title: 'Subiendo foto...',
        text: 'Guardando tu imagen de perfil.',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });

    fetch('../../controller/AlumnoPerfilController.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            const img = document.getElementById('imgPerfilVisual');
            const divInicial = document.getElementById('divInicialVisual');

            if (divInicial) divInicial.classList.add('d-none');
            if (img) {
                img.classList.remove('d-none');
                img.src = data.url + '?t=' + new Date().getTime();
            }

            Swal.fire({
                icon: 'success',
                title: '¡Foto Actualizada!',
                text: 'Se actualizó tu imagen de perfil con éxito.',
                timer: 1800,
                showConfirmButton: false
            });
        } else {
            Swal.fire('Error', data.message || 'No se pudo subir la foto', 'error');
        }
    })
    .catch(err => {
        console.error(err);
        Swal.fire('Error', 'No se pudo conectar con el servidor', 'error');
    });

    input.value = '';
}

// =========================================================================
// 3. GUARDADO DE NUEVA CONTRASEÑA VÍA AJAX CON CONFIRMACIÓN
// =========================================================================
function guardarPassword(e) {
    if (e && typeof e.preventDefault === 'function') {
        e.preventDefault();
    }

    // Compatibilidad de IDs según formulario (passNueva/newPass y passConfirmar/confirmPass)
    const inputNueva = document.getElementById('passNueva') || document.getElementById('newPass');
    const inputConfirmar = document.getElementById('passConfirmar') || document.getElementById('confirmPass');
    const formPassword = document.getElementById('formCambiarPass') || document.getElementById('formPassword');
    const btnSubmit = document.getElementById('btnGuardarPass');

    const passNueva = inputNueva ? inputNueva.value.trim() : '';
    const passConfirmar = inputConfirmar ? inputConfirmar.value.trim() : '';

    if (passNueva === '' || passConfirmar === '') {
        Swal.fire({
            icon: 'warning',
            title: 'Atención',
            text: 'Por favor ingresa y confirma tu nueva contraseña.',
            confirmButtonColor: '#0d6efd'
        });
        return;
    }

    if (passNueva.length < 6) {
        Swal.fire({
            icon: 'warning',
            title: 'Contraseña muy corta',
            text: 'La nueva contraseña debe tener al menos 6 caracteres.',
            confirmButtonColor: '#0d6efd'
        });
        return;
    }

    if (passNueva !== passConfirmar) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Las contraseñas no coinciden.',
            confirmButtonColor: '#dc3545'
        });
        return;
    }

    Swal.fire({
        title: '¿Actualizar seguridad?',
        text: 'Tu contraseña será modificada inmediatamente.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#0d6efd',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, actualizar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Guardando...';
            }

            const formData = new FormData();
            formData.append('accion', 'cambiar_password');
            formData.append('pass_nueva', passNueva);
            formData.append('pass_confirmar', passConfirmar);

            fetch('../../controller/PasswordController.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (btnSubmit) {
                    btnSubmit.disabled = false;
                    btnSubmit.innerHTML = '<i class="fa-solid fa-floppy-disk me-2"></i> Guardar Nueva Contraseña';
                }

                if (data.status === 'success') {
                    const tarjeta = document.getElementById('tarjetaSeguridadCuenta');
                    if (tarjeta) tarjeta.classList.remove('tarjeta-cambio-destacada');

                    if (formPassword) formPassword.reset();

                    Swal.fire({
                        icon: 'success',
                        title: '¡Listo!',
                        text: 'Tu contraseña ha sido actualizada con éxito.',
                        confirmButtonColor: '#0d6efd'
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
            .catch(err => {
                console.error(err);
                if (btnSubmit) {
                    btnSubmit.disabled = false;
                    btnSubmit.innerHTML = '<i class="fa-solid fa-floppy-disk me-2"></i> Guardar Nueva Contraseña';
                }
                Swal.fire('Error', 'Error de comunicación con el servidor', 'error');
            });
        }
    });
}