<?php
// models/Asistencia.php
require_once __DIR__ . '/../config/db.php';

class Asistencia {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // GUARDAR O ACTUALIZAR (LÓGICA "UPSERT")
    public function guardarLote($id_clase, $fecha, $lista_asistencia) {
        try {
            $this->conn->beginTransaction();

            // AQUÍ ESTÁ LA MAGIA:
            // "INSERT ... ON DUPLICATE KEY UPDATE"
            // Intenta insertar. Si ya existe la combinación (clase+alumno+fecha),
            // entonces solo actualiza el 'estado'.
            
            $sql = "INSERT INTO asistencias (id_clase, id_alumno, fecha, estado) 
                    VALUES (:clase, :alumno, :fecha, :estado)
                    ON DUPLICATE KEY UPDATE estado = VALUES(estado)";
            
            $stmt = $this->conn->prepare($sql);

            foreach ($lista_asistencia as $alumno) {
                $stmt->execute([
                    ':clase' => $id_clase,
                    ':alumno' => $alumno['id'],
                    ':fecha' => $fecha,
                    ':estado' => $alumno['estado']
                ]);
            }

            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollBack();
            return false;
        }
    }

    // OBTENER ASISTENCIA DE UNA FECHA
    // Esto sirve para que cuando el profe seleccione una fecha pasada,
    // se carguen los switches como estaban guardados.
    public function obtenerPorFecha($id_clase, $fecha) {
        $sql = "SELECT id_alumno, estado FROM asistencias WHERE id_clase = :clase AND fecha = :fecha";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':clase' => $id_clase, ':fecha' => $fecha]);
        
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR); // Devuelve [id_alumno => 'Presente', ...]
    }
}
?>