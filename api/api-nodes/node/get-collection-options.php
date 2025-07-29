<?php
require_once '../../config/Database.php';
require_once '../../config/headers.php';
require_once '../../services/NodeSaver.php';
require_once '../../services/CollectionResolver.php';

$database = new Database();
$db = $database->connect();

// Get collection ID from query parameter
$collectionId = isset($_GET['collectionId']) ? intval($_GET['collectionId']) : 0;
$labelField = isset($_GET['labelField']) ? $_GET['labelField'] : 'name';

if ($collectionId <= 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Collection ID is required'
    ]);
    exit;
}

try {
    $collectionResolver = new CollectionResolver($db);
    $nodeSaver = new NodeSaver($db);
    
    // Validate collection exists
    if (!$collectionResolver->collectionExists($collectionId)) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Collection not found'
        ]);
        exit;
    }

    // Get all records for this collection with hydration
    $records = $nodeSaver->searchWithHydration((string) $collectionId);
    $options = [];
    
    foreach ($records as $record) {
        $recordData = $record['data'];
        
        if ($recordData) {
            $option = [
                'value' => $record['id'], // Always use ID as value
                'label' => $recordData[$labelField] ?? "Record {$record['id']}"
            ];
            
            // Only add if we have both value and label
            if (!empty($option['value']) && !empty($option['label'])) {
                $options[] = $option;
            }
        }
    }
    
    // Return the options
    echo json_encode([
        'success' => true,
        'data' => $options,
        'meta' => [
            'collectionId' => $collectionId,
            'totalRecords' => count($records),
            'totalOptions' => count($options),
            'labelField' => $labelField
        ]
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
