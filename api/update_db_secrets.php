<?php
require 'db.php';
require 'config.php';
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `settings` (
        `setting_key` varchar(100) NOT NULL,
        `setting_value` text NOT NULL,
        `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`setting_key`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // Insert initial values from config.php if not exists
    $stmt = $pdo->prepare("INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`) VALUES ('OPENAI_API_KEY', ?), ('GOOGLE_PAGESPEED_API_KEY', ?)");
    $stmt->execute([
        defined('OPENAI_API_KEY') ? OPENAI_API_KEY : '',
        defined('GOOGLE_PAGESPEED_API_KEY') ? GOOGLE_PAGESPEED_API_KEY : ''
    ]);
    echo "Tabla settings creada e inicializada.";
}
catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
