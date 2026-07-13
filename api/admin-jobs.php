<?php
// api/admin-jobs.php

session_start([
    'cookie_lifetime' => 86400,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict'
]);

header("Access-Control-Allow-Origin: http://localhost:8080");

header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

// Verificar sesión
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'No autorizado']);
    exit;
}

require_once 'db.php';

try {
    $stmt = $pdo->prepare("
        SELECT 
            j.id, j.url, j.email, j.status, j.error_message, j.created_at, j.lead_data,
            r.pagespeed_score, r.h1_count, r.meta_title_exists, r.meta_description_exists, r.ai_analysis 
        FROM audit_jobs j
        LEFT JOIN audit_results r ON j.id = r.job_id
        ORDER BY j.created_at DESC
    ");
    $stmt->execute();
    $jobs = $stmt->fetchAll();

    echo json_encode(['status' => 'success', 'data' => $jobs]);

}
catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Error de base de datos']);
}
