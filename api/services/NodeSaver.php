<?php

require_once 'NodeRepository.php';
require_once 'CollectionResolver.php';
require_once 'RelationshipResolver.php';
require_once 'ReverseRelationshipSync.php';
require_once 'ValidationService.php';
require_once 'MetaValueSyncService.php';

class NodeSaver
{
    private $nodeRepository;
    private $collectionResolver;
    private $relationshipResolver;
    private $reverseSync;
    private $validationService;
    private $metaSync;
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
        $this->nodeRepository = new NodeRepository($db);
        $this->collectionResolver = new CollectionResolver($db);
        $this->relationshipResolver = new RelationshipResolver($db);
        $this->reverseSync = new ReverseRelationshipSync($db);
        $this->validationService = new ValidationService($db);
        $this->metaSync = new MetaValueSyncService($db);
    }

    /**
     * Save a new node with full relationship handling
     */
    public function create($type, $data, $parentId = null)
    {
        try {
            $this->db->beginTransaction();

            // Validate the node data
            $validation = $this->validationService->validateNode([
                'type' => $type,
                'data' => $data
            ]);

            if (!$validation['valid']) {
                throw new Exception("Validation failed: " . implode(', ', $validation['errors']));
            }

            // Log warnings if any
            if (!empty($validation['warnings'])) {
                error_log("Node creation warnings: " . implode(', ', $validation['warnings']));
            }

            // Save the node
            $nodeId = $this->nodeRepository->add($type, $data, $parentId);

            // Sync to meta_values table
            $this->metaSync->sync([
                'id' => $nodeId,
                'type' => $type,
                'data' => $data
            ]);

            // Sync reverse relationships if it's a data node with relationships
            if ($type !== 'collection') {
                $this->reverseSync->syncReverse($nodeId, $data);
            }

            $this->db->commit();

            // Return the saved node with hydration
            return $this->getWithHydration($nodeId);

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Update an existing node with full relationship handling
     */
    public function update($nodeId, $data)
    {
        try {
            $this->db->beginTransaction();

            // Get existing node
            $existingNode = $this->nodeRepository->getById($nodeId);
            if (!$existingNode) {
                throw new Exception("Node with ID '{$nodeId}' not found");
            }

            $type = $existingNode['type'];
            $oldData = $existingNode['data'];

            // Validate the updated node data
            $validation = $this->validationService->validateNode([
                'type' => $type,
                'data' => $data
            ], true, $nodeId);

            if (!$validation['valid']) {
                throw new Exception("Validation failed: " . implode(', ', $validation['errors']));
            }

            // Log warnings if any
            if (!empty($validation['warnings'])) {
                error_log("Node update warnings for ID {$nodeId}: " . implode(', ', $validation['warnings']));
            }

            // Update the node
            $success = $this->nodeRepository->update($nodeId, $data);
            if (!$success) {
                throw new Exception("Failed to update node");
            }

            // Sync to meta_values table
            $this->metaSync->sync([
                'id' => $nodeId,
                'type' => $type,
                'data' => $data
            ]);

            // Sync reverse relationships if it's a data node with relationships
            if ($type !== 'collection') {
                $this->reverseSync->syncReverse($nodeId, $data, $oldData);
            }

            $this->db->commit();

            // Return the updated node with hydration
            return $this->getWithHydration($nodeId);

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Delete a node and clean up all relationships
     */
    public function delete($nodeId)
    {
        try {
            $this->db->beginTransaction();

            // Get existing node
            $existingNode = $this->nodeRepository->getById($nodeId);
            if (!$existingNode) {
                throw new Exception("Node with ID '{$nodeId}' not found");
            }

            $type = $existingNode['type'];
            $data = $existingNode['data'];

            // If it's a data node, clean up reverse relationships
            if ($type !== 'collection') {
                // Remove references from this node to others (this will clean up reverse refs)
                $emptyData = [];
                foreach ($data as $key => $value) {
                    if ($this->collectionResolver->isRelationshipField($type, $key)) {
                        $emptyData[$key] = null;
                    } else {
                        $emptyData[$key] = $value;
                    }
                }
                $this->reverseSync->syncReverse($nodeId, $emptyData, $data);

                // Clean up any orphaned references to this node
                $this->reverseSync->cleanupOrphanedReferences($nodeId);
            }

            // Delete the node
            $success = $this->nodeRepository->delete($nodeId);
            if (!$success) {
                throw new Exception("Failed to delete node");
            }

            $this->db->commit();
            return true;

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Get a node by ID with full hydration
     */
    public function getWithHydration($nodeId)
    {
        $node = $this->nodeRepository->getById($nodeId);
        if (!$node) {
            return null;
        }

        // Don't hydrate collection schemas
        if ($node['type'] === 'collection') {
            return $node;
        }

        return $this->relationshipResolver->hydrateNode($node);
    }

    /**
     * Get multiple nodes with hydration
     */
    public function getMultipleWithHydration($nodeIds)
    {
        $nodes = $this->nodeRepository->getByIds($nodeIds);
        $hydratedNodes = [];

        foreach ($nodes as $node) {
            if ($node['type'] === 'collection') {
                $hydratedNodes[] = $node;
            } else {
                $hydratedNodes[] = $this->relationshipResolver->hydrateNode($node);
            }
        }

        return $hydratedNodes;
    }

    /**
     * Search nodes with hydration
     */
    public function searchWithHydration($type = null, $parentId = null, $limit = null, $offset = null)
    {
        $nodes = $this->nodeRepository->search($type, $parentId, $limit, $offset);

        // Don't hydrate collection schemas
        if ($type === 'collection') {
            return $nodes;
        }

        return $this->relationshipResolver->hydrateNodes($nodes);
    }

    /**
     * Batch create nodes
     */
    public function createBatch($items)
    {
        try {
            $this->db->beginTransaction();
            $results = [];

            foreach ($items as $item) {
                $type = $item['type'];
                $data = $item['data'];
                $parentId = $item['parent_id'] ?? null;

                // Validate the node data using ValidationService
                $validation = $this->validationService->validateNode([
                    'type' => $type,
                    'data' => $data
                ]);

                if (!$validation['valid']) {
                    throw new Exception("Batch validation failed for item: " . implode(', ', $validation['errors']));
                }

                // Log warnings if any
                if (!empty($validation['warnings'])) {
                    error_log("Batch creation warnings: " . implode(', ', $validation['warnings']));
                }

                // Save the node
                $nodeId = $this->nodeRepository->add($type, $data, $parentId);
                $results[] = $nodeId;
            }

            // Sync reverse relationships for all nodes after creation
            foreach ($results as $index => $nodeId) {
                $item = $items[$index];

                // Sync to meta_values table
                $this->metaSync->sync([
                    'id' => $nodeId,
                    'type' => $item['type'],
                    'data' => $item['data']
                ]);

                if ($item['type'] !== 'collection') {
                    $this->reverseSync->syncReverse($nodeId, $item['data']);
                }
            }

            $this->db->commit();

            // Return hydrated nodes
            return $this->getMultipleWithHydration($results);

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Batch update nodes
     */
    public function updateBatch($items)
    {
        try {
            $this->db->beginTransaction();
            $oldDataMap = [];

            // Get old data for all nodes first
            foreach ($items as $item) {
                $nodeId = $item['id'];
                $existingNode = $this->nodeRepository->getById($nodeId);
                if ($existingNode) {
                    $oldDataMap[$nodeId] = $existingNode['data'];
                }
            }

            // Validate and update all nodes
            foreach ($items as $item) {
                $nodeId = $item['id'];
                $data = $item['data'];

                $existingNode = $this->nodeRepository->getById($nodeId);
                if (!$existingNode) {
                    throw new Exception("Node with ID '{$nodeId}' not found");
                }

                $type = $existingNode['type'];

                // Validate the updated node data using ValidationService
                $validation = $this->validationService->validateNode([
                    'type' => $type,
                    'data' => $data
                ], true, $nodeId);

                if (!$validation['valid']) {
                    throw new Exception("Batch update validation failed for node {$nodeId}: " . implode(', ', $validation['errors']));
                }

                // Log warnings if any
                if (!empty($validation['warnings'])) {
                    error_log("Batch update warnings for node {$nodeId}: " . implode(', ', $validation['warnings']));
                }

                $this->nodeRepository->update($nodeId, $data);
            }

            // Sync reverse relationships for all updated nodes
            foreach ($items as $item) {
                $nodeId = $item['id'];
                $data = $item['data'];
                $existingNode = $this->nodeRepository->getById($nodeId);

                if ($existingNode) {
                    // Sync to meta_values table
                    $this->metaSync->sync([
                        'id' => $nodeId,
                        'type' => $existingNode['type'],
                        'data' => $data
                    ]);

                    if ($existingNode['type'] !== 'collection') {
                        $oldData = $oldDataMap[$nodeId] ?? [];
                        $this->reverseSync->syncReverse($nodeId, $data, $oldData);
                    }
                }
            }

            $this->db->commit();

            // Return hydrated nodes
            $nodeIds = array_column($items, 'id');
            return $this->getMultipleWithHydration($nodeIds);

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Repair relationships for a collection (useful for data migration)
     */
    public function repairRelationships($collectionId)
    {
        try {
            $this->db->beginTransaction();

            $this->reverseSync->rebuildReverseRelationships($collectionId);

            $this->db->commit();
            return true;

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Validate relationship integrity for a collection
     */
    public function validateRelationshipIntegrity($collectionId)
    {
        return $this->reverseSync->validateReverseIntegrity($collectionId);
    }

    /**
     * Get raw node data without hydration (for API endpoints that need raw data)
     */
    public function getRaw($nodeId)
    {
        return $this->nodeRepository->getById($nodeId);
    }

    /**
     * Search raw nodes without hydration
     */
    public function searchRaw($type = null, $parentId = null, $limit = null, $offset = null)
    {
        return $this->nodeRepository->search($type, $parentId, $limit, $offset);
    }
}
