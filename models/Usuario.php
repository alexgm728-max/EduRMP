<?php
// models/Usuario.php
require_once __DIR__ . '/../config/db.php';
/**
 * Modelo Usuario
 * * Maneja todas las operaciones CRUD y lógica de negocio relacionada con los usuarios
 * (Administradores, Profesores, Alumnos).
 */

class Usuario
{
    private $conn;
    private $table = 'usuarios';

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Verifica las credenciales del usuario para iniciar sesión.
     * @param string $identificador Puede ser CURP o Clave de trabajo.
     * @return array|false Retorna los datos del usuario si existe, o false.
     */

    public function login($identificador)
    {
        // MAGIA: Quitamos espacios al inicio/final y forzamos todo a MAYÚSCULAS
        $identificador_limpio = strtoupper(trim($identificador));

        $query = "SELECT * FROM " . $this->table . " WHERE identificador = :identificador LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':identificador', $identificador_limpio);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene una lista de usuarios con información de sus roles y grupos.
     * param int $limite Cantidad máxima de registros a traer.
     * return array Lista de usuarios.
     */

    public function obtenerTodos($limite = 50)
    {
        $query = "SELECT u.*, r.nombre_rol, g.nombre_grupo, g.turno, gr.nombre_grado
                  FROM " . $this->table . " u
                  LEFT JOIN roles r ON u.id_rol = r.id_rol
                  LEFT JOIN grupos g ON u.id_grupo = g.id_grupo
                  LEFT JOIN grados gr ON g.id_grado = gr.id_grado
                  ORDER BY u.id_usuario DESC LIMIT :limite";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':limite', (int)$limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Registra un nuevo usuario en la base de datos.
     * param array $datos Arreglo asociativo con nombre, apellidos, identificador, password (opcional), etc.
     * return bool True si se registró correctamente, False si falló.
     */
    public function registrar($datos)
    {
        $query = "INSERT INTO " . $this->table . " 
                  (nombre, apellido_paterno, apellido_materno, identificador, password, id_rol, id_grupo, permiso_admin, estado_inscripcion, anio_ingreso)
                  VALUES (:nombre, :paterno, :materno, :identificador, :password, :rol, :grupo, :permiso, 'Pausado', '2026')";

        $stmt = $this->conn->prepare($query);

        // --- AQUÍ ESTÁ LA MAGIA DEL FOLIO SAID ---
        // Si desde la carga de Excel le mandamos 'password' (Folio SAID), lo encripta y lo usa.
        // Si se crea manual desde el panel y viene vacío, usa el 'identificador' (CURP) por defecto.
        $texto_password = !empty($datos['password']) ? $datos['password'] : $datos['identificador'];
        $password_hash = password_hash($texto_password, PASSWORD_DEFAULT);

        $stmt->bindParam(':nombre', $datos['nombre']);
        $stmt->bindParam(':paterno', $datos['paterno']);
        $stmt->bindParam(':materno', $datos['materno']);
        $stmt->bindParam(':identificador', $datos['identificador']);
        $stmt->bindParam(':password', $password_hash);
        $stmt->bindParam(':rol', $datos['rol']);

        $grupo = !empty($datos['grupo']) ? $datos['grupo'] : NULL;
        $stmt->bindParam(':grupo', $grupo);

        $permiso = !empty($datos['permiso']) ? $datos['permiso'] : 0;
        $stmt->bindParam(':permiso', $permiso);

        return $stmt->execute();
    }

    public function eliminar($id)
    {
        $query = "DELETE FROM " . $this->table . " WHERE id_usuario = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    public function obtenerGrupos()
    {
        $query = "SELECT g.*, gr.nombre_grado FROM grupos g INNER JOIN grados gr ON g.id_grado = gr.id_grado ORDER BY gr.id_grado ASC, g.nombre_grupo ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorRol($rol)
    {
        $query = "SELECT * FROM " . $this->table . " WHERE id_rol = :rol ORDER BY apellido_paterno ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':rol', $rol);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerPorGrupo($id_grupo)
    {
        $query = "SELECT * FROM " . $this->table . " WHERE id_grupo = :id_grupo AND id_rol = 3 ORDER BY apellido_paterno ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_grupo', $id_grupo);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public function obtenerPorId($id)
    {
        $query = "SELECT id_usuario, nombre, apellido_paterno, apellido_materno, identificador, foto, id_rol, id_grupo 
                  FROM " . $this->table . " WHERE id_usuario = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function verificarPassword($id, $password_actual)
    {
        $query = "SELECT password FROM " . $this->table . " WHERE id_usuario = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return password_verify($password_actual, $row['password']);
        }
        return false;
    }

    /**
     * Actualiza la contraseña de un usuario (cambio hecho por él mismo).
     * Al elegir su propia contraseña ya no tiene que cambiarla de nuevo (debe_cambiar_password = 0).
     * param int $id ID del usuario.
     * param string $password_nueva Nueva contraseña en texto plano.
     * return bool True si se actualizó correctamente, False si falló.
     */

    public function actualizarPassword($id, $password_nueva)
    {
        $query = "UPDATE " . $this->table . " SET password = :pass, debe_cambiar_password = 0 WHERE id_usuario = :id";
        $stmt = $this->conn->prepare($query);
        $password_hash = password_hash($password_nueva, PASSWORD_DEFAULT);
        $stmt->bindParam(':pass', $password_hash);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }

    /**
     * Restablece la contraseña del usuario a su propio identificador (CURP / clave)
     * y lo obliga a cambiarla en su próximo acceso (debe_cambiar_password = 1).
     * El identificador se lee de la base de datos, nunca del navegador.
     * param int $id ID del usuario.
     * return bool False si el usuario no existe o no se pudo actualizar.
     */
    public function restablecerPasswordAIdentificador($id)
    {
        $stmt = $this->conn->prepare("SELECT identificador FROM " . $this->table . " WHERE id_usuario = :id LIMIT 1");
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $identificador = $stmt->fetchColumn();

        if ($identificador === false || $identificador === '') {
            return false;
        }

        $password_hash = password_hash($identificador, PASSWORD_DEFAULT);

        $upd = $this->conn->prepare(
            "UPDATE " . $this->table . " SET password = :pass, debe_cambiar_password = 1 WHERE id_usuario = :id"
        );
        $upd->bindParam(':pass', $password_hash);
        $upd->bindParam(':id', $id);
        return $upd->execute();
    }

    /**
     * Actualiza la foto de perfil del usuario.
     * * param int $id ID del usuario.
     * param string $ruta_foto Ruta relativa del archivo de imagen.
     * return bool
     */

    public function actualizarFoto($id, $ruta_foto)
    {
        $query = "UPDATE " . $this->table . " SET foto = :foto WHERE id_usuario = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':foto', $ruta_foto);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }
}