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

            // 1. Egresar a los de 3ro
            $sql1 = "UPDATE usuarios SET estado_inscripcion = 'Egresado' 
                     WHERE id_grupo IN (SELECT id_grupo FROM grupos WHERE id_grado = 3)";
            $this->conn->exec($sql1);

            // 2. Pausar a los de 1ro y 2do
            $sql2 = "UPDATE usuarios SET estado_inscripcion = 'Pausado' 
                     WHERE id_grupo IN (SELECT id_grupo FROM grupos WHERE id_grado IN (1, 2))";
            $this->conn->exec($sql2);

            // 3. Limpiar clases
            $sql3 = "DELETE FROM clases";
            $this->conn->exec($sql3);

            $this->conn->commit();
            return true;
        } catch (PDOException $e) {
            $this->conn->rollBack();
            return false;
        }
    }
}
