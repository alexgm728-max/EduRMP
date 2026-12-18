<?php
// models/Material.php
/**
 * Material
 * Material de consulta de una clase. Reúne en una sola lista tres orígenes:
 *   1) 'material' -> lo que el profesor sube/pega directamente (tabla materiales_clase): archivos y enlaces.
 *   2) 'aviso'    -> el archivo de un aviso marcado como "material de consulta" (no se duplica el archivo).
 *   3) 'tarea'    -> los archivos adjuntos de las tareas que ya existían (se conservan, solo lectura).
 * Cada origen se consulta por separado: si falta una tabla o columna (migración pendiente),
 * los demás orígenes siguen funcionando.
 *
 * Cada fila: origen, id, id_clase, titulo, descripcion, tipo ('archivo'|'enlace'), archivo,
 * archivo_nombre, archivo_tamano, url, fecha_publicacion  (+ materia/profesor en la vista del alumno).
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/archivos.php';

class Material {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // ---------- ESCRITURA (profesor) ----------

    // Archivo: $archivo = ['ruta','nombre','tamano'] ya guardado. Enlace: $url ya validada.
    public function crear($id_clase, $titulo, $descripcion, $tipo, $archivo = null, $url = null) {
        $stmt = $this->conn->prepare(
            "INSERT INTO materiales_clase (id_clase, titulo, descripcion, tipo, archivo, archivo_nombre, archivo_tamano, url)
             VALUES (:c, :t, :d, :tipo, :ar, :arn, :art, :u)"
        );
        return $stmt->execute([
            ':c' => (int)$id_clase, ':t' => $titulo, ':d' => $descripcion, ':tipo' => $tipo,
            ':ar' => $archivo['ruta'] ?? null, ':arn' => $archivo['nombre'] ?? null,
            ':art' => $archivo['tamano'] ?? null, ':u' => $url,
        ]);
    }

    // Borra un material de ESA clase y su archivo del disco (si era archivo subido con este sistema).
    public function eliminar($id_material, $id_clase) {
        $q = $this->conn->prepare("SELECT archivo FROM materiales_clase WHERE id_material = :m AND id_clase = :c");
        $q->execute([':m' => (int)$id_material, ':c' => (int)$id_clase]);
        $archivo = $q->fetchColumn() ?: null;

        $stmt = $this->conn->prepare("DELETE FROM materiales_clase WHERE id_material = :m AND id_clase = :c");
        $stmt->execute([':m' => (int)$id_material, ':c' => (int)$id_clase]);
        $borrado = $stmt->rowCount() > 0;
        if ($borrado && $archivo) {
            Archivos::eliminar($archivo);
        }
        return $borrado;
    }

    public function obtenerPorId($id_material) {
        try {
            $stmt = $this->conn->prepare(
                "SELECT m.*, c.id_grupo, c.id_profesor FROM materiales_clase m
                 INNER JOIN clases c ON c.id_clase = m.id_clase WHERE m.id_material = :m"
            );
            $stmt->execute([':m' => (int)$id_material]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    // Tarea vieja (para descargar su adjunto): id_tarea => ruta + clase/grupo/profesor.
    public function obtenerTareaPorId($id_tarea) {
        try {
            $stmt = $this->conn->prepare(
                "SELECT t.id_tarea, t.id_clase, t.archivo_adjunto, c.id_grupo, c.id_profesor
                 FROM tareas t INNER JOIN clases c ON c.id_clase = t.id_clase WHERE t.id_tarea = :t"
            );
            $stmt->execute([':t' => (int)$id_tarea]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    // ---------- LECTURA ----------

    // Todo el material de UNA clase (vista del profesor).
    public function listarPorClase($id_clase) {
        return $this->reunir((int)$id_clase, null);
    }

    // Todo el material que ve UN alumno: de las clases de su grupo (o solo de una clase si se pide).
    public function listarParaAlumno($id_alumno, $id_clase = null) {
        $stmt = $this->conn->prepare(
            "SELECT c.id_clase FROM clases c
             INNER JOIN usuarios a ON a.id_usuario = :al AND a.id_grupo = c.id_grupo AND a.id_rol = 3"
        );
        $stmt->execute([':al' => (int)$id_alumno]);
        $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        if ($id_clase !== null) {
            $ids = in_array((int)$id_clase, $ids, true) ? [(int)$id_clase] : [];
        }
        $todo = [];
        foreach ($ids as $id) {
            $todo = array_merge($todo, $this->reunir($id, true));
        }
        usort($todo, function ($a, $b) {
            return strtotime($b['fecha_publicacion']) - strtotime($a['fecha_publicacion']);
        });
        return $todo;
    }

    // Une los tres orígenes de una clase. $paraAlumno = true agrega materia/profesor/icono/color.
    private function reunir($id_clase, $paraAlumno) {
        $lista = [];
        $info = "m2.nombre_materia, c.icono, c.color, p.nombre AS profesor_nombre, p.apellido_paterno AS profesor_apellido";
        $joins = "INNER JOIN clases c ON c.id_clase = %s
                  INNER JOIN materias m2 ON m2.id_materia = c.id_materia
                  INNER JOIN usuarios p ON p.id_usuario = c.id_profesor";
        $extra = $paraAlumno ? ", $info" : "";

        // 1) Material propio
        try {
            $sql = "SELECT 'material' AS origen, mc.id_material AS id, mc.id_clase, mc.titulo, mc.descripcion,
                           mc.tipo, mc.archivo, mc.archivo_nombre, mc.archivo_tamano, mc.url, mc.fecha_publicacion $extra
                    FROM materiales_clase mc " . ($paraAlumno ? sprintf($joins, 'mc.id_clase') : '') . "
                    WHERE mc.id_clase = :c";
            $st = $this->conn->prepare($sql);
            $st->execute([':c' => $id_clase]);
            $lista = array_merge($lista, $st->fetchAll(PDO::FETCH_ASSOC));
        } catch (Throwable $e) {
            error_log('Material::reunir (materiales) -> ' . $e->getMessage());
        }

        // 2) Archivos de avisos marcados como material (solo avisos de todo el grupo)
        try {
            $sql = "SELECT 'aviso' AS origen, ac.id_anuncio_clase AS id, ac.id_clase, ac.titulo, ac.mensaje AS descripcion,
                           'archivo' AS tipo, ac.archivo, ac.archivo_nombre, ac.archivo_tamano, NULL AS url,
                           ac.fecha_publicacion $extra
                    FROM anuncios_clase ac " . ($paraAlumno ? sprintf($joins, 'ac.id_clase') : '') . "
                    WHERE ac.id_clase = :c AND ac.es_material = 1 AND ac.alcance = 'grupo'
                      AND ac.archivo IS NOT NULL AND ac.archivo <> ''";
            $st = $this->conn->prepare($sql);
            $st->execute([':c' => $id_clase]);
            $lista = array_merge($lista, $st->fetchAll(PDO::FETCH_ASSOC));
        } catch (Throwable $e) {
            error_log('Material::reunir (avisos) -> ' . $e->getMessage());
        }

        // 3) Adjuntos de las tareas que ya existían (se conservan tal cual)
        try {
            $sql = "SELECT 'tarea' AS origen, t.id_tarea AS id, t.id_clase, t.titulo, t.descripcion,
                           'archivo' AS tipo, t.archivo_adjunto AS archivo, NULL AS archivo_nombre,
                           NULL AS archivo_tamano, NULL AS url, t.fecha_asignacion AS fecha_publicacion $extra
                    FROM tareas t " . ($paraAlumno ? sprintf($joins, 't.id_clase') : '') . "
                    WHERE t.id_clase = :c AND t.archivo_adjunto IS NOT NULL AND t.archivo_adjunto <> ''";
            $st = $this->conn->prepare($sql);
            $st->execute([':c' => $id_clase]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $fila) {
                if (Archivos::rutaAbsoluta($fila['archivo']) !== null) $lista[] = $fila; // omite archivos que ya no existen
            }
        } catch (Throwable $e) {
            error_log('Material::reunir (tareas) -> ' . $e->getMessage());
        }

        // Si una tarea ya se convirtió en aviso (mismo archivo en la misma clase), solo se muestra el aviso
        $archivosDeAvisos = [];
        foreach ($lista as $f) {
            if ($f['origen'] === 'aviso' && !empty($f['archivo'])) $archivosDeAvisos[$f['archivo']] = true;
        }
        if ($archivosDeAvisos) {
            $lista = array_values(array_filter($lista, function ($f) use ($archivosDeAvisos) {
                return !($f['origen'] === 'tarea' && isset($archivosDeAvisos[$f['archivo']]));
            }));
        }

        // Nombre para mostrar de los archivos viejos (no guardaban el original)
        foreach ($lista as &$f) {
            if (($f['tipo'] ?? '') === 'archivo' && empty($f['archivo_nombre']) && !empty($f['archivo'])) {
                // Archivos viejos: sin nombre original guardado -> se usa el título (ej. "Dosificador T1.pdf"),
                // nunca el nombre interno con números (material_65a....pdf)
                $f['archivo_nombre'] = Archivos::nombreVisible($f['titulo'] ?? 'archivo', Archivos::extension($f['archivo']));
            }
        }
        unset($f);

        usort($lista, function ($a, $b) {
            return strtotime($b['fecha_publicacion'] ?? 'now') - strtotime($a['fecha_publicacion'] ?? 'now');
        });
        return $lista;
    }
}
