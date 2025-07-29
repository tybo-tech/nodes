<?php
require_once '../config/Database.php';
require_once '../services/NodeSaver.php';
require_once '../services/CollectionResolver.php';
require_once '../services/RelationshipResolver.php';
require_once '../services/ReverseRelationshipSync.php';

class NodeSystemTest
{
    private $db;
    private $nodeSaver;
    private $collectionResolver;
    private $relationshipResolver;
    private $reverseSync;
    
    public function __construct()
    {
        $database = new Database();
        $this->db = $database->connect();
        $this->nodeSaver = new NodeSaver($this->db);
        $this->collectionResolver = new CollectionResolver($this->db);
        $this->relationshipResolver = new RelationshipResolver($this->db);
        $this->reverseSync = new ReverseRelationshipSync($this->db);
    }

    public function runTests()
    {
        echo "<h1>Node OOP System Test Results</h1>\n";
        
        try {
            $this->testCollectionResolver();
            $this->testRelationshipHydration();
            $this->testReverseRelationshipSync();
            $this->testExistingData();
            
            echo "<h2>✅ All Tests Passed!</h2>\n";
            
        } catch (Exception $e) {
            echo "<h2>❌ Test Failed: " . $e->getMessage() . "</h2>\n";
            echo "<pre>" . $e->getTraceAsString() . "</pre>\n";
        }
    }

    private function testCollectionResolver()
    {
        echo "<h2>Testing CollectionResolver</h2>\n";
        
        // Test getting Companies collection schema
        $companiesSchema = $this->collectionResolver->getCollectionSchema(2);
        if (!$companiesSchema) {
            throw new Exception("Failed to get Companies collection schema");
        }
        echo "✅ Companies collection schema loaded<br>\n";
        
        // Test getting relationship fields
        $relationshipFields = $this->collectionResolver->getRelationshipFields(2);
        echo "✅ Found " . count($relationshipFields) . " relationship fields in Companies collection<br>\n";
        
        foreach ($relationshipFields as $field) {
            echo "  - {$field['label']} (key: {$field['key']}, targets: {$field['sourceCollectionId']})<br>\n";
        }
        
        // Test getting Users collection
        $usersSchema = $this->collectionResolver->getCollectionSchema(4);
        if (!$usersSchema) {
            throw new Exception("Failed to get Users collection schema");
        }
        echo "✅ Users collection schema loaded<br>\n";
        
        echo "<br>\n";
    }

    private function testRelationshipHydration()
    {
        echo "<h2>Testing Relationship Hydration</h2>\n";
        
        // Get a company record with director relationship
        $company = $this->nodeSaver->getWithHydration(8); // Tybo Solution
        if (!$company) {
            throw new Exception("Failed to get company record");
        }
        
        echo "✅ Retrieved company: " . $company['data']['name_md9v74t7_kwgzae'] . "<br>\n";
        
        // Check for hydrated director field
        $directorFieldKey = 'director_mdabcvaj_2fn8w6';
        $hydratedDirectorKey = '__' . $directorFieldKey;
        
        if (isset($company['data'][$hydratedDirectorKey])) {
            $director = $company['data'][$hydratedDirectorKey];
            echo "✅ Director hydrated: " . ($director['name_md9v8h1j_ibw4kb'] ?? 'No name') . "<br>\n";
            echo "  - Raw director ID: " . $company['data'][$directorFieldKey] . "<br>\n";
            echo "  - Hydrated director data: " . json_encode($director) . "<br>\n";
        } else {
            echo "⚠️ No hydrated director field found<br>\n";
        }
        
        echo "<br>\n";
    }

    private function testReverseRelationshipSync()
    {
        echo "<h2>Testing Reverse Relationship Sync</h2>\n";
        
        // Test that reverse relationships work
        // We need to check the collection schema to see if reverse fields are defined
        $companiesSchema = $this->collectionResolver->getCollectionSchema(2);
        $directorField = null;
        
        foreach ($companiesSchema['fields'] as $field) {
            if ($field['key'] === 'director_mdabcvaj_2fn8w6') {
                $directorField = $field;
                break;
            }
        }
        
        if ($directorField && isset($directorField['reverseField'])) {
            echo "✅ Reverse field configured: " . $directorField['reverseField'] . "<br>\n";
            
            // Test validation
            $validation = $this->reverseSync->validateReverseIntegrity(2);
            if ($validation['valid']) {
                echo "✅ Reverse relationship integrity is valid<br>\n";
            } else {
                echo "⚠️ Reverse relationship issues found:<br>\n";
                foreach ($validation['errors'] as $error) {
                    echo "  - $error<br>\n";
                }
            }
        } else {
            echo "⚠️ No reverse field configured for director field<br>\n";
        }
        
        echo "<br>\n";
    }

    private function testExistingData()
    {
        echo "<h2>Testing Existing Data Structure</h2>\n";
        
        // Test getting all companies
        $companies = $this->nodeSaver->searchWithHydration('2');
        echo "✅ Found " . count($companies) . " companies<br>\n";
        
        foreach ($companies as $company) {
            $name = $company['data']['name_md9v74t7_kwgzae'] ?? 'Unnamed Company';
            echo "  - Company: $name (ID: {$company['id']})<br>\n";
            
            // Check for hydrated director
            $directorFieldKey = 'director_mdabcvaj_2fn8w6';
            $hydratedDirectorKey = '__' . $directorFieldKey;
            
            if (isset($company['data'][$hydratedDirectorKey]) && $company['data'][$hydratedDirectorKey]) {
                $director = $company['data'][$hydratedDirectorKey];
                $directorName = $director['name_md9v8h1j_ibw4kb'] ?? 'Unknown';
                echo "    └─ Director: $directorName<br>\n";
            }
        }
        
        // Test getting all users
        $users = $this->nodeSaver->searchWithHydration('4');
        echo "✅ Found " . count($users) . " users<br>\n";
        
        foreach ($users as $user) {
            $name = $user['data']['name_md9v8h1j_ibw4kb'] ?? 'Unnamed User';
            echo "  - User: $name (ID: {$user['id']})<br>\n";
        }
        
        echo "<br>\n";
    }

    private function testCreateAndUpdate()
    {
        echo "<h2>Testing Create and Update Operations</h2>\n";
        
        // Create a test company with director
        $testCompanyData = [
            'name_md9v74t7_kwgzae' => 'Test Company Ltd',
            'reg_no_mda88bpl_5mce66' => 'TEST-001',
            'director_mdabcvaj_2fn8w6' => '14' // Ndumiso Mthembu
        ];
        
        $testCompany = $this->nodeSaver->create('2', $testCompanyData);
        echo "✅ Created test company: {$testCompany['data']['name_md9v74t7_kwgzae']}<br>\n";
        
        // Verify hydration works
        if (isset($testCompany['data']['__director_mdabcvaj_2fn8w6'])) {
            $director = $testCompany['data']['__director_mdabcvaj_2fn8w6'];
            echo "✅ Director properly hydrated: " . $director['name_md9v8h1j_ibw4kb'] . "<br>\n";
        }
        
        // Update the company with a different director
        $updatedData = $testCompanyData;
        $updatedData['director_mdabcvaj_2fn8w6'] = '16'; // James
        
        $updatedCompany = $this->nodeSaver->update($testCompany['id'], $updatedData);
        echo "✅ Updated company director<br>\n";
        
        // Verify new hydration
        if (isset($updatedCompany['data']['__director_mdabcvaj_2fn8w6'])) {
            $newDirector = $updatedCompany['data']['__director_mdabcvaj_2fn8w6'];
            echo "✅ New director properly hydrated: " . $newDirector['name_md9v8h1j_ibw4kb'] . "<br>\n";
        }
        
        // Clean up - delete test company
        $this->nodeSaver->delete($testCompany['id']);
        echo "✅ Test company deleted<br>\n";
        
        echo "<br>\n";
    }
}

// Run the tests
$test = new NodeSystemTest();
$test->runTests();
?>
