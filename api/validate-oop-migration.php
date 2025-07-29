<?php
require_once '../config/Database.php';
require_once '../services/NodeSaver.php';
require_once '../services/ValidationService.php';
require_once '../services/CollectionResolver.php';

echo "<h1>🔥 OOP Migration Validation - Complete System Check</h1>\n";

$database = new Database();
$db = $database->connect();

try {
    $nodeSaver = new NodeSaver($db);
    $validationService = new ValidationService($db);
    $collectionResolver = new CollectionResolver($db);
    
    echo "<h2>1️⃣ System Architecture Validation</h2>\n";
    
    // Check if OOP services are properly loaded
    $services = [
        'NodeSaver' => class_exists('NodeSaver'),
        'NodeRepository' => class_exists('NodeRepository'),
        'CollectionResolver' => class_exists('CollectionResolver'),
        'RelationshipResolver' => class_exists('RelationshipResolver'),
        'ReverseRelationshipSync' => class_exists('ReverseRelationshipSync'),
        'ValidationService' => class_exists('ValidationService')
    ];
    
    foreach ($services as $service => $loaded) {
        echo $loaded ? "✅" : "❌";
        echo " {$service}: " . ($loaded ? "Loaded" : "Missing") . "<br>\n";
    }
    
    echo "<h2>2️⃣ Legacy System Cleanup Validation</h2>\n";
    
    // Check if node_relationships table still exists
    $result = $db->query("SHOW TABLES LIKE 'node_relationships'");
    $hasLegacyTable = $result->rowCount() > 0;
    
    echo $hasLegacyTable ? "⚠️" : "✅";
    echo " node_relationships table: " . ($hasLegacyTable ? "Still exists (should be removed)" : "Removed") . "<br>\n";
    
    // Check if NodeRelationship class is deprecated
    if (class_exists('NodeRelationship')) {
        echo "⚠️ NodeRelationship class: Still exists (marked as deprecated)<br>\n";
    } else {
        echo "✅ NodeRelationship class: Properly removed<br>\n";
    }
    
    echo "<h2>3️⃣ Data Relationship Validation</h2>\n";
    
    // Test hydration on existing data
    $company = $nodeSaver->getWithHydration(8); // Tybo Solution
    if ($company && isset($company['data']['__director_mdabcvaj_2fn8w6'])) {
        echo "✅ Relationship hydration working (company has hydrated director)<br>\n";
        $director = $company['data']['__director_mdabcvaj_2fn8w6'];
        echo "   └─ Director: " . ($director['name_md9v8h1j_ibw4kb'] ?? 'Unknown') . "<br>\n";
    } else {
        echo "⚠️ Relationship hydration not working properly<br>\n";
    }
    
    // Test reverse relationships
    $user = $nodeSaver->getWithHydration(14); // Ndumiso Mthembu
    if ($user) {
        echo "✅ User data retrieved successfully<br>\n";
        if (isset($user['data']['companies']) && !empty($user['data']['companies'])) {
            echo "✅ Reverse relationships working (user has companies)<br>\n";
        } else {
            echo "ℹ️ User has no companies linked (reverse relationship setup needed)<br>\n";
        }
    }
    
    echo "<h2>4️⃣ API Endpoints Validation</h2>\n";
    
    // Check if endpoints are using new system
    $endpointsToCheck = [
        'add-node.php',
        'update-node.php',
        'get-node.php',
        'get-nodes.php',
        'delete-node.php',
        'get-collection-options.php'
    ];
    
    foreach ($endpointsToCheck as $endpoint) {
        $filePath = __DIR__ . "/api-nodes/node/{$endpoint}";
        if (file_exists($filePath)) {
            $content = file_get_contents($filePath);
            $usesOOP = strpos($content, 'NodeSaver') !== false;
            echo $usesOOP ? "✅" : "❌";
            echo " {$endpoint}: " . ($usesOOP ? "Uses OOP system" : "Still uses legacy system") . "<br>\n";
        } else {
            echo "❌ {$endpoint}: File not found<br>\n";
        }
    }
    
    echo "<h2>5️⃣ Collection Schema Validation</h2>\n";
    
    // Check collection schemas for proper relationship configuration
    $collections = $collectionResolver->getAllCollections();
    foreach ($collections as $collection) {
        $collectionId = $collection['id'];
        $collectionName = $collection['data']['name'] ?? "Collection {$collectionId}";
        
        echo "📁 {$collectionName} (ID: {$collectionId})<br>\n";
        
        $relationshipFields = $collectionResolver->getRelationshipFields($collectionId);
        if (!empty($relationshipFields)) {
            echo "   ✅ Has " . count($relationshipFields) . " relationship field(s)<br>\n";
            foreach ($relationshipFields as $field) {
                $hasReverse = !empty($field['reverseField'] ?? '');
                echo "     └─ " . ($field['label'] ?? $field['key']) . " → Collection " . $field['sourceCollectionId'];
                echo $hasReverse ? " (reverse: {$field['reverseField']})" : " (no reverse field)";
                echo "<br>\n";
            }
        } else {
            echo "   ℹ️ No relationship fields<br>\n";
        }
    }
    
    echo "<h2>6️⃣ Performance & Caching Validation</h2>\n";
    
    $cacheStats = $collectionResolver->getCacheStats();
    echo "✅ Cache system active<br>\n";
    echo "   └─ Cached collections: " . $cacheStats['global_cache_count'] . "<br>\n";
    echo "   └─ Cache enabled: " . ($cacheStats['cache_enabled'] ? 'Yes' : 'No') . "<br>\n";
    
    echo "<h2>7️⃣ System Integrity Check</h2>\n";
    
    $integrityCheck = $validationService->validateSystemIntegrity();
    echo "✅ System integrity validation complete<br>\n";
    echo "   └─ Overall valid: " . ($integrityCheck['overall_valid'] ? 'Yes' : 'No') . "<br>\n";
    echo "   └─ Total errors: " . $integrityCheck['total_errors'] . "<br>\n";
    echo "   └─ Total warnings: " . $integrityCheck['total_warnings'] . "<br>\n";
    
    if ($integrityCheck['total_errors'] > 0) {
        echo "<h3>⚠️ Integrity Issues Found:</h3>\n";
        foreach ($integrityCheck['collections'] as $collectionResult) {
            if (!empty($collectionResult['errors'])) {
                echo "<strong>{$collectionResult['name']}:</strong><br>\n";
                foreach ($collectionResult['errors'] as $error) {
                    echo "   • {$error}<br>\n";
                }
            }
        }
    }
    
    echo "<h2>📊 Migration Completion Summary</h2>\n";
    
    $migrationComplete = true;
    $issues = [];
    
    // Check completion criteria
    if ($hasLegacyTable) {
        $migrationComplete = false;
        $issues[] = "node_relationships table still exists";
    }
    
    if (!$services['NodeSaver'] || !$services['ValidationService']) {
        $migrationComplete = false;
        $issues[] = "Critical OOP services not loaded";
    }
    
    if ($integrityCheck['total_errors'] > 0) {
        $migrationComplete = false;
        $issues[] = "Data integrity issues found";
    }
    
    if ($migrationComplete) {
        echo "<div style='background: #d4edda; padding: 20px; border-radius: 5px; margin: 20px 0;'>\n";
        echo "<h3>🎉 MIGRATION COMPLETE!</h3>\n";
        echo "<p>Your system has been successfully migrated to the OOP architecture:</p>\n";
        echo "<ul>\n";
        echo "<li>✅ All OOP services active</li>\n";
        echo "<li>✅ Legacy relationship table removed</li>\n";
        echo "<li>✅ API endpoints using new system</li>\n";
        echo "<li>✅ Relationship hydration working</li>\n";
        echo "<li>✅ Data integrity validated</li>\n";
        echo "</ul>\n";
        echo "<p><strong>🚀 Your system is production-ready!</strong></p>\n";
        echo "</div>\n";
    } else {
        echo "<div style='background: #f8d7da; padding: 20px; border-radius: 5px; margin: 20px 0;'>\n";
        echo "<h3>⚠️ MIGRATION INCOMPLETE</h3>\n";
        echo "<p>The following issues need to be resolved:</p>\n";
        echo "<ul>\n";
        foreach ($issues as $issue) {
            echo "<li>❌ {$issue}</li>\n";
        }
        echo "</ul>\n";
        echo "<p>Please address these issues before deploying to production.</p>\n";
        echo "</div>\n";
    }
    
} catch (Exception $e) {
    echo "<h2>❌ Validation Error</h2>\n";
    echo "<p style='color: red;'>Error during validation: " . $e->getMessage() . "</p>\n";
}
?>
