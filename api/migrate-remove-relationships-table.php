<?php
require_once '../config/Database.php';

echo "<h1>Database Migration: Remove node_relationships Table</h1>\n";
echo "<p>This script removes the deprecated node_relationships table and related structures.</p>\n";

$database = new Database();
$db = $database->connect();

try {
    echo "<h2>Migration Steps:</h2>\n";
    
    // 1. Check if table exists
    $result = $db->query("SHOW TABLES LIKE 'node_relationships'");
    if ($result->rowCount() > 0) {
        echo "✅ node_relationships table found, proceeding with removal...<br>\n";
        
        // 2. Create backup (optional)
        echo "📦 Creating backup of node_relationships data...<br>\n";
        $backupQuery = "CREATE TABLE node_relationships_backup_" . date('Ymd_His') . " AS SELECT * FROM node_relationships";
        $db->exec($backupQuery);
        echo "✅ Backup created: node_relationships_backup_" . date('Ymd_His') . "<br>\n";
        
        // 3. Drop the table
        echo "🗑️ Dropping node_relationships table...<br>\n";
        $db->exec("DROP TABLE node_relationships");
        echo "✅ node_relationships table removed<br>\n";
        
    } else {
        echo "ℹ️ node_relationships table not found (already removed)<br>\n";
    }
    
    // 4. Update database schema version or add migration marker
    echo "📝 Recording migration completion...<br>\n";
    
    // Create a simple migration tracking mechanism
    $migrationTable = "CREATE TABLE IF NOT EXISTS migrations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        migration_name VARCHAR(255) NOT NULL,
        executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        description TEXT
    )";
    
    $db->exec($migrationTable);
    
    // Record this migration
    $insertMigration = $db->prepare("INSERT INTO migrations (migration_name, description) VALUES (?, ?)");
    $insertMigration->execute([
        'remove_node_relationships_table', 
        'Removed deprecated node_relationships table. System now uses JSON-based relationships with OOP services.'
    ]);
    
    echo "✅ Migration recorded in migrations table<br>\n";
    
    echo "<h2>✅ Migration Complete!</h2>\n";
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0;'>\n";
    echo "<h3>Migration Summary:</h3>\n";
    echo "<ul>\n";
    echo "<li>✅ node_relationships table removed</li>\n";
    echo "<li>✅ Backup created (if table existed)</li>\n";
    echo "<li>✅ Migration tracking enabled</li>\n";
    echo "<li>✅ System now fully uses OOP relationship management</li>\n";
    echo "</ul>\n";
    echo "</div>\n";
    
    echo "<h3>Next Steps:</h3>\n";
    echo "<ol>\n";
    echo "<li>🧪 Test your application thoroughly</li>\n";
    echo "<li>🔍 Verify all relationships work via the new OOP system</li>\n";
    echo "<li>🚀 Deploy the new system to production</li>\n";
    echo "<li>📋 Update documentation for your team</li>\n";
    echo "</ol>\n";
    
} catch (Exception $e) {
    echo "<h2>❌ Migration Error</h2>\n";
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>\n";
}
?>
