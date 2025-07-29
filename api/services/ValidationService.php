<?php

require_once 'NodeRepository.php';
require_once 'CollectionResolver.php';
require_once 'RelationshipResolver.php';

class ValidationService
{
    private $nodeRepository;
    private $collectionResolver;
    private $relationshipResolver;
    private $validationErrors = [];
    private $validationWarnings = [];

    public function __construct($db)
    {
        $this->nodeRepository = new NodeRepository($db);
        $this->collectionResolver = new CollectionResolver($db);
        $this->relationshipResolver = new RelationshipResolver($db);
    }

    /**
     * Comprehensive validation before saving a node
     */
    public function validateNode($nodeData, $isUpdate = false, $existingNodeId = null)
    {
        $this->validationErrors = [];
        $this->validationWarnings = [];

        $type = $nodeData['type'] ?? null;
        $data = $nodeData['data'] ?? [];
        
        // Convert stdClass to array if needed
        if (is_object($data)) {
            $data = json_decode(json_encode($data), true);
        }

        // 1. Validate collection exists
        if ($type !== 'collection') {
            if (!$this->collectionResolver->collectionExists($type)) {
                $this->addError("Collection with ID '{$type}' does not exist");
                return $this->getValidationResult();
            }
        }

        // 2. Validate required fields
        $this->validateRequiredFields($type, $data);

        // 3. Validate relationship references
        $this->validateRelationshipReferences($type, $data);

        // 4. Validate field types and formats
        $this->validateFieldTypes($type, $data);

        // 5. Check for circular references
        if ($isUpdate && $existingNodeId) {
            $this->validateCircularReferences($type, $data, $existingNodeId);
        }

        return $this->getValidationResult();
    }

    /**
     * Validate required fields are present
     */
    private function validateRequiredFields($collectionId, $data)
    {
        if ($collectionId === 'collection') return;

        $fields = $this->collectionResolver->getFields($collectionId);
        
        foreach ($fields as $field) {
            if ($field['required'] ?? false) {
                $fieldKey = $field['key'];
                $fieldLabel = $field['label'] ?? $fieldKey;
                
                if (!isset($data[$fieldKey]) || empty($data[$fieldKey])) {
                    $this->addError("Required field '{$fieldLabel}' is missing or empty");
                }
            }
        }
    }

    /**
     * Validate relationship references exist and are valid
     */
    private function validateRelationshipReferences($collectionId, $data)
    {
        if ($collectionId === 'collection') return;

        $relationshipFields = $this->collectionResolver->getRelationshipFields($collectionId);
        
        foreach ($relationshipFields as $field) {
            $fieldKey = $field['key'];
            $fieldLabel = $field['label'] ?? $fieldKey;
            $targetCollectionId = $field['sourceCollectionId'];
            $isMultiple = $field['multiple'] ?? false;

            if (isset($data[$fieldKey]) && !empty($data[$fieldKey])) {
                $ids = $isMultiple && is_array($data[$fieldKey]) ? $data[$fieldKey] : [$data[$fieldKey]];
                
                foreach ($ids as $id) {
                    if (empty($id)) continue;
                    
                    // Check if referenced node exists
                    $referencedNode = $this->nodeRepository->getById($id);
                    
                    if (!$referencedNode) {
                        $this->addError("Referenced record with ID '{$id}' in field '{$fieldLabel}' does not exist");
                    } elseif ($referencedNode['type'] != $targetCollectionId) {
                        $this->addError("Referenced record with ID '{$id}' in field '{$fieldLabel}' is not of the expected type (expected: {$targetCollectionId}, found: {$referencedNode['type']})");
                    }
                }
            }
        }
    }

    /**
     * Validate field types and formats
     */
    private function validateFieldTypes($collectionId, $data)
    {
        if ($collectionId === 'collection') return;

        $fields = $this->collectionResolver->getFields($collectionId);
        
        foreach ($fields as $field) {
            $fieldKey = $field['key'];
            $fieldType = $field['type'];
            $fieldLabel = $field['label'] ?? $fieldKey;
            
            if (!isset($data[$fieldKey]) || $data[$fieldKey] === '') continue;
            
            $value = $data[$fieldKey];
            
            switch ($fieldType) {
                case 'email':
                    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        $this->addError("Field '{$fieldLabel}' must be a valid email address");
                    }
                    break;
                    
                case 'number':
                    if (!is_numeric($value)) {
                        $this->addError("Field '{$fieldLabel}' must be a number");
                    }
                    break;
                    
                case 'date':
                    if (!$this->isValidDate($value)) {
                        $this->addWarning("Field '{$fieldLabel}' should be a valid date format (YYYY-MM-DD)");
                    }
                    break;
                    
                case 'select':
                    if ($field['multiple'] ?? false) {
                        if (!is_array($value)) {
                            $this->addError("Field '{$fieldLabel}' should be an array for multiple selection");
                        }
                    }
                    break;
            }
        }
    }

    /**
     * Check for circular references in relationships
     */
    private function validateCircularReferences($collectionId, $data, $nodeId)
    {
        $relationshipFields = $this->collectionResolver->getRelationshipFields($collectionId);
        
        foreach ($relationshipFields as $field) {
            $fieldKey = $field['key'];
            $targetCollectionId = $field['sourceCollectionId'];
            $isMultiple = $field['multiple'] ?? false;

            if (isset($data[$fieldKey]) && !empty($data[$fieldKey])) {
                $ids = $isMultiple && is_array($data[$fieldKey]) ? $data[$fieldKey] : [$data[$fieldKey]];
                
                foreach ($ids as $referencedId) {
                    if ($referencedId == $nodeId) {
                        $this->addWarning("Circular reference detected: Node references itself in field '{$field['label']}'");
                    }
                    
                    // Check for deeper circular references (optional - can be expensive)
                    if ($this->hasCircularReference($nodeId, $referencedId, $targetCollectionId, 3)) {
                        $this->addWarning("Potential circular reference chain detected involving node {$referencedId}");
                    }
                }
            }
        }
    }

    /**
     * Check for circular references up to a certain depth
     */
    private function hasCircularReference($originalNodeId, $currentNodeId, $collectionId, $maxDepth, $depth = 0)
    {
        if ($depth >= $maxDepth) return false;
        
        $node = $this->nodeRepository->getById($currentNodeId);
        if (!$node || $node['type'] != $collectionId) return false;
        
        $relationshipFields = $this->collectionResolver->getRelationshipFields($collectionId);
        
        foreach ($relationshipFields as $field) {
            $fieldKey = $field['key'];
            $isMultiple = $field['multiple'] ?? false;
            
            if (isset($node['data'][$fieldKey]) && !empty($node['data'][$fieldKey])) {
                $ids = $isMultiple && is_array($node['data'][$fieldKey]) ? $node['data'][$fieldKey] : [$node['data'][$fieldKey]];
                
                foreach ($ids as $id) {
                    if ($id == $originalNodeId) {
                        return true;
                    }
                    
                    if ($this->hasCircularReference($originalNodeId, $id, $field['sourceCollectionId'], $maxDepth, $depth + 1)) {
                        return true;
                    }
                }
            }
        }
        
        return false;
    }

    /**
     * Validate date format
     */
    private function isValidDate($date)
    {
        if (empty($date)) return true; // Empty dates are allowed
        
        $formats = ['Y-m-d', 'Y-m-d H:i:s', 'Y/m/d', 'd/m/Y', 'd-m-Y'];
        
        foreach ($formats as $format) {
            $d = DateTime::createFromFormat($format, $date);
            if ($d && $d->format($format) === $date) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Add validation error
     */
    private function addError($message)
    {
        $this->validationErrors[] = $message;
    }

    /**
     * Add validation warning
     */
    private function addWarning($message)
    {
        $this->validationWarnings[] = $message;
    }

    /**
     * Get validation results
     */
    private function getValidationResult()
    {
        return [
            'valid' => empty($this->validationErrors),
            'errors' => $this->validationErrors,
            'warnings' => $this->validationWarnings,
            'error_count' => count($this->validationErrors),
            'warning_count' => count($this->validationWarnings)
        ];
    }

    /**
     * Validate data integrity across the entire system
     */
    public function validateSystemIntegrity()
    {
        $results = [
            'collections' => [],
            'overall_valid' => true,
            'total_errors' => 0,
            'total_warnings' => 0
        ];

        // Get all collections
        $collections = $this->collectionResolver->getAllCollections();
        
        foreach ($collections as $collection) {
            $collectionId = $collection['id'];
            $collectionName = $collection['data']['name'] ?? "Collection {$collectionId}";
            
            // Validate all nodes in this collection
            $nodes = $this->nodeRepository->getByType((string)$collectionId);
            $collectionResults = [
                'name' => $collectionName,
                'id' => $collectionId,
                'node_count' => count($nodes),
                'errors' => [],
                'warnings' => []
            ];
            
            foreach ($nodes as $node) {
                $validation = $this->validateNode([
                    'type' => $node['type'],
                    'data' => $node['data']
                ], true, $node['id']);
                
                if (!$validation['valid']) {
                    foreach ($validation['errors'] as $error) {
                        $collectionResults['errors'][] = "Node {$node['id']}: {$error}";
                    }
                }
                
                foreach ($validation['warnings'] as $warning) {
                    $collectionResults['warnings'][] = "Node {$node['id']}: {$warning}";
                }
            }
            
            $collectionResults['valid'] = empty($collectionResults['errors']);
            $results['collections'][] = $collectionResults;
            
            if (!$collectionResults['valid']) {
                $results['overall_valid'] = false;
            }
            
            $results['total_errors'] += count($collectionResults['errors']);
            $results['total_warnings'] += count($collectionResults['warnings']);
        }
        
        return $results;
    }
}
