   <?php
    require_once __DIR__ . '../config/mantenimiento.php';
    bloquearSiMantenimiento();
    ?>
   <!DOCTYPE html>
   <html lang="es">

   <head>
       <meta charset="UTF-8">
       <meta name="viewport" content="width=device-width, initial-scale=1.0">
       <title>EduRMP - Iniciar Sesión</title>
       <link rel="icon" type="image/png" sizes="32x32" href="s7.png">
       <link rel="icon" type="image/png" sizes="16x16" href="s7.png">
       <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
       <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
       <link rel="stylesheet" href="assets/css/styles_login.css">
   </head>

   <body>

       <div class="background-shapes">
           <div class="shape"></div>
           <div class="shape"></div>
           <div class="shape"></div>
           <div class="shape"></div>
       </div>

       <div id="logo-screen">
           <div class="logo-container">
               <svg class="logo" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                   <circle cx="50" cy="50" r="45" fill="white" />
                   <path d="M35,35 L65,35 L65,65 L35,65 Z" fill="var(--primary-color)" />
                   <path d="M40,40 L60,40 L60,50 L40,50 Z" fill="white" />
                   <path d="M45,55 L55,55 L50,60 Z" fill="white" />
                   <circle cx="50" cy="45" r="3" fill="white" />
               </svg>
               <div class="school-name">Escuela Secundaria Mariano Matamorors </div>
           </div>
       </div>

       <div class="login-container col-12 col-sm-10 col-md-8 col-lg-5 col-xl-4" id="login-container">
           <div class="logo-section">
               <svg class="login-logo" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                   <circle cx="50" cy="50" r="45" fill="white" />
                   <path d="M35,35 L65,35 L65,65 L35,65 Z" fill="var(--primary-color)" />
                   <path d="M40,40 L60,40 L60,50 L40,50 Z" fill="white" />
                   <path d="M45,55 L55,55 L50,60 Z" fill="white" />
                   <circle cx="50" cy="45" r="3" fill="white" />
               </svg>
               <div class="school-name">Inicio de Sesión</div>
               <div class="platform-name">Accede a tu cuenta</div>
           </div>

           <div class="login-form">
               <form id="login-form" action="controller/AuthController.php" method="POST">

                   <div class="form-group">
                       <label for="username" class="form-label">Usuario</label>
                       <div class="input-group">
                           <span class="input-group-text">
                               <img width="30" height="30"
                                   src="https://img.icons8.com/fluency/48/gender-neutral-user--v1.png"
                                   alt="gender-neutral-user--v1" />
                           </span>
                           <input type="text" class="form-control text-uppercase" id="identificador" name="identificador" placeholder="CURP o Clave de Trabajo" required>
                       </div>
                   </div>

                   <div class="form-group">
                       <label for="password" class="form-label">Contraseña</label>
                       <div class="input-group">
                           <span class="input-group-text">
                               <img width="30" height="30" src="https://img.icons8.com/metro/26/22C3E6/password.png" alt="password" />
                           </span>
                           <input type="password" class="form-control" id="password" name="password" placeholder="Ingresa tu contraseña" required>
                           <span class="password-toggle" id="togglePassword">
                               <i class="fas fa-eye"></i>
                           </span>
                       </div>

                       <!-- SPAN DE AYUDA / GUÍA VISUAL -->
                       <span class="text-muted d-block mt-1" style="font-size: 0.8rem;">
                           <i class="fas fa-info-circle text-info me-2"></i> Escribe en mayúsculas si tu contraseña y pulsa el <i class="fas fa-eye"></i> para verla.
                       </span>

                       <!-- ALERTA DINÁMICA DE MAYÚSCULAS ACTIVADAS -->
                       <div id="capsLockAlert" class="text-danger small mt-1 fw-bold" style="display: none;">
                           <i class="fas fa-exclamation-triangle me-1"></i> Mayúsculas activadas
                       </div>
                   </div>

                   <?php if (isset($_GET['error'])): ?>
                       <div class="alert alert-danger mt-3 text-center" role="alert" style="font-size: 0.9rem;">
                           Credenciales incorrectas. Intenta de nuevo.
                       </div>
                   <?php endif; ?>

                   <button type="submit" class="btn login-btn w-100 mt-3">
                       <span>Acceder a la Plataforma</span>
                   </button>
               </form>
           </div>
       </div>

       <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

       <script src="assets/js/login.js"></script>
   </body>

   </html>