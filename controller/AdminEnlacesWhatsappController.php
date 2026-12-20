<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/AdminEnlacesWhatsappController.php
/**
 * Datos para views/admin/enlaces_whatsapp.php:
 *   $grupos_matutino y $grupos_vespertino -> cada grupo con id_grupo, nombre_grado, nombre_grupo,
 *   turno y enlace_whatsapp (NULL si aún no tiene).
 * Acceso: administrador (1) y director (4).
 */
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['id_usuario']) || !in_array((int)($_SESSION['id_rol'] ?? 0), [1, 4], true)) {
    header("Location: ../../index.php?error=acceso_denegado");
    exit();
}

require_once __DIR__ . '/../models/EnlaceWhatsapp.php';

$grupos_matutino = [];
$grupos_vespertino = [];
$error_enlaces = false;

try {
    $enlaceModel = new EnlaceWhatsapp();
    foreach ($enlaceModel->listarGrupos() as $g) {
        if ($g['turno'] === 'Vespertino') {
            $grupos_vespertino[] = $g;
        } else {
            $grupos_matutino[] = $g;
        }
    }
} catch (Throwable $e) {
    // Por ejemplo, si aún no se corrió la migración (falta la columna enlace_whatsapp)
    error_log('AdminEnlacesWhatsappController: ' . $e->getMessage());
    $error_enlaces = true;
}

$rol = 'admin';