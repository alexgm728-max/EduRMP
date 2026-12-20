<?php
require_once __DIR__ . '/../config/seguridad.php';
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Usuario.php';

// Roles que NO están obligados a cambiar su contraseña por defecto.
// 1 = administrador y 4 = director
// Profesores (2) y alumnos (3) sí deben cambiarla
const ROLES_EXENTOS_CAMBIO_PASSWORD = [1, 4];

// Pantalla de cambio obligatorio (relativa a /views/).
// El alumno usa su perfil (ya trae el resalte de la tarjeta de seguridad);
// el profesor usa la pantalla común, que no depende de su perfil.
function pantallaCambioPassword(int $id_rol): string {
    $propias = [3 => 'alumnos/perfil.php'];
    return $propias[$id_rol] ?? 'profesores/perfil.php';
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Recibimos 'identificador' (que puede ser CURP o Clave)
    $identificador = $_POST['identificador'] ?? '';
    $password = $_POST['password'] ?? '';

    // Demasiados intentos fallidos: ni siquiera se consulta la base de datos
    if (LimiteLogin::bloqueado($identificador) > 0) {
        header("Location: ../index.php?error=demasiados_intentos");
        exit();
    }

    $usuarioModel = new Usuario();
    // Llamamos al método login con el nuevo parámetro
    $usuario = $usuarioModel->login($identificador);

    if ($usuario && password_verify($password, $usuario['password'])) {
        session_regenerate_id(true); // evita fijación de sesión
        LimiteLogin::exito($identificador);

        $_SESSION['id_usuario'] = $usuario['id_usuario'];
        $_SESSION['nombre'] = $usuario['nombre'];
        $_SESSION['apellido'] = $usuario['apellido_paterno'];
        $_SESSION['id_rol'] = $usuario['id_rol'];
        $_SESSION['id_grupo'] = $usuario['id_grupo'];

        $_SESSION['foto']       = $usuario['foto'];

        // Cumpleaños (MM-DD) a partir del CURP, para el detalle de temporada. Solo se guarda mes y día.
        $_SESSION['cumple'] = null;
        if (preg_match('/^[A-Z]{4}\d{2}(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01])/', strtoupper((string)$usuario['identificador']), $m_curp)) {
            $_SESSION['cumple'] = $m_curp[1] . '-' . $m_curp[2];
        }

        $_SESSION['permiso_admin'] = $usuario['permiso_admin'] ?? 0;

        $_SESSION['turno'] = '';
        if ((int)$usuario['id_rol'] === 3 && !empty($usuario['id_grupo'])) {
            try {
                $conn = (new Database())->getConnection();
                $stmtTurno = $conn->prepare("SELECT turno FROM grupos WHERE id_grupo = :id_grupo LIMIT 1");
                $stmtTurno->execute([':id_grupo' => $usuario['id_grupo']]);
                $_SESSION['turno'] = $stmtTurno->fetchColumn() ?: 'Matutino';
            } catch (Throwable $e) {
                error_log('Error al obtener turno del alumno: ' . $e->getMessage());
                $_SESSION['turno'] = 'Matutino';
            }
        }
        // ¿Todavía tiene la contraseña por defecto (o se la restableció el administrador)?
        // Se consulta directo para no depender de qué columnas devuelve Usuario::login().
        $debe_cambiar = false;
        try {
            $conn = (new Database())->getConnection();
            $stmt = $conn->prepare("SELECT debe_cambiar_password FROM usuarios WHERE id_usuario = :id");
            $stmt->execute([':id' => $usuario['id_usuario']]);
            $debe_cambiar = ((int)$stmt->fetchColumn() === 1)
                && !in_array((int)$usuario['id_rol'], ROLES_EXENTOS_CAMBIO_PASSWORD, true);
        } catch (Throwable $e) {
            // Si aún no se corrió la migración, no se bloquea el acceso a nadie
            error_log('AuthController (debe_cambiar_password): ' . $e->getMessage());
        }

        $_SESSION['debe_cambiar_password'] = $debe_cambiar;

        if ($debe_cambiar) {
            $pantalla = pantallaCambioPassword((int)$usuario['id_rol']);
            $_SESSION['url_cambio_password'] = $pantalla; // lo usa el bloqueo de header.php
            header("Location: ../views/" . $pantalla . "?cambiar_pass=1");
            exit();
        }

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
        LimiteLogin::fallo($identificador);
        header("Location: ../index.php?error=credenciales_incorrectas");
        exit();
    }
}