<?php
require_once '../config/Database.php';
require_once '../services/NodeSaver.php';
require_once '../services/CollectionResolver.php';

echo "<h1>Setting up OOP Node System with Reverse Relationships</h1>\n";

$database = new Database();
$db = $database->connect();
$nodeSaver = new NodeSaver($db);

try {
    echo "<h2>Step 1: Adding reverse field to Companies collection</h2>\n";
    
    // Get Companies collection (ID: 2)
    $companiesCollection = $nodeSaver->getRaw(2);
    if (!$companiesCollection) {
        throw new Exception("Companies collection not found");
    }
    
    $companiesSchema = $companiesCollection['data'];
    
    // Find the director field and add reverseField
    $directorFieldUpdated = false;
    foreach ($companiesSchema['fields'] as &$field) {
        if ($field['key'] === 'director_mdabcvaj_2fn8w6') {
            $field['reverseField'] = 'companies';
            $directorFieldUpdated = true;
            echo "✅ Added reverse field 'companies' to director field<br>\n";
            break;
        }
    }
    
    if (!$directorFieldUpdated) {
        echo "⚠️ Director field not found in Companies collection<br>\n";
    } else {
        // Update the collection
        $nodeSaver->update(2, $companiesSchema);
        echo "✅ Companies collection updated<br>\n";
    }

    echo "<h2>Step 2: Adding companies field to Users collection</h2>\n";
    
    // Get Users collection (ID: 4)
    $usersCollection = $nodeSaver->getRaw(4);
    if (!$usersCollection) {
        throw new Exception("Users collection not found");
    }
    
    $usersSchema = $usersCollection['data'];
    
    // Check if companies field already exists
    $companiesFieldExists = false;
    foreach ($usersSchema['fields'] as $field) {
        if ($field['key'] === 'companies') {
            $companiesFieldExists = true;
            break;
        }
    }
    
    if (!$companiesFieldExists) {
        // Add companies field to Users collection
        $companiesField = [
            'key' => 'companies',
            'type' => 'select',
            'label' => 'Companies',
            'source' => 'collection',
            'sourceCollectionId' => '2',
            'labelField' => 'name_md9v74t7_kwgzae',
            'options' => [],
            'multiple' => true,
            'required' => false,
            'placeholder' => '',
            'defaultValue' => ''
        ];
        
        $usersSchema['fields'][] = $companiesField;
        
        // Update the collection
        $nodeSaver->update(4, $usersSchema);
        echo "✅ Added companies field to Users collection<br>\n";
    } else {
        echo "✅ Companies field already exists in Users collection<br>\n";
    }

    echo "<h2>Step 3: Building reverse relationships</h2>\n";
    
    // Rebuild reverse relationships for the Companies collection
    $reverseSync = new ReverseRelationshipSync($db);
    $reverseSync->rebuildReverseRelationships('2');
    echo "✅ Rebuilt reverse relationships for Companies collection<br>\n";

    echo "<h2>Step 4: Testing the system</h2>\n";
    
    // Test: Get a company with hydrated director
    $company = $nodeSaver->getWithHydration(8); // Tybo Solution
    if ($company && isset($company['data']['__director_mdabcvaj_2fn8w6'])) {
        $director = $company['data']['__director_mdabcvaj_2fn8w6'];
        echo "✅ Company director hydrated: " . $director['name_md9v8h1j_ibw4kb'] . "<br>\n";
    }
    
    // Test: Get a user and check if companies are linked
    $user = $nodeSaver->getWithHydration(14); // Ndumiso Mthembu
    if ($user) {
        echo "✅ User retrieved: " . $user['data']['name_md9v8h1j_ibw4kb'] . "<br>\n";
        
        if (isset($user['data']['companies']) && !empty($user['data']['companies'])) {
            echo "✅ User has " . count($user['data']['companies']) . " companies linked<br>\n";
        } else {
            echo "ℹ️ User has no companies linked yet<br>\n";
        }
        
        if (isset($user['data']['__companies'])) {
            $companies = $user['data']['__companies'];
            echo "✅ User companies hydrated: " . count($companies) . " companies<br>\n";
            foreach ($companies as $company) {
                echo "  - " . $company['name_md9v74t7_kwgzae'] . "<br>\n";
            }
        }
    }

    echo "<h2>✅ OOP Node System Setup Complete!</h2>\n";
    echo "<p>The system now supports:</p>\n";
    echo "<ul>\n";
    echo "<li>✅ Modular OOP architecture with separate services</li>\n";
    echo "<li>✅ Automatic relationship hydration (__fieldName)</li>\n";
    echo "<li>✅ Reverse relationship synchronization</li>\n";
    echo "<li>✅ JSON-based ID references (no separate relationship table)</li>\n";
    echo "<li>✅ Transaction-safe operations</li>\n";
    echo "<li>✅ Validation and error handling</li>\n";
    echo "</ul>\n";
    
} catch (Exception $e) {
    echo "<h2>❌ Setup Error: " . $e->getMessage() . "</h2>\n";
    echo "<pre>" . $e->getTraceAsString() . "</pre>\n";
}
?>
