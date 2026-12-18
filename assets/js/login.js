/* assets/js/login.js */
/* 1. JS encargado de la pantalla de login
incluye manejo del formulario, ver contraseña y aviso de mayúsculas */
document.addEventListener('DOMContentLoaded', function() {
    
    // La pantalla de logo con espera de 2 s se eliminó: el formulario aparece de inmediato.
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // --- Frase que va cambiando ("Hoy toca ...") ---
    const rotator = document.getElementById('authRotator');
    if (rotator && !reduceMotion) {
        const words = Array.from(rotator.children);
        let i = 0;
        setInterval(function () {
            if (document.hidden) return;
            const current = words[i];
            i = (i + 1) % words.length;
            current.classList.remove('is-active');
            current.classList.add('is-leaving');
            words[i].classList.remove('is-leaving');
            words[i].classList.add('is-active');
            setTimeout(function () { current.classList.remove('is-leaving'); }, 550);
        }, 2400);
    }

    // --- Stickers que siguen un poco al cursor (solo con mouse) ---
    const brand = document.getElementById('authBrand');
    if (brand && !reduceMotion && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        let frame = null;
        document.addEventListener('pointermove', function (e) {
            if (frame) return;
            frame = requestAnimationFrame(function () {
                brand.style.setProperty('--mx', ((e.clientX / window.innerWidth) * 2 - 1).toFixed(3));
                brand.style.setProperty('--my', ((e.clientY / window.innerHeight) * 2 - 1).toFixed(3));
                frame = null;
            });
        }, { passive: true });
    }

    // --- Contador de CURP: ayuda a detectar una letra de más o de menos ---
    const userInput = document.getElementById('identificador');
    // En escritorio el cursor queda listo en el usuario; en celular no, para no saltarse la portada
    if (userInput && window.matchMedia('(min-width: 992px)').matches) userInput.focus();
    const counter = document.getElementById('curpCounter');
    if (userInput && counter) {
        const updateCounter = function () {
            const v = userInput.value.trim().toUpperCase();
            // Parece CURP si empieza con 4 letras y un número
            if (/^[A-ZÑ]{4}\d/.test(v)) {
                counter.textContent = v.length + ' / 18';
                counter.classList.toggle('is-ok', v.length === 18);
                counter.classList.toggle('is-over', v.length > 18);
            } else {
                counter.textContent = '';
                counter.classList.remove('is-ok', 'is-over');
            }
        };
        userInput.addEventListener('input', updateCounter);
        updateCounter();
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
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Verificando...</span>';
                btn.classList.add('is-loading');
                btn.style.pointerEvents = 'none'; // Desactiva clics repetidos y cursor
                btn.style.transform = 'none';     // Asegura que no se mueva
            }
        });
    }

    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');

    // --- El botón "se prepara" cuando ambos campos tienen algo ---
    const submitBtn = document.querySelector('.auth-submit');
    if (submitBtn && userInput && passwordInput) {
        const checkReady = function () {
            const ready = userInput.value.trim() !== '' && passwordInput.value !== '';
            submitBtn.classList.toggle('is-ready', ready);
        };
        userInput.addEventListener('input', checkReady);
        passwordInput.addEventListener('input', checkReady);
    }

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