<?php
// models/Clase.php
require_once __DIR__ . '/../config/db.php';

class Clase {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // 1. LISTAR TODAS
    public function obtenerTodas() {
        $query = "SELECT c.id_clase, m.nombre_materia, 
                          u.nombre, u.apellido_paterno, 
                          g.nombre_grupo, g.turno, gr.nombre_grado,
                          c.icono, c.color
                   FROM clases c
                   INNER JOIN materias m ON c.id_materia = m.id_materia
                   INNER JOIN usuarios u ON c.id_profesor = u.id_usuario
                   INNER JOIN grupos g ON c.id_grupo = g.id_grupo
                   INNER JOIN grados gr ON g.id_grado = gr.id_grado
                   ORDER BY gr.id_grado ASC, g.nombre_grupo ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 2. LISTAR MATERIAS (NUEVO: Para llenar el select)
    public function obtenerMaterias() {
        $query = "SELECT * FROM materias ORDER BY nombre_materia ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 3. ASIGNAR CLASE (ACTUALIZADO: Soporta Icono y Color)
    public function asignar($datos) {
        // Verificar duplicados
        $check = "SELECT id_clase FROM clases WHERE id_profesor = :p AND id_materia = :m AND id_grupo = :g";
        $stmtCheck = $this->conn->prepare($check);
        $stmtCheck->execute([
            ':p' => $datos['id_profesor'],
            ':m' => $datos['id_materia'],
            ':g' => $datos['id_grupo']
        ]);

        if($stmtCheck->rowCount() > 0) {
            return true; // Ya existe, no la duplicamos
        }

        // Valores por defecto si no vienen
        $icono = isset($datos['icono']) ? $datos['icono'] : 'fa-chalkboard';
        $color = isset($datos['color']) ? $datos['color'] : 'primary';

        $query = "INSERT INTO clases (id_profesor, id_materia, id_grupo, icono, color) 
                  VALUES (:p, :m, :g, :i, :c)";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            ':p' => $datos['id_profesor'],
            ':m' => $datos['id_materia'],
            ':g' => $datos['id_grupo'],
            ':i' => $icono,
            ':c' => $color
        ]);
    }

    // 4. ELIMINAR CLASE
    public function eliminar($id) {
        $query = "DELETE FROM clases WHERE id_clase = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }
    
    // --- HELPERS (Se mantienen igual para el Excel) ---
    public function obtenerIdMateria($nombreMateria) {
        $nombre = trim($nombreMateria);
        if(empty($nombre)) return false;
        $stmt = $this->conn->prepare("SELECT id_materia FROM materias WHERE nombre_materia = :n LIMIT 1");
        $stmt->execute([':n' => $nombre]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        if($res) return $res['id_materia'];
        $stmtIns = $this->conn->prepare("INSERT INTO materias (nombre_materia) VALUES (:n)");
        if($stmtIns->execute([':n' => $nombre])) return $this->conn->lastInsertId();
        return false;
    }

    public function obtenerIdProfesor($identificador) {
        $stmt = $this->conn->prepare("SELECT id_usuario FROM usuarios WHERE identificador = :id AND id_rol = 2 LIMIT 1");
        $stmt->execute([':id' => trim($identificador)]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return $res ? $res['id_usuario'] : false;
    }

    public function obtenerIdProfesorPorNombre($nombreCompleto) {
        $busqueda = trim($nombreCompleto);
        $query = "SELECT id_usuario FROM usuarios WHERE CONCAT(nombre, ' ', apellido_paterno) LIKE :n AND id_rol = 2 LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':n' => $busqueda]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return $res ? $res['id_usuario'] : false;
    }
    // --- ANUNCIOS DE CLASE ---
    // Dos tipos: 'grupo' (lo ve todo el grupo) y 'alumnos' (solo los alumnos elegidos,
    // guardados en anuncios_clase_destinatarios).

    // ¿La clase pertenece a este profesor?
    public function esDelProfesor($id_clase, $id_profesor) {
        $stmt = $this->conn->prepare("SELECT 1 FROM clases WHERE id_clase = :c AND id_profesor = :p LIMIT 1");
        $stmt->execute([':c' => $id_clase, ':p' => $id_profesor]);
        return (bool)$stmt->fetchColumn();
    }

    // Ids de los alumnos que pertenecen al grupo de la clase
    public function obtenerIdsAlumnos($id_clase) {
        $stmt = $this->conn->prepare(
            "SELECT u.id_usuario
             FROM usuarios u
             INNER JOIN clases c ON c.id_grupo = u.id_grupo
             WHERE c.id_clase = :c AND u.id_rol = 3"
        );
        $stmt->execute([':c' => $id_clase]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    // Publica un anuncio. $alcance = 'grupo' o 'alumnos'; con 'alumnos' hay que mandar los ids.
    // Todo ocurre en una transacción: o se guarda el anuncio completo con sus destinatarios, o nada.
    public function crearAnuncio($id_clase, $titulo, $mensaje, $alcance = 'grupo', array $ids_alumnos = []) {
        try {
            $this->conn->beginTransaction();

            $stmt = $this->conn->prepare(
                "INSERT INTO anuncios_clase (id_clase, titulo, mensaje, alcance) VALUES (:id, :tit, :msg, :alc)"
            );
            $stmt->execute([':id' => $id_clase, ':tit' => $titulo, ':msg' => $mensaje, ':alc' => $alcance]);
            $id_anuncio = (int)$this->conn->lastInsertId();

            if ($alcance === 'alumnos') {
                $dest = $this->conn->prepare(
                    "INSERT INTO anuncios_clase_destinatarios (id_anuncio_clase, id_alumno) VALUES (:a, :al)"
                );
                foreach ($ids_alumnos as $id_alumno) {
                    $dest->execute([':a' => $id_anuncio, ':al' => $id_alumno]);
                }
            }

            $this->conn->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log('Clase::crearAnuncio -> ' . $e->getMessage());
            return false;
        }
    }

    // Anuncios de una clase (vista del profesor). Incluye el tipo y, si es para alumnos, cuántos son.
    public function obtenerAnuncios($id_clase) {
        // Seleccionamos columnas similares a las tareas para facilitar la mezcla
        try {
            $sql = "SELECT ac.id_anuncio_clase AS id, ac.titulo, ac.mensaje AS descripcion,
                           ac.fecha_publicacion, 'anuncio' AS tipo, ac.alcance,
                           (SELECT COUNT(*) FROM anuncios_clase_destinatarios d
                             WHERE d.id_anuncio_clase = ac.id_anuncio_clase) AS total_destinatarios
                    FROM anuncios_clase ac
                    WHERE ac.id_clase = :id
                    ORDER BY ac.fecha_publicacion DESC";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':id' => $id_clase]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            // Respaldo si aún no se corrió la migración: se ven como anuncios de grupo
            error_log('Clase::obtenerAnuncios (respaldo) -> ' . $e->getMessage());
            $sql = "SELECT id_anuncio_clase AS id, titulo, mensaje AS descripcion, fecha_publicacion,
                           'anuncio' AS tipo, 'grupo' AS alcance, 0 AS total_destinatarios
                    FROM anuncios_clase
                    WHERE id_clase = :id
                    ORDER BY fecha_publicacion DESC";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':id' => $id_clase]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }

    // Elimina un anuncio de ESA clase (los destinatarios se borran en cascada). True si existía.
    public function eliminarAnuncio($id_anuncio, $id_clase) {
        $stmt = $this->conn->prepare("DELETE FROM anuncios_clase WHERE id_anuncio_clase = :a AND id_clase = :c");
        $stmt->execute([':a' => $id_anuncio, ':c' => $id_clase]);
        return $stmt->rowCount() > 0;
    }

    // Anuncios que ve UN alumno: los de grupo de las clases de su grupo + los dirigidos a él.
    // (Para alumnos/anuncios.php y las notificaciones; todavía no está conectado a ninguna vista.)
    public function obtenerAnunciosAlumno($id_alumno, $limite = 50) {
        $sql = "SELECT ac.id_anuncio_clase AS id, ac.titulo, ac.mensaje, ac.fecha_publicacion, ac.alcance,
                       m.nombre_materia, c.icono, c.color,
                       p.nombre AS profesor_nombre, p.apellido_paterno AS profesor_apellido
                FROM anuncios_clase ac
                INNER JOIN clases c ON c.id_clase = ac.id_clase
                INNER JOIN materias m ON m.id_materia = c.id_materia
                INNER JOIN usuarios p ON p.id_usuario = c.id_profesor
                INNER JOIN usuarios a ON a.id_usuario = :alumno AND a.id_grupo = c.id_grupo
                WHERE ac.alcance = 'grupo'
                   OR EXISTS (SELECT 1 FROM anuncios_clase_destinatarios d
                               WHERE d.id_anuncio_clase = ac.id_anuncio_clase AND d.id_alumno = :alumno_dest)
                ORDER BY ac.fecha_publicacion DESC
                LIMIT :limite";
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':alumno', (int)$id_alumno, PDO::PARAM_INT);
        $stmt->bindValue(':alumno_dest', (int)$id_alumno, PDO::PARAM_INT);
        $stmt->bindValue(':limite', (int)$limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}


?>