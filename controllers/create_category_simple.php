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
$description = $input['description'] ?? '';
$tournament_id = $input['tournament_id'] ?? '';

if (empty($name) || empty($description) || empty($tournament_id)) {
    echo json_encode(['success' => false, 'message' => 'Todos los campos son requeridos']);
    exit();
}

try {
    // Primero crear una versión temporal del torneo para asociar la categoría
    $version_sql = "INSERT INTO tournament_versions (tournament_id, format_type, name, points_winner, points_draw, points_loss, points_walkover) 
                    VALUES (?, 'Liga', ?, 3, 1, 0, 0)";
    $version_stmt = $con->prepare($version_sql);
    $version_name = $name . " - Versión Principal";
    $version_stmt->bind_param("is", $tournament_id, $version_name);
    
    if (!$version_stmt->execute()) {
        throw new Exception('Error al crear la versión del torneo');
    }
    
    $version_id = $con->insert_id;
    
    // Ahora crear la categoría asociada a esta versión
    $category_sql = "INSERT INTO tournament_categories (tournament_version_id, name, description) VALUES (?, ?, ?)";
    $category_stmt = $con->prepare($category_sql);
    $category_stmt->bind_param("iss", $version_id, $name, $description);
    
    if (!$category_stmt->execute()) {
        throw new Exception('Error al crear la categoría');
    }
    
    echo json_encode([
        'success' => true, 
        'message' => 'Categoría creada exitosamente',
        'category_id' => $con->insert_id,
        'version_id' => $version_id
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>