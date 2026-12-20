<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/AdminUsuariosController.php
/**
 * AdminUsuariosController
 * Controlador encargado de gestionar la lógica relacionada con la administración de usuarios.
 * Permite a los administradores ver y gestionar la lista de profesores y grupos.
 */
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../models/Usuario.php';

if (!isset($_SESSION['id_usuario']) || $_SESSION['id_rol'] != 1) {
    header("Location: ../../index.php?error=acceso_denegado");
    exit();
}

$usuarioModel = new Usuario();
$lista_profesores = $usuarioModel->obtenerPorRol(2);
$lista_grupos = $usuarioModel->obtenerGrupos();
$rol = 'admin';
