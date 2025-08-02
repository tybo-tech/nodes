<?php

/**
 * MetaValueSyncService
 *
 * Extracts all key-value pairs from node data and stores them in meta_values table
 * for efficient querying and filtering. This enables advanced search capabilities
 * across all node types and collections.
 */
class MetaValueSyncService
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    /**
     * Sync node data to meta_values table
     *
     * @param array $node Node data with id, type, and data
     */
    public function sync($node)
    {
        $nodeId = $node['id'];
        $type = $node['type'];
        $collectionId = is_numeric($type) ? (int)$type : null;
        $data = is_array($node['data']) ? $node['data'] : json_decode($node['data'], true);

        if (!$data || !is_array($data)) {
            error_log("MetaValueSync: Invalid data for node $nodeId");
            return;
        }

        try {
            // 1. Delete old values for this node
            $this->clearNodeValues($nodeId);

            // 2. Insert new values
            $this->insertNodeValues($nodeId, $collectionId, $type, $data);

            error_log("MetaValueSync: Successfully synced node $nodeId with " . count($data) . " fields");

        } catch (Exception $e) {
            error_log("MetaValueSync error for node $nodeId: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Sync multiple nodes in batch
     *
     * @param array $nodes Array of node data
     */
    public function syncBatch($nodes)
    {
        $this->conn->beginTransaction();

        try {
            foreach ($nodes as $node) {
                $this->sync($node);
            }

            $this->conn->commit();
            error_log("MetaValueSync: Successfully synced batch of " . count($nodes) . " nodes");

        } catch (Exception $e) {
            $this->conn->rollback();
            error_log("MetaValueSync batch error: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Clear all meta values for a specific node
     *
     * @param int $nodeId
     */
    private function clearNodeValues($nodeId)
    {
        $deleteQuery = "DELETE FROM meta_values WHERE node_id = ?";
        $deleteStmt = $this->conn->prepare($deleteQuery);
        $deleteStmt->execute([$nodeId]);
    }

    /**
     * Insert meta values for a node
     *
     * @param int $nodeId
     * @param int|null $collectionId
     * @param string $entityType
     * @param array $data
     */
    private function insertNodeValues($nodeId, $collectionId, $entityType, $data)
    {
        $insertQuery = "INSERT INTO meta_values (node_id, collection_id, `key`, `value`, path, entity_type) VALUES (?, ?, ?, ?, ?, ?)";
        $insertStmt = $this->conn->prepare($insertQuery);

        foreach ($data as $key => $value) {
            // Skip hydrated fields (they're computed, not stored)
            if (strpos($key, '__') === 0) {
                continue;
            }

            // Handle complex values
            $processedValue = $this->processValue($value);
            $path = null; // For now, we'll store flat values. Could be enhanced for nested objects

            $insertStmt->execute([
                $nodeId,
                $collectionId,
                $key,
                $processedValue,
                $path,
                $entityType
            ]);
        }
    }

    /**
     * Process value for storage
     *
     * @param mixed $value
     * @return string
     */
    private function processValue($value)
    {
        if (is_null($value)) {
            return null;
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_array($value) || is_object($value)) {
            return json_encode($value);
        }

        return (string) $value;
    }

    /**
     * Get meta values for a specific node
     *
     * @param int $nodeId
     * @return array
     */
    public function getNodeMetaValues($nodeId)
    {
        $query = "SELECT * FROM meta_values WHERE node_id = ? ORDER BY `key`";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$nodeId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Search nodes by meta value
     *
     * @param string $key Field key to search
     * @param string $value Value to search for
     * @param string|null $entityType Optional entity type filter
     * @return array Node IDs matching the criteria
     */
    public function searchByMetaValue($key, $value, $entityType = null)
    {
        $query = "SELECT DISTINCT node_id FROM meta_values WHERE `key` = ? AND `value` = ?";
        $params = [$key, $value];

        if ($entityType) {
            $query .= " AND entity_type = ?";
            $params[] = $entityType;
        }

        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);

        return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'node_id');
    }

    /**
     * Get statistics about meta values
     *
     * @return array
     */
    public function getStatistics()
    {
        $stats = [];

        // Total meta values
        $totalQuery = "SELECT COUNT(*) as total FROM meta_values";
        $totalStmt = $this->conn->prepare($totalQuery);
        $totalStmt->execute();
        $stats['total_meta_values'] = $totalStmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Unique keys
        $keysQuery = "SELECT COUNT(DISTINCT `key`) as unique_keys FROM meta_values";
        $keysStmt = $this->conn->prepare($keysQuery);
        $keysStmt->execute();
        $stats['unique_keys'] = $keysStmt->fetch(PDO::FETCH_ASSOC)['unique_keys'];

        // Entity types
        $entitiesQuery = "SELECT entity_type, COUNT(*) as count FROM meta_values GROUP BY entity_type";
        $entitiesStmt = $this->conn->prepare($entitiesQuery);
        $entitiesStmt->execute();
        $stats['by_entity_type'] = $entitiesStmt->fetchAll(PDO::FETCH_ASSOC);

        return $stats;
    }

    /**
     * Clean up orphaned meta values (nodes that no longer exist)
     *
     * @return int Number of cleaned up records
     */
    public function cleanupOrphanedValues()
    {
        $query = "DELETE mv FROM meta_values mv
                  LEFT JOIN nodes n ON mv.node_id = n.id
                  WHERE n.id IS NULL";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        $deletedCount = $stmt->rowCount();
        error_log("MetaValueSync: Cleaned up $deletedCount orphaned meta values");

        return $deletedCount;
    }
}
