<?php
require_once 'db.php';
try {
    $pdo->exec("ALTER TABLE audit_jobs ADD COLUMN email VARCHAR(255) NOT NULL AFTER url;");
    echo "Columna email anadida a audit_jobs.";
}
catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "La columna email ya existe.";
    }
    else {
        echo "Error: " . $e->getMessage();
    }
}
