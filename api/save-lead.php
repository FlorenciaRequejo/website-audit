<?php
// api/save-lead.php
require_once 'db.php';
header('Content-Type: application/json');

// Permitir peticiones POST (y manejo de CORS simple si lo hay internamente)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (empty($data['jobId']) || empty($data['question']) || empty($data['answer'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing data']);
    exit;
}

try {
    // Buscar datos existentes del Job
    $stmt = $pdo->prepare("SELECT lead_data FROM audit_jobs WHERE id = ?");
    $stmt->execute([$data['jobId']]);
    $row = $stmt->fetch();

    if (!$row) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Job not found']);
        exit;
    }

    // Decodificar el JSON actual si existe
    $leadData = $row['lead_data'] ? json_decode($row['lead_data'], true) : [];
    if (!is_array($leadData)) {
        $leadData = [];
    }

    // Agregar nueva respuesta al JSON
    $leadData[$data['question']] = $data['answer'];

    // Guardar en Base de Datos de vuelta
    $stmtUp = $pdo->prepare("UPDATE audit_jobs SET lead_data = ? WHERE id = ?");
    $stmtUp->execute([json_encode($leadData), $data['jobId']]);

    echo json_encode(['status' => 'success']);
}
catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database error']);
}
