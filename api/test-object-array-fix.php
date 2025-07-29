<?php
// Test script to verify object/array handling fix

require_once './config/Database.php';
require_once './services/NodeSaver.php';

$database = new Database();
$db = $database->connect();

echo "🧪 Testing Object/Array Handling Fix\n\n";

try {
    $nodeSaver = new NodeSaver($db);
    
    // Test 1: Create a simple node
    echo "1. Testing node creation with array data...\n";
    $testData = [
        'name' => 'Test Node',
        'description' => 'Testing object/array conversion'
    ];
    
    $result = $nodeSaver->create('1', $testData, null);
    echo "✅ Node created successfully with ID: " . $result['id'] . "\n\n";
    
    // Test 2: Update the node
    echo "2. Testing node update with array data...\n";
    $updateData = [
        'name' => 'Updated Test Node',
        'description' => 'Updated description',
        'status' => 'active'
    ];
    
    $updateResult = $nodeSaver->update($result['id'], $updateData);
    echo "✅ Node updated successfully\n\n";
    
    // Test 3: Test with stdClass object (simulating JSON input)
    echo "3. Testing with stdClass object (like from json_decode)...\n";
    $objectData = new stdClass();
    $objectData->name = 'Object Test Node';
    $objectData->description = 'Testing stdClass handling';
    
    $objectResult = $nodeSaver->update($result['id'], $objectData);
    echo "✅ Node updated with stdClass object successfully\n\n";
    
    // Test 4: Clean up
    echo "4. Cleaning up test data...\n";
    $deleteResult = $nodeSaver->delete($result['id']);
    echo "✅ Test node deleted\n\n";
    
    echo "🎉 All tests passed! Object/Array handling is working correctly.\n";
    
} catch (Exception $e) {
    echo "❌ Test failed: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}
?>
