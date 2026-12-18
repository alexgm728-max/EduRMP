<?php
// models/AdminModel.php
require_once __DIR__ . '/../config/db.php';

class AdminModel
{
    private $conn;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function obtenerEstadisticas()
    {
        try {
            // 1. Total Alumnos
            $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM usuarios WHERE id_rol = 3");
            $stmt->execute();
            $alumnos = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

            // 2. Total Profesores
            $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM usuarios WHERE id_rol = 2");
            $stmt->execute();
            $profesores = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

            // 3. Total Clases
            $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM clases");
            $stmt->execute();
            $clases = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

            return [
                'total_alumnos' => $alumnos,
                'total_profesores' => $profesores,
                'total_clases' => $clases
            ];
        } catch (PDOException $e) {
            return [
                'total_alumnos' => 0,
                'total_profesores' => 0,
                'total_clases' => 0
            ];
        }
    }
  // --- CORRECCIÓN: ALERTA ACADÉMICA ROBUSTA ---
   public function obtenerGruposEnRiesgo($umbral = 7.0) {
        try {
            $query = "SELECT 
                        c.id_clase,
                        CONCAT(gr.nombre_grado, '° ', g.nombre_grupo) as grupo,
                        m.nombre_materia as materia,  /* <--- AQUÍ ESTABA EL DETALLE (Faltaba 'as materia') */
                        CONCAT(u.nombre, ' ', u.apellido_paterno) as docente,
                        AVG(e.calificacion) as promedio
                      FROM clases c
                      JOIN grupos g ON c.id_grupo = g.id_grupo
                      JOIN grados gr ON g.id_grado = gr.id_grado
                      JOIN materias m ON c.id_materia = m.id_materia
                      JOIN usuarios u ON c.id_profesor = u.id_usuario
                      JOIN tareas t ON c.id_clase = t.id_clase
                      JOIN entregas e ON t.id_tarea = e.id_tarea
                      WHERE e.calificacion IS NOT NULL 
                      GROUP BY c.id_clase, gr.nombre_grado, g.nombre_grupo, m.nombre_materia, u.nombre, u.apellido_paterno
                      HAVING promedio < :umbral
                      ORDER BY promedio ASC
                      LIMIT 5";

            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':umbral', $umbral);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Promedio general de calificaciones por grado (para la gráfica de barras del panel).
     * Devuelve [['grado' => '1', 'promedio' => 8.4], ...]
     */
    public function obtenerPromedioPorGrado() {
        try {
            $query = "SELECT gr.nombre_grado AS grado, AVG(e.calificacion) AS promedio
                      FROM clases c
                      JOIN grupos g ON c.id_grupo = g.id_grupo
                      JOIN grados gr ON g.id_grado = gr.id_grado
                      JOIN tareas t ON c.id_clase = t.id_clase
                      JOIN entregas e ON t.id_tarea = e.id_tarea
                      WHERE e.calificacion IS NOT NULL
                      GROUP BY gr.id_grado, gr.nombre_grado
                      ORDER BY gr.id_grado";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Porcentaje de entregas calificadas con 6.0 o más (medidor semicircular del panel).
     * Devuelve null si todavía no hay entregas calificadas.
     */
    public function obtenerPorcentajeAprobacion($minimo = 6.0) {
        try {
            $stmt = $this->conn->prepare("SELECT COUNT(*) AS total,
                                                 SUM(CASE WHEN calificacion >= :minimo THEN 1 ELSE 0 END) AS aprobadas
                                          FROM entregas
                                          WHERE calificacion IS NOT NULL");
            $stmt->bindValue(':minimo', $minimo);
            $stmt->execute();
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);
            $total = (int)($fila['total'] ?? 0);
            return $total > 0 ? round(((int)$fila['aprobadas'] / $total) * 100, 1) : null;
        } catch (PDOException $e) {
            return null;
        }
    }
}