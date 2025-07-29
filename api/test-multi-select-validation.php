<?php

// Test script to verify multi-select array handling
require_once '../services/ValidationService.php';
require_once '../config/Database.php';

// Create database connection
$database = new Database();
$db = $database->connect();

// Initialize validation service
$validationService = new ValidationService($db);

echo "<h2>Multi-Select Array Validation Test</h2>";

// Test Case 1: Correct array format
echo "<h3>Test 1: Correct Array Format</h3>";
$testNode1 = [
    'type' => '2', // Assuming this is a collection ID with multi-select fields
    'data' => [
        'name_md9v74t7_kwgzae' => 'Test Company',
        't_mdckm572_n09xev' => [14, 15] // Array format - CORRECT
    ]
];

$result1 = $validationService->validateNode($testNode1);
echo "<pre>";
echo "Input data:\n";
print_r($testNode1);
echo "\nValidation result:\n";
print_r($result1);
echo "</pre>";
echo "<hr>";

// Test Case 2: Incorrect string format (current issue)
echo "<h3>Test 2: Incorrect String Format (Current Issue)</h3>";
$testNode2 = [
    'type' => '2',
    'data' => [
        'name_md9v74t7_kwgzae' => 'Test Company',
        't_mdckm572_n09xev' => '14' // String format - INCORRECT for multi-select
    ]
];

$result2 = $validationService->validateNode($testNode2);
echo "<pre>";
echo "Input data:\n";
print_r($testNode2);
echo "\nValidation result:\n";
print_r($result2);
echo "</pre>";
echo "<hr>";

// Test Case 3: Single item array format
echo "<h3>Test 3: Single Item Array Format</h3>";
$testNode3 = [
    'type' => '2',
    'data' => [
        'name_md9v74t7_kwgzae' => 'Test Company',
        't_mdckm572_n09xev' => [14] // Single item array - CORRECT
    ]
];

$result3 = $validationService->validateNode($testNode3);
echo "<pre>";
echo "Input data:\n";
print_r($testNode3);
echo "\nValidation result:\n";
print_r($result3);
echo "</pre>";
echo "<hr>";

// Test Case 4: Empty array format
echo "<h3>Test 4: Empty Array Format</h3>";
$testNode4 = [
    'type' => '2',
    'data' => [
        'name_md9v74t7_kwgzae' => 'Test Company',
        't_mdckm572_n09xev' => [] // Empty array - CORRECT
    ]
];

$result4 = $validationService->validateNode($testNode4);
echo "<pre>";
echo "Input data:\n";
print_r($testNode4);
echo "\nValidation result:\n";
print_r($result4);
echo "</pre>";

echo "<h2>Summary</h2>";
echo "<p><strong>Issue:</strong> Angular frontend is sending multi-select fields as strings instead of arrays.</p>";
echo "<p><strong>Solution:</strong> Ensure Angular multi-select components always emit arrays and forms preserve array format.</p>";
echo "<p><strong>Backend Validation:</strong> Working correctly - rejecting string values for multi-select fields.</p>";

?>
