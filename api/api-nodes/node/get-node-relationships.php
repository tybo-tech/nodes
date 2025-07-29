<?php
require_once '../../config/Database.php';
require_once '../../config/headers.php';
require_once '../../services/NodeSaver.php';
require_once '../../services/RelationshipResolver.php';

/**
 * MODERN REPLACEMENT for legacy get-all-related.php
 * 
 * This endpoint returns relationships using the new OOP system with hydration.
 * Unlike the old system that required a separate relationship table,
 * this uses the JSON-based approach with automatic hydration.
 */

$database = new Database();
$db = $database->connect();

try {
    $nodeId = $_GET['nodeId'] ?? null;
    $includeReverse = $_GET['includeReverse'] ?? 'true';
    
    if (!$nodeId) {
        throw new Exception("Node ID is required");
    }
    
    $nodeSaver = new NodeSaver($db);
    $relationshipResolver = new RelationshipResolver($db);
    
    // Get the node with full hydration
    $node = $nodeSaver->getWithHydration($nodeId);
    
    if (!$node) {
        throw new Exception("Node with ID '{$nodeId}' not found");
    }
    
    $relationships = [];
    
    // Extract all hydrated relationship fields
    foreach ($node['data'] as $key => $value) {
        if (strpos($key, '__') === 0) {
            // This is a hydrated relationship field
            $originalFieldKey = substr($key, 2); // Remove __ prefix
            
            $relationships[] = [
                'field_key' => $originalFieldKey,
                'field_label' => $originalFieldKey, // You could enhance this with actual field labels
                'related_data' => $value,
                'relationship_type' => 'outgoing',
                'is_multiple' => is_array($value)
            ];
        }
    }
    
    // Optionally include reverse relationships (nodes that reference this node)
    if ($includeReverse === 'true') {
        // This would require implementing reverse lookup functionality
        // For now, we'll include a placeholder
        $relationships[] = [
            'field_key' => 'reverse_references',
            'field_label' => 'Referenced By',
            'related_data' => [], // Would need to implement reverse lookup
            'relationship_type' => 'incoming',
            'is_multiple' => true,
            'note' => 'Reverse relationship lookup not yet implemented in this endpoint'
        ];
    }
    
    echo json_encode([
        'success' => true,
        'node_id' => $nodeId,
        'node_data' => $node,
        'relationships' => $relationships,
        'relationship_count' => count($relationships),
        'system' => 'OOP with JSON-based relationships and hydration'
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
