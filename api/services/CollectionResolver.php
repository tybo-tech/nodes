<?php

require_once 'NodeRepository.php';

class CollectionResolver
{
    private $nodeRepository;
    private $schemaCache = [];
    private static $globalSchemaCache = []; // Static cache across instances
    private $cacheEnabled = true;

    public function __construct($db)
    {
        $this->nodeRepository = new NodeRepository($db);
    }

    /**
     * Get collection schema by collection ID
     */
    public function getCollectionSchema($collectionId)
    {
        // Check global static cache first (persists across requests)
        if ($this->cacheEnabled && isset(self::$globalSchemaCache[$collectionId])) {
            return self::$globalSchemaCache[$collectionId];
        }

        // Check instance cache
        if ($this->cacheEnabled && isset($this->schemaCache[$collectionId])) {
            return $this->schemaCache[$collectionId];
        }

        $collection = $this->nodeRepository->getById($collectionId);
        
        if (!$collection || $collection['type'] !== 'collection') {
            return null;
        }

        $schema = $collection['data'];
        
        // Cache in both places
        if ($this->cacheEnabled) {
            $this->schemaCache[$collectionId] = $schema;
            self::$globalSchemaCache[$collectionId] = $schema;
        }
        
        return $schema;
    }

    /**
     * Get collection schema by type (for data records)
     */
    public function getCollectionSchemaByType($type)
    {
        // Check if type is already a collection ID
        if (is_numeric($type)) {
            return $this->getCollectionSchema($type);
        }

        // Check cache first
        if (isset($this->schemaCache[$type])) {
            return $this->schemaCache[$type];
        }

        $collection = $this->nodeRepository->getById($type);
        
        if (!$collection || $collection['type'] !== 'collection') {
            return null;
        }

        $schema = $collection['data'];
        $this->schemaCache[$type] = $schema;
        
        return $schema;
    }

    /**
     * Get all fields from a collection schema
     */
    public function getFields($collectionId)
    {
        $schema = $this->getCollectionSchema($collectionId);
        return $schema ? $schema['fields'] ?? [] : [];
    }

    /**
     * Get specific field definition from collection
     */
    public function getField($collectionId, $fieldKey)
    {
        $fields = $this->getFields($collectionId);
        
        foreach ($fields as $field) {
            if ($field['key'] === $fieldKey) {
                return $field;
            }
        }
        
        return null;
    }

    /**
     * Get all select/multi-select fields with their relationship info
     */
    public function getRelationshipFields($collectionId)
    {
        $fields = $this->getFields($collectionId);
        $relationshipFields = [];

        foreach ($fields as $field) {
            if ($field['type'] === 'select' && isset($field['sourceCollectionId'])) {
                $relationshipFields[] = $field;
            }
        }

        return $relationshipFields;
    }

    /**
     * Check if a field is a relationship field (select with sourceCollectionId)
     */
    public function isRelationshipField($collectionId, $fieldKey)
    {
        $field = $this->getField($collectionId, $fieldKey);
        
        return $field && 
               $field['type'] === 'select' && 
               isset($field['sourceCollectionId']) && 
               !empty($field['sourceCollectionId']);
    }

    /**
     * Get target collection ID for a relationship field
     */
    public function getTargetCollectionId($collectionId, $fieldKey)
    {
        $field = $this->getField($collectionId, $fieldKey);
        
        if ($this->isRelationshipField($collectionId, $fieldKey)) {
            return $field['sourceCollectionId'];
        }
        
        return null;
    }

    /**
     * Check if field supports multiple values
     */
    public function isMultipleField($collectionId, $fieldKey)
    {
        $field = $this->getField($collectionId, $fieldKey);
        return $field ? ($field['multiple'] ?? false) : false;
    }

    /**
     * Get reverse field name for relationship sync
     */
    public function getReverseField($collectionId, $fieldKey)
    {
        $field = $this->getField($collectionId, $fieldKey);
        return $field ? ($field['reverseField'] ?? null) : null;
    }

    /**
     * Get all collections (for validation and lookups)
     */
    public function getAllCollections()
    {
        return $this->nodeRepository->getByType('collection');
    }

    /**
     * Validate that a collection exists
     */
    public function collectionExists($collectionId)
    {
        $collection = $this->nodeRepository->getById($collectionId);
        return $collection && $collection['type'] === 'collection';
    }

    /**
     * Get collection name by ID
     */
    public function getCollectionName($collectionId)
    {
        $schema = $this->getCollectionSchema($collectionId);
        return $schema ? ($schema['name'] ?? null) : null;
    }

    /**
     * Clear schema cache (useful for tests or when collections are updated)
     */
    public function clearCache()
    {
        $this->schemaCache = [];
        self::$globalSchemaCache = [];
    }

    /**
     * Enable/disable caching
     */
    public function setCacheEnabled($enabled)
    {
        $this->cacheEnabled = $enabled;
    }

    /**
     * Get cache statistics
     */
    public function getCacheStats()
    {
        return [
            'instance_cache_count' => count($this->schemaCache),
            'global_cache_count' => count(self::$globalSchemaCache),
            'cache_enabled' => $this->cacheEnabled,
            'cached_collections' => array_keys(self::$globalSchemaCache)
        ];
    }

    /**
     * Get field label for display purposes
     */
    public function getFieldLabel($collectionId, $fieldKey)
    {
        $field = $this->getField($collectionId, $fieldKey);
        return $field ? ($field['label'] ?? $fieldKey) : $fieldKey;
    }

    /**
     * Get display field for a collection (usually the first text field or 'name')
     */
    public function getDisplayField($collectionId)
    {
        $fields = $this->getFields($collectionId);
        
        // Look for common display field names first
        foreach ($fields as $field) {
            if (in_array($field['key'], ['name', 'title', 'label']) || 
                strpos($field['key'], 'name') !== false) {
                return $field['key'];
            }
        }
        
        // Fall back to first text field
        foreach ($fields as $field) {
            if ($field['type'] === 'text') {
                return $field['key'];
            }
        }
        
        // Fall back to first field
        return !empty($fields) ? $fields[0]['key'] : 'id';
    }
}
