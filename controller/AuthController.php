<?php
session_start();
require_once __DIR__ . '/../models/Usuario.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Recibimos 'identificador' (que puede ser CURP o Clave)
    $identificador = $_POST['identificador'];
    $password = $_POST['password'];

    $usuarioModel = new Usuario();
    // Llamamos al método login con el nuevo parámetro
    $usuario = $usuarioModel->login($identificador);

    if ($usuario && password_verify($password, $usuario['password'])) {
        $_SESSION['id_usuario'] = $usuario['id_usuario'];
        $_SESSION['nombre'] = $usuario['nombre'];
        $_SESSION['apellido'] = $usuario['apellido_paterno'];
        $_SESSION['id_rol'] = $usuario['id_rol'];
        $_SESSION['id_grupo'] = $usuario['id_grupo'];

        $_SESSION['foto']       = $usuario['foto'];

        $_SESSION['permiso_admin'] = $usuario['permiso_admin'] ?? 0;

        // Redirección según rol (Igual que antes)
        switch ($usuario['id_rol']) {
            case 1: // Admin
                header("Location: ../views/admin/dashboard.php");
                break;
            case 2: // Profesor
                header("Location: ../views/profesores/dashboard.php");
                break;
            case 3: // Alumno
                header("Location: ../views/alumnos/dashboard.php");
                break;
            case 4: // director
                header("Location: ../views/admin/dashboard.php");
                break;
            default:
                echo "Rol no identificado.";
        }
        exit();
    } else {
        header("Location: ../index.php?error=credenciales_incorrectas");
        exit();
    }
}
