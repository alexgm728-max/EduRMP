<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/PasswordController.php
/**
 * PasswordController
 * Cambio de la contraseña PROPIA. Sirve para cualquier rol con sesión iniciada
 * (alumno, profesor, administrador, director).
 *
 * Entrada (POST): accion=cambiar_password, pass_nueva, pass_confirmar (opcional)
 * Salida (JSON):  { status: 'success'|'error', message: '...', code: '...', redirect?: '...' }
 */
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';

// ----- Reglas (EDU-66). Para endurecerlas, cambia estos valores -----
const PASSWORD_MIN = 6;     // El formulario también dice "mínimo 6 caracteres"
const PASSWORD_MAX = 72;    // Límite real de bcrypt (bytes): más largo se truncaría en silencio
const PASSWORDS_COMUNES = [
    '123456', '1234567', '12345678', '123456789', '654321', '111111', '000000',
    'password', 'contraseña', 'contrasena', 'qwerty', 'abc123', 'matamoros', 'escuela'
];

function responder(string $status, string $mensaje, string $codigo, array $extra = []): void {
    echo json_encode(array_merge(['status' => $status, 'message' => $mensaje, 'code' => $codigo], $extra));
    exit();
}

// ----- Validaciones de la petición y la sesión -----
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_POST['accion'] ?? '') !== 'cambiar_password') {
    responder('error', 'Solicitud no válida.', 'solicitud_invalida');
}
if (empty($_SESSION['id_usuario'])) {
    responder('error', 'Tu sesión expiró. Inicia sesión de nuevo.', 'sesion_expirada');
}

$id_usuario = (int)$_SESSION['id_usuario'];
$nueva = (string)($_POST['pass_nueva'] ?? '');
$confirmar = $_POST['pass_confirmar'] ?? null;

// ----- Reglas que no necesitan la base de datos -----
if ($nueva === '') {
    responder('error', 'Escribe tu nueva contraseña.', 'vacia');
}
if ($confirmar !== null && (string)$confirmar !== $nueva) {
    responder('error', 'Las contraseñas no coinciden.', 'no_coinciden');
}
if ($nueva !== trim($nueva)) {
    responder('error', 'La contraseña no puede empezar ni terminar con espacios.', 'espacios');
}
if (mb_strlen($nueva) < PASSWORD_MIN) {
    responder('error', 'La contraseña debe tener al menos ' . PASSWORD_MIN . ' caracteres.', 'muy_corta');
}
if (strlen($nueva) > PASSWORD_MAX) {
    responder('error', 'La contraseña es demasiado larga (máximo ' . PASSWORD_MAX . ' caracteres).', 'muy_larga');
}
if (in_array(mb_strtolower($nueva), PASSWORDS_COMUNES, true) || preg_match('/^(.)\1+$/u', $nueva)) {
    responder('error', 'Esa contraseña es muy fácil de adivinar. Elige otra.', 'insegura');
}

try {
    $conn = (new Database())->getConnection();
    if (!$conn) {
        throw new Exception('Sin conexión a la base de datos');
    }

    $stmt = $conn->prepare("SELECT identificador, password FROM usuarios WHERE id_usuario = :id");
    $stmt->execute([':id' => $id_usuario]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {
        responder('error', 'No se encontró tu usuario.', 'no_encontrado');
    }

    // No puede usar su CURP / clave como contraseña (es la contraseña por defecto)
    if (mb_strtolower($nueva) === mb_strtolower($usuario['identificador'])) {
        responder('error', 'No puedes usar tu CURP o clave como contraseña.', 'igual_usuario');
    }
    // Tiene que ser distinta de la actual (cubre también el folio SAID inicial)
    if (password_verify($nueva, $usuario['password'])) {
        responder('error', 'La nueva contraseña debe ser diferente a la actual.', 'igual_actual');
    }

    $upd = $conn->prepare(
        "UPDATE usuarios SET password = :pass, debe_cambiar_password = 0 WHERE id_usuario = :id"
    );
    $upd->execute([
        ':pass' => password_hash($nueva, PASSWORD_DEFAULT),
        ':id'   => $id_usuario
    ]);
} catch (Throwable $e) {
    error_log('PasswordController: ' . $e->getMessage());
    responder('error', 'No se pudo cambiar la contraseña. Intenta de nuevo.', 'error_servidor');
}

// Ya cumplió: se libera el bloqueo y se renueva el id de sesión
$_SESSION['debe_cambiar_password'] = false;
unset($_SESSION['url_cambio_password']);
session_regenerate_id(true);

// Dashboard según rol (ruta válida desde cualquier página dentro de /views/<carpeta>/)
$carpetas = [1 => 'admin', 2 => 'profesores', 3 => 'alumnos', 4 => 'admin'];
$carpeta = $carpetas[(int)($_SESSION['id_rol'] ?? 0)] ?? 'alumnos';

responder('success', 'Tu contraseña ha sido actualizada con éxito.', 'ok', [
    'redirect' => '../' . $carpeta . '/dashboard.php'
]);