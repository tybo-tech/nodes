<?php
require_once '../../config/Database.php';
require_once '../../config/headers.php';
require_once '../../services/NodeSaver.php';

$database = new Database();
$db = $database->connect();

try {
    $nodeSaver = new NodeSaver($db);
    
    echo json_encode([
        'success' => true,
        'message' => 'OOP Node System Test',
        'tests' => [
            'companies_with_hydration' => $nodeSaver->searchWithHydration('2'),
            'users_with_hydration' => $nodeSaver->searchWithHydration('4'),
            'sample_company' => $nodeSaver->getWithHydration(8),
            'sample_user' => $nodeSaver->getWithHydration(14)
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
