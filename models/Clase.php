<?php
// models/Clase.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/archivos.php';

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
    // --- ANUNCIOS (AVISOS) DE CLASE ---
    // Dos tipos: 'grupo' (lo ve todo el grupo) y 'alumnos' (solo los alumnos elegidos,
    // guardados en anuncios_clase_destinatarios).
    // Un aviso puede llevar un archivo (ej. el dosificador) y marcarse como material de consulta.
    // Se controla quién lo vio en anuncios_clase_vistos.
    // Las columnas nuevas vienen de sql/migracion_avisos_materiales.sql; mientras no se corra,
    // todo sigue funcionando como antes (sin archivo ni control de visto).

    private $soportaArchivos = null;

    // ¿Ya se corrió la migración? (se consulta una sola vez por petición)
    public function soportaArchivosEnAvisos() {
        if ($this->soportaArchivos === null) {
            try {
                $r = $this->conn->query("SHOW COLUMNS FROM anuncios_clase LIKE 'es_material'");
                $this->soportaArchivos = ($r && $r->rowCount() > 0);
            } catch (Throwable $e) {
                $this->soportaArchivos = false;
            }
        }
        return $this->soportaArchivos;
    }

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

    // Publica un aviso. $alcance = 'grupo' o 'alumnos'; con 'alumnos' hay que mandar los ids.
    // $archivo (opcional) = ['ruta'=>..., 'nombre'=>..., 'tamano'=>...] ya guardado en disco.
    // Todo ocurre en una transacción: o se guarda el aviso completo con sus destinatarios, o nada.
    public function crearAnuncio($id_clase, $titulo, $mensaje, $alcance = 'grupo', array $ids_alumnos = [], $archivo = null, $es_material = false) {
        try {
            $conArchivos = $this->soportaArchivosEnAvisos();
            if (($archivo !== null || $es_material) && !$conArchivos) {
                error_log('Clase::crearAnuncio -> falta correr sql/migracion_avisos_materiales.sql');
                return false;
            }

            $this->conn->beginTransaction();

            if ($conArchivos) {
                $stmt = $this->conn->prepare(
                    "INSERT INTO anuncios_clase (id_clase, titulo, mensaje, alcance, archivo, archivo_nombre, archivo_tamano, es_material)
                     VALUES (:id, :tit, :msg, :alc, :ar, :arn, :art, :mat)"
                );
                $stmt->execute([
                    ':id' => $id_clase, ':tit' => $titulo, ':msg' => $mensaje, ':alc' => $alcance,
                    ':ar'  => $archivo['ruta']   ?? null,
                    ':arn' => $archivo['nombre'] ?? null,
                    ':art' => $archivo['tamano'] ?? null,
                    ':mat' => ($es_material && $archivo !== null && $alcance === 'grupo') ? 1 : 0,
                ]);
            } else {
                $stmt = $this->conn->prepare(
                    "INSERT INTO anuncios_clase (id_clase, titulo, mensaje, alcance) VALUES (:id, :tit, :msg, :alc)"
                );
                $stmt->execute([':id' => $id_clase, ':tit' => $titulo, ':msg' => $mensaje, ':alc' => $alcance]);
            }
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

    // Avisos de una clase (vista del profesor). Incluye el tipo, cuántos son los destinatarios
    // y (con la migración) el archivo, si es material y cuántos alumnos ya lo vieron.
    public function obtenerAnuncios($id_clase) {
        try {
            $extra = '';
            if ($this->soportaArchivosEnAvisos()) {
                $extra = ", ac.archivo, ac.archivo_nombre, ac.archivo_tamano, ac.es_material,
                           (SELECT COUNT(*) FROM anuncios_clase_vistos v
                             WHERE v.id_anuncio_clase = ac.id_anuncio_clase) AS total_vistos,
                           CASE WHEN ac.alcance = 'alumnos'
                                THEN (SELECT COUNT(*) FROM anuncios_clase_destinatarios d2
                                       WHERE d2.id_anuncio_clase = ac.id_anuncio_clase)
                                ELSE (SELECT COUNT(*) FROM usuarios u2
                                       INNER JOIN clases c2 ON c2.id_grupo = u2.id_grupo
                                       WHERE c2.id_clase = ac.id_clase AND u2.id_rol = 3)
                           END AS total_esperados";
            }
            $sql = "SELECT ac.id_anuncio_clase AS id, ac.titulo, ac.mensaje AS descripcion,
                           ac.fecha_publicacion, 'anuncio' AS tipo, ac.alcance,
                           (SELECT COUNT(*) FROM anuncios_clase_destinatarios d
                             WHERE d.id_anuncio_clase = ac.id_anuncio_clase) AS total_destinatarios
                           $extra
                    FROM anuncios_clase ac
                    WHERE ac.id_clase = :id
                    ORDER BY ac.fecha_publicacion DESC";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':id' => $id_clase]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            // Respaldo si aún no se corrió la migración de alcance: se ven como avisos de grupo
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

    // Elimina un aviso de ESA clase (destinatarios y vistos se borran en cascada).
    // Si tenía archivo propio (carpeta uploads/avisos/) también se borra del disco para liberar espacio.
    public function eliminarAnuncio($id_anuncio, $id_clase) {
        $archivo = null;
        if ($this->soportaArchivosEnAvisos()) {
            $q = $this->conn->prepare("SELECT archivo FROM anuncios_clase WHERE id_anuncio_clase = :a AND id_clase = :c");
            $q->execute([':a' => $id_anuncio, ':c' => $id_clase]);
            $archivo = $q->fetchColumn() ?: null;
        }
        $stmt = $this->conn->prepare("DELETE FROM anuncios_clase WHERE id_anuncio_clase = :a AND id_clase = :c");
        $stmt->execute([':a' => $id_anuncio, ':c' => $id_clase]);
        $borrado = $stmt->rowCount() > 0;
        if ($borrado && $archivo) {
            Archivos::eliminar($archivo);
        }
        return $borrado;
    }

    // Un aviso por id (para descargar su archivo). Incluye el grupo y el profesor de la clase.
    public function obtenerAnuncioPorId($id_anuncio) {
        if (!$this->soportaArchivosEnAvisos()) return null;
        $stmt = $this->conn->prepare(
            "SELECT ac.id_anuncio_clase, ac.id_clase, ac.alcance, ac.archivo, ac.archivo_nombre,
                    c.id_grupo, c.id_profesor
             FROM anuncios_clase ac
             INNER JOIN clases c ON c.id_clase = ac.id_clase
             WHERE ac.id_anuncio_clase = :a"
        );
        $stmt->execute([':a' => (int)$id_anuncio]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // ¿Este alumno puede ver este aviso? (de su grupo, y si es personal, que sea para él)
    public function alumnoPuedeVerAnuncio($id_anuncio, $id_alumno) {
        $stmt = $this->conn->prepare(
            "SELECT 1
             FROM anuncios_clase ac
             INNER JOIN clases c ON c.id_clase = ac.id_clase
             INNER JOIN usuarios a ON a.id_usuario = :alumno AND a.id_grupo = c.id_grupo AND a.id_rol = 3
             WHERE ac.id_anuncio_clase = :aviso
               AND (ac.alcance = 'grupo'
                    OR EXISTS (SELECT 1 FROM anuncios_clase_destinatarios d
                                WHERE d.id_anuncio_clase = ac.id_anuncio_clase AND d.id_alumno = :alumno_dest))
             LIMIT 1"
        );
        $stmt->execute([':alumno' => (int)$id_alumno, ':aviso' => (int)$id_anuncio, ':alumno_dest' => (int)$id_alumno]);
        return (bool)$stmt->fetchColumn();
    }

    // Avisos de UNA clase tal como los ve UN alumno (pantalla de la materia del alumno).
    // - Avisos "para el grupo": los ve todo el grupo.
    // - Avisos "para alumnos": SOLO los alumnos elegidos (anuncios_clase_destinatarios).
    // - El alumno debe pertenecer al grupo de la clase; si no, no ve nada.
    // Misma forma de fila que obtenerAnuncios() para no tocar las vistas.
    public function obtenerAnunciosDeClaseParaAlumno($id_clase, $id_alumno) {
        try {
            $extra = $this->soportaArchivosEnAvisos()
                ? ", ac.archivo, ac.archivo_nombre, ac.archivo_tamano, ac.es_material"
                : "";
            $sql = "SELECT ac.id_anuncio_clase AS id, ac.titulo, ac.mensaje AS descripcion,
                           ac.fecha_publicacion, 'anuncio' AS tipo, ac.alcance $extra
                    FROM anuncios_clase ac
                    INNER JOIN clases c ON c.id_clase = ac.id_clase
                    INNER JOIN usuarios a ON a.id_usuario = :alumno AND a.id_grupo = c.id_grupo
                    WHERE ac.id_clase = :clase
                      AND (ac.alcance = 'grupo'
                           OR EXISTS (SELECT 1 FROM anuncios_clase_destinatarios d
                                       WHERE d.id_anuncio_clase = ac.id_anuncio_clase
                                         AND d.id_alumno = :alumno_dest))
                    ORDER BY ac.fecha_publicacion DESC";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':alumno'      => (int)$id_alumno,
                ':clase'       => (int)$id_clase,
                ':alumno_dest' => (int)$id_alumno
            ]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            // Respaldo: si aún no existe la migración de alcance, todos son de grupo
            error_log('Clase::obtenerAnunciosDeClaseParaAlumno (respaldo) -> ' . $e->getMessage());
            $sql = "SELECT ac.id_anuncio_clase AS id, ac.titulo, ac.mensaje AS descripcion,
                           ac.fecha_publicacion, 'anuncio' AS tipo, 'grupo' AS alcance
                    FROM anuncios_clase ac
                    INNER JOIN clases c ON c.id_clase = ac.id_clase
                    INNER JOIN usuarios a ON a.id_usuario = :alumno AND a.id_grupo = c.id_grupo
                    WHERE ac.id_clase = :clase
                    ORDER BY ac.fecha_publicacion DESC";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':alumno' => (int)$id_alumno, ':clase' => (int)$id_clase]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }

    // Avisos que ve UN alumno de TODAS sus clases: los de grupo + los dirigidos a él.
    // (Para alumnos/anuncios.php.)
    public function obtenerAnunciosAlumno($id_alumno, $limite = 50) {
        $extra = $this->soportaArchivosEnAvisos()
            ? ", ac.archivo, ac.archivo_nombre, ac.archivo_tamano, ac.es_material"
            : "";
        $sql = "SELECT ac.id_anuncio_clase AS id, ac.titulo, ac.mensaje, ac.fecha_publicacion, ac.alcance,
                       m.nombre_materia, c.icono, c.color,
                       p.nombre AS profesor_nombre, p.apellido_paterno AS profesor_apellido $extra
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

    // ---------- CONTROL DE "VISTO" ----------

    // Marca como vistos los avisos que el alumno tiene en pantalla. Solo se llama con ids
    // que salieron de las consultas de arriba (ya filtradas por alumno). Nunca rompe la página.
    public function marcarAnunciosVistos(array $ids_anuncios, $id_alumno) {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids_anuncios))));
        if (empty($ids) || !$this->soportaArchivosEnAvisos()) return false;
        try {
            $this->conn->beginTransaction();
            $stmt = $this->conn->prepare(
                "INSERT IGNORE INTO anuncios_clase_vistos (id_anuncio_clase, id_alumno) VALUES (:a, :al)"
            );
            foreach ($ids as $id) {
                $stmt->execute([':a' => $id, ':al' => (int)$id_alumno]);
            }
            $this->conn->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) $this->conn->rollBack();
            error_log('Clase::marcarAnunciosVistos -> ' . $e->getMessage());
            return false;
        }
    }

    // Registra que el alumno abrió/descargó el archivo del aviso (también cuenta como visto).
    public function marcarDescargaAnuncio($id_anuncio, $id_alumno) {
        if (!$this->soportaArchivosEnAvisos()) return false;
        try {
            $stmt = $this->conn->prepare(
                "INSERT INTO anuncios_clase_vistos (id_anuncio_clase, id_alumno, fecha_visto, fecha_descarga)
                 VALUES (:a, :al, NOW(), NOW())
                 ON DUPLICATE KEY UPDATE fecha_descarga = COALESCE(fecha_descarga, NOW())"
            );
            return $stmt->execute([':a' => (int)$id_anuncio, ':al' => (int)$id_alumno]);
        } catch (Throwable $e) {
            error_log('Clase::marcarDescargaAnuncio -> ' . $e->getMessage());
            return false;
        }
    }

    // Para el profesor: todos los destinatarios del aviso y si ya lo vieron (primero los que NO).
    public function obtenerVistosAnuncio($id_anuncio, $id_clase) {
        if (!$this->soportaArchivosEnAvisos()) return [];
        $stmt = $this->conn->prepare(
            "SELECT u.id_usuario, u.nombre, u.apellido_paterno, u.apellido_materno,
                    v.fecha_visto, v.fecha_descarga
             FROM anuncios_clase ac
             INNER JOIN clases c ON c.id_clase = ac.id_clase
             INNER JOIN usuarios u ON u.id_grupo = c.id_grupo AND u.id_rol = 3
             LEFT JOIN anuncios_clase_vistos v
                    ON v.id_anuncio_clase = ac.id_anuncio_clase AND v.id_alumno = u.id_usuario
             WHERE ac.id_anuncio_clase = :a AND ac.id_clase = :c
               AND (ac.alcance = 'grupo'
                    OR EXISTS (SELECT 1 FROM anuncios_clase_destinatarios d
                                WHERE d.id_anuncio_clase = ac.id_anuncio_clase AND d.id_alumno = u.id_usuario))
             ORDER BY (v.fecha_visto IS NULL) DESC, u.apellido_paterno, u.apellido_materno, u.nombre"
        );
        $stmt->execute([':a' => (int)$id_anuncio, ':c' => (int)$id_clase]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}


?>
