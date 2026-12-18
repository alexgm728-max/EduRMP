<?php
// config/funciones.php
/**
 * Interruptores de funciones del sistema.
 *
 * TAREAS_ALUMNOS = false  -> las tareas YA NO funcionan para los alumnos: no ven tareas, no entregan, no hay
 *                            avisos de "nueva tarea" ni "tareas pendientes". Todo el código y los datos de tareas
 *                            (tablas tareas / entregas / calificaciones, archivos subidos) se conservan intactos;
 *                            los adjuntos viejos siguen disponibles como Material de consulta.
 *                            Cambiar a true vuelve a encender la parte del alumno como estaba.
 *
 * TAREAS_PROFESORES = false -> el profesor ya no puede CREAR tareas: en su lugar ve un aviso de que la función no
 *                            está incluida y que ahora debe usar Avisos (con PDF y opción de material de consulta).
 *                            Lo ya creado no se borra.
 */
class Funciones
{
    const TAREAS_ALUMNOS = false;
    const TAREAS_PROFESORES = false;
}
