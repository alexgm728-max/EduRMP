/* assets/js/login.js */
/* 1. JS encargado de la pantalla de login
incluye animaciones, manejo del formulario y aviso de mayúsculas */
document.addEventListener('DOMContentLoaded', function() {
    
    const logoScreen = document.getElementById('logo-screen');
    const loginContainer = document.getElementById('login-container');

    if (logoScreen && loginContainer) {
        setTimeout(function() {
            logoScreen.classList.add('fade-out');
            setTimeout(function() {
                logoScreen.classList.add('hidden');
                // Mostrar el formulario de login con animación
                loginContainer.classList.add('fade-in');
            }, 1000);
        }, 1000);
    }

const loginForm = document.getElementById('login-form');

    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            const btn = this.querySelector('.login-btn');
            
            const inputUser = document.getElementById('identificador') || document.getElementById('username');
            const username = inputUser ? inputUser.value.trim() : '';
            const password = document.getElementById('password').value.trim();

            if (username && password) {
                // Muestra únicamente "Verificando..." con su spinner giratorio
                btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Verificando...';
                btn.style.pointerEvents = 'none'; // Desactiva clics repetidos y cursor
                btn.style.transform = 'none';     // Asegura que no se mueva
            }
        });
    }

    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');

    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', function(e) {
            e.preventDefault(); 
            e.stopPropagation();

            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);

            const icon = togglePassword.querySelector('i');
            if (type === 'text') {
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });

        togglePassword.style.pointerEvents = 'auto';
    }

    // =========================================================================
    // EDU-28: DETECCIÓN DE MAYÚSCULAS (COMPATIBLE CON PC Y TELÉFONOS MÓVILES)
    // =========================================================================
    const capsLockAlert = document.getElementById('capsLockAlert');

    if (passwordInput && capsLockAlert) {
        // 1. Detección tradicional para Computadora (Teclado físico)
        ['keydown', 'keyup'].forEach(evento => {
            passwordInput.addEventListener(evento, function(e) {
                if (e.getModifierState && e.getModifierState('CapsLock')) {
                    capsLockAlert.style.display = 'block';
                } else if (e.getModifierState && !e.getModifierState('CapsLock')) {
                    capsLockAlert.style.display = 'none';
                }
            });
        });

        // 2. Detección para Celulares (Teclado en pantalla táctil)
        passwordInput.addEventListener('input', function(e) {
            const valor = this.value;
            if (valor.length === 0) {
                capsLockAlert.style.display = 'none';
                return;
            }

            // Tomamos el último carácter que se acaba de escribir
            const ultimoCaracter = valor.slice(-1);

            // Verificamos si es una letra y si está en mayúscula
            const esLetra = /[a-zA-ZáéíóúÁÉÍÓÚñÑ]/.test(ultimoCaracter);
            if (esLetra) {
                if (ultimoCaracter === ultimoCaracter.toUpperCase() && ultimoCaracter !== ultimoCaracter.toLowerCase()) {
                    capsLockAlert.style.display = 'block';
                } else {
                    capsLockAlert.style.display = 'none';
                }
            }
        });

        // Ocultar la advertencia cuando el usuario sale del input
        passwordInput.addEventListener('blur', function() {
            capsLockAlert.style.display = 'none';
        });
    }
});