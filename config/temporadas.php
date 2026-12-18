<?php
// config/temporadas.php
// ---------------------------------------------------------------------------
// CALENDARIO DE TEMPORADAS (detalles visuales tipo "doodle")
// Cada fecha muestra un letrero pequeño en la barra superior y en el login.
//
//  desde / hasta : 'MM-DD' (inclusive). Si se cruza de año, usa dos entradas.
//  titulo        : texto corto del letrero.
//  mensaje       : texto que aparece al pasar el cursor.
//  icono         : clase de Font Awesome.
//  adorno        : luces | papel-tricolor | papel-muertos | corazones | flores | confeti | null
//
// Cuando dos temporadas coinciden, gana la de rango más corto (el día exacto
// gana a la temporada larga). El cumpleaños del usuario gana a todo.
// Para probar una temporada: agrega ?temporada=clave a la URL.
// ---------------------------------------------------------------------------

$anio = (int)(new DateTime('now', new DateTimeZone('America/Mexico_City')))->format('Y');

// Día del Padre: tercer domingo de junio
$dia_padre = (new DateTime("third sunday of june $anio"))->format('m-d');

return [
    'anio-nuevo'   => ['desde' => '01-01', 'hasta' => '01-04', 'titulo' => '¡Feliz Año Nuevo!',         'mensaje' => 'Arrancamos el año con todo.',                         'icono' => 'fa-solid fa-champagne-glasses', 'adorno' => 'confeti'],
    'reyes'        => ['desde' => '01-05', 'hasta' => '01-06', 'titulo' => 'Día de Reyes',              'mensaje' => '¿A quién le salió el muñequito de la rosca?',          'icono' => 'fa-solid fa-crown',             'adorno' => null],
    'constitucion' => ['desde' => '02-05', 'hasta' => '02-05', 'titulo' => 'Día de la Constitución',    'mensaje' => '5 de febrero de 1917: se promulga la Constitución.',   'icono' => 'fa-solid fa-scroll',            'adorno' => null],
    'amistad'      => ['desde' => '02-12', 'hasta' => '02-14', 'titulo' => 'Amor y Amistad',            'mensaje' => 'Un buen día para darle las gracias a tus amigos.',     'icono' => 'fa-solid fa-heart',             'adorno' => 'corazones'],
    'bandera'      => ['desde' => '02-24', 'hasta' => '02-24', 'titulo' => 'Día de la Bandera',         'mensaje' => '24 de febrero: honores a nuestra bandera.',            'icono' => 'fa-solid fa-flag',              'adorno' => 'papel-tricolor'],
    'juarez'       => ['desde' => '03-21', 'hasta' => '03-21', 'titulo' => 'Natalicio de Benito Juárez', 'mensaje' => '"El respeto al derecho ajeno es la paz."',            'icono' => 'fa-solid fa-landmark',          'adorno' => 'flores'],
    'primavera'    => ['desde' => '03-19', 'hasta' => '03-24', 'titulo' => '¡Llegó la primavera!',      'mensaje' => 'Días más largos y más soleados.',                      'icono' => 'fa-solid fa-seedling',          'adorno' => 'flores'],
    'nino'         => ['desde' => '04-29', 'hasta' => '04-30', 'titulo' => '¡Feliz Día del Niño!',      'mensaje' => 'Nunca se es demasiado grande para festejarlo.',        'icono' => 'fa-solid fa-gamepad',           'adorno' => 'confeti'],
    'puebla'       => ['desde' => '05-05', 'hasta' => '05-05', 'titulo' => 'Batalla de Puebla',         'mensaje' => '5 de mayo de 1862: victoria en Puebla.',               'icono' => 'fa-solid fa-flag',              'adorno' => 'papel-tricolor'],
    'madres'       => ['desde' => '05-10', 'hasta' => '05-10', 'titulo' => '¡Feliz Día de las Madres!', 'mensaje' => 'Hoy toca un abrazo extra en casa.',                    'icono' => 'fa-solid fa-heart',             'adorno' => 'flores'],
    'maestro'      => ['desde' => '05-15', 'hasta' => '05-15', 'titulo' => '¡Feliz Día del Maestro!',   'mensaje' => 'Gracias a quienes nos enseñan todos los días.',        'icono' => 'fa-solid fa-chalkboard-user',   'adorno' => 'confeti'],
    'estudiante'   => ['desde' => '05-23', 'hasta' => '05-23', 'titulo' => 'Día del Estudiante',        'mensaje' => 'Este día es tuyo. ¡Felicidades!',                      'icono' => 'fa-solid fa-graduation-cap',    'adorno' => 'confeti'],
    'padre'        => ['desde' => $dia_padre, 'hasta' => $dia_padre, 'titulo' => '¡Feliz Día del Padre!', 'mensaje' => 'Hoy toca un abrazo extra en casa.',               'icono' => 'fa-solid fa-mug-hot',           'adorno' => null],
    'patrias'      => ['desde' => '09-01', 'hasta' => '09-16', 'titulo' => '¡Viva México!',             'mensaje' => 'Mes patrio: Independencia de México.',                 'icono' => 'fa-solid fa-flag',              'adorno' => 'papel-tricolor'],
    'ninos-heroes' => ['desde' => '09-13', 'hasta' => '09-13', 'titulo' => 'Niños Héroes',              'mensaje' => '13 de septiembre de 1847: defensa del Castillo de Chapultepec.', 'icono' => 'fa-solid fa-chess-rook', 'adorno' => 'papel-tricolor'],
    'grito'        => ['desde' => '09-15', 'hasta' => '09-16', 'titulo' => '¡Viva México!',             'mensaje' => 'Grito de Independencia, 1810.',                        'icono' => 'fa-solid fa-bell',              'adorno' => 'papel-tricolor'],
    'muertos'      => ['desde' => '10-28', 'hasta' => '11-02', 'titulo' => 'Día de Muertos',            'mensaje' => 'Cempasúchil, pan de muerto y ofrendas.',               'icono' => 'fa-solid fa-skull',             'adorno' => 'papel-muertos'],
    'revolucion'   => ['desde' => '11-20', 'hasta' => '11-20', 'titulo' => 'Revolución Mexicana',       'mensaje' => '20 de noviembre de 1910: inicia la Revolución.',       'icono' => 'fa-solid fa-horse',             'adorno' => 'papel-tricolor'],
    'fiestas'      => ['desde' => '12-01', 'hasta' => '12-31', 'titulo' => '¡Felices fiestas!',         'mensaje' => 'Posadas, piñatas y vacaciones a la vista.',            'icono' => 'fa-solid fa-snowflake',         'adorno' => 'luces'],
    'navidad'      => ['desde' => '12-24', 'hasta' => '12-25', 'titulo' => '¡Feliz Navidad!',           'mensaje' => 'Que la pases increíble con tu familia.',               'icono' => 'fa-solid fa-tree',              'adorno' => 'luces'],
];
