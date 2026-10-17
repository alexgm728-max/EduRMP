<?php
// Bloqueo: mientras el usuario deba cambiar su contraseña, solo puede ver la pantalla de cambio.
// (La pantalla y el destino los define AuthController en $_SESSION['url_cambio_password'].)
if (session_status() === PHP_SESSION_NONE) session_start();
if (!empty($_SESSION['debe_cambiar_password']) && !empty($_SESSION['url_cambio_password'])) {
    if (basename($_SERVER['SCRIPT_NAME']) !== basename($_SESSION['url_cambio_password'])) {
        $destino_cambio = '../' . $_SESSION['url_cambio_password'] . '?cambiar_pass=1';
        if (!headers_sent()) {
            header('Location: ' . $destino_cambio);
        } else {
            echo '<script>window.location.replace(' . json_encode($destino_cambio) . ');</script>';
        }
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EDU RMP - Plataforma Escolar</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    
    <link href="../../assets/css/styles.css" rel="stylesheet">
</head>
<body>
<div id="overlay" class="overlay"></div>
<div class="d-flex">