<?php
// models/AlumnoModel.php
require_once __DIR__ . '/../config/db.php';

class AlumnoModel
{
    private $conn;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // 1. OBTENER GRUPO DEL ALUMNO
    public function obtenerGrupoAlumno($id_alumno)
    {
        $sql = "SELECT id_grupo FROM usuarios WHERE id_usuario = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $id_alumno]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // 2. OBTENER CLASES DEL GRUPO (CON NOMBRE DE GRUPO)
    public function obtenerClasesPorGrupo($id_grupo)
    {
        // Agregamos INNER JOIN grupos y seleccionamos g.nombre_grupo
        $sql = "SELECT c.id_clase, c.color, c.icono,
                       m.nombre_materia,
                       p.nombre as nombre_profe, p.apellido_paterno as apellido_profe,
                       g.nombre_grupo
                FROM clases c
                INNER JOIN materias m ON c.id_materia = m.id_materia
                INNER JOIN usuarios p ON c.id_profesor = p.id_usuario
                INNER JOIN grupos g ON c.id_grupo = g.id_grupo
                WHERE c.id_grupo = :grupo
                ORDER BY m.nombre_materia ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':grupo' => $id_grupo]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 3. CONTAR TAREAS PENDIENTES
    public function contarPendientes($id_clase, $id_alumno)
    {
        $sql = "SELECT COUNT(*) as total FROM tareas t
                WHERE t.id_clase = :clase
                AND t.id_tarea NOT IN (
                    SELECT id_tarea FROM entregas 
                    WHERE id_alumno = :alumno 
                    AND (archivo_entrega != '' OR calificacion IS NOT NULL)
                )";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':clase' => $id_clase, ':alumno' => $id_alumno]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return $res['total'];
    }
    // ... código anterior ...

    // 4. OBTENER TAREAS DE LA CLASE (Con estado de entrega)
    public function obtenerTareasClase($id_clase, $id_alumno)
    {
        // Hacemos LEFT JOIN con entregas para ver si este alumno ya entregó
        $sql = "SELECT t.*, 
                       e.id_entrega, e.archivo_entrega, e.calificacion, e.comentarios_alumno as comentarios, e.fecha_entrega,
                       CASE 
                           WHEN e.calificacion IS NOT NULL THEN 'calificada'
                           WHEN e.archivo_entrega != '' THEN 'entregada'
                           ELSE 'pendiente'
                       END as estado_entrega
                FROM tareas t
                LEFT JOIN entregas e ON (e.id_tarea = t.id_tarea AND e.id_alumno = :alumno)
                WHERE t.id_clase = :clase
                ORDER BY t.fecha_vencimiento ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':clase' => $id_clase, ':alumno' => $id_alumno]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 5. SUBIR TAREA (Guardar ruta del archivo)
    public function subirTarea($id_tarea, $id_alumno, $ruta_archivo)
    {
        // Usamos UPSERT para crear o actualizar el archivo
        $sql = "INSERT INTO entregas (id_tarea, id_alumno, archivo_entrega, fecha_entrega) 
                VALUES (:t, :a, :arch, NOW())
                ON DUPLICATE KEY UPDATE archivo_entrega = :arch_upd, fecha_entrega = NOW()";

        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':t' => $id_tarea,
            ':a' => $id_alumno,
            ':arch' => $ruta_archivo,
            ':arch_upd' => $ruta_archivo
        ]);
    }
    
    // 6. OBTENER PROMEDIOS POR MATERIA
    public function obtenerPromediosGlobales($id_alumno)
    {
        // Esta consulta es "mágica": Agrupa por materia y saca el promedio de las tareas calificadas
        $sql = "SELECT m.nombre_materia, c.color, c.icono,
                       AVG(e.calificacion) as promedio,
                       COUNT(t.id_tarea) as total_tareas,
                       SUM(CASE WHEN e.archivo_entrega != '' OR e.calificacion IS NOT NULL THEN 1 ELSE 0 END) as entregadas
                FROM clases c
                INNER JOIN materias m ON c.id_materia = m.id_materia
                INNER JOIN tareas t ON c.id_clase = t.id_clase
                LEFT JOIN entregas e ON (t.id_tarea = e.id_tarea AND e.id_alumno = :alumno)
                WHERE c.id_grupo = (SELECT id_grupo FROM usuarios WHERE id_usuario = :alumno2)
                GROUP BY c.id_clase
                ORDER BY m.nombre_materia ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':alumno' => $id_alumno, ':alumno2' => $id_alumno]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    // Fin de la clase

    // 7. OBTENER ESTADÍSTICAS DE LOGROS (Contar tareas calificadas)
    public function obtenerEstadisticasLogros($id_alumno) {
        $sql = "SELECT 
                    SUM(CASE WHEN calificacion >= 9 THEN 1 ELSE 0 END) as excelente,
                    SUM(CASE WHEN calificacion >= 8 AND calificacion < 9 THEN 1 ELSE 0 END) as bien,
                    SUM(CASE WHEN calificacion < 8 THEN 1 ELSE 0 END) as esfuerzo
                FROM entregas 
                WHERE id_alumno = :id AND calificacion IS NOT NULL";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $id_alumno]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // 8. VERIFICAR VIGENCIA (Seguridad Backend)
    public function obtenerVencimiento($id_tarea) {
        $sql = "SELECT fecha_vencimiento FROM tareas WHERE id_tarea = :t";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':t' => $id_tarea]);
        return $stmt->fetchColumn(); // Devuelve 'YYYY-MM-DD'
    }

    // 9. ELIMINAR ENTREGA (Revertir a pendiente)
    public function eliminarEntrega($id_tarea, $id_alumno) {
        // Borramos el archivo y la fecha, regresando el estado a 'pendiente'
        // (Nota: Si quieres borrar el registro completo usa DELETE, pero UPDATE mantiene historial de comentarios si hubiera)
        $sql = "UPDATE entregas SET archivo_entrega = '', fecha_entrega = NULL 
                WHERE id_tarea = :t AND id_alumno = :a";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':t' => $id_tarea, ':a' => $id_alumno]);
    }

}
