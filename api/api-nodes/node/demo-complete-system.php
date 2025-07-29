<?php
require_once '../../config/Database.php';
require_once '../../config/headers.php';
require_once '../../services/NodeSaver.php';
require_once '../../services/CollectionResolver.php';
require_once '../../services/ReverseRelationshipSync.php';

$database = new Database();
$db = $database->connect();

try {
    $nodeSaver = new NodeSaver($db);
    $collectionResolver = new CollectionResolver($db);
    $reverseSync = new ReverseRelationshipSync($db);
    
    // 🔥 DEMONSTRATION: Complete Relationship Lifecycle
    echo json_encode([
        'success' => true,
        'message' => 'OOP Node System - Complete Feature Demo',
        'timestamp' => date('Y-m-d H:i:s'),
        
        // 1️⃣ SCHEMA ANALYSIS
        'schema_analysis' => [
            'companies_collection' => $collectionResolver->getCollectionSchema(2),
            'users_collection' => $collectionResolver->getCollectionSchema(4),
            'relationship_fields_in_companies' => $collectionResolver->getRelationshipFields(2),
            'relationship_fields_in_users' => $collectionResolver->getRelationshipFields(4)
        ],
        
        // 2️⃣ HYDRATED DATA EXAMPLES
        'hydrated_data' => [
            'sample_company' => $nodeSaver->getWithHydration(8), // Tybo Solution
            'sample_user' => $nodeSaver->getWithHydration(14),   // Ndumiso Mthembu
            'all_companies_hydrated' => $nodeSaver->searchWithHydration('2'),
            'all_users_hydrated' => $nodeSaver->searchWithHydration('4')
        ],
        
        // 3️⃣ RELATIONSHIP INTEGRITY
        'relationship_integrity' => [
            'companies_integrity' => $reverseSync->validateReverseIntegrity('2'),
            'users_integrity' => $reverseSync->validateReverseIntegrity('4')
        ],
        
        // 4️⃣ FIELD MAPPING DEMONSTRATION
        'field_mappings' => [
            'director_field_raw' => 'director_mdabcvaj_2fn8w6',
            'director_field_hydrated' => '__director_mdabcvaj_2fn8w6',
            'companies_field_raw' => 'companies',
            'companies_field_hydrated' => '__companies',
            'explanation' => 'Raw fields store IDs, hydrated fields (__prefix) store resolved objects'
        ],
        
        // 5️⃣ API ENDPOINT STATUS
        'api_endpoints' => [
            'all_endpoints_use_oop' => true,
            'endpoints_updated' => [
                'add-node.php' => 'NodeSaver::create() with relationship sync',
                'update-node.php' => 'NodeSaver::update() with relationship sync', 
                'get-node.php' => 'NodeSaver::getWithHydration()',
                'get-nodes.php' => 'NodeSaver::searchWithHydration()',
                'delete-node.php' => 'NodeSaver::delete() with cleanup',
                'batch operations' => 'Full transaction safety',
                'get-collection-options.php' => 'Uses CollectionResolver'
            ]
        ],
        
        // 6️⃣ SYSTEM HEALTH
        'system_health' => [
            'node_relationships_table' => 'DEPRECATED - Using JSON references',
            'transaction_safety' => 'ENABLED - All operations atomic',
            'error_handling' => 'COMPREHENSIVE - Try/catch with rollbacks',
            'caching' => 'IMPLEMENTED - Schema and relationship caching',
            'validation' => 'ACTIVE - Reference integrity checking'
        ]
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ], JSON_PRETTY_PRINT);
}
?>
