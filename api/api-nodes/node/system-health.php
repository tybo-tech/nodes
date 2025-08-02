<?php
require_once '../../config/Database.php';
require_once '../../config/headers.php';
require_once '../../services/ValidationService.php';
require_once '../../services/CollectionResolver.php';
require_once '../../services/MetaValueSyncService.php';

$database = new Database();
$db = $database->connect();

try {
    $validationService = new ValidationService($db);
    $collectionResolver = new CollectionResolver($db);
    $metaSync = new MetaValueSyncService($db);

    $action = $_GET['action'] ?? 'health';

    switch ($action) {
        case 'health':
            // System health check
            echo json_encode([
                'success' => true,
                'timestamp' => date('Y-m-d H:i:s'),
                'system_status' => 'healthy',
                'cache_stats' => $collectionResolver->getCacheStats(),
                'meta_values_stats' => $metaSync->getStatistics(),
                'database_connection' => 'active',
                'services_loaded' => [
                    'NodeSaver' => class_exists('NodeSaver'),
                    'ValidationService' => class_exists('ValidationService'),
                    'RelationshipResolver' => class_exists('RelationshipResolver'),
                    'ReverseRelationshipSync' => class_exists('ReverseRelationshipSync'),
                    'MetaValueSyncService' => class_exists('MetaValueSyncService')
                ]
            ], JSON_PRETTY_PRINT);
            break;

        case 'validate':
            // Full system validation
            $validation = $validationService->validateSystemIntegrity();

            echo json_encode([
                'success' => true,
                'timestamp' => date('Y-m-d H:i:s'),
                'validation_results' => $validation,
                'summary' => [
                    'overall_valid' => $validation['overall_valid'],
                    'total_collections' => count($validation['collections']),
                    'total_errors' => $validation['total_errors'],
                    'total_warnings' => $validation['total_warnings']
                ]
            ], JSON_PRETTY_PRINT);
            break;

        case 'validate_node':
            // Validate specific node
            $nodeId = $_GET['nodeId'] ?? null;
            if (!$nodeId) {
                throw new Exception("Node ID is required for node validation");
            }

            $nodeRepository = new NodeRepository($db);
            $node = $nodeRepository->getById($nodeId);

            if (!$node) {
                throw new Exception("Node with ID '{$nodeId}' not found");
            }

            $validation = $validationService->validateNode([
                'type' => $node['type'],
                'data' => $node['data']
            ], true, $nodeId);

            echo json_encode([
                'success' => true,
                'node_id' => $nodeId,
                'validation' => $validation,
                'node_data' => $node
            ], JSON_PRETTY_PRINT);
            break;

        default:
            throw new Exception("Invalid action. Available actions: health, validate, validate_node");
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT);
}
?>
