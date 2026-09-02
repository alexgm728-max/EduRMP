<?php
// models/ProfesorModel.php
require_once __DIR__ . '/../config/db.php';

class ProfesorModel
{
    private $conn;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // 1. OBTENER MIS GRUPOS
    public function obtenerMisGrupos($id_profesor)
    {
        $query = "SELECT c.id_clase, m.nombre_materia, 
                         gr.nombre_grado, g.nombre_grupo, g.turno,
                         c.color, c.icono
                  FROM clases c
                  INNER JOIN materias m ON c.id_materia = m.id_materia
                  INNER JOIN grupos g ON c.id_grupo = g.id_grupo
                  INNER JOIN grados gr ON g.id_grado = gr.id_grado
                  WHERE c.id_profesor = :id_profesor
                  ORDER BY gr.id_grado ASC, g.nombre_grupo ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute([':id_profesor' => $id_profesor]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 2. ACTUALIZAR ESTILO
    public function actualizarEstilo($id_clase, $color, $icono)
    {
        $query = "UPDATE clases SET color = :c, icono = :i WHERE id_clase = :id";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([':c' => $color, ':i' => $icono, ':id' => $id_clase]);
    }

    // 3. DETALLE CLASE
    public function obtenerDetalleClase($id_clase, $id_profesor)
    {
        $query = "SELECT c.id_clase, m.nombre_materia, 
                         gr.nombre_grado, g.nombre_grupo, g.turno, g.id_grupo,
                         c.color, c.icono
                  FROM clases c
                  INNER JOIN materias m ON c.id_materia = m.id_materia
                  INNER JOIN grupos g ON c.id_grupo = g.id_grupo
                  INNER JOIN grados gr ON g.id_grado = gr.id_grado
                  WHERE c.id_clase = :id_clase AND c.id_profesor = :id_profesor";

        $stmt = $this->conn->prepare($query);
        $stmt->execute([':id_clase' => $id_clase, ':id_profesor' => $id_profesor]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // 4. OBTENER ALUMNOS
    public function obtenerAlumnosClase($id_clase)
    {
        $queryGrupo = "SELECT id_grupo FROM clases WHERE id_clase = :id_clase";
        $stmtG = $this->conn->prepare($queryGrupo);
        $stmtG->execute([':id_clase' => $id_clase]);
        $grupo = $stmtG->fetch(PDO::FETCH_ASSOC);

        if (!$grupo) return [];

        $query = "SELECT id_usuario, nombre, apellido_paterno, apellido_materno, identificador 
                  FROM usuarios 
                  WHERE id_grupo = :id_grupo AND id_rol = 3
                  ORDER BY apellido_paterno ASC, nombre ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute([':id_grupo' => $grupo['id_grupo']]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 5. HISTORIAL ALUMNO
    public function obtenerHistorialAlumno($id_clase, $id_alumno)
    {
        $sqlAsist = "SELECT estado, count(*) as total FROM asistencias 
                     WHERE id_clase = :c AND id_alumno = :a GROUP BY estado";
        $stmtA = $this->conn->prepare($sqlAsist);
        $stmtA->execute([':c' => $id_clase, ':a' => $id_alumno]);
        $asistencias = $stmtA->fetchAll(PDO::FETCH_KEY_PAIR);

        $total_clases = array_sum($asistencias);
        $presentes = $asistencias['Presente'] ?? 0;
        $porcentaje_asistencia = $total_clases > 0 ? round(($presentes / $total_clases) * 100) : 0;

        $sqlTareas = "SELECT titulo, fecha_vencimiento, periodo FROM tareas 
                      WHERE id_clase = :c ORDER BY fecha_vencimiento DESC";
        $stmtT = $this->conn->prepare($sqlTareas);
        $stmtT->execute([':c' => $id_clase]);
        $lista_tareas = $stmtT->fetchAll(PDO::FETCH_ASSOC);

        return [
            'asistencia_total' => $total_clases,
            'asistencia_presente' => $presentes,
            'asistencia_porcentaje' => $porcentaje_asistencia,
            'faltas' => $asistencias['Falta'] ?? 0,
            'tareas_lista' => $lista_tareas,
            'total_tareas' => count($lista_tareas)
        ];
    }

    public function contarTareasPendientes($id_clase) { return 0; }

    // 6. OBTENER SÁBANA (CORREGIDA: Incluye nombre_completo y fecha_vencimiento)
    public function obtenerSabana($id_clase, $periodo = 'Trimestre 1')
    {
        // A. OBTENER TAREAS
        $sqlT = "SELECT id_tarea, titulo, fecha_vencimiento FROM tareas 
                 WHERE id_clase = :c AND periodo = :p 
                 ORDER BY fecha_vencimiento ASC";
        $stmtT = $this->conn->prepare($sqlT);
        $stmtT->execute([':c' => $id_clase, ':p' => $periodo]);
        $tareas = $stmtT->fetchAll(PDO::FETCH_ASSOC);

        // B. OBTENER ALUMNOS
        $alumnos_base = $this->obtenerAlumnosClase($id_clase);

        // C. OBTENER NOTAS
        $sqlC = "SELECT e.id_alumno, e.id_tarea, e.calificacion 
                 FROM entregas e
                 INNER JOIN tareas t ON e.id_tarea = t.id_tarea
                 WHERE t.id_clase = :c AND t.periodo = :p";
        $stmtC = $this->conn->prepare($sqlC);
        $stmtC->execute([':c' => $id_clase, ':p' => $periodo]);
        $notas_raw = $stmtC->fetchAll(PDO::FETCH_ASSOC);

        // D. MAPEAR
        $notas = [];
        foreach ($notas_raw as $n) {
            $notas[$n['id_alumno']][$n['id_tarea']] = $n['calificacion'];
        }

        // E. CALCULAR PROMEDIOS Y NOMBRE COMPLETO
        $resultado_alumnos = [];
        $total_tareas = count($tareas);

        foreach ($alumnos_base as $alu) {
            // --- CORRECCIÓN CLAVE: GENERAR EL NOMBRE COMPLETO ---
            $alu['nombre_completo'] = $alu['apellido_paterno'] . ' ' . $alu['apellido_materno'] . ' ' . $alu['nombre'];
            // ----------------------------------------------------

            $id_alu = $alu['id_usuario'];
            $suma = 0;

            foreach ($tareas as $tarea) {
                $id_tarea = $tarea['id_tarea'];
                if (isset($notas[$id_alu][$id_tarea])) {
                    $val = floatval($notas[$id_alu][$id_tarea]);
                    $suma += $val;
                } else {
                    $suma += 5.0; // Regla del 5
                }
            }

            $promedio = ($total_tareas > 0) ? number_format($suma / $total_tareas, 1) : 0;
            $alu['promedio'] = $promedio;
            
            // AGREGAMOS CALIFICACIONES AL ALUMNO PARA LA VISTA GRUPO_DETALLE
            // (La vista usa $alu['calificaciones'][id_tarea] para pintar la celda)
            foreach ($tareas as $t) {
                $tid = $t['id_tarea'];
                $alu['calificaciones'][$tid] = $notas[$id_alu][$tid] ?? null;
            }

            $resultado_alumnos[] = $alu;
        }

        return [
            'tareas' => $tareas,
            'alumnos' => $resultado_alumnos,
            'notas' => $notas // Se mantiene por compatibilidad si algo más lo usa
        ];
    }

    // 7. REPORTE ASISTENCIA
    public function obtenerReporteAsistenciaCompleto($id_clase, $fecha_inicio = null, $fecha_fin = null) {
        $sqlWhere = " WHERE id_clase = :id";
        $params = [':id' => $id_clase];

        if (!empty($fecha_inicio) && !empty($fecha_fin)) {
            $sqlWhere .= " AND fecha BETWEEN :fi AND :ff";
            $params[':fi'] = $fecha_inicio;
            $params[':ff'] = $fecha_fin;
        }

        $sqlFechas = "SELECT DISTINCT fecha FROM asistencias" . $sqlWhere . " ORDER BY fecha ASC";
        $stmtF = $this->conn->prepare($sqlFechas);
        $stmtF->execute($params);
        $fechas = $stmtF->fetchAll(PDO::FETCH_COLUMN);

        $alumnos = $this->obtenerAlumnosClase($id_clase);

        $sqlData = "SELECT id_alumno, fecha, estado FROM asistencias" . $sqlWhere;
        $stmtD = $this->conn->prepare($sqlData);
        $stmtD->execute($params);
        $registros = $stmtD->fetchAll(PDO::FETCH_ASSOC);

        $mapa = [];
        foreach($registros as $r) {
            $mapa[$r['id_alumno']][$r['fecha']] = $r['estado'];
        }

        return [
            'fechas' => $fechas,
            'alumnos' => $alumnos,
            'mapa' => $mapa
        ];
    }
}
?>