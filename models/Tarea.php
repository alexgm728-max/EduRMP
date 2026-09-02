<?php
// models/Tarea.php
require_once __DIR__ . '/../config/db.php';

class Tarea {
    private $conn;
    private $table = 'tareas';

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // CREAR TAREA
    public function crear($datos) {
        // Usamos id_clase y fecha_vencimiento como en tu base de datos original
        $query = "INSERT INTO " . $this->table . " 
                  (id_clase, titulo, descripcion, fecha_vencimiento, periodo, archivo_adjunto) 
                  VALUES 
                  (:clase, :titulo, :desc, :vencimiento, :periodo, :archivo)";
        
        $stmt = $this->conn->prepare($query);
        
        // Mapeo de datos (Asegúrate de que tu controlador envíe estas claves)
        // Si tu controlador envía 'id_grupo', asegúrate de que corresponda a 'id_clase' o ajústalo aquí.
        $clase = $datos['id_clase'] ?? $datos['id_grupo']; 
        
        $stmt->bindParam(':clase', $clase);
        $stmt->bindParam(':titulo', $datos['titulo']);
        $stmt->bindParam(':desc', $datos['descripcion']);
        $stmt->bindParam(':vencimiento', $datos['fecha_vencimiento']);
        $stmt->bindParam(':periodo', $datos['periodo']);
        $stmt->bindParam(':archivo', $datos['archivo']);

        return $stmt->execute();
    }

    // OBTENER TAREAS POR CLASE (NOMBRE CORREGIDO)
    public function obtenerPorClase($id_clase) {
        // Mantenemos la SUBCONSULTA para 'total_entregas' (soluciona el Warning)
        // Y usamos el nombre 'obtenerPorClase' (soluciona el Fatal Error)
        $sql = "SELECT t.*, 
                  (SELECT COUNT(*) FROM entregas e WHERE e.id_tarea = t.id_tarea) as total_entregas
                  FROM " . $this->table . " t 
                  WHERE t.id_clase = :id_clase 
                  ORDER BY t.fecha_vencimiento DESC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindParam(':id_clase', $id_clase);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ELIMINAR TAREA
    public function eliminar($id_tarea) {
        $query = "DELETE FROM " . $this->table . " WHERE id_tarea = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id_tarea);
        return $stmt->execute();
    }
}
?>