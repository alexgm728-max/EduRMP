<?php
// models/Boleta.php
require_once __DIR__ . '/../config/db.php';

/**
 * Modelo Boleta
 * Calificaciones trimestrales de boleta (tabla calificaciones_boleta).
 * No confundir con `calificaciones`, que es la de las tareas.
 */
class Boleta
{
    private $conn;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Ciclo escolar vigente, p. ej. "2026-2027".
     * Primero lee configuracion_sistema (parametro = 'ciclo_actual', el mismo que usa el dashboard); si no existe,
     * lo calcula por fecha: de agosto a diciembre es año-año+1, de enero a julio es año-1-año.
     */
    public function cicloActual()
    {
        try {
            $stmt = $this->conn->prepare("SELECT valor FROM configuracion_sistema WHERE parametro = 'ciclo_actual' LIMIT 1");
            $stmt->execute();
            $valor = $stmt->fetchColumn();
            if ($valor !== false && trim($valor) !== '') {
                return trim($valor);
            }
        } catch (Throwable $e) {
            // Sin configuración: se usa el cálculo por fecha
        }

        $anio = (int)date('Y');
        $mes = (int)date('n');
        $inicio = ($mes >= 8) ? $anio : $anio - 1;
        return $inicio . '-' . ($inicio + 1);
    }

    /** ¿La clase pertenece a este profesor? */
    public function claseEsDelProfesor($id_clase, $id_profesor)
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM clases WHERE id_clase = :c AND id_profesor = :p LIMIT 1");
        $stmt->execute([':c' => $id_clase, ':p' => $id_profesor]);
        return (bool)$stmt->fetchColumn();
    }

    /** Ids de los alumnos que pertenecen al grupo de la clase. */
    public function alumnosDeLaClase($id_clase)
    {
        $stmt = $this->conn->prepare(
            "SELECT u.id_usuario
             FROM usuarios u
             INNER JOIN clases c ON c.id_grupo = u.id_grupo
             WHERE c.id_clase = :c AND u.id_rol = 3"
        );
        $stmt->execute([':c' => $id_clase]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Calificaciones capturadas de una clase.
     * Devuelve [id_alumno => ['trimestre_1' => '8.5', 'trimestre_2' => '9.0', ...]]
     * (solo los trimestres que tienen calificación).
     */
    public function obtenerPorClase($id_clase, $ciclo)
    {
        $stmt = $this->conn->prepare(
            "SELECT id_alumno, trimestre, calificacion
             FROM calificaciones_boleta
             WHERE id_clase = :c AND ciclo_escolar = :ciclo"
        );
        $stmt->execute([':c' => $id_clase, ':ciclo' => $ciclo]);

        $mapa = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $mapa[(int)$r['id_alumno']]['trimestre_' . (int)$r['trimestre']] =
                number_format((float)$r['calificacion'], 1, '.', '');
        }
        return $mapa;
    }

    /**
     * Guarda en UNA transacción una lista de celdas:
     * [['id_alumno' => 15, 'trimestre' => 1, 'calificacion' => 8.5 | null], ...]
     * calificacion null = celda vacía -> se borra la calificación si existía.
     */
    public function guardarLote($id_clase, $id_profesor, array $filas)
    {
        $ciclo = $this->cicloActual();

        try {
            $this->conn->beginTransaction();

            $upsert = $this->conn->prepare(
                "INSERT INTO calificaciones_boleta
                    (id_clase, id_alumno, trimestre, ciclo_escolar, calificacion, actualizado_por)
                 VALUES (:clase, :alumno, :trim, :ciclo, :calif, :prof)
                 ON DUPLICATE KEY UPDATE calificacion = VALUES(calificacion), actualizado_por = VALUES(actualizado_por)"
            );
            $borrar = $this->conn->prepare(
                "DELETE FROM calificaciones_boleta
                 WHERE id_clase = :clase AND id_alumno = :alumno AND trimestre = :trim AND ciclo_escolar = :ciclo"
            );

            foreach ($filas as $f) {
                if ($f['calificacion'] === null) {
                    $borrar->execute([
                        ':clase' => $id_clase, ':alumno' => $f['id_alumno'],
                        ':trim' => $f['trimestre'], ':ciclo' => $ciclo
                    ]);
                } else {
                    $upsert->execute([
                        ':clase' => $id_clase, ':alumno' => $f['id_alumno'],
                        ':trim' => $f['trimestre'], ':ciclo' => $ciclo,
                        ':calif' => $f['calificacion'], ':prof' => $id_profesor
                    ]);
                }
            }

            $this->conn->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log('Boleta::guardarLote -> ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Boleta de un alumno: una fila por materia de su grupo, con sus 3 trimestres y el promedio.
     * Cada fila: materia, icono, color, trimestre_1..3 (texto con un decimal o null) y promedio (texto o '-').
     * El promedio es el de los trimestres que ya tienen calificación, con un decimal.
     */
    public function obtenerBoletaAlumno($id_alumno, $ciclo = null)
    {
        $ciclo = $ciclo ?: $this->cicloActual();

        $stmt = $this->conn->prepare(
            "SELECT c.id_clase,
                    m.nombre_materia AS materia,
                    c.icono,
                    c.color,
                    MAX(CASE WHEN cb.trimestre = 1 THEN cb.calificacion END) AS trimestre_1,
                    MAX(CASE WHEN cb.trimestre = 2 THEN cb.calificacion END) AS trimestre_2,
                    MAX(CASE WHEN cb.trimestre = 3 THEN cb.calificacion END) AS trimestre_3
             FROM usuarios u
             INNER JOIN clases c ON c.id_grupo = u.id_grupo
             INNER JOIN materias m ON m.id_materia = c.id_materia
             LEFT JOIN calificaciones_boleta cb
                    ON cb.id_clase = c.id_clase
                   AND cb.id_alumno = u.id_usuario
                   AND cb.ciclo_escolar = :ciclo
             WHERE u.id_usuario = :alumno
             GROUP BY c.id_clase, m.nombre_materia, c.icono, c.color
             ORDER BY m.nombre_materia ASC"
        );
        $stmt->execute([':alumno' => $id_alumno, ':ciclo' => $ciclo]);

        $boleta = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $vals = [];
            foreach (['trimestre_1', 'trimestre_2', 'trimestre_3'] as $k) {
                if ($fila[$k] !== null) {
                    $fila[$k] = number_format((float)$fila[$k], 1, '.', '');
                    $vals[] = (float)$fila[$k];
                }
            }
            $fila['promedio'] = count($vals) > 0
                ? number_format(array_sum($vals) / count($vals), 1, '.', '')
                : '-';
            $boleta[] = $fila;
        }
        return $boleta;
    }
}