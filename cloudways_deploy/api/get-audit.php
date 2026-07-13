<?php
// api/get-audit.php
require_once 'db.php';

// Habilitar CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");

// Manejo del preflight (OPTIONS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

// Aceptar jobId por GET o por JSON POST para retrocompatibilidad
$jobId = '';
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $jobId = $_GET['jobId'] ?? '';
} else {
    $inputJSON = file_get_contents('php://input');
    $input = json_decode($inputJSON, TRUE);
    $jobId = $input['jobId'] ?? '';
}

if (empty($jobId)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'error_code' => 'MISSING_JOB_ID', 'error_message' => 'Job ID is required']);
    exit;
}

try {
    // 1. Consultar estado del Job
    $stmt = $pdo->prepare("SELECT id, url, status, error_code, error_message, created_at, finished_at FROM audit_jobs WHERE id = ?");
    $stmt->execute([$jobId]);
    $job = $stmt->fetch();

    if (!$job) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'error_message' => 'Job not found']);
        exit;
    }

    $response = [
        'status' => 'success',
        'job' => $job,
        'result' => null
    ];

    // 2. Si está completado, traer los resultados
    if ($job['status'] === 'complete') {
        $stmtRes = $pdo->prepare("SELECT pagespeed_score, h1_count, meta_title_exists, meta_description_exists, lean_html, ux_analysis FROM audit_results WHERE job_id = ?");
        $stmtRes->execute([$jobId]);
        $result = $stmtRes->fetch();
        
        // Convertir strings int/boolean a sus tipos nativos en PHP para que el frontend React no rompa
        if ($result) {
            $result['meta_title_exists'] = (bool) $result['meta_title_exists'];
            $result['meta_description_exists'] = (bool) $result['meta_description_exists'];
            $result['pagespeed_score'] = $result['pagespeed_score'] === null ? null : (int) $result['pagespeed_score'];
            $result['h1_count'] = (int) $result['h1_count'];
            $response['result'] = $result;
        }
    }

    echo json_encode($response);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'error_message' => $e->getMessage()]);
}
