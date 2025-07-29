<?php
require_once '../../config/Database.php';
require_once '../../config/headers.php';
require_once '../../services/NodeSaver.php';
require_once '../../services/CollectionResolver.php';

$database = new Database();
$db = $database->connect();

$data = json_decode(file_get_contents("php://input"));

if (!$data || !isset($data->collectionId) || !isset($data->fieldKey) || !isset($data->reverseField)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Collection ID, field key, and reverse field are required'
    ]);
    exit;
}

try {
    $nodeSaver = new NodeSaver($db);
    $collectionResolver = new CollectionResolver($db);
    
    $collectionId = $data->collectionId;
    $fieldKey = $data->fieldKey;
    $reverseField = $data->reverseField;
    
    // Get current collection schema
    $collection = $nodeSaver->getRaw($collectionId);
    if (!$collection || $collection['type'] !== 'collection') {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Collection not found'
        ]);
        exit;
    }
    
    $schema = $collection['data'];
    
    // Find and update the field
    $fieldFound = false;
    foreach ($schema['fields'] as &$field) {
        if ($field['key'] === $fieldKey) {
            $field['reverseField'] = $reverseField;
            $fieldFound = true;
            break;
        }
    }
    
    if (!$fieldFound) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Field not found in collection'
        ]);
        exit;
    }
    
    // Update the collection
    $result = $nodeSaver->update($collectionId, $schema);
    
    echo json_encode([
        'success' => true,
        'message' => 'Reverse field configuration updated',
        'data' => $result
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
