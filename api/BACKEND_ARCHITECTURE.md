# 🚀 PHP Backend Architecture Documentation

## 📋 Project Overview

**Nodes API** is an enterprise-grade, object-oriented PHP backend that provides a dynamic node management system with automatic relationship hydration, bidirectional sync, and comprehensive validation. Built with modern OOP principles and transaction safety.

---

## 🏗️ Core Architecture

### **Technology Stack**
- **PHP 8.0+** - Modern object-oriented programming
- **MySQL 8.0** - JSON column support for flexible data storage
- **Docker** - Containerized development environment
- **PDO** - Secure database abstraction layer

### **Database Schema**
```sql
-- Core node storage with JSON data
CREATE TABLE `nodes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `type` varchar(50) DEFA## 🚀 Key Features & Benefits

### **✨ Dynamic Schema Support**
- **Runtime collection creation** - No database schema changes needed
- **Flexible field types** - Text, numbers, dates, relationships, JSON objects
- **Group organization** - Logical field grouping for complex forms

### **🔗 Intelligent Relationship Management**
- **Automatic hydration** - Related data populated transparently
- **Bidirectional sync** - Reverse relationships maintained automatically
- **Performance optimized** - Cached schemas and batch operations

### **🔍 Advanced Meta Values System**
- **Automatic field extraction** - All data fields indexed for fast searching
- **SQL-based querying** - Efficient searches without JSON parsing
- **Multi-criteria searches** - Complex filtering with optimal performance
- **Statistics and analytics** - Comprehensive data insights
- **Orphan cleanup** - Automatic maintenance of data integrity

### **🛡️ Enterprise-Grade Reliability**    -- e.g., 'collection', 'company', 'director'
  `data` json DEFAULT NULL,               -- Flexible JSON storage
  `parent_id` int DEFAULT NULL,           -- Hierarchical relationships
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
);

-- Enhanced meta values table for efficient querying
CREATE TABLE `meta_values` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `node_id` INT NOT NULL,
  `collection_id` INT,
  `key` VARCHAR(255),
  `value` TEXT,
  `path` VARCHAR(255), -- optional: e.g., "address.city"
  `entity_type` VARCHAR(50), -- e.g., "user", "company", "submission"
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_node_id` (`node_id`),
  KEY `idx_collection_id` (`collection_id`),
  KEY `idx_key` (`key`),
  KEY `idx_entity_type` (`entity_type`),
  KEY `idx_key_value` (`key`, `value`(255)),
  KEY `idx_node_key` (`node_id`, `key`)
);

-- Legacy relationship table (deprecated in favor of JSON storage)
CREATE TABLE `node_relationships` (
  `id` int NOT NULL AUTO_INCREMENT,
  `from_node_id` int DEFAULT NULL,
  `to_node_id` int DEFAULT NULL,
  `relation_type` varchar(50) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
);

-- User management
CREATE TABLE `user` (
  `UserId` varchar(225) NOT NULL,
  `CompanyId` varchar(225) DEFAULT NULL,
  `UserType` varchar(30) NOT NULL,
  `Name` varchar(100) NOT NULL,
  `Email` varchar(500) NOT NULL,
  -- Additional user fields...
  PRIMARY KEY (`UserId`)
);
```

### **Project Structure**
```
api/
├── api-nodes/              # REST API endpoints
│   ├── node/               # Node CRUD operations
│   │   ├── add-node.php
│   │   ├── update-node.php
│   │   ├── get-node.php
│   │   ├── get-nodes.php
│   │   ├── delete-node.php
│   │   └── get-collection-options.php
│   ├── account/            # User management
│   └── upload/             # File handling
├── services/               # OOP Service Layer
│   ├── NodeSaver.php       # High-level orchestrator
│   ├── NodeRepository.php  # Low-level DB operations
│   ├── CollectionResolver.php  # Schema management
│   ├── RelationshipResolver.php # Data hydration
│   ├── ReverseRelationshipSync.php # Bidirectional sync
│   ├── ValidationService.php    # Data validation
│   ├── MetaValueSyncService.php # Meta values extraction & querying
│   └── AuditService.php    # Change tracking
├── models/                 # Data Models
│   ├── Node.php           # Legacy node class (deprecated)
│   ├── NodeRelationship.php
│   └── User.php
├── config/                 # Configuration
│   ├── Database.php       # PDO connection
│   └── headers.php        # CORS headers
└── common/                 # Shared utilities
    └── common.php
```

---

## 🎯 OOP Service Architecture

### **🎯 NodeSaver** - High-Level Orchestrator
**Purpose**: Transaction-safe node lifecycle management

**Key Features**:
- **Full transaction safety** - All operations wrapped in DB transactions
- **Comprehensive validation** - Data integrity before save
- **Relationship hydration** - Automatic related data population
- **Bidirectional sync** - Reverse relationship management
- **Audit trail** - Operation logging and tracking

```php
class NodeSaver
{
    /**
     * Create a new node with full relationship handling
     */
    public function create($type, $data, $parentId = null)
    {
        try {
            $this->db->beginTransaction();
            
            // 1. Validate data integrity
            $validation = $this->validationService->validateNode([
                'type' => $type,
                'data' => $data
            ]);
            
            // 2. Save node to database
            $node = $this->nodeRepository->create($type, $data, $parentId);
            
            // 3. Hydrate relationships
            $hydratedNode = $this->relationshipResolver->hydrateNode($node);
            
            // 4. Sync reverse relationships
            $this->reverseSync->syncForNode($hydratedNode);
            
            // 5. Audit logging
            $this->auditService->logCreate($hydratedNode);
            
            $this->db->commit();
            return $hydratedNode;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
}
```

### **🗄️ NodeRepository** - Database Operations
**Purpose**: Low-level CRUD operations with JSON handling

**Features**:
- **JSON data management** - Proper encoding/decoding
- **Prepared statements** - SQL injection protection
- **Batch operations** - Efficient bulk processing
- **Error handling** - Graceful failure management

```php
class NodeRepository
{
    /**
     * Create new node with JSON data encoding
     */
    public function create($type, $data, $parentId = null)
    {
        $query = "INSERT INTO nodes (type, data, parent_id) VALUES (?, ?, ?)";
        $stmt = $this->db->prepare($query);
        
        $result = $stmt->execute([
            $type,
            json_encode($data),  // Automatic JSON encoding
            $parentId
        ]);
        
        if (!$result) {
            throw new Exception("Failed to create node");
        }
        
        return $this->findById($this->db->lastInsertId());
    }
    
    /**
     * Batch operations for performance
     */
    public function createBatch($nodes)
    {
        $this->db->beginTransaction();
        
        try {
            $insertedNodes = [];
            foreach ($nodes as $nodeData) {
                $node = $this->create(
                    $nodeData['type'],
                    $nodeData['data'],
                    $nodeData['parentId'] ?? null
                );
                $insertedNodes[] = $node;
            }
            
            $this->db->commit();
            return $insertedNodes;
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
}
```

### **🔧 CollectionResolver** - Schema Management
**Purpose**: Collection schema caching and field analysis

**Features**:
- **Multi-level caching** - Static and instance-level caching
- **Schema validation** - Field definition integrity
- **Performance optimization** - Reduced database queries
- **Cache statistics** - Performance monitoring

```php
class CollectionResolver
{
    private static $globalCache = [];    // Static cache across requests
    private $instanceCache = [];         // Instance-level cache
    
    /**
     * Get collection schema with caching
     */
    public function getCollectionById($collectionId)
    {
        $cacheKey = "collection_$collectionId";
        
        // Check static cache first
        if (isset(self::$globalCache[$cacheKey])) {
            return self::$globalCache[$cacheKey];
        }
        
        // Check instance cache
        if (isset($this->instanceCache[$cacheKey])) {
            return $this->instanceCache[$cacheKey];
        }
        
        // Load from database
        $collection = $this->nodeRepository->findById($collectionId);
        
        if (!$collection || $collection['type'] !== 'collection') {
            throw new Exception("Collection not found: $collectionId");
        }
        
        // Cache the result
        $this->instanceCache[$cacheKey] = $collection;
        self::$globalCache[$cacheKey] = $collection;
        
        return $collection;
    }
    
    /**
     * Analyze collection fields for relationships
     */
    public function getRelationshipFields($collectionId)
    {
        $collection = $this->getCollectionById($collectionId);
        $data = json_decode($collection['data'], true);
        
        $relationshipFields = [];
        
        if (isset($data['fields'])) {
            foreach ($data['fields'] as $field) {
                if ($field['type'] === 'select' && $field['source'] === 'collection') {
                    $relationshipFields[] = $field;
                }
            }
        }
        
        return $relationshipFields;
    }
}
```

### **🔗 RelationshipResolver** - Data Hydration
**Purpose**: Automatic relationship data population

**Core Innovation**: **Hydrated Fields Pattern**
- **Raw fields**: Store ID references (`director_id: "14"`)
- **Hydrated fields**: Auto-populated resolved data (`__director_id: {object}`)

```php
class RelationshipResolver
{
    /**
     * Hydrate all relationships in a node
     */
    public function hydrateNode($node)
    {
        if (!isset($node['data'])) {
            return $node;
        }
        
        $data = json_decode($node['data'], true);
        $hydratedData = $data;
        
        // Find collection schema for this node type
        $collections = $this->nodeRepository->findByType('collection');
        $targetCollection = null;
        
        foreach ($collections as $collection) {
            $collectionData = json_decode($collection['data'], true);
            if ($collectionData['targetType'] === $node['type']) {
                $targetCollection = $collection;
                break;
            }
        }
        
        if (!$targetCollection) {
            return $node; // No schema found, return as-is
        }
        
        // Get relationship fields from schema
        $relationshipFields = $this->collectionResolver->getRelationshipFields($targetCollection['id']);
        
        // Hydrate each relationship field
        foreach ($relationshipFields as $field) {
            $fieldKey = $field['key'];
            
            if (isset($data[$fieldKey])) {
                $hydratedData = $this->hydrateField($hydratedData, $field, $data[$fieldKey]);
            }
        }
        
        // Update node with hydrated data
        $node['data'] = json_encode($hydratedData);
        return $node;
    }
    
    /**
     * Hydrate a single relationship field
     */
    private function hydrateField($data, $field, $value)
    {
        $hydratedKey = '__' . $field['key'];
        
        if ($field['multiple']) {
            // Handle many relationships (array of IDs)
            $ids = is_array($value) ? $value : [$value];
            $hydratedObjects = [];
            
            foreach ($ids as $id) {
                if ($id) {
                    $relatedNode = $this->nodeRepository->findById($id);
                    if ($relatedNode) {
                        $relatedData = json_decode($relatedNode['data'], true);
                        $hydratedObjects[] = [
                            'id' => $relatedNode['id'],
                            'type' => $relatedNode['type'],
                            ...$relatedData
                        ];
                    }
                }
            }
            
            $data[$hydratedKey] = $hydratedObjects;
            
        } else {
            // Handle single relationship (single ID)
            if ($value) {
                $relatedNode = $this->nodeRepository->findById($value);
                if ($relatedNode) {
                    $relatedData = json_decode($relatedNode['data'], true);
                    $data[$hydratedKey] = [
                        'id' => $relatedNode['id'],
                        'type' => $relatedNode['type'],
                        ...$relatedData
                    ];
                }
            }
        }
        
        return $data;
    }
}
```

### **🔄 ReverseRelationshipSync** - Bidirectional Relationships
**Purpose**: Maintain relationship consistency across nodes

**Pattern**: When `Company.director_id = "14"`, automatically update `Director.companies[]`

```php
class ReverseRelationshipSync
{
    /**
     * Sync reverse relationships for a node
     */
    public function syncForNode($node)
    {
        $data = json_decode($node['data'], true);
        
        // Find collection schema
        $collections = $this->nodeRepository->findByType('collection');
        $sourceCollection = null;
        
        foreach ($collections as $collection) {
            $collectionData = json_decode($collection['data'], true);
            if ($collectionData['targetType'] === $node['type']) {
                $sourceCollection = $collection;
                break;
            }
        }
        
        if (!$sourceCollection) return;
        
        // Get relationship fields with reverse sync
        $relationshipFields = $this->collectionResolver->getRelationshipFields($sourceCollection['id']);
        
        foreach ($relationshipFields as $field) {
            if (isset($field['reverseField']) && isset($data[$field['key']])) {
                $this->syncReverseField($node, $field, $data[$field['key']]);
            }
        }
    }
    
    /**
     * Sync a specific reverse relationship
     */
    private function syncReverseField($sourceNode, $field, $value)
    {
        $targetCollectionId = $field['sourceCollectionId'];
        $reverseField = $field['reverseField'];
        
        // Handle single relationship
        if (!$field['multiple'] && $value) {
            $targetNode = $this->nodeRepository->findById($value);
            if ($targetNode) {
                $this->addToReverseArray($targetNode, $reverseField, $sourceNode['id']);
            }
        }
        
        // Handle multiple relationships
        if ($field['multiple'] && is_array($value)) {
            foreach ($value as $targetId) {
                if ($targetId) {
                    $targetNode = $this->nodeRepository->findById($targetId);
                    if ($targetNode) {
                        $this->addToReverseArray($targetNode, $reverseField, $sourceNode['id']);
                    }
                }
            }
        }
    }
    
    /**
     * Add ID to reverse relationship array
     */
    private function addToReverseArray($targetNode, $reverseField, $sourceId)
    {
        $data = json_decode($targetNode['data'], true);
        
        if (!isset($data[$reverseField])) {
            $data[$reverseField] = [];
        }
        
        if (!in_array($sourceId, $data[$reverseField])) {
            $data[$reverseField][] = $sourceId;
        }
        
        // Update the target node
        $this->nodeRepository->update($targetNode['id'], $data);
    }
}
```

### **🔍 MetaValueSyncService** - Advanced Querying & Search
**Purpose**: Extract and sync all data fields to a dedicated table for efficient querying

**Key Innovation**: **Flattened Data Structure**
- **Automatic extraction**: Every field in `node.data` becomes a separate meta_values record
- **Efficient querying**: SQL queries across all data without JSON parsing
- **Advanced search**: Complex multi-field searches with optimal performance

```php
class MetaValueSyncService
{
    /**
     * Sync node data to meta_values table
     */
    public function sync($node)
    {
        $nodeId = $node['id'];
        $type = $node['type'];
        $data = $node['data'];

        // 1. Clear old values
        $this->clearNodeValues($nodeId);

        // 2. Extract each field to meta_values
        foreach ($data as $key => $value) {
            // Skip hydrated fields (__ prefixed)
            if (strpos($key, '__') === 0) continue;
            
            // Insert each field as separate record
            $this->insertMetaValue($nodeId, $type, $key, $value);
        }
    }
    
    /**
     * Advanced search capabilities
     */
    public function searchByMetaValue($key, $value, $entityType = null)
    {
        // Find all nodes with specific field value
        // Example: Find all companies in "Technology" industry
        $query = "SELECT DISTINCT node_id FROM meta_values 
                  WHERE `key` = ? AND `value` = ?";
        
        if ($entityType) {
            $query .= " AND entity_type = ?";
        }
        
        return $this->executeQuery($query, $params);
    }
}
```

**Usage Examples**:
```php
// Find all technology companies
$techCompanies = $metaSync->searchByMetaValue('industry', 'Technology', 'company');

// Find all users with specific email
$users = $metaSync->searchByMetaValue('email', 'john@example.com', 'user');

// Advanced multi-criteria search
SELECT DISTINCT mv.node_id 
FROM meta_values mv 
WHERE mv.node_id IN (
    SELECT node_id FROM meta_values WHERE `key` = 'industry' AND `value` = 'Technology'
) AND mv.node_id IN (
    SELECT node_id FROM meta_values WHERE `key` = 'employees_count' AND `value` > '100'
);
```

### **✅ ValidationService** - Data Integrity
**Purpose**: Comprehensive data validation before save

```php
class ValidationService
{
    /**
     * Validate node data against schema
     */
    public function validateNode($nodeData)
    {
        $errors = [];
        $warnings = [];
        
        // Basic validation
        if (empty($nodeData['type'])) {
            $errors[] = "Node type is required";
        }
        
        if (!isset($nodeData['data'])) {
            $errors[] = "Node data is required";
        }
        
        // Schema-based validation for collections
        if ($nodeData['type'] !== 'collection') {
            $schemaValidation = $this->validateAgainstSchema($nodeData);
            $errors = array_merge($errors, $schemaValidation['errors']);
            $warnings = array_merge($warnings, $schemaValidation['warnings']);
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'warnings' => $warnings
        ];
    }
    
    /**
     * Validate against collection schema
     */
    private function validateAgainstSchema($nodeData)
    {
        $errors = [];
        $warnings = [];
        
        // Find collection schema for this type
        $collections = $this->nodeRepository->findByType('collection');
        $schema = null;
        
        foreach ($collections as $collection) {
            $collectionData = json_decode($collection['data'], true);
            if ($collectionData['targetType'] === $nodeData['type']) {
                $schema = $collectionData;
                break;
            }
        }
        
        if (!$schema) {
            $warnings[] = "No schema found for type: " . $nodeData['type'];
            return ['errors' => $errors, 'warnings' => $warnings];
        }
        
        // Validate required fields
        foreach ($schema['fields'] as $field) {
            if ($field['required'] && empty($nodeData['data'][$field['key']])) {
                $errors[] = "Required field missing: " . $field['label'];
            }
        }
        
        // Validate relationship references
        foreach ($schema['fields'] as $field) {
            if ($field['type'] === 'select' && $field['source'] === 'collection') {
                $this->validateRelationshipField($nodeData['data'], $field, $errors);
            }
        }
        
        return ['errors' => $errors, 'warnings' => $warnings];
    }
}
```

---

## 🌐 REST API Endpoints

### **Node Management**
```
POST   /api-nodes/node/add-node.php           # Create new node
PUT    /api-nodes/node/update-node.php        # Update existing node
GET    /api-nodes/node/get-node.php?nodeId=X  # Get single node (hydrated)
GET    /api-nodes/node/get-nodes.php?type=X   # Get nodes by type (hydrated)
DELETE /api-nodes/node/delete-node.php?nodeId=X  # Delete node
POST   /api-nodes/node/add-nodes-batch.php    # Batch create
PUT    /api-nodes/node/update-nodes-batch.php # Batch update
```

### **Collection Support**
```
GET /api-nodes/node/get-collection-options.php?collectionId=X&labelField=name
# Returns: [{"label": "John Doe", "value": "14"}, ...]
```

### **Meta Values Querying**
```
GET /api-nodes/node/meta-values.php?action=search&key=industry&value=Technology&entity_type=company
# Search nodes by key-value pairs

GET /api-nodes/node/meta-values.php?action=node_meta&node_id=123
# Get all meta values for specific node

GET /api-nodes/node/meta-values.php?action=statistics
# Get meta values statistics

GET /api-nodes/node/meta-values.php?action=cleanup
# Clean up orphaned meta values

POST /api-nodes/node/meta-values.php?action=advanced_search
# Advanced multi-criteria search
Body: [{"key": "industry", "value": "Technology"}, {"key": "employees_count", "value": "150"}]
```

### **System Monitoring**
```
GET /api-nodes/node/system-health.php?action=health    # System status
GET /api-nodes/node/system-health.php?action=validate # Full validation
GET /api-nodes/node/demo-complete-system.php          # Feature demo
```

---

## 🔄 Relationship Management Patterns

### **JSON Storage Strategy**

**Single Relationship**:
```json
{
  "director_id": "14",           // Raw storage: Single ID
  "__director_id": {             // Hydrated display: Full object
    "id": 14,
    "name": "John Doe",
    "email": "john@example.com"
  }
}
```

**Multiple Relationship**:
```json
{
  "employees": ["12", "15", "18"],  // Raw storage: Array of IDs
  "__employees": [                  // Hydrated display: Array of objects
    {"id": 12, "name": "Alice Smith"},
    {"id": 15, "name": "Bob Jones"},
    {"id": 18, "name": "Carol Brown"}
  ]
}
```

### **Bidirectional Sync Example**

**Scenario**: Company → Director relationship with reverse sync

```php
// When creating: Company.director_id = "14"
// System automatically updates: Director.companies = ["1", "5", "8"]

// Collection Schema:
{
  "fields": [
    {
      "key": "director_id",
      "type": "select",
      "sourceCollectionId": 4,      // Director collection
      "labelField": "name",
      "reverseField": "companies"   // Field in Director to update
    }
  ]
}
```

---

## 🛡️ Security & Performance

### **Security Features**
- **Prepared statements** - SQL injection prevention
- **JSON encoding/decoding** - XSS protection
- **Transaction safety** - Data integrity
- **Input validation** - Data sanitization
- **CORS headers** - Cross-origin security

### **Performance Optimizations**
- **Multi-level caching** - Reduced database queries
- **Batch operations** - Efficient bulk processing
- **Lazy hydration** - On-demand relationship loading
- **Connection pooling** - Database efficiency
- **Query optimization** - Indexed lookups

### **Error Handling**
```php
try {
    $this->db->beginTransaction();
    
    // Complex multi-step operation
    $result = $this->performOperation();
    
    $this->db->commit();
    return $result;
    
} catch (Exception $e) {
    $this->db->rollback();
    
    // Log error details
    error_log("Operation failed: " . $e->getMessage());
    
    // Return user-friendly error
    http_response_code(400);
    echo json_encode(['error' => 'Operation failed']);
}
```

---

## 🚀 Key Features & Benefits

### **✨ Dynamic Schema Support**
- **Runtime collection creation** - No database schema changes needed
- **Flexible field types** - Text, numbers, dates, relationships, JSON
- **Group organization** - Logical field grouping for complex forms

### **🔗 Intelligent Relationship Management**
- **Automatic hydration** - Related data populated transparently
- **Bidirectional sync** - Reverse relationships maintained automatically
- **Performance optimized** - Cached schemas and batch operations

### **🛡️ Enterprise-Grade Reliability**
- **Transaction safety** - All operations atomic
- **Comprehensive validation** - Data integrity enforced
- **Audit trails** - Change tracking and logging
- **Error recovery** - Graceful failure handling

### **⚡ High Performance**
- **Advanced caching** - Multi-level cache strategy
- **Batch operations** - Efficient bulk processing
- **Query optimization** - Minimal database impact
- **Connection management** - Efficient resource usage

---

## 🎯 Usage Examples

### **Creating a Company with Director Relationship**
```php
// 1. Create Director first
$director = $nodeSaver->create('director', [
    'name' => 'John Doe',
    'email' => 'john@example.com'
]);

// 2. Create Company with relationship
$company = $nodeSaver->create('company', [
    'name' => 'ABC Corp',
    'director_id' => $director['id']  // Creates relationship
]);

// 3. System automatically:
// - Validates relationship reference
// - Hydrates director data in company
// - Updates director's companies array
// - Logs all operations for audit
```

### **Collection Schema Example**
```php
// Collection defining Company structure
$companyCollection = $nodeSaver->create('collection', [
    'name' => 'Companies',
    'type' => 'collection',
    'targetType' => 'company',
    'fields' => [
        [
            'key' => 'name',
            'label' => 'Company Name', 
            'type' => 'text',
            'required' => true
        ],
        [
            'key' => 'director_id',
            'label' => 'Director',
            'type' => 'select',
            'source' => 'collection',
            'sourceCollectionId' => 4,  // Director collection ID
            'labelField' => 'name',     // Show director name
            'reverseField' => 'companies'  // Bidirectional sync
        ]
    ],
    'groups' => [
        ['id' => 'basic', 'name' => 'Basic Information', 'order' => 1]
    ]
]);
```

---

## 🔧 Development Guidelines

### **Service Creation**
- **Single responsibility** - Each service has one clear purpose
- **Dependency injection** - Services receive dependencies in constructor
- **Error handling** - All methods include try-catch blocks
- **Transaction safety** - Database operations wrapped in transactions

### **API Endpoint Pattern**
```php
// Standard endpoint structure
include_once '../../config/Database.php';
include_once '../../services/NodeSaver.php';

$data = json_decode(file_get_contents("php://input"), true);

try {
    $database = new Database();
    $db = $database->connect();
    $nodeSaver = new NodeSaver($db);
    
    $result = $nodeSaver->create(
        $data['type'],
        $data['data'], 
        $data['parentId'] ?? null
    );
    
    echo json_encode($result);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
```

### **Database Best Practices**
- **JSON columns** for flexible data storage
- **Prepared statements** for security
- **Indexes** on frequently queried fields
- **Foreign key constraints** where appropriate

This documentation serves as the **complete reference** for the PHP backend architecture, covering all services, patterns, and design decisions used in the Nodes system.
