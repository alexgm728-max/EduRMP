<?php
// models/Clase.php
require_once __DIR__ . '/../config/db.php';

class Clase {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // 1. LISTAR TODAS
    public function obtenerTodas() {
        $query = "SELECT c.id_clase, m.nombre_materia, 
                          u.nombre, u.apellido_paterno, 
                          g.nombre_grupo, g.turno, gr.nombre_grado,
                          c.icono, c.color
                   FROM clases c
                   INNER JOIN materias m ON c.id_materia = m.id_materia
                   INNER JOIN usuarios u ON c.id_profesor = u.id_usuario
                   INNER JOIN grupos g ON c.id_grupo = g.id_grupo
                   INNER JOIN grados gr ON g.id_grado = gr.id_grado
                   ORDER BY gr.id_grado ASC, g.nombre_grupo ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 2. LISTAR MATERIAS (NUEVO: Para llenar el select)
    public function obtenerMaterias() {
        $query = "SELECT * FROM materias ORDER BY nombre_materia ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 3. ASIGNAR CLASE (ACTUALIZADO: Soporta Icono y Color)
    public function asignar($datos) {
        // Verificar duplicados
        $check = "SELECT id_clase FROM clases WHERE id_profesor = :p AND id_materia = :m AND id_grupo = :g";
        $stmtCheck = $this->conn->prepare($check);
        $stmtCheck->execute([
            ':p' => $datos['id_profesor'],
            ':m' => $datos['id_materia'],
            ':g' => $datos['id_grupo']
        ]);

        if($stmtCheck->rowCount() > 0) {
            return true; // Ya existe, no la duplicamos
        }

        // Valores por defecto si no vienen
        $icono = isset($datos['icono']) ? $datos['icono'] : 'fa-chalkboard';
        $color = isset($datos['color']) ? $datos['color'] : 'primary';

        $query = "INSERT INTO clases (id_profesor, id_materia, id_grupo, icono, color) 
                  VALUES (:p, :m, :g, :i, :c)";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            ':p' => $datos['id_profesor'],
            ':m' => $datos['id_materia'],
            ':g' => $datos['id_grupo'],
            ':i' => $icono,
            ':c' => $color
        ]);
    }

    // 4. ELIMINAR CLASE
    public function eliminar($id) {
        $query = "DELETE FROM clases WHERE id_clase = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }
    
    // --- HELPERS (Se mantienen igual para el Excel) ---
    public function obtenerIdMateria($nombreMateria) {
        $nombre = trim($nombreMateria);
        if(empty($nombre)) return false;
        $stmt = $this->conn->prepare("SELECT id_materia FROM materias WHERE nombre_materia = :n LIMIT 1");
        $stmt->execute([':n' => $nombre]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        if($res) return $res['id_materia'];
        $stmtIns = $this->conn->prepare("INSERT INTO materias (nombre_materia) VALUES (:n)");
        if($stmtIns->execute([':n' => $nombre])) return $this->conn->lastInsertId();
        return false;
    }

    public function obtenerIdProfesor($identificador) {
        $stmt = $this->conn->prepare("SELECT id_usuario FROM usuarios WHERE identificador = :id AND id_rol = 2 LIMIT 1");
        $stmt->execute([':id' => trim($identificador)]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return $res ? $res['id_usuario'] : false;
    }

    public function obtenerIdProfesorPorNombre($nombreCompleto) {
        $busqueda = trim($nombreCompleto);
        $query = "SELECT id_usuario FROM usuarios WHERE CONCAT(nombre, ' ', apellido_paterno) LIKE :n AND id_rol = 2 LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':n' => $busqueda]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return $res ? $res['id_usuario'] : false;
    }
    // --- NUEVO: ANUNCIOS DE CLASE ---

    public function crearAnuncio($id_clase, $titulo, $mensaje) {
        $sql = "INSERT INTO anuncios_clase (id_clase, titulo, mensaje) VALUES (:id, :tit, :msg)";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':id'=>$id_clase, ':tit'=>$titulo, ':msg'=>$mensaje]);
    }

    public function obtenerAnuncios($id_clase) {
        // Seleccionamos columnas similares a las tareas para facilitar la mezcla
        $sql = "SELECT id_anuncio_clase as id, titulo, mensaje as descripcion, fecha_publicacion, 'anuncio' as tipo 
                FROM anuncios_clase 
                WHERE id_clase = :id 
                ORDER BY fecha_publicacion DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $id_clase]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}


?>