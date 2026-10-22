/* assets/js/perfil.js */
/* JS encargado de la gestión del perfil de usuario:
   - Subida y refresco de imagen de perfil vía AJAX
   - Conmutador de visibilidad de contraseñas (mostrar/ocultar)
   - Validación en tiempo real de requisitos con tachado dinámico
   - Modal informativo directo al ingresar con ?cambiar_pass=1
   - Confirmación y guardado de contraseña conectado a PasswordController.php */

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

        // Modal que le avisa claramente la necesidad de seguridad
        Swal.fire({
            title: 'Actualización Obligatoria',
            html: `
                <div class="py-2 text-center">
                    <div class="display-3 mb-3 text-warning">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Por tu seguridad escolar</h5>
                    <p class="text-secondary small mb-0 px-2">
                        Es necesario que actualices tu contraseña provisional para proteger el acceso a tus calificaciones, tareas y datos escolares.
                    </p>
                </div>
            `,
            icon: 'warning',
            confirmButtonText: '<i class="fa-solid fa-key me-2"></i> Establecer Contraseña',
            confirmButtonColor: '#0d6efd',
            allowOutsideClick: false,
            allowEscapeKey: false
        }).then(() => {
            if (tarjeta) {
                tarjeta.scrollIntoView({ behavior: 'smooth', block: 'center' });
                tarjeta.classList.add('tarjeta-cambio-destacada');
            }
            if (inputNueva) {
                inputNueva.focus();
            }
        });
    }

    // 3. Escuchadores para la validación en vivo de los requisitos
    const inputNueva = document.getElementById('passNueva') || document.getElementById('newPass');
    const inputConfirmar = document.getElementById('passConfirmar') || document.getElementById('confirmPass');

    if (inputNueva) {
        inputNueva.addEventListener('input', validarRequisitosPassword);
    }
    if (inputConfirmar) {
        inputConfirmar.addEventListener('input', validarRequisitosPassword);
    }
});

// =========================================================================
// 1. VALIDACIÓN EN TIEMPO REAL SINCRONIZADA CON PASSWORDCONTROLLER.PHP
// =========================================================================
function validarRequisitosPassword() {
    const inputNueva = document.getElementById('passNueva') || document.getElementById('newPass');
    const inputConfirmar = document.getElementById('passConfirmar') || document.getElementById('confirmPass');

    const pass = inputNueva ? inputNueva.value : '';
    const confirm = inputConfirmar ? inputConfirmar.value : '';

    const comunes = [
        '123456', '1234567', '12345678', '123456789', '654321', 
        '111111', '000000', 'password', 'contraseña', 'contrasena', 
        'qwerty', 'abc123', 'matamoros', 'escuela'
    ];

    // 1. Mínimo 6 caracteres y máximo 72
    const reglaLongitud = pass.length >= 6 && pass.length <= 72;

    // 2. Sin espacios al inicio ni al final
    const reglaEspacios = pass.length > 0 && pass === pass.trim();

    // 3. No claves obvias ni caracteres todos repetidos (ej. 111111)
    const esRepetida = /^(.)\1+$/.test(pass);
    const esComun = comunes.includes(pass.toLowerCase());
    const reglaSegura = pass.length >= 6 && !esRepetida && !esComun;

    // 4. Coinciden exactamente
    const reglaCoinciden = pass.length > 0 && pass === confirm;

    // Actualizar visualmente cada requisito en el DOM
    actualizarItemRequisito('req-longitud', reglaLongitud);
    actualizarItemRequisito('req-espacios', reglaEspacios);
    actualizarItemRequisito('req-segura', reglaSegura);
    actualizarItemRequisito('req-coinciden', reglaCoinciden);
}

function actualizarItemRequisito(idElemento, seCumple) {
    const elemento = document.getElementById(idElemento);
    if (!elemento) return;

    const icono = elemento.querySelector('i');
    const texto = elemento.querySelector('.texto-requisito');

    if (seCumple) {
        elemento.classList.remove('text-secondary', 'text-muted');
        elemento.classList.add('text-success', 'fw-semibold');
        if (texto) {
            texto.style.textDecoration = 'line-through';
            texto.style.opacity = '0.75';
        }
        if (icono) {
            icono.className = 'fa-solid fa-circle-check text-success me-2';
        }
    } else {
        elemento.classList.remove('text-success', 'fw-semibold');
        elemento.classList.add('text-secondary');
        if (texto) {
            texto.style.textDecoration = 'none';
            texto.style.opacity = '1';
        }
        if (icono) {
            icono.className = 'fa-regular fa-circle text-muted me-2';
        }
    }
}

// =========================================================================
// 2. ALTERNAR VISIBILIDAD DE CONTRASEÑA (VER / OCULTAR)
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
// 3. SUBIDA DE FOTO DE PERFIL VÍA AJAX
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
// 4. GUARDADO DE NUEVA CONTRASEÑA VÍA AJAX (CONECTADO AL CONTROLADOR)
// =========================================================================
function guardarPassword(e) {
    if (e && typeof e.preventDefault === 'function') {
        e.preventDefault();
    }

    const inputNueva = document.getElementById('passNueva') || document.getElementById('newPass');
    const inputConfirmar = document.getElementById('passConfirmar') || document.getElementById('confirmPass');
    const formPassword = document.getElementById('formCambiarPass') || document.getElementById('formPassword');
    const btnSubmit = document.getElementById('btnGuardarPass');

    const passNueva = inputNueva ? inputNueva.value : '';
    const passConfirmar = inputConfirmar ? inputConfirmar.value : '';

    if (passNueva === '' || passConfirmar === '') {
        Swal.fire({
            icon: 'warning',
            title: 'Atención',
            text: 'Por favor ingresa y confirma tu nueva contraseña.',
            confirmButtonColor: '#0d6efd'
        });
        return;
    }

    // Comprobaciones front-end alineadas con PasswordController.php
    if (passNueva !== passNueva.trim()) {
        Swal.fire({
            icon: 'warning',
            title: 'Espacios detectados',
            text: 'La contraseña no puede empezar ni terminar con espacios.',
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

    if (passNueva.length > 72) {
        Swal.fire({
            icon: 'warning',
            title: 'Contraseña muy larga',
            text: 'La contraseña excede el límite máximo de 72 caracteres.',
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
                    validarRequisitosPassword();

                    Swal.fire({
                        icon: 'success',
                        title: '¡Listo!',
                        text: data.message || 'Tu contraseña ha sido actualizada con éxito.',
                        confirmButtonColor: '#0d6efd'
                    }).then(() => {
                        const urlParams = new URLSearchParams(window.location.search);
                        if (urlParams.get('cambiar_pass') === '1') {
                            window.location.href = data.redirect || 'dashboard.php';
                        }
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'No se pudo actualizar',
                        text: data.message || 'Verifica los requisitos solicitados.',
                        confirmButtonColor: '#dc3545'
                    });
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