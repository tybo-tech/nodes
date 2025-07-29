<?php

include_once '../../config/Database.php';
include_once '../../services/NodeSaver.php';

$data = json_decode(file_get_contents("php://input"), true); // Convert to array

try {
    $database = new Database();
    $db = $database->connect();
    $nodeSaver = new NodeSaver($db);
    
    $result = $nodeSaver->create(
        $data['type'],
        $data['data'],
        $data['parentId'] ?? null
    );
    
    echo json_encode($result);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'error' => $e->getMessage()
    ]);
}
