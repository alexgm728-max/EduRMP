<?php
// buscar_cp.php
require_once '../config/db.php'; // Ajusta la ruta a tu archivo de conexión

$cp = $_GET['cp'] ?? '';

if (strlen($cp) === 5) {
    $db = new Database();
    $conn = $db->getConnection();

    // Quita el LIMIT 1 y usa fetchAll
    $stmt = $conn->prepare("SELECT colonia, municipio, estado FROM codigos_postales WHERE cp = :cp");
    $stmt->execute([':cp' => $cp]);
    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC); // Trae TODAS las coincidencias

    if ($resultados) {
        echo json_encode(['status' => 'success', 'data' => $resultados]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'CP no encontrado']);
    }
}
