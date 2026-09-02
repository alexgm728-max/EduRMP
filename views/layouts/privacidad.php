<?php
// views/layouts/privacidad.php
include '../layouts/header.php';
include '../layouts/sidebar.php';
include '../layouts/navbar.php';
?>

<div class="container-fluid  fade-in-anim">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="fw-bold mb-2 text-center">Aviso de Privacidad</h2>
            <p class="text-muted mb-1">Escuela Secundaria Oficial "Mariano Matamoros"</p>
        </div>
        <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
            <a href="../../uploads/aviso_de_privacidad/AVISO DE PRIVACIDAD.pdf"
                download="Aviso_de_Privacidad.pdf"
                class="btn btn-light text-primary btn-lg rounded-pill fw-bold shadow-sm px-4">
                <i class="fa-solid fa-download" style="color: rgb(20, 34, 236);"></i> Descargar PDF
            </a>
        </div>
    </div>
</div>

<div class="row g-4">

    <!-- FINALIDADES DEL TRATAMIENTO DE DATOS -->
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4 border-start border-info border-4 hover-card">
            <div class="card-body p-4">
                <div class="d-flex align-items-center mb-3">
                    <p><strong>FINALIDADES DEL TRATAMIENTO DE DATOS</strong> Los datos personales recabados a través de la plataforma escolar EDU RMP serán utilizados exclusivamente para las siguientes
                        finalidades esenciales para la prestación del servicio educativo:</p>
                </div>
                <p class="text-secondary small mb-0">• Realizar el proceso de inscripción y reinscripción al Ciclo Escolar.</p>
                <p class="text-secondary small mb-0">• Integrar y actualizar el expediente académico y administrativo del alumno.</p>
                <p class="text-secondary small mb-0">• Dar cumplimiento a los requerimientos de información de la Secretaría de Educación, Ciencia, Tecnología e Innovación del Estado de México (SECTI) y el sistema SAID.</p>
                <p class="text-secondary small mb-0">• Contactar a los padres o tutores para reportes académicos, avisos institucionales o situaciones de emergencia.</p>
                <p class="text-secondary small mb-0">• Generar estadísticas e indicadores educativos (de manera disociada y anónima).</p>
                </p>
            </div>
        </div>
    </div>

    <!--DATOS PERSONALES RECABADOS-->
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4 border-start border-info border-4 hover-card">
            <div class="card-body p-4">
                <div class="d-flex align-items-center mb-3">
                    <p><strong>DATOS PERSONALES RECABADOS</strong> Para llevar a cabo las finalidades descritas, recabaremos las siguientes categorías de datos:</p>
                </div>
                <p class="text-secondary small mb-0">• Datos de Identificación y Contacto: Nombre completo del alumno y tutores, CURP, fecha y lugar de nacimiento, domicilio completo Y ubicación, correo electrónico y números telefónicos.</p>
                <p class="text-secondary small mb-0">• Datos Académicos: Escuela de procedencia, promedio de primaria y folio de asignación SAID.</p>
                <p class="text-secondary small mb-0">• Datos Socioeconómicos: Personas que habitan en el domicilio, sostén económico de la familia y recursos tecnológicos disponibles en casa (acceso a internet, computadora, televisión, etc.).</p>

            </div>
        </div>
    </div>

    <!--DATOS PERSONALES SENSIBLES -->
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4 border-start border-info border-4 hover-card">
            <div class="card-body p-4">
                <div class="d-flex align-items-center mb-3">
                    <p><strong>DATOS PERSONALES SENSIBLES</strong> Además de los datos anteriores, se recabarán y tratarán los siguientes datos sensibles, los cuales requieren especial protección y serán utilizados única y exclusivamente para salvaguardar la integridad física del menor y adaptar las estrategias pedagógicas:</p>
                </div>
                <p class="text-secondary small mb-0">• Datos de Salud y Físicos: Tipo de sangre, peso, estatura, uso de lentes o zapatos ortopédicos, alergias, enfermedades crónicas y barreras de aprendizaje o discapacidades.</p>

            </div>
        </div>
    </div>


    <!--Derechos ARCO -->
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4 border-start border-info border-4 hover-card">
            <div class="card-body p-4">
                <div class="d-flex align-items-center mb-3">
                    <p><strong>ARCO (Acceso, Rectificación, Cancelación y Oposición)</strong> Usted tiene derecho a conocer qué datos personales tenemos registrados, para qué los utilizamos y las condiciones del uso que les damos (Acceso). Asimismo, es su derecho solicitar la corrección de su información personal si está desactualizada, sea inexacta o incompleta (Rectificación); que la eliminemos de nuestros registros o bases de datos (Cancelación); así como oponerse al uso de sus datos personales para fines específicos (Oposición).</p>
                </div>
                <p class="text-secondary small mb-3">
                <p>Para el ejercicio de cualquiera de los derechos ARCO, el Padre, Madre o Tutor legal deberá presentar la solicitud respectiva de manera presencial en la Dirección de la Escuela, o bien, enviando un correo electrónico a: sec1062marianomatutino@gmail.com. La solicitud será atendida en un plazo máximo de 20 días hábiles.</p>
                </p>
            </div>
        </div>
    </div>

    <!-- Datos Recabados por el Sitio Web -->

    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4 border-start border-info border-4 hover-card">
            <div class="card-body p-2">
                <div class="d-flex align-items-center">

                    <p><strong>DATOS RECABADOS POR EL SITIO WEB (EDU RMP)</strong> Le informamos que nuestra plataforma educativa recaba automáticamente identificadores de sesión, fechas y horas de acceso para mantener la seguridad de su cuenta y garantizar el correcto funcionamiento del portal. No utilizamos cookies para rastreo publicitario.</p>

                </div>
            </div>
        </div>
    </div>

    <div class="col-12">
    <div class="card-body p-4 text-center">
        <p class="extra-small text-muted mb-1"><strong>CAMBIOS AL AVISO DE PRIVACIDAD</strong> El presente aviso de privacidad puede sufrir modificaciones, cambios o actualizaciones derivadas de nuevos requerimientos legales o de nuestras propias necesidades operativas. Nos comprometemos a mantenerlo informado sobre los cambios a través de nuestro sitio web:</p>
        </p>
        <a href="https://marianomatamoros.online/" target="_blank" class="fw-bold text-decoration-none small">
            https://marianomatamoros.online/ <i class="bi bi-box-arrow-up-right ms-1"></i>
        </a>
        <hr class="my-2 opacity-25">
        <span class="extra-small text-secondary">Última actualización: 27 de Julio de 2026</span>
    </div>
</div>

</div>


</div>

</div>

</div>

<script src="../../assets/js/admin_dashboard.js"></script>
<?php include '../layouts/footer.php'; ?>