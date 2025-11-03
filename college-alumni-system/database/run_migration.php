<?php
require_once __DIR__ . '/../config.php';

// Function to run SQL file
function runSQLFile($filepath, $pdo) {
    try {
        $sql = file_get_contents($filepath);
        $result = $pdo->exec($sql);
        echo "Successfully executed SQL file: " . basename($filepath) . "\n";
        return true;
    } catch (PDOException $e) {
        echo "Error executing SQL file " . basename($filepath) . ": " . $e->getMessage() . "\n";
        return false;
    }
}

// Run the jobs table update
$updateFile = __DIR__ . '/update_jobs_table.sql';
if (file_exists($updateFile)) {
    runSQLFile($updateFile, $pdo);
} else {
    echo "Update file not found: " . basename($updateFile) . "\n";
}
?>