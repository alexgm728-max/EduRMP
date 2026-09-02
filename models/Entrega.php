<?php
// models/Entrega.php
require_once __DIR__ . '/../config/db.php';

class Entrega {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // 1. OBTENER DATOS DE LA TAREA (CONTADORES CORREGIDOS)
    public function obtenerInfoTarea($id_tarea) {
        $sql = "SELECT t.*, m.nombre_materia, g.nombre_grupo, gr.nombre_grado, c.id_clase,
                       -- Total Alumnos
                       (SELECT COUNT(*) FROM usuarios u2 
                        INNER JOIN clases c2 ON u2.id_grupo = c2.id_grupo 
                        WHERE c2.id_clase = c.id_clase AND u2.id_rol = 3) as total_alumnos,
                       
                       -- Entregados/Evaluados: Cuenta si tiene archivo O si ya tiene calificación
                       (SELECT COUNT(*) FROM entregas e 
                        WHERE e.id_tarea = t.id_tarea 
                        AND (e.archivo_entrega != '' OR e.calificacion IS NOT NULL)) as entregados
                FROM tareas t
                INNER JOIN clases c ON t.id_clase = c.id_clase
                INNER JOIN materias m ON c.id_materia = m.id_materia
                INNER JOIN grupos g ON c.id_grupo = g.id_grupo
                INNER JOIN grados gr ON g.id_grado = gr.id_grado
                WHERE t.id_tarea = :id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $id_tarea]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // 2. OBTENER LISTA (Igual que antes)
    public function obtenerPorTarea($id_tarea) {
        $sqlG = "SELECT id_clase FROM tareas WHERE id_tarea = :t";
        $stmtG = $this->conn->prepare($sqlG);
        $stmtG->execute([':t' => $id_tarea]);
        $tarea = $stmtG->fetch(PDO::FETCH_ASSOC);
        
        if(!$tarea) return [];

        $sql = "SELECT u.id_usuario, u.nombre, u.apellido_paterno, u.identificador, u.foto,
                       e.id_entrega, e.archivo_entrega, e.fecha_entrega, e.calificacion, 
                       e.comentarios_alumno as comentarios
                FROM usuarios u
                INNER JOIN clases c ON c.id_clase = :clase
                LEFT JOIN entregas e ON (e.id_alumno = u.id_usuario AND e.id_tarea = :tarea)
                WHERE u.id_grupo = c.id_grupo AND u.id_rol = 3
                ORDER BY u.apellido_paterno ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':clase', $tarea['id_clase']);
        $stmt->bindValue(':tarea', $id_tarea);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 3. CALIFICAR (Igual que antes)
    public function calificar($id_tarea, $id_alumno, $calificacion, $comentarios) {
        $sql = "INSERT INTO entregas (id_tarea, id_alumno, calificacion, comentarios_alumno, fecha_entrega, archivo_entrega) 
                VALUES (:t, :a, :c, :com, NOW(), '') 
                ON DUPLICATE KEY UPDATE 
                    calificacion = VALUES(calificacion), 
                    comentarios_alumno = VALUES(comentarios_alumno)";
        
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':t' => $id_tarea, ':a' => $id_alumno, ':c' => $calificacion, ':com' => $comentarios
        ]);
    }
}
?>