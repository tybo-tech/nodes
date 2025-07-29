<?php

require_once 'NodeRepository.php';
require_once 'CollectionResolver.php';
require_once 'RelationshipResolver.php';

class ReverseRelationshipSync
{
    private $nodeRepository;
    private $collectionResolver;
    private $relationshipResolver;

    public function __construct($db)
    {
        $this->nodeRepository = new NodeRepository($db);
        $this->collectionResolver = new CollectionResolver($db);
        $this->relationshipResolver = new RelationshipResolver($db);
    }

    /**
     * Sync reverse relationships when a node is saved
     */
    public function syncReverse($nodeId, $newData, $oldData = null)
    {
        $node = $this->nodeRepository->getById($nodeId);
        if (!$node) {
            return false;
        }

        $collectionId = $node['type'];
        $relationshipFields = $this->collectionResolver->getRelationshipFields($collectionId);

        foreach ($relationshipFields as $field) {
            $reverseField = $this->collectionResolver->getReverseField($collectionId, $field['key']);
            
            if ($reverseField) {
                $this->syncFieldReverse($nodeId, $field, $reverseField, $newData, $oldData);
            }
        }

        return true;
    }

    /**
     * Sync reverse relationship for a specific field
     */
    private function syncFieldReverse($sourceNodeId, $field, $reverseField, $newData, $oldData)
    {
        $fieldKey = $field['key'];
        $targetCollectionId = $field['sourceCollectionId'];
        $isMultiple = $field['multiple'] ?? false;

        // Get old and new referenced IDs
        $oldIds = $this->extractIds($oldData, $fieldKey, $isMultiple);
        $newIds = $this->extractIds($newData, $fieldKey, $isMultiple);

        // Find IDs to add and remove
        $idsToAdd = array_diff($newIds, $oldIds);
        $idsToRemove = array_diff($oldIds, $newIds);

        // Add reverse references
        foreach ($idsToAdd as $targetId) {
            $this->addReverseReference($targetId, $targetCollectionId, $reverseField, $sourceNodeId);
        }

        // Remove reverse references
        foreach ($idsToRemove as $targetId) {
            $this->removeReverseReference($targetId, $targetCollectionId, $reverseField, $sourceNodeId);
        }
    }

    /**
     * Extract IDs from data field, handling both single and multiple values
     */
    private function extractIds($data, $fieldKey, $isMultiple)
    {
        if (!$data || !isset($data[$fieldKey])) {
            return [];
        }

        $value = $data[$fieldKey];
        
        if (empty($value)) {
            return [];
        }

        if ($isMultiple) {
            return is_array($value) ? array_filter($value) : [$value];
        } else {
            return is_array($value) ? array_filter($value) : [$value];
        }
    }

    /**
     * Add a reverse reference to a target node
     */
    private function addReverseReference($targetNodeId, $targetCollectionId, $reverseField, $sourceNodeId)
    {
        $targetNode = $this->nodeRepository->getById($targetNodeId);
        if (!$targetNode || $targetNode['type'] != $targetCollectionId) {
            return false;
        }

        $targetData = $targetNode['data'];
        
        // Check if reverse field exists in target collection schema
        $reverseFieldDef = $this->collectionResolver->getField($targetCollectionId, $reverseField);
        if (!$reverseFieldDef) {
            return false;
        }

        $isReverseMultiple = $reverseFieldDef['multiple'] ?? false;

        if ($isReverseMultiple) {
            // Handle multiple values
            $currentIds = isset($targetData[$reverseField]) && is_array($targetData[$reverseField]) 
                ? $targetData[$reverseField] 
                : [];
            
            if (!in_array($sourceNodeId, $currentIds)) {
                $currentIds[] = $sourceNodeId;
                $targetData[$reverseField] = $currentIds;
            }
        } else {
            // Handle single value
            $targetData[$reverseField] = $sourceNodeId;
        }

        return $this->nodeRepository->update($targetNodeId, $targetData);
    }

    /**
     * Remove a reverse reference from a target node
     */
    private function removeReverseReference($targetNodeId, $targetCollectionId, $reverseField, $sourceNodeId)
    {
        $targetNode = $this->nodeRepository->getById($targetNodeId);
        if (!$targetNode || $targetNode['type'] != $targetCollectionId) {
            return false;
        }

        $targetData = $targetNode['data'];
        
        // Check if reverse field exists in target collection schema
        $reverseFieldDef = $this->collectionResolver->getField($targetCollectionId, $reverseField);
        if (!$reverseFieldDef) {
            return false;
        }

        $isReverseMultiple = $reverseFieldDef['multiple'] ?? false;

        if ($isReverseMultiple) {
            // Handle multiple values
            if (isset($targetData[$reverseField]) && is_array($targetData[$reverseField])) {
                $currentIds = $targetData[$reverseField];
                $currentIds = array_filter($currentIds, function($id) use ($sourceNodeId) {
                    return $id != $sourceNodeId;
                });
                $targetData[$reverseField] = array_values($currentIds); // Re-index array
            }
        } else {
            // Handle single value
            if (isset($targetData[$reverseField]) && $targetData[$reverseField] == $sourceNodeId) {
                $targetData[$reverseField] = null;
            }
        }

        return $this->nodeRepository->update($targetNodeId, $targetData);
    }

    /**
     * Clean up orphaned reverse references (when nodes are deleted)
     */
    public function cleanupOrphanedReferences($deletedNodeId)
    {
        // Find all collections that might reference this node
        $collections = $this->collectionResolver->getAllCollections();
        
        foreach ($collections as $collection) {
            $collectionId = $collection['id'];
            $relationshipFields = $this->collectionResolver->getRelationshipFields($collectionId);
            
            foreach ($relationshipFields as $field) {
                $reverseField = $this->collectionResolver->getReverseField($collectionId, $field['key']);
                
                if ($reverseField) {
                    $this->cleanupFieldReferences($deletedNodeId, $collectionId, $field['key'], $reverseField);
                }
            }
        }
    }

    /**
     * Clean up references to a deleted node in a specific field
     */
    private function cleanupFieldReferences($deletedNodeId, $collectionId, $fieldKey, $reverseField)
    {
        // Find all nodes of this collection type that might reference the deleted node
        $nodes = $this->nodeRepository->getByType($collectionId);
        
        foreach ($nodes as $node) {
            $data = $node['data'];
            $needsUpdate = false;
            
            if (isset($data[$fieldKey])) {
                $value = $data[$fieldKey];
                
                if (is_array($value)) {
                    // Multiple values
                    $filteredValue = array_filter($value, function($id) use ($deletedNodeId) {
                        return $id != $deletedNodeId;
                    });
                    
                    if (count($filteredValue) != count($value)) {
                        $data[$fieldKey] = array_values($filteredValue);
                        $needsUpdate = true;
                    }
                } else {
                    // Single value
                    if ($value == $deletedNodeId) {
                        $data[$fieldKey] = null;
                        $needsUpdate = true;
                    }
                }
            }
            
            if ($needsUpdate) {
                $this->nodeRepository->update($node['id'], $data);
            }
        }
    }

    /**
     * Rebuild all reverse relationships for a collection (useful for data migration/repair)
     */
    public function rebuildReverseRelationships($collectionId)
    {
        $nodes = $this->nodeRepository->getByType($collectionId);
        $relationshipFields = $this->collectionResolver->getRelationshipFields($collectionId);
        
        foreach ($nodes as $node) {
            foreach ($relationshipFields as $field) {
                $reverseField = $this->collectionResolver->getReverseField($collectionId, $field['key']);
                
                if ($reverseField) {
                    $this->syncFieldReverse($node['id'], $field, $reverseField, $node['data'], []);
                }
            }
        }
    }

    /**
     * Validate reverse relationship integrity
     */
    public function validateReverseIntegrity($collectionId)
    {
        $errors = [];
        $nodes = $this->nodeRepository->getByType($collectionId);
        $relationshipFields = $this->collectionResolver->getRelationshipFields($collectionId);
        
        foreach ($nodes as $node) {
            $nodeId = $node['id'];
            $data = $node['data'];
            
            foreach ($relationshipFields as $field) {
                $fieldKey = $field['key'];
                $reverseField = $this->collectionResolver->getReverseField($collectionId, $fieldKey);
                $targetCollectionId = $field['sourceCollectionId'];
                
                if ($reverseField && isset($data[$fieldKey])) {
                    $referencedIds = $this->extractIds($data, $fieldKey, $field['multiple'] ?? false);
                    
                    foreach ($referencedIds as $referencedId) {
                        $targetNode = $this->nodeRepository->getById($referencedId);
                        
                        if ($targetNode) {
                            $targetData = $targetNode['data'];
                            $reverseFieldDef = $this->collectionResolver->getField($targetCollectionId, $reverseField);
                            
                            if ($reverseFieldDef) {
                                $isReverseMultiple = $reverseFieldDef['multiple'] ?? false;
                                $hasReverseReference = false;
                                
                                if ($isReverseMultiple) {
                                    $reverseIds = $targetData[$reverseField] ?? [];
                                    $hasReverseReference = in_array($nodeId, $reverseIds);
                                } else {
                                    $hasReverseReference = ($targetData[$reverseField] ?? null) == $nodeId;
                                }
                                
                                if (!$hasReverseReference) {
                                    $errors[] = "Missing reverse reference: Node {$nodeId} -> Node {$referencedId} (field: {$reverseField})";
                                }
                            }
                        }
                    }
                }
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
}
