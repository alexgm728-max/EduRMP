<?php
// tools/mantenimiento.php
//
// Enciende o apaga el modo mantenimiento desde la terminal del servidor.
// Ejecútalo desde la carpeta del proyecto:
//
//   php tools/mantenimiento.php on "Volvemos a las 6:00 p. m."     (el texto es opcional)
//   php tools/mantenimiento.php off
//   php tools/mantenimiento.php status
//
// Sin terminal (cPanel / FTP): crear o borrar a mano el archivo  config/MANTENIMIENTO  hace lo mismo.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este script solo puede ejecutarse desde la línea de comandos.');
}

$archivo = __DIR__ . '/../config/MANTENIMIENTO';
$accion = strtolower($argv[1] ?? 'status');

switch ($accion) {
    case 'on':
        $mensaje = trim($argv[2] ?? '');
        if (file_put_contents($archivo, $mensaje) === false) {
            fwrite(STDERR, "No se pudo crear {$archivo}. Revisa los permisos de la carpeta config/.\n");
            exit(1);
        }
        echo "Mantenimiento ACTIVADO. Los usuarios ven el letrero (el equipo de pruebas entra con su token o IP).\n";
        break;

    case 'off':
        if (is_file($archivo) && !unlink($archivo)) {
            fwrite(STDERR, "No se pudo borrar {$archivo}. Revisa los permisos.\n");
            exit(1);
        }
        echo "Mantenimiento DESACTIVADO. El sistema está abierto para todos.\n";
        break;

    case 'status':
        echo is_file($archivo)
            ? "El mantenimiento está ACTIVADO.\n"
            : "El mantenimiento está DESACTIVADO (el sistema está abierto).\n";
        break;

    default:
        fwrite(STDERR, "Uso: php tools/mantenimiento.php on [\"mensaje\"] | off | status\n");
        exit(1);
}