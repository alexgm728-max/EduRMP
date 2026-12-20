<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/Security.php
/**
 * Security
 * Clase encargada de gestionar la seguridad y permisos de acceso en la aplicación.
 * Proporciona métodos para verificar si un usuario tiene los permisos necesarios para acceder a ciertas secciones.
 */

class Security {

    public static function iniciarSesion() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function verificarPermisos($rolesPermitidos = [], $requierePermisoEspecial = false) {
        self::iniciarSesion();

        // 1. ¿Está logueado?
        if (!isset($_SESSION['id_usuario'])) {
            self::denegarAcceso("Debes iniciar sesión.");
        }

        $miRol = $_SESSION['id_rol'];
        $miPermiso = $_SESSION['permiso_admin'] ?? 0;

        // 2. Lógica para Orientador (Profe con Permiso)
        if ($requierePermisoEspecial && $miRol == 2) {
            if ($miPermiso == 1) {
                return; 
            } else {
                self::denegarAcceso("No tienes permisos de Orientador.");
            }
        }

        // 3. Lógica Normal
        if (!in_array($miRol, $rolesPermitidos)) {
            self::denegarAcceso("No tienes permiso para ver esta sección.");
        }
    }

    private static function denegarAcceso($mensaje) {
        if ((!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest')) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => $mensaje]);
        } else {
            header("Location: ../../index.php?error=acceso_denegado");
        }
        exit();
    }
}
?>