<?php
// api/admin-db.php
session_start(['cookie_lifetime' => 86400, 'cookie_httponly' => true, 'cookie_samesite' => 'Strict']);
header("Access-Control-Allow-Origin: http://localhost:8080");

header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'No autorizado']);
    exit;
}

require_once 'db.php';

$table = $_GET['table'] ?? '';
$allowedTables = ['audit_jobs', 'audit_results', 'prompts', 'settings'];

if (!in_array($table, $allowedTables)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid table']);
    exit;
}

try {
    // Para simplificar, obtenemos los ultimos 100 registros. Idealmente se agregaria paginacion.
    $orderCol = '1';
    if ($table === 'audit_jobs' || $table === 'audit_results')
        $orderCol = 'created_at';
    if ($table === 'prompts')
        $orderCol = 'updated_at';

    $stmt = $pdo->query("SELECT * FROM `" . $table . "` ORDER BY " . $orderCol . " DESC LIMIT 100");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $columns = [];
    if (count($rows) > 0) {
        $columns = array_keys($rows[0]);
    }
    else {
        $stmtCols = $pdo->query("SHOW COLUMNS FROM `" . $table . "`");
        $columns = $stmtCols->fetchAll(PDO::FETCH_COLUMN);
    }

    echo json_encode(['status' => 'success', 'data' => ['columns' => $columns, 'rows' => $rows]]);
}
catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
