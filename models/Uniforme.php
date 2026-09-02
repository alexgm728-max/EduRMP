<?php
// models/Uniforme.php
require_once __DIR__ . '/../config/db.php';

class Uniforme {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    // 1. Guardar incidencia
    public function registrar($datos) {
        $sql = "INSERT INTO incidentes_uniforme 
                (id_alumno, id_usuario_reporta, obsSueter, obsPlayera, obsFalda, obsPantalon, 
                 obsChamarraD, obsPants, obsPlayeraD, obsUniformeNo, obsPiercing, 
                 obsPeloPintado, obsMaquillaje, obsPestanas, obsUnas, observacion_extra)
                VALUES 
                (:id_alumno, :id_reporta, :sueter, :playera, :falda, :pantalon, 
                 :chamarraD, :pants, :playeraD, :uniformeNo, :piercing, 
                 :pelo, :maquillaje, :pestanas, :unas, :extra)";
        try {
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute($datos);
        } catch (PDOException $e) { return false; }
    }

    // 2. Estadísticas Globales
    public function obtenerEstadisticas() {
        $sqlAlumnos = "SELECT CONCAT(u.nombre, ' ', u.apellido_paterno) as nombre, gr.nombre_grado, g.nombre_grupo, COUNT(i.id_incidente) as total_reportes
                       FROM incidentes_uniforme i JOIN usuarios u ON i.id_alumno = u.id_usuario 
                       JOIN grupos g ON u.id_grupo = g.id_grupo JOIN grados gr ON g.id_grado = gr.id_grado
                       GROUP BY i.id_alumno ORDER BY total_reportes DESC LIMIT 10";

        $sqlPrendas = "SELECT SUM(obsSueter) as 'Suéter', SUM(obsPlayera) as 'Playera', SUM(obsFalda) as 'Falda',
                        SUM(obsPantalon) as 'Pantalón', SUM(obsChamarraD) as 'Chamarra Dep.', SUM(obsPants) as 'Pants',
                        SUM(obsPlayeraD) as 'Playera Dep.', SUM(obsUniformeNo) as 'Uniforme Gral.', SUM(obsPiercing) as 'Piercing',
                        SUM(obsPeloPintado) as 'Cabello', SUM(obsMaquillaje) as 'Maquillaje', SUM(obsPestanas) as 'Pestañas', SUM(obsUnas) as 'Uñas'
                       FROM incidentes_uniforme";
        try {
            $topAlumnos = $this->conn->query($sqlAlumnos)->fetchAll(PDO::FETCH_ASSOC);
            $conteoPrendas = $this->conn->query($sqlPrendas)->fetch(PDO::FETCH_ASSOC);
            $listaPrendas = [];
            if($conteoPrendas) {
                foreach($conteoPrendas as $key => $val) { if($val > 0) $listaPrendas[] = ['prenda' => $key, 'cantidad' => $val]; }
                usort($listaPrendas, function($a, $b) { return $b['cantidad'] - $a['cantidad']; });
            }
            return ['alumnos' => $topAlumnos, 'prendas' => $listaPrendas];
        } catch (PDOException $e) { return null; }
    }

    // 3. Obtener grupos
    public function obtenerTodosLosGrupos() {
        $sql = "SELECT g.id_grupo, gr.nombre_grado, g.nombre_grupo, g.turno 
                FROM grupos g INNER JOIN grados gr ON g.id_grado = gr.id_grado
                ORDER BY gr.id_grado ASC, g.nombre_grupo ASC";
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) { return []; }
    }

    // 4. Historial Individual
    public function obtenerHistorialAlumno($id_alumno) {
        $sql = "SELECT i.*, CONCAT(u.nombre, ' ', u.apellido_paterno) as quien_reporto
                FROM incidentes_uniforme i LEFT JOIN usuarios u ON i.id_usuario_reporta = u.id_usuario
                WHERE i.id_alumno = :id ORDER BY i.fecha DESC";
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':id' => $id_alumno]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) { return []; }
    }

    // 5. Reporte Grupo Completo
    public function obtenerReporteGrupo($id_grupo) {
        // Obtenemos alumnos e incidencias
        try {
            $sqlA = "SELECT id_usuario, nombre, apellido_paterno, apellido_materno FROM usuarios WHERE id_grupo = :id AND id_rol = 3 ORDER BY apellido_paterno ASC";
            $sqlI = "SELECT i.*, u.id_usuario as id_alumno_rel FROM incidentes_uniforme i INNER JOIN usuarios u ON i.id_alumno = u.id_usuario WHERE u.id_grupo = :id";
            
            $stmtA = $this->conn->prepare($sqlA); $stmtA->execute([':id' => $id_grupo]);
            $alumnos = $stmtA->fetchAll(PDO::FETCH_ASSOC);

            $stmtI = $this->conn->prepare($sqlI); $stmtI->execute([':id' => $id_grupo]);
            $incidentes = $stmtI->fetchAll(PDO::FETCH_ASSOC);

            // Cruzar datos
            foreach ($alumnos as &$alum) {
                $alum['incidentes'] = array_filter($incidentes, function($inc) use ($alum) {
                    return $inc['id_alumno_rel'] == $alum['id_usuario'];
                });
            }
            return $alumnos;
        } catch (PDOException $e) { return []; }
    }
}
?>