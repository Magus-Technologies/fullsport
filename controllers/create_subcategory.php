<?php
session_start();
require_once "../config/connection.php";

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit();
}

if (!isset($_SESSION['email'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

$name = $input['name'] ?? '';
$format_type = $input['format_type'] ?? '';
$tournament_id = $input['tournament_id'] ?? '';
$category_id = $input['category_id'] ?? '';

if (empty($name) || empty($format_type) || empty($tournament_id)) {
    echo json_encode(['success' => false, 'message' => 'Todos los campos son requeridos']);
    exit();
}

try {
    // Crear la subcategoría como una nueva versión del torneo
    $version_sql = "INSERT INTO tournament_versions (tournament_id, format_type, name, points_winner, points_draw, points_loss, points_walkover) 
                    VALUES (?, ?, ?, 3, 1, 0, 0)";
    $version_stmt = $con->prepare($version_sql);
    $version_stmt->bind_param("iss", $tournament_id, $format_type, $name);
    
    if (!$version_stmt->execute()) {
        throw new Exception('Error al crear la subcategoría');
    }
    
    $version_id = $con->insert_id;
    
    echo json_encode([
        'success' => true, 
        'message' => 'Subcategoría creada exitosamente',
        'version_id' => $version_id
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>