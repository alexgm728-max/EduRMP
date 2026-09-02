<?php
// controller/AdminUniformeController.php
/**
 * AdminUniformeController
 * Controlador encargado de gestionar la lógica relacionada con la revisión de uniformes.
 * Permite a administradores, directivos y profesores orientadores revisar y registrar observaciones sobre los uniformes de los alumnos.
 */

require_once __DIR__ . '/Security.php';

// 1. SEGURIDAD: Admin (1), Directivo (4) o Profe Orientador (2 + permiso)
Security::verificarPermisos([1, 4, 2], true);

// 2. Importar Modelo
require_once __DIR__ . '/../models/Uniforme.php';

$uniformeModel = new Uniforme();
$lista_grupos = $uniformeModel->obtenerTodosLosGrupos();

// 5. Definir las etiquetas del formulario (Datos estáticos de configuración)
$observaciones_uniforme = [
    'Uniforme' => [
        'obsSueter' => 'Suéter no correspondiente',
        'obsPlayera' => 'Playera incorrecta',
        'obsFalda' => 'Falda con largo incorrecto',
        'obsPantalon' => 'Pantalón no correspondiente',
        'obsChamarraD' => 'Chamarra deportiva incorrecta',
        'obsPants' => 'Pants no correspondiente',
        'obsPlayeraD' => 'Playera deportiva incorrecta',
        'obsUniformeNo' => 'Uniforme NO correspondiente (General)'
    ],
    'Apariencia' => [
        'obsPiercing' => 'Piercing / Expansión visible',
        'obsPeloPintado' => 'Pelo teñido o con mechas',
        'obsMaquillaje' => 'Maquillaje excesivo',
        'obsPestanas' => 'Pestañas postizas',
        'obsUnas' => 'Uñas postizas'
    ]
];
?>