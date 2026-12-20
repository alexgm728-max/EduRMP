<?php
require_once __DIR__ . '/../config/seguridad.php';
// controller/NotificacionesController.php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/funciones.php';

header('Content-Type: application/json');

// Si no hay sesión, devolvemos array vacío
if (!isset($_SESSION['id_usuario'])) {
    echo json_encode(['status' => 'success', 'data' => []]);
    exit();
}

$id_usuario = $_SESSION['id_usuario'];
$rol = $_SESSION['id_rol'];

$db = new Database();
$conn = $db->getConnection();
$notificaciones = [];

// Función para textos amigables (Hace 5 min, Hace 2 días...)
function formatearFechaRelativa($fecha) {
    if (!$fecha) return "Reciente";
    
    $time = strtotime($fecha);
    $now = time();
    $diff = $now - $time;

    if ($diff < 60) return "Hace un momento";
    if ($diff < 3600) return "Hace " . floor($diff / 60) . " min";
    if ($diff < 86400) return "Hace " . floor($diff / 3600) . " h";
    if ($diff < 604800) return "Hace " . floor($diff / 86400) . " días";
    return date('d/m/Y', $time);
}

try {
    // ==========================================
    // ROL ALUMNO (3)
    // ==========================================
    if ($rol == 3) {
        // 1. TAREAS (Usamos fecha_asignacion como indicaste)
        // Traemos las últimas 5 tareas creadas/asignadas
        $sql = "SELECT t.id_tarea, t.titulo, m.nombre_materia, t.fecha_asignacion
                FROM tareas t
                INNER JOIN clases c ON t.id_clase = c.id_clase
                INNER JOIN materias m ON c.id_materia = m.id_materia
                INNER JOIN usuarios u ON c.id_grupo = u.id_grupo
                WHERE u.id_usuario = :id 
                ORDER BY t.fecha_asignacion DESC LIMIT 5";
        
        $tareas = [];
        if (Funciones::TAREAS_ALUMNOS) { // apagado en config/funciones.php: el alumno ya no recibe avisos de tareas
            $stmt = $conn->prepare($sql);
            $stmt->execute([':id' => $id_usuario]);
            $tareas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        foreach ($tareas as $t) {
            $notificaciones[] = [
                'id' => 'tarea_' . $t['id_tarea'],
                'titulo' => 'Nueva Tarea: ' . $t['titulo'],
                'texto' => $t['nombre_materia'],
                'fecha_raw' => $t['fecha_asignacion'], // Para ordenar el array final
                'fecha_texto' => formatearFechaRelativa($t['fecha_asignacion']), // Texto visual
                'icono' => 'fa-book',
                'color' => 'primary',
                'url' => 'tareas.php' 
            ];
        }

        // 2. ANUNCIOS DE CLASE (Usamos fecha_publicacion)
        // Los avisos "para todo el grupo" + los dirigidos a ESTE alumno.
        // Un aviso para alumnos específicos NO debe notificar a los demás compañeros del grupo.
        $sql2 = "SELECT a.id_anuncio_clase, a.titulo, a.alcance, m.nombre_materia, a.fecha_publicacion
                 FROM anuncios_clase a
                 INNER JOIN clases c ON a.id_clase = c.id_clase
                 INNER JOIN materias m ON c.id_materia = m.id_materia
                 INNER JOIN usuarios u ON c.id_grupo = u.id_grupo
                 WHERE u.id_usuario = :id
                   AND a.fecha_publicacion >= (NOW() - INTERVAL 30 DAY)
                   AND (a.alcance = 'grupo'
                        OR EXISTS (SELECT 1 FROM anuncios_clase_destinatarios d
                                    WHERE d.id_anuncio_clase = a.id_anuncio_clase AND d.id_alumno = :id_dest))
                 ORDER BY a.fecha_publicacion DESC LIMIT 5";

        try {
            $stmt2 = $conn->prepare($sql2);
            $stmt2->execute([':id' => $id_usuario, ':id_dest' => $id_usuario]);
        } catch (Exception $e) {
            // Respaldo: si aún no se corrió la migración de anuncios, todos los avisos son de grupo (como antes)
            $stmt2 = $conn->prepare("SELECT a.id_anuncio_clase, a.titulo, m.nombre_materia, a.fecha_publicacion
                 FROM anuncios_clase a
                 INNER JOIN clases c ON a.id_clase = c.id_clase
                 INNER JOIN materias m ON c.id_materia = m.id_materia
                 INNER JOIN usuarios u ON c.id_grupo = u.id_grupo
                 WHERE u.id_usuario = :id
                   AND a.fecha_publicacion >= (NOW() - INTERVAL 30 DAY)
                 ORDER BY a.fecha_publicacion DESC LIMIT 5");
            $stmt2->execute([':id' => $id_usuario]);
        }
        $anuncios = $stmt2->fetchAll(PDO::FETCH_ASSOC);

        foreach ($anuncios as $a) {
            $es_para_el = (($a['alcance'] ?? 'grupo') === 'alumnos');
            $notificaciones[] = [
                'id' => 'anuncio_' . $a['id_anuncio_clase'],
                'titulo' => 'Aviso: ' . $a['titulo'],
                'texto' => $a['nombre_materia'] . ($es_para_el ? ' • Para ti' : ''),
                'fecha_raw' => $a['fecha_publicacion'],
                'fecha_texto' => formatearFechaRelativa($a['fecha_publicacion']),
                'icono' => 'fa-bullhorn',
                'color' => 'info',
                'url' => 'anuncios.php'
            ];
        }
    }

    // ==========================================
    // ROL PROFESOR (2)
    // ==========================================
    else if ($rol == 2) {
        // Entregas recientes (últimas 24h)
        $sql = "SELECT t.titulo, c.id_clase, m.nombre_materia, COUNT(e.id_entrega) as total, MAX(e.fecha_entrega) as ultima_fecha
                FROM entregas e
                INNER JOIN tareas t ON e.id_tarea = t.id_tarea
                INNER JOIN clases c ON t.id_clase = c.id_clase
                INNER JOIN materias m ON c.id_materia = m.id_materia
                WHERE c.id_profesor = :id
                AND e.fecha_entrega >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                GROUP BY t.id_tarea
                ORDER BY ultima_fecha DESC";

        $stmt = $conn->prepare($sql);
        $stmt->execute([':id' => $id_usuario]);
        $entregas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($entregas as $e) {
            $notificaciones[] = [
                'id' => 'entregas_' . md5($e['titulo'] . $e['ultima_fecha']),
                'titulo' => $e['total'] . ' Nuevas entregas',
                'texto' => $e['titulo'] . ' (' . $e['nombre_materia'] . ')',
                'fecha_raw' => $e['ultima_fecha'],
                'fecha_texto' => formatearFechaRelativa($e['ultima_fecha']),
                'icono' => 'fa-file-arrow-up',
                'color' => 'success',
                'url' => 'grupo_detalle.php?id=' . $e['id_clase'] 
            ];
        }
    }

    // Ordenar todo el conjunto por fecha descendente (lo más nuevo arriba)
    usort($notificaciones, function($a, $b) {
        // Usamos strtotime para comparar las fechas reales
        return strtotime($b['fecha_raw']) - strtotime($a['fecha_raw']);
    });

    echo json_encode(['status' => 'success', 'data' => $notificaciones]);

} catch (Exception $e) {
    // En caso de error, devolvemos array vacío para no romper el JS
    echo json_encode(['status' => 'success', 'data' => []]);
}
?>