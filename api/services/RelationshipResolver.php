<?php

require_once 'NodeRepository.php';
require_once 'CollectionResolver.php';

class RelationshipResolver
{
    private $nodeRepository;
    private $collectionResolver;
    private $resolveCache = [];

    public function __construct($db)
    {
        $this->nodeRepository = new NodeRepository($db);
        $this->collectionResolver = new CollectionResolver($db);
    }

    /**
     * Resolve a single relationship by ID
     */
    public function resolveSingle($collectionId, $id)
    {
        if (empty($id) || empty($collectionId)) {
            return null;
        }

        // Check cache first
        $cacheKey = "{$collectionId}:{$id}";
        if (isset($this->resolveCache[$cacheKey])) {
            return $this->resolveCache[$cacheKey];
        }

        $node = $this->nodeRepository->getById($id);
        
        if (!$node || $node['type'] != $collectionId) {
            return null;
        }

        // Add ID to the resolved data for easy access
        $resolvedData = $node['data'];
        $resolvedData['id'] = $node['id'];
        $resolvedData['created_at'] = $node['created_at'];
        $resolvedData['updated_at'] = $node['updated_at'];

        // Cache the result
        $this->resolveCache[$cacheKey] = $resolvedData;
        
        return $resolvedData;
    }

    /**
     * Resolve multiple relationships by array of IDs
     */
    public function resolveMultiple($collectionId, $ids)
    {
        if (empty($ids) || !is_array($ids) || empty($collectionId)) {
            return [];
        }

        $results = [];
        $uncachedIds = [];

        // Check cache for each ID
        foreach ($ids as $id) {
            if (empty($id)) continue;
            
            $cacheKey = "{$collectionId}:{$id}";
            if (isset($this->resolveCache[$cacheKey])) {
                $results[$id] = $this->resolveCache[$cacheKey];
            } else {
                $uncachedIds[] = $id;
            }
        }

        // Fetch uncached items in batch
        if (!empty($uncachedIds)) {
            $nodes = $this->nodeRepository->getByIds($uncachedIds);
            
            foreach ($nodes as $node) {
                if ($node['type'] == $collectionId) {
                    $resolvedData = $node['data'];
                    $resolvedData['id'] = $node['id'];
                    $resolvedData['created_at'] = $node['created_at'];
                    $resolvedData['updated_at'] = $node['updated_at'];

                    $cacheKey = "{$collectionId}:{$node['id']}";
                    $this->resolveCache[$cacheKey] = $resolvedData;
                    $results[$node['id']] = $resolvedData;
                }
            }
        }

        // Return results in the same order as requested IDs
        $orderedResults = [];
        foreach ($ids as $id) {
            if (isset($results[$id])) {
                $orderedResults[] = $results[$id];
            }
        }

        return $orderedResults;
    }

    /**
     * Hydrate all relationship fields in a node's data
     */
    public function hydrateNode($node)
    {
        if (!$node || !isset($node['type']) || !isset($node['data'])) {
            return $node;
        }

        $collectionId = $node['type'];
        $data = $node['data'];
        $relationshipFields = $this->collectionResolver->getRelationshipFields($collectionId);

        foreach ($relationshipFields as $field) {
            $fieldKey = $field['key'];
            $hydratedKey = "__" . $fieldKey;
            $targetCollectionId = $field['sourceCollectionId'];
            $isMultiple = $field['multiple'] ?? false;

            if (isset($data[$fieldKey]) && !empty($data[$fieldKey])) {
                if ($isMultiple) {
                    // Handle array of IDs
                    $ids = is_array($data[$fieldKey]) ? $data[$fieldKey] : [$data[$fieldKey]];
                    $resolvedData = $this->resolveMultiple($targetCollectionId, $ids);
                    $data[$hydratedKey] = $resolvedData;
                } else {
                    // Handle single ID
                    $id = is_array($data[$fieldKey]) ? $data[$fieldKey][0] : $data[$fieldKey];
                    $resolvedData = $this->resolveSingle($targetCollectionId, $id);
                    $data[$hydratedKey] = $resolvedData;
                }
            } else {
                // Set empty hydrated field
                $data[$hydratedKey] = $isMultiple ? [] : null;
            }
        }

        $node['data'] = $data;
        return $node;
    }

    /**
     * Hydrate multiple nodes
     */
    public function hydrateNodes($nodes)
    {
        $hydratedNodes = [];
        
        foreach ($nodes as $node) {
            $hydratedNodes[] = $this->hydrateNode($node);
        }
        
        return $hydratedNodes;
    }

    /**
     * Get display value for a resolved relationship
     */
    public function getDisplayValue($collectionId, $resolvedData)
    {
        if (!$resolvedData) {
            return '';
        }

        $displayField = $this->collectionResolver->getDisplayField($collectionId);
        return $resolvedData[$displayField] ?? $resolvedData['id'] ?? '';
    }

    /**
     * Get display values for multiple resolved relationships
     */
    public function getDisplayValues($collectionId, $resolvedDataArray)
    {
        if (!is_array($resolvedDataArray)) {
            return [];
        }

        $displayValues = [];
        foreach ($resolvedDataArray as $resolvedData) {
            $displayValues[] = $this->getDisplayValue($collectionId, $resolvedData);
        }

        return $displayValues;
    }

    /**
     * Clear resolution cache
     */
    public function clearCache()
    {
        $this->resolveCache = [];
    }

    /**
     * Validate that all referenced IDs exist in their target collections
     */
    public function validateReferences($node)
    {
        if (!$node || !isset($node['type']) || !isset($node['data'])) {
            return ['valid' => true, 'errors' => []];
        }

        $errors = [];
        $collectionId = $node['type'];
        $data = $node['data'];
        $relationshipFields = $this->collectionResolver->getRelationshipFields($collectionId);

        foreach ($relationshipFields as $field) {
            $fieldKey = $field['key'];
            $targetCollectionId = $field['sourceCollectionId'];
            $isMultiple = $field['multiple'] ?? false;
            $fieldLabel = $field['label'] ?? $fieldKey;

            if (isset($data[$fieldKey]) && !empty($data[$fieldKey])) {
                if ($isMultiple) {
                    $ids = is_array($data[$fieldKey]) ? $data[$fieldKey] : [$data[$fieldKey]];
                    foreach ($ids as $id) {
                        if (!$this->nodeRepository->exists($id)) {
                            $errors[] = "Referenced ID '{$id}' in field '{$fieldLabel}' does not exist";
                        }
                    }
                } else {
                    $id = is_array($data[$fieldKey]) ? $data[$fieldKey][0] : $data[$fieldKey];
                    if (!$this->nodeRepository->exists($id)) {
                        $errors[] = "Referenced ID '{$id}' in field '{$fieldLabel}' does not exist";
                    }
                }
            }
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }

    /**
     * Extract all referenced IDs from a node for relationship tracking
     */
    public function extractReferencedIds($node)
    {
        if (!$node || !isset($node['type']) || !isset($node['data'])) {
            return [];
        }

        $referencedIds = [];
        $collectionId = $node['type'];
        $data = $node['data'];
        $relationshipFields = $this->collectionResolver->getRelationshipFields($collectionId);

        foreach ($relationshipFields as $field) {
            $fieldKey = $field['key'];
            $targetCollectionId = $field['sourceCollectionId'];
            $isMultiple = $field['multiple'] ?? false;

            if (isset($data[$fieldKey]) && !empty($data[$fieldKey])) {
                if ($isMultiple) {
                    $ids = is_array($data[$fieldKey]) ? $data[$fieldKey] : [$data[$fieldKey]];
                    foreach ($ids as $id) {
                        if (!empty($id)) {
                            $referencedIds[] = [
                                'id' => $id,
                                'targetCollectionId' => $targetCollectionId,
                                'field' => $field
                            ];
                        }
                    }
                } else {
                    $id = is_array($data[$fieldKey]) ? $data[$fieldKey][0] : $data[$fieldKey];
                    if (!empty($id)) {
                        $referencedIds[] = [
                            'id' => $id,
                            'targetCollectionId' => $targetCollectionId,
                            'field' => $field
                        ];
                    }
                }
            }
        }

        return $referencedIds;
    }
}
