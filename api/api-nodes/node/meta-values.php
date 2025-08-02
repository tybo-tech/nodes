<?php

include_once '../../config/Database.php';
include_once '../../services/MetaValueSyncService.php';

header('Content-Type: application/json');

try {
    $database = new Database();
    $db = $database->connect();
    $metaSync = new MetaValueSyncService($db);

    $action = $_GET['action'] ?? 'search';

    switch ($action) {
        case 'search':
            // Search by key-value pair
            $key = $_GET['key'] ?? '';
            $value = $_GET['value'] ?? '';
            $entityType = $_GET['entity_type'] ?? null;

            if (empty($key) || empty($value)) {
                throw new Exception("Both 'key' and 'value' parameters are required for search");
            }

            $nodeIds = $metaSync->searchByMetaValue($key, $value, $entityType);

            echo json_encode([
                'success' => true,
                'data' => $nodeIds,
                'count' => count($nodeIds)
            ]);
            break;

        case 'node_meta':
            // Get all meta values for a specific node
            $nodeId = $_GET['node_id'] ?? '';

            if (empty($nodeId)) {
                throw new Exception("'node_id' parameter is required");
            }

            $metaValues = $metaSync->getNodeMetaValues($nodeId);

            echo json_encode([
                'success' => true,
                'data' => $metaValues
            ]);
            break;

        case 'statistics':
            // Get meta values statistics
            $stats = $metaSync->getStatistics();

            echo json_encode([
                'success' => true,
                'data' => $stats
            ]);
            break;

        case 'cleanup':
            // Clean up orphaned meta values
            $deletedCount = $metaSync->cleanupOrphanedValues();

            echo json_encode([
                'success' => true,
                'message' => "Cleaned up $deletedCount orphaned meta values",
                'deleted_count' => $deletedCount
            ]);
            break;

        case 'advanced_search':
            // Advanced search with multiple criteria
            $criteria = json_decode(file_get_contents("php://input"), true);

            if (!$criteria || !is_array($criteria)) {
                throw new Exception("Invalid search criteria. Expected JSON array.");
            }

            // Build advanced query
            $query = "SELECT DISTINCT mv.node_id FROM meta_values mv WHERE 1=1";
            $params = [];

            foreach ($criteria as $index => $criterion) {
                if (isset($criterion['key'], $criterion['value'])) {
                    $query .= " AND mv.node_id IN (
                        SELECT node_id FROM meta_values
                        WHERE `key` = ? AND `value` = ?
                    )";
                    $params[] = $criterion['key'];
                    $params[] = $criterion['value'];
                }
            }

            $stmt = $db->prepare($query);
            $stmt->execute($params);
            $nodeIds = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'node_id');

            echo json_encode([
                'success' => true,
                'data' => $nodeIds,
                'count' => count($nodeIds),
                'criteria_count' => count($criteria)
            ]);
            break;

        default:
            throw new Exception("Invalid action. Supported actions: search, node_meta, statistics, cleanup, advanced_search");
    }

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
