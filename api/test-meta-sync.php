<?php

include_once '../config/Database.php';
include_once '../services/NodeSaver.php';
include_once '../services/MetaValueSyncService.php';

echo "<h2>🧪 Meta Values Sync System Test</h2>\n";

try {
    $database = new Database();
    $db = $database->connect();
    $nodeSaver = new NodeSaver($db);
    $metaSync = new MetaValueSyncService($db);

    echo "<h3>📊 Initial Statistics</h3>\n";
    $initialStats = $metaSync->getStatistics();
    echo "<pre>" . json_encode($initialStats, JSON_PRETTY_PRINT) . "</pre>\n";

    echo "<h3>🏗️ Creating Test Company</h3>\n";

    // Create a test company
    $companyData = [
        'name' => 'Test Meta Company',
        'industry' => 'Technology',
        'employees_count' => 150,
        'founded_year' => 2020,
        'is_public' => true,
        'headquarters' => 'San Francisco',
        'revenue' => 5000000,
        'contact_email' => 'info@testmetacompany.com'
    ];

    $company = $nodeSaver->create('company', $companyData);
    echo "✅ Created company with ID: " . $company['id'] . "\n";

    echo "<h3>🔍 Checking Meta Values for Company</h3>\n";
    $companyMeta = $metaSync->getNodeMetaValues($company['id']);
    echo "<pre>" . json_encode($companyMeta, JSON_PRETTY_PRINT) . "</pre>\n";

    echo "<h3>🏗️ Creating Test Director</h3>\n";

    // Create a test director
    $directorData = [
        'name' => 'John Meta Director',
        'age' => 45,
        'gender' => 'Male',
        'email' => 'john@testmetacompany.com',
        'department' => 'Executive',
        'salary' => 250000,
        'start_date' => '2020-01-15'
    ];

    $director = $nodeSaver->create('director', $directorData);
    echo "✅ Created director with ID: " . $director['id'] . "\n";

    echo "<h3>🔍 Checking Meta Values for Director</h3>\n";
    $directorMeta = $metaSync->getNodeMetaValues($director['id']);
    echo "<pre>" . json_encode($directorMeta, JSON_PRETTY_PRINT) . "</pre>\n";

    echo "<h3>🔍 Search Tests</h3>\n";

    // Test search by industry
    echo "<h4>🔍 Search companies by industry = 'Technology'</h4>\n";
    $techCompanies = $metaSync->searchByMetaValue('industry', 'Technology', 'company');
    echo "Found " . count($techCompanies) . " technology companies: " . implode(', ', $techCompanies) . "\n";

    // Test search by gender
    echo "<h4>🔍 Search directors by gender = 'Male'</h4>\n";
    $maleDirectors = $metaSync->searchByMetaValue('gender', 'Male', 'director');
    echo "Found " . count($maleDirectors) . " male directors: " . implode(', ', $maleDirectors) . "\n";

    // Test search by email domain
    echo "<h4>🔍 Search by email containing 'testmetacompany.com'</h4>\n";
    $companyEmails = $metaSync->searchByMetaValue('email', 'john@testmetacompany.com');
    echo "Found " . count($companyEmails) . " records with that email: " . implode(', ', $companyEmails) . "\n";

    echo "<h3>🔄 Update Test</h3>\n";

    // Update the company
    $updatedCompanyData = $companyData;
    $updatedCompanyData['employees_count'] = 200;
    $updatedCompanyData['industry'] = 'Software';
    $updatedCompanyData['new_field'] = 'Added in update';

    $updatedCompany = $nodeSaver->update($company['id'], $updatedCompanyData);
    echo "✅ Updated company with ID: " . $company['id'] . "\n";

    echo "<h3>🔍 Checking Updated Meta Values</h3>\n";
    $updatedMeta = $metaSync->getNodeMetaValues($company['id']);
    echo "<pre>" . json_encode($updatedMeta, JSON_PRETTY_PRINT) . "</pre>\n";

    // Search for updated values
    echo "<h4>🔍 Search for updated industry = 'Software'</h4>\n";
    $softwareCompanies = $metaSync->searchByMetaValue('industry', 'Software', 'company');
    echo "Found " . count($softwareCompanies) . " software companies: " . implode(', ', $softwareCompanies) . "\n";

    echo "<h3>📊 Final Statistics</h3>\n";
    $finalStats = $metaSync->getStatistics();
    echo "<pre>" . json_encode($finalStats, JSON_PRETTY_PRINT) . "</pre>\n";

    echo "<h3>🧹 Cleanup Test</h3>\n";
    $cleanedUp = $metaSync->cleanupOrphanedValues();
    echo "🧹 Cleaned up $cleanedUp orphaned meta values\n";

    echo "<h3>✅ All Tests Completed Successfully!</h3>\n";

    echo "<h3>💡 API Examples</h3>\n";
    echo "<h4>Search by key-value:</h4>\n";
    echo "<code>GET /api-nodes/node/meta-values.php?action=search&key=industry&value=Technology&entity_type=company</code>\n";

    echo "<h4>Get node meta values:</h4>\n";
    echo "<code>GET /api-nodes/node/meta-values.php?action=node_meta&node_id=" . $company['id'] . "</code>\n";

    echo "<h4>Get statistics:</h4>\n";
    echo "<code>GET /api-nodes/node/meta-values.php?action=statistics</code>\n";

    echo "<h4>Advanced search (POST):</h4>\n";
    echo "<code>POST /api-nodes/node/meta-values.php?action=advanced_search</code>\n";
    echo "<pre>Body: " . json_encode([
        ['key' => 'industry', 'value' => 'Technology'],
        ['key' => 'employees_count', 'value' => '150']
    ], JSON_PRETTY_PRINT) . "</pre>\n";

} catch (Exception $e) {
    echo "<h3>❌ Error: " . $e->getMessage() . "</h3>\n";
    echo "<pre>Stack trace:\n" . $e->getTraceAsString() . "</pre>\n";
}
