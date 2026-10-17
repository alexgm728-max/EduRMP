<?php
// models/Asistencia.php
require_once __DIR__ . '/../config/db.php';

class Asistencia {
    private $conn;

    // UPSERT: si ya existe (clase + alumno + fecha) solo actualiza el estado.
    // REQUIERE un índice UNIQUE (id_clase, id_alumno, fecha) en la tabla `asistencias`.
    private $sqlUpsert = "INSERT INTO asistencias (id_clase, id_alumno, fecha, estado)
                          VALUES (:clase, :alumno, :fecha, :estado)
                          ON DUPLICATE KEY UPDATE estado = VALUES(estado)";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        // Que un error de SQL lance excepción (si no, un INSERT fallido pasaría como "éxito")
        $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    // Guarda en una sola transacción una lista de filas: [['fecha'=>, 'id'=>, 'estado'=>], ...]
    private function upsertFilas($id_clase, array $filas) {
        try {
            $this->conn->beginTransaction();
            $stmt = $this->conn->prepare($this->sqlUpsert);

            foreach ($filas as $f) {
                $stmt->execute([
                    ':clase'  => $id_clase,
                    ':alumno' => $f['id'],
                    ':fecha'  => $f['fecha'],
                    ':estado' => $f['estado']
                ]);
            }

            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log('Asistencia::upsertFilas -> ' . $e->getMessage());
            return false;
        }
    }

    // GUARDAR UN DÍA COMPLETO (vista "Por día")
    public function guardarLote($id_clase, $fecha, $lista_asistencia) {
        $filas = [];
        foreach ($lista_asistencia as $alumno) {
            $filas[] = ['fecha' => $fecha, 'id' => $alumno['id'], 'estado' => $alumno['estado']];
        }
        return $this->upsertFilas($id_clase, $filas);
    }

    // GUARDAR CAMBIOS SUELTOS DE VARIAS FECHAS (vista "Por rango")
    // $cambios = [['fecha'=>'2026-10-01', 'id'=>15, 'estado'=>'Falta'], ...]
    public function guardarRango($id_clase, array $cambios) {
        return $this->upsertFilas($id_clase, $cambios);
    }

    // OBTENER ASISTENCIA DE UNA FECHA
    public function obtenerPorFecha($id_clase, $fecha) {
        $sql = "SELECT id_alumno, estado FROM asistencias WHERE id_clase = :clase AND fecha = :fecha";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':clase' => $id_clase, ':fecha' => $fecha]);

        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR); // [id_alumno => 'Presente', ...]
    }

    // OBTENER ASISTENCIA DE UN RANGO DE FECHAS
    // Devuelve: ['fechas' => ['2026-10-01', ...], 'mapa' => [id_alumno => [fecha => estado]]]
    // Las fechas son solo las que tienen al menos un registro en ese rango.
    public function obtenerPorRango($id_clase, $inicio, $fin) {
        $sql = "SELECT id_alumno, fecha, estado
                FROM asistencias
                WHERE id_clase = :clase AND fecha BETWEEN :inicio AND :fin
                ORDER BY fecha ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':clase' => $id_clase, ':inicio' => $inicio, ':fin' => $fin]);

        $fechas = [];
        $mapa = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $fechas[$r['fecha']] = true;
            $mapa[$r['id_alumno']][$r['fecha']] = $r['estado'];
        }

        return ['fechas' => array_keys($fechas), 'mapa' => $mapa];
    }
}
?>