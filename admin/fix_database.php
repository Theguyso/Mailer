<?php
require '../config.php';

echo "<h1>Database Repair Tool</h1>";

// Helper function to safely add columns
function addColumn($db, $table, $column, $definition) {
    try {
        // Check if column exists
        $check = $db->query("SHOW COLUMNS FROM $table LIKE '$column'");
        if ($check->num_rows == 0) {
            $db->query("ALTER TABLE $table ADD COLUMN $column $definition");
            echo "✅ Added column <strong>$column</strong> to table <strong>$table</strong>.<br>";
        } else {
            echo "ℹ️ Column <strong>$column</strong> already exists in <strong>$table</strong>.<br>";
        }
    } catch (Exception $e) {
        echo "❌ Error adding $column: " . $e->getMessage() . "<br>";
    }
}

// 1. Fix email_log table
addColumn($db, 'email_log', 'error_message', 'TEXT');
addColumn($db, 'email_log', 'sent_at', 'DATETIME DEFAULT CURRENT_TIMESTAMP');

// 2. Fix subscribers table (ensure is_subscribed exists)
addColumn($db, 'subscribers', 'is_subscribed', 'TINYINT(1) DEFAULT 1');

echo "<hr><h3>🎉 Database Fixed!</h3>";
echo "<p>You can now go back and trigger the campaign again.</p>";
echo "<a href='monitor.php'>Return to Monitor</a>";
?>