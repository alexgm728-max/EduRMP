/* assets/js/profesor_perfil.js */
/* 1. JS encargado de la gestión del perfil del profesor
incluye cambio de foto y actualización de contraseña */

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
    const passCurrent = document.getElementById('passCurrent').value;
    const passNew = document.getElementById('passNew').value;
    const passConfirm = document.getElementById('passConfirm').value;

    // Validaciones básicas
    if (!passCurrent || !passNew || !passConfirm) {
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
        if (result.isConfirmed) {

            const formData = new FormData();
            formData.append('accion', 'cambiar_password');
            formData.append('passActual', passCurrent);
            formData.append('passNueva', passNew);

            fetch('../../controller/ProfesorPerfilController.php', {
                method: 'POST',
                body: formData
            })
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'success') {
                        Swal.fire('¡Listo!', data.message, 'success');
                        // Limpiar campos
                        document.getElementById('passCurrent').value = '';
                        document.getElementById('passNew').value = '';
                        document.getElementById('passConfirm').value = '';
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error(error);
                    Swal.fire('Error', 'No se pudo conectar con el servidor', 'error');
                });
        }
    });
}