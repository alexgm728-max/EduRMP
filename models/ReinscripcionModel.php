<?php
// models/ReinscripcionModel.php
require_once __DIR__ . '/../config/db.php';

class ReinscripcionModel {
    private $conn;

    public function __construct() {
        $database = new Database(); // Esto funcionará si db.php está bien cargado
        $this->conn = $database->getConnection();
    }
public function ejecutarCierreCiclo()
    {
        try {
            $this->conn->beginTransaction();

            // ==========================================
            // PASO 0. LIMPIEZA DE ALUMNOS FANTASMA (BAJAS)
            // ==========================================
            // Si el ciclo terminó y alguien sigue "Pausado", significa que nunca completó su trámite.
            // Lo pasamos a "Baja" y liberamos su lugar en el grupo (id_grupo = NULL).
            $sqlBajas = "UPDATE usuarios 
                         SET estado_inscripcion = 'Baja', id_grupo = NULL 
                         WHERE id_rol = 3 AND estado_inscripcion = 'Pausado'";
            $this->conn->exec($sqlBajas);

            // ==========================================
            // PASO 1. EGRESAR A LOS DE 3ER GRADO
            // ==========================================
            // Los marcamos como Egresados y los quitamos de su grupo (id_grupo = NULL).
            $sqlEgresar = "UPDATE usuarios 
                           SET estado_inscripcion = 'Egresado', id_grupo = NULL 
                           WHERE id_rol = 3 AND id_grupo IN (
                               SELECT id_grupo FROM grupos WHERE id_grado = (SELECT id_grado FROM grados WHERE nombre_grado = '3' LIMIT 1)
                           )";
            $this->conn->exec($sqlEgresar);

            // ==========================================
            // PASO 2. OBTENER GRUPOS DE 1RO Y 2DO (ORDEN DESCENDENTE)
            // ==========================================
            $stmtGrupos = $this->conn->query("
                SELECT g.id_grupo, g.nombre_grupo, g.turno, gr.nombre_grado 
                FROM grupos g 
                JOIN grados gr ON g.id_grado = gr.id_grado 
                WHERE gr.nombre_grado IN ('1', '2')
                ORDER BY gr.nombre_grado DESC
            ");
            $gruposActuales = $stmtGrupos->fetchAll(PDO::FETCH_ASSOC);

            // ==========================================
            // PASO 3. PROMOVER DE GRADO MASIVAMENTE
            // ==========================================
            foreach ($gruposActuales as $grupo) {
                $grado_actual_num = intval($grupo['nombre_grado']);
                $nuevo_grado_num = $grado_actual_num + 1;
                
                // Buscar el ID del nuevo grado en la BD
                $stmtGrado = $this->conn->prepare("SELECT id_grado FROM grados WHERE nombre_grado = :num LIMIT 1");
                $stmtGrado->execute([':num' => strval($nuevo_grado_num)]);
                $id_nuevo_grado = $stmtGrado->fetchColumn();

                if ($id_nuevo_grado) {
                    $stmtBuscarDestino = $this->conn->prepare("
                        SELECT id_grupo FROM grupos 
                        WHERE nombre_grupo = :letra AND turno = :turno AND id_grado = :id_grado LIMIT 1
                    ");
                    $stmtBuscarDestino->execute([
                        ':letra' => $grupo['nombre_grupo'],
                        ':turno' => $grupo['turno'],
                        ':id_grado' => $id_nuevo_grado
                    ]);
                    $id_grupo_destino = $stmtBuscarDestino->fetchColumn();

                    if (!$id_grupo_destino) {
                        $stmtCrear = $this->conn->prepare("
                            INSERT INTO grupos (nombre_grupo, turno, id_grado) 
                            VALUES (:letra, :turno, :id_grado)
                        ");
                        $stmtCrear->execute([
                            ':letra' => $grupo['nombre_grupo'],
                            ':turno' => $grupo['turno'],
                            ':id_grado' => $id_nuevo_grado
                        ]);
                        $id_grupo_destino = $this->conn->lastInsertId();
                    }

                    // MAGIA: Movemos SOLO a los "Activos" al nuevo grupo y los reiniciamos a "Pausado"
                    $stmtMover = $this->conn->prepare("
                        UPDATE usuarios 
                        SET id_grupo = :nuevo_grupo, estado_inscripcion = 'Pausado' 
                        WHERE id_grupo = :viejo_grupo AND id_rol = 3 AND estado_inscripcion = 'Activo'
                    ");
                    $stmtMover->execute([
                        ':nuevo_grupo' => $id_grupo_destino,
                        ':viejo_grupo' => $grupo['id_grupo']
                    ]);
                }
            }

            // ==========================================
            // PASO 4. LIMPIAR CLASES DEL AÑO ANTERIOR
            // ==========================================
            $this->conn->exec("DELETE FROM clases");

            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollBack();
            error_log("Error crítico en Cierre de Ciclo: " . $e->getMessage());
            return false;
        }
    }
}