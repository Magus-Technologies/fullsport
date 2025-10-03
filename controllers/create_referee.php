<?php
session_start();
require_once "../config/connection.php";

header('Content-Type: application/json');

if (!isset($_SESSION['email'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Obtener y validar los datos
        $name = trim($_POST['refereeName'] ?? '');
        $email = trim($_POST['refereeEmail'] ?? '');
        $phone = trim($_POST['refereePhone'] ?? '');

        // Validaciones
        if (empty($name) || empty($email) || empty($phone)) {
            throw new Exception('Todos los campos son obligatorios');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('El correo electrónico no es válido');
        }

        // Verificar si el email ya existe
        $stmt = $con->prepare("SELECT id FROM referees WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            throw new Exception('El correo electrónico ya está registrado');
        }

        // Insertar el árbitro
        $stmt = $con->prepare("INSERT INTO referees (full_name, email, phone) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $email, $phone);

        if (!$stmt->execute()) {
            throw new Exception('Error al insertar en la base de datos: ' . $stmt->error);
        }

        echo json_encode([
            'success' => true, 
            'message' => 'Árbitro creado exitosamente',
            'referee_id' => $stmt->insert_id
        ]);

    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }

    if (isset($stmt)) {
        $stmt->close();
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
}
