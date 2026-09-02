/* assets/js/perfil.js */
/* 1. JS encargado de la gestión del perfil de usuario
incluye actualización de datos y cambio de contraseña */
function guardarPassword() {
    const pass1 = document.getElementById('newPass').value;
    const pass2 = document.getElementById('confirmPass').value;

    if(pass1 === '' || pass2 === '') {
        Swal.fire('Atención', 'Por favor ingresa una nueva contraseña', 'warning');
        return;
    }

    if(pass1 !== pass2) {
        Swal.fire('Error', 'Las contraseñas no coinciden', 'error');
        return;
    }

    Swal.fire({
        title: '¿Actualizar seguridad?',
        text: 'Tu contraseña será modificada inmediatamente.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#0d6efd',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Sí, actualizar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire('¡Listo!', 'Tu contraseña ha sido actualizada.', 'success');
            // Limpiar campos
            document.getElementById('formPassword').reset();
        }
    });
}