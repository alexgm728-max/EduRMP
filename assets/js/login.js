/* assets/js/login.js */
/* 1. JS encargado de la pantalla de login
incluye animaciones y manejo del formulario */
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
            
            const username = document.getElementById('username').value;
            const password = document.getElementById('password').value;

            if (username && password) {
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verificando...';
                btn.style.opacity = '0.7';
                btn.style.pointerEvents = 'none'; 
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
});