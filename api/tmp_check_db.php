<?php
require_once 'db.php';
$stmt = $pdo->query("SELECT email, lead_data FROM audit_jobs WHERE email = 'testingweb@webguys.com'");
$data = $stmt->fetchAll();
print_r($data);
