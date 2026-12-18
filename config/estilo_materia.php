<?php
// config/estilo_materia.php
/**
 * EstiloMateria
 * Decide el color y el icono con que se muestra una materia al alumno.
 *
 * - Si el profesor YA personalizó la clase (color o icono distintos a los de fábrica), se respeta tal cual.
 * - Si la clase sigue con los valores por defecto (color 'primary' + icono 'fa-chalkboard', o vacíos),
 *   se asigna automáticamente según el nombre de la materia (Matemáticas -> naranja, Español -> rojo, etc.).
 *   Una materia sin palabra conocida recibe un color estable calculado del nombre (siempre el mismo).
 *
 * Uso:  $e = EstiloMateria::resolver($nombre_materia, $color_clase, $icono_clase);
 *       $e['color'] (clase Bootstrap: primary, success...), $e['icono'] (clase FontAwesome), $e['auto'] (bool)
 *       EstiloMateria::profesor($nombre, $apellido)  -> "Nombre Apellido" ya escapado, listo para imprimir
 */
class EstiloMateria
{
    const COLOR_DEFECTO = 'primary';
    const ICONO_DEFECTO = 'fa-chalkboard';

    // Solo colores Bootstrap que la interfaz sabe pintar
    private static $coloresOk = ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'dark'];

    // palabra clave (sin acentos, minúsculas) => [color, icono]
    private static $reglas = [
        'matemat'     => ['warning', 'fa-square-root-variable'],
        'algebra'     => ['warning', 'fa-square-root-variable'],
        'geometr'     => ['warning', 'fa-shapes'],
        'espanol'     => ['danger',  'fa-book-open'],
        'lengua'      => ['danger',  'fa-book-open'],
        'lectura'     => ['danger',  'fa-book-open'],
        'literatura'  => ['danger',  'fa-feather-pointed'],
        'ingles'      => ['info',    'fa-language'],
        'frances'     => ['info',    'fa-language'],
        'ciencias'    => ['success', 'fa-flask'],
        'natural'     => ['success', 'fa-seedling'],
        'biolog'      => ['success', 'fa-dna'],
        'quimic'      => ['success', 'fa-flask-vial'],
        'fisic'       => ['primary', 'fa-atom'],
        'historia'    => ['secondary', 'fa-landmark'],
        'geograf'     => ['info',    'fa-earth-americas'],
        'civica'      => ['secondary', 'fa-scale-balanced'],
        'formacion'   => ['secondary', 'fa-scale-balanced'],
        'etica'       => ['secondary', 'fa-scale-balanced'],
        'artes'       => ['danger',  'fa-palette'],
        'arte'        => ['danger',  'fa-palette'],
        'musica'      => ['primary', 'fa-music'],
        'educacion fisica' => ['success', 'fa-person-running'],
        'deporte'     => ['success', 'fa-person-running'],
        'computa'     => ['dark',    'fa-laptop-code'],
        'informatic'  => ['dark',    'fa-laptop-code'],
        'tecnolog'    => ['dark',    'fa-gears'],
        'robotic'     => ['dark',    'fa-robot'],
        'religion'    => ['warning', 'fa-hands-praying'],
        'vida saludable' => ['success', 'fa-heart-pulse'],
        'socioemocional' => ['info', 'fa-heart'],
        'tutoria'     => ['info',    'fa-handshake-angle'],
    ];

    // Para materias sin palabra conocida: pares estables elegidos por el nombre
    private static $reserva = [
        ['primary', 'fa-book'], ['success', 'fa-graduation-cap'], ['info', 'fa-lightbulb'],
        ['warning', 'fa-pencil'], ['danger', 'fa-star'], ['secondary', 'fa-bookmark'],
    ];

    private static function normalizar($texto)
    {
        $t = mb_strtolower(trim((string)$texto), 'UTF-8');
        return strtr($t, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    }

    public static function resolver($nombre_materia, $color = null, $icono = null)
    {
        $color = trim((string)$color);
        $icono = preg_replace('/[^a-z0-9-]/i', '', (string)$icono);

        $color_personal = ($color !== '' && $color !== self::COLOR_DEFECTO);
        $icono_personal = ($icono !== '' && $icono !== self::ICONO_DEFECTO && $icono !== 'fa-book');

        if (!in_array($color, self::$coloresOk, true)) {
            $color = '';
            $color_personal = false;
        }

        // Si el profesor ya personalizó algo, se respeta; lo que falte se completa
        $auto = self::sugerir($nombre_materia);
        $usa_auto = !$color_personal && !$icono_personal;

        return [
            'color' => $color_personal ? $color : ($usa_auto ? $auto[0] : ($color !== '' ? $color : $auto[0])),
            'icono' => $icono_personal ? $icono : ($usa_auto ? $auto[1] : $auto[1]),
            'auto'  => $usa_auto,
        ];
    }

    /** [color, icono] según el nombre de la materia */
    public static function sugerir($nombre_materia)
    {
        $n = self::normalizar($nombre_materia);
        foreach (self::$reglas as $clave => $par) {
            if ($clave !== '' && strpos($n, $clave) !== false) return $par;
        }
        $i = abs(crc32($n)) % count(self::$reserva);
        return self::$reserva[$i];
    }

    /** "Nombre Apellido" escapado para HTML */
    public static function profesor($nombre, $apellido = '')
    {
        return htmlspecialchars(trim($nombre . ' ' . $apellido), ENT_QUOTES, 'UTF-8');
    }
}
