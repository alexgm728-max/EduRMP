<?php
// models/EnlaceWhatsapp.php
require_once __DIR__ . '/../config/db.php';

/**
 * Modelo EnlaceWhatsapp
 * El enlace de WhatsApp vive en la tabla `grupos` (columna enlace_whatsapp): un grupo = un enlace.
 * NULL significa "sin enlace".
 */
class EnlaceWhatsapp
{
    private $conn;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /** Todos los grupos con su enlace (o NULL), ordenados por turno, grado y letra. */
    public function listarGrupos()
    {
        $stmt = $this->conn->prepare(
            "SELECT g.id_grupo, g.nombre_grupo, g.turno, gr.nombre_grado, g.enlace_whatsapp
             FROM grupos g
             INNER JOIN grados gr ON gr.id_grado = g.id_grado
             ORDER BY g.turno ASC, gr.id_grado ASC, g.nombre_grupo ASC"
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** ¿Existe el grupo? */
    public function existeGrupo($id_grupo)
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM grupos WHERE id_grupo = :id LIMIT 1");
        $stmt->execute([':id' => $id_grupo]);
        return (bool)$stmt->fetchColumn();
    }

    /** id_grupo a partir de turno + grado + letra, o false si ese grupo no existe. */
    public function buscarIdGrupo($turno, $grado, $letra)
    {
        $stmt = $this->conn->prepare(
            "SELECT g.id_grupo
             FROM grupos g
             INNER JOIN grados gr ON gr.id_grado = g.id_grado
             WHERE g.turno = :turno AND gr.nombre_grado = :grado AND g.nombre_grupo = :letra
             LIMIT 1"
        );
        $stmt->execute([':turno' => $turno, ':grado' => $grado, ':letra' => $letra]);
        $id = $stmt->fetchColumn();
        return $id !== false ? (int)$id : false;
    }

    /** Asigna o cambia el enlace de un grupo. */
    public function guardar($id_grupo, $url)
    {
        $stmt = $this->conn->prepare("UPDATE grupos SET enlace_whatsapp = :url WHERE id_grupo = :id");
        return $stmt->execute([':url' => $url, ':id' => $id_grupo]);
    }

    /** Quita el enlace de un grupo (queda en NULL). */
    public function eliminar($id_grupo)
    {
        $stmt = $this->conn->prepare("UPDATE grupos SET enlace_whatsapp = NULL WHERE id_grupo = :id");
        return $stmt->execute([':id' => $id_grupo]);
    }
}