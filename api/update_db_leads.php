<?php
require_once 'db.php';

try {
    $stmt = $pdo->query("SHOW COLUMNS FROM audit_jobs LIKE 'lead_data'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE audit_jobs ADD COLUMN lead_data TEXT DEFAULT NULL AFTER email");
        echo "Column lead_data added successfully.\n";
    }
    else {
        echo "Column lead_data already exists.\n";
    }
}
catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
