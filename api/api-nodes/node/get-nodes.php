<?php
include_once '../../config/Database.php';
include_once '../../services/NodeSaver.php';

$data = json_decode(file_get_contents("php://input"));

$type = $_GET['type'] ?? null;
$parentId = $_GET['parentId'] ?? null;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : null;
$offset = isset($_GET['offset']) ? (int)$_GET['offset'] : null;

try {
    //connect to db
    $database = new Database();
    $db = $database->connect();

    $nodeSaver = new NodeSaver($db);

    $result = $nodeSaver->searchWithHydration($type, $parentId, $limit, $offset);

    echo json_encode($result);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'error' => $e->getMessage()
    ]);
}
