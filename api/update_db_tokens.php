<?php
require 'db.php';
try {
    $pdo->exec("ALTER TABLE audit_results 
        ADD COLUMN prompt_tokens INT DEFAULT 0 AFTER ux_analysis,
        ADD COLUMN completion_tokens INT DEFAULT 0 AFTER prompt_tokens,
        ADD COLUMN total_tokens INT DEFAULT 0 AFTER completion_tokens;");
    echo "Columnas de tokens anadidas.";
}
catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Las columnas de tokens ya existen.";
    }
    else {
        echo "Error: " . $e->getMessage();
    }
}
