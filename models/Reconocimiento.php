<?php
// models/Reconocimiento.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/Boleta.php';

/**
 * Reconocimientos del alumno. Todo se CALCULA al vuelo (nada se guarda), salvo los personalizados
 * que otorga Dirección (tabla reconocimientos_personalizados).
 *
 * Personales:   Cuadro de honor, Promedio perfecto / Excelencia por materia, Asistencia perfecta / destacada.
 * De grupo:     1º-3er lugar de promedio, 1º-3er lugar de asistencia, Mejor promedio de una materia, Mayor mejora.
 *               (solo compiten alumnos con estado 'Activo' del mismo grupo; los empates comparten lugar)
 * Personalizado: lo escribe Dirección (Esfuerzo, Compañerismo...).
 *
 * Cada logro: clave (única, la usa el PDF), tipo, titulo, detalle, motivo (frase del diploma), materia (id_clase|null), lugar (int|null)
 * Los umbrales son constantes para ajustarlos en un solo lugar.
 * Asistencia % = (presentes + retardos) / (registros - justificadas).
 */
class Reconocimiento
{
    const UMBRAL_PROMEDIO = 9.0;        // sobresaliente
    const UMBRAL_ASISTENCIA = 95;       // %
    const MIN_REGISTROS = 5;            // asistencias mínimas para dar logro por materia
    const MIN_REGISTROS_GENERAL = 10;   // asistencias mínimas (todas las materias) para logro general / de grupo
    const PROMEDIO_MIN_PODIO = 8.0;     // para ganar lugar de promedio en el grupo
    const MIN_ALUMNOS_GRUPO = 3;        // alumnos con calificación para que haya lugares de grupo
    const MEJORA_MIN = 0.5;             // puntos que debe subir entre trimestres

    private $conn;

    public function __construct()
    {
        $this->conn = (new Database())->getConnection();
    }

    public function cicloActual()
    {
        return (new Boleta())->cicloActual();
    }

    /** Un solo logro por clave (para el PDF). null si el alumno no lo tiene. */
    public function buscar($id_alumno, $clave)
    {
        foreach ($this->obtener($id_alumno)['logros'] as $l) {
            if ($l['clave'] === $clave) return $l;
        }
        return null;
    }

    public function obtener($id_alumno)
    {
        $id_alumno = (int)$id_alumno;
        $ciclo = $this->cicloActual();
        $boleta = (new Boleta())->obtenerBoletaAlumno($id_alumno, $ciclo);

        $materias = [];
        foreach ($boleta as $f) {
            $materias[(int)$f['id_clase']] = [
                'materia' => $f['materia'], 'icono' => $f['icono'], 'color' => $f['color'],
                'promedio' => is_numeric($f['promedio']) ? (float)$f['promedio'] : null,
                'asistencia' => null, 'registros' => 0,
            ];
        }

        $tot_ok = 0; $tot_base = 0; $tot_reg = 0;
        try {
            $st = $this->conn->prepare(
                "SELECT id_clase, SUM(estado IN ('Presente','Retardo')) AS ok, SUM(estado <> 'Justificado') AS base, COUNT(*) AS registros
                 FROM asistencias WHERE id_alumno = :a GROUP BY id_clase"
            );
            $st->execute([':a' => $id_alumno]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $id = (int)$r['id_clase'];
                if (!isset($materias[$id])) continue;
                $materias[$id]['registros'] = (int)$r['registros'];
                if ((int)$r['base'] > 0) {
                    $materias[$id]['asistencia'] = (int)round(((int)$r['ok'] / (int)$r['base']) * 100);
                    $tot_ok += (int)$r['ok']; $tot_base += (int)$r['base']; $tot_reg += (int)$r['registros'];
                }
            }
        } catch (Throwable $e) {
            error_log('Reconocimiento (asistencias): ' . $e->getMessage());
        }

        $proms = array_filter(array_column($materias, 'promedio'), function ($p) { return $p !== null; });
        $general = [
            'promedio' => $proms ? round(array_sum($proms) / count($proms), 1) : null,
            'asistencia' => $tot_reg >= self::MIN_REGISTROS_GENERAL && $tot_base > 0 ? (int)round(($tot_ok / $tot_base) * 100) : null,
        ];

        $L = [];
        $add = function ($clave, $tipo, $titulo, $detalle, $motivo, $materia = null, $lugar = null) use (&$L) {
            $L[] = compact('clave', 'tipo', 'titulo', 'detalle', 'motivo', 'materia', 'lugar');
        };

        // --- Personales ---
        if ($general['promedio'] !== null && $general['promedio'] >= self::UMBRAL_PROMEDIO) {
            $add('honor', 'honor', 'Cuadro de honor', 'Promedio general ' . number_format($general['promedio'], 1),
                'haber obtenido un promedio general sobresaliente de ' . number_format($general['promedio'], 1) . ' en el ciclo escolar ' . $ciclo);
        }
        if ($general['asistencia'] !== null && $general['asistencia'] >= 100) {
            $add('asistencia_perfecta', 'asistencia', 'Asistencia perfecta', '100% de asistencia en todas tus materias',
                'haber mantenido una asistencia perfecta del 100% en el ciclo escolar ' . $ciclo);
        } elseif ($general['asistencia'] !== null && $general['asistencia'] >= self::UMBRAL_ASISTENCIA) {
            $add('asistencia_general', 'asistencia', 'Asistencia destacada', $general['asistencia'] . '% de asistencia en todas tus materias',
                'haber mantenido una asistencia destacada del ' . $general['asistencia'] . '% en el ciclo escolar ' . $ciclo);
        }
        foreach ($materias as $id => $m) {
            if ($m['promedio'] !== null && $m['promedio'] >= 10.0) {
                $add("perfecto:$id", 'perfecto', 'Promedio perfecto', '10.0 en ' . $m['materia'],
                    'haber obtenido un promedio perfecto de 10.0 en la asignatura de ' . $m['materia'], $id);
            } elseif ($m['promedio'] !== null && $m['promedio'] >= self::UMBRAL_PROMEDIO) {
                $add("excelencia:$id", 'excelencia', 'Excelencia académica', number_format($m['promedio'], 1) . ' en ' . $m['materia'],
                    'haber obtenido un promedio sobresaliente de ' . number_format($m['promedio'], 1) . ' en la asignatura de ' . $m['materia'], $id);
            }
            if ($m['asistencia'] !== null && $m['registros'] >= self::MIN_REGISTROS && $m['asistencia'] >= self::UMBRAL_ASISTENCIA) {
                $add("asistencia:$id", 'asistencia', 'Asistencia destacada', $m['asistencia'] . '% en ' . $m['materia'],
                    'haber mantenido una asistencia del ' . $m['asistencia'] . '% en la asignatura de ' . $m['materia'], $id);
            }
        }

        // --- De grupo ---
        try {
            foreach ($this->logrosDeGrupo($id_alumno, $ciclo) as $g) {
                $add($g['clave'], $g['tipo'], $g['titulo'], $g['detalle'], $g['motivo'], $g['materia'] ?? null, $g['lugar'] ?? null);
            }
        } catch (Throwable $e) {
            error_log('Reconocimiento (grupo): ' . $e->getMessage());
        }

        // --- Personalizados (Dirección) ---
        foreach ($this->personalizados($id_alumno) as $p) {
            $add('personal:' . $p['id_reconocimiento'], 'personal', $p['titulo'], $p['motivo'], $p['motivo']);
        }

        return ['materias' => $materias, 'general' => $general, 'logros' => $L, 'ciclo' => $ciclo];
    }

    // ---------- Personalizados ----------

    public function personalizados($id_alumno)
    {
        try {
            $st = $this->conn->prepare("SELECT * FROM reconocimientos_personalizados WHERE id_alumno = :a ORDER BY fecha DESC");
            $st->execute([':a' => (int)$id_alumno]);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return []; // migración pendiente
        }
    }

    public function crearPersonalizado(array $ids_alumnos, $titulo, $motivo, $id_otorgante)
    {
        $ciclo = $this->cicloActual();
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids_alumnos))));
        if (!$ids) return 0;
        $ok = $this->conn->prepare("SELECT 1 FROM usuarios WHERE id_usuario = :a AND id_rol = 3");
        $ins = $this->conn->prepare(
            "INSERT INTO reconocimientos_personalizados (id_alumno, titulo, motivo, otorgado_por, ciclo_escolar) VALUES (:a, :t, :m, :o, :c)"
        );
        $n = 0;
        $this->conn->beginTransaction();
        try {
            foreach ($ids as $id) {
                $ok->execute([':a' => $id]);
                if (!$ok->fetchColumn()) continue; // solo alumnos
                $ins->execute([':a' => $id, ':t' => $titulo, ':m' => $motivo, ':o' => (int)$id_otorgante, ':c' => $ciclo]);
                $n++;
            }
            $this->conn->commit();
        } catch (Throwable $e) {
            $this->conn->rollBack();
            throw $e;
        }
        return $n;
    }

    public function eliminarPersonalizado($id)
    {
        $st = $this->conn->prepare("DELETE FROM reconocimientos_personalizados WHERE id_reconocimiento = :i");
        $st->execute([':i' => (int)$id]);
        return $st->rowCount() > 0;
    }

    public function listarPersonalizados($id_grupo = null)
    {
        $sql = "SELECT r.*, u.nombre, u.apellido_paterno, u.apellido_materno, g.nombre_grupo
                FROM reconocimientos_personalizados r
                INNER JOIN usuarios u ON u.id_usuario = r.id_alumno
                LEFT JOIN grupos g ON g.id_grupo = u.id_grupo"
             . ($id_grupo ? " WHERE u.id_grupo = :g" : "") . " ORDER BY r.fecha DESC LIMIT 300";
        $st = $this->conn->prepare($sql);
        $st->execute($id_grupo ? [':g' => (int)$id_grupo] : []);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    // ---------- Comparación con el grupo ----------

    /** Lugares (empates comparten lugar) de los valores [id => valor], mayor = mejor. Solo devuelve hasta el 3er lugar. */
    private static function podio(array $valores)
    {
        arsort($valores);
        $lugares = []; $lugar = 0; $i = 0; $prev = null;
        foreach ($valores as $id => $v) {
            $i++;
            if ($prev === null || $v < $prev) { $lugar = $i; $prev = $v; }
            if ($lugar > 3) break;
            $lugares[$id] = $lugar;
        }
        return $lugares;
    }

    private static function ordinal($n)
    {
        return [1 => '1er', 2 => '2do', 3 => '3er'][$n] ?? ($n . 'º');
    }

    private function logrosDeGrupo($id_alumno, $ciclo)
    {
        $st = $this->conn->prepare("SELECT id_grupo FROM usuarios WHERE id_usuario = :a AND id_rol = 3");
        $st->execute([':a' => $id_alumno]);
        $id_grupo = (int)$st->fetchColumn();
        if (!$id_grupo) return [];

        $st = $this->conn->prepare("SELECT nombre_grupo FROM grupos WHERE id_grupo = :g");
        $st->execute([':g' => $id_grupo]);
        $nombre_grupo = (string)$st->fetchColumn();

        // Alumnos activos del grupo (competidores)
        $st = $this->conn->prepare("SELECT id_usuario FROM usuarios WHERE id_grupo = :g AND id_rol = 3 AND estado_inscripcion = 'Activo'");
        $st->execute([':g' => $id_grupo]);
        $activos = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
        if (!in_array($id_alumno, $activos, true)) return [];

        // Calificaciones: [alumno][clase][trimestre] = calif
        $st = $this->conn->prepare(
            "SELECT cb.id_alumno, cb.id_clase, cb.trimestre, cb.calificacion, m.nombre_materia
             FROM calificaciones_boleta cb
             INNER JOIN clases c ON c.id_clase = cb.id_clase AND c.id_grupo = :g
             INNER JOIN materias m ON m.id_materia = c.id_materia
             WHERE cb.ciclo_escolar = :ciclo"
        );
        $st->execute([':g' => $id_grupo, ':ciclo' => $ciclo]);
        $cal = []; $nombres = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $a = (int)$r['id_alumno'];
            if (!in_array($a, $activos, true)) continue;
            $cal[$a][(int)$r['id_clase']][(int)$r['trimestre']] = (float)$r['calificacion'];
            $nombres[(int)$r['id_clase']] = $r['nombre_materia'];
        }

        $prom = []; $porMateria = []; $triProm = [];
        foreach ($cal as $a => $clases) {
            $pm = [];
            foreach ($clases as $c => $tri) {
                $pm[$c] = array_sum($tri) / count($tri);
                $porMateria[$c][$a] = $pm[$c];
                foreach ($tri as $t => $v) $triProm[$a][$t][] = $v;
            }
            $prom[$a] = round(array_sum($pm) / count($pm), 2);
        }

        $out = [];

        // 1º-3er lugar de promedio
        if (count($prom) >= self::MIN_ALUMNOS_GRUPO) {
            $cand = array_filter($prom, function ($p) { return $p >= self::PROMEDIO_MIN_PODIO; });
            $pod = self::podio($cand);
            if (isset($pod[$id_alumno])) {
                $l = $pod[$id_alumno];
                $out[] = ['clave' => 'lugar_promedio', 'tipo' => 'lugar', 'lugar' => $l,
                    'titulo' => self::ordinal($l) . ' lugar de promedio', 'detalle' => 'Grupo ' . $nombre_grupo . ' · promedio ' . number_format($prom[$id_alumno], 1),
                    'motivo' => 'haber obtenido el ' . self::ordinal($l) . ' lugar de aprovechamiento del grupo ' . $nombre_grupo . ' con promedio de ' . number_format($prom[$id_alumno], 1) . ' en el ciclo escolar ' . $ciclo];
            }
        }

        // Mejor promedio por materia
        foreach ($porMateria as $c => $vals) {
            if (count($vals) < self::MIN_ALUMNOS_GRUPO || !isset($vals[$id_alumno])) continue;
            $max = max($vals);
            if ($max >= self::UMBRAL_PROMEDIO && abs($vals[$id_alumno] - $max) < 0.0001) {
                $out[] = ['clave' => "mejor_materia:$c", 'tipo' => 'mejor_materia', 'materia' => $c,
                    'titulo' => 'Mejor promedio de ' . $nombres[$c], 'detalle' => 'Grupo ' . $nombre_grupo . ' · ' . number_format($max, 1),
                    'motivo' => 'haber obtenido el mejor promedio del grupo ' . $nombre_grupo . ' en la asignatura de ' . $nombres[$c] . ' con ' . number_format($max, 1)];
            }
        }

        // Mayor mejora (promedio del último trimestre vs. el anterior con datos)
        $deltas = [];
        foreach ($triProm as $a => $tris) {
            ksort($tris);
            $ts = array_keys($tris);
            if (count($ts) < 2) continue;
            $ult = $ts[count($ts) - 1]; $ant = $ts[count($ts) - 2];
            $mu = array_sum($tris[$ult]) / count($tris[$ult]);
            $ma = array_sum($tris[$ant]) / count($tris[$ant]);
            $deltas[$a] = ['d' => round($mu - $ma, 2), 'ult' => $ult, 'ant' => $ant];
        }
        if (count($deltas) >= self::MIN_ALUMNOS_GRUPO && isset($deltas[$id_alumno])) {
            $max = max(array_column($deltas, 'd'));
            if ($max >= self::MEJORA_MIN && abs($deltas[$id_alumno]['d'] - $max) < 0.0001) {
                $d = $deltas[$id_alumno];
                $out[] = ['clave' => 'mejora', 'tipo' => 'mejora', 'titulo' => 'Mayor mejora del grupo',
                    'detalle' => '+' . number_format($d['d'], 1) . ' del ' . self::ordinal($d['ant']) . ' al ' . self::ordinal($d['ult']) . ' trimestre',
                    'motivo' => 'haber logrado la mayor mejora académica del grupo ' . $nombre_grupo . ', subiendo ' . number_format($d['d'], 1) . ' puntos su promedio entre trimestres'];
            }
        }

        // 1º-3er lugar de asistencia
        if ($activos) {
            $in = implode(',', array_map('intval', $activos));
            $st = $this->conn->prepare(
                "SELECT a.id_alumno, SUM(a.estado IN ('Presente','Retardo')) AS ok, SUM(a.estado <> 'Justificado') AS base, COUNT(*) AS reg
                 FROM asistencias a INNER JOIN clases c ON c.id_clase = a.id_clase AND c.id_grupo = :g
                 WHERE a.id_alumno IN ($in) GROUP BY a.id_alumno"
            );
            $st->execute([':g' => $id_grupo]);
            $as = [];
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                if ((int)$r['reg'] >= self::MIN_REGISTROS_GENERAL && (int)$r['base'] > 0) {
                    $as[(int)$r['id_alumno']] = round(((int)$r['ok'] / (int)$r['base']) * 100, 1);
                }
            }
            if (count($as) >= self::MIN_ALUMNOS_GRUPO) {
                $pod = self::podio(array_filter($as, function ($p) { return $p >= self::UMBRAL_ASISTENCIA; }));
                if (isset($pod[$id_alumno])) {
                    $l = $pod[$id_alumno];
                    $out[] = ['clave' => 'lugar_asistencia', 'tipo' => 'lugar', 'lugar' => $l,
                        'titulo' => self::ordinal($l) . ' lugar de asistencia', 'detalle' => 'Grupo ' . $nombre_grupo . ' · ' . round($as[$id_alumno]) . '%',
                        'motivo' => 'haber obtenido el ' . self::ordinal($l) . ' lugar de asistencia del grupo ' . $nombre_grupo . ' con ' . round($as[$id_alumno]) . '% en el ciclo escolar ' . $ciclo];
                }
            }
        }
        return $out;
    }
}
