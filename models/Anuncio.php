<?php
// models/Anuncio.php
require_once __DIR__ . '/../config/db.php';

class Anuncio {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // 1. Crear un anuncio (Global o de Clase)
    public function crear($titulo, $mensaje, $creador_id) {
        try {
            $query = "INSERT INTO anuncios (titulo, mensaje, destinatario_rol, id_usuario_creador) 
                      VALUES (:titulo, :mensaje, NULL, :creador)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':titulo', $titulo);
            $stmt->bindParam(':mensaje', $mensaje);
            $stmt->bindParam(':creador', $creador_id);
            
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    // 2. Obtener anuncios recientes (Para el Dashboard)
    public function obtenerRecientes($limite = 5) {
        $query = "SELECT a.*, u.nombre, u.apellido_paterno, r.nombre_rol 
                  FROM anuncios a 
                  JOIN usuarios u ON a.id_usuario_creador = u.id_usuario 
                  LEFT JOIN roles r ON u.id_rol = r.id_rol 
                  ORDER BY a.fecha_publicacion DESC LIMIT :limite";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':limite', (int)$limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>