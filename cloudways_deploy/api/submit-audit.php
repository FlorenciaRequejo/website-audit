<?php
// api/submit-audit.php
require_once 'db.php';

// Habilitar CORS para peticiones desde el frontend (Vite)
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");

// Manejo del preflight (OPTIONS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'error_message' => 'Method not allowed']);
    exit;
}

// Leer cuerpo de la petición (JSON)
$inputJSON = file_get_contents('php://input');
$input = json_decode($inputJSON, TRUE);

$url = $input['url'] ?? '';

if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'error_code' => 'INVALID_URL', 'error_message' => 'URL no válida o vacía.']);
    exit;
}

// Generar un UUID (v4) aproximado para el Job ID (para imitar el comportamiento previo)
function generateUUID() {
    return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
      mt_rand(0, 0xffff), mt_rand(0, 0xffff),
      mt_rand(0, 0xffff),
      mt_rand(0, 0x0fff) | 0x4000,
      mt_rand(0, 0x3fff) | 0x8000,
      mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}

$jobId = generateUUID();

// Insertar en la cola asíncrona de la base de datos de manera súper rápida (síncrona para la BD, asíncrona para el proceso)
try {
    $stmt = $pdo->prepare("INSERT INTO audit_jobs (id, url, status) VALUES (?, ?, 'queued')");
    $stmt->execute([$jobId, $url]);

    // Opcional: Si el servidor permite ejecutar comandos en background, podemos disparar (despertar) al worker aquí mismo.
    // Ej: exec("php /ruta/al/worker.php > /dev/null 2>&1 &");
    // Esto evita depender estrictamente de Cron, pero dejaremos el worker para cron por simplicidad.

    // Respuesta inmediata al frontend. Tarda milisegundos.
    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'jobId' => $jobId
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'error_code' => 'DB_ERROR',
        'error_message' => 'No se pudo encolar el trabajo: ' . $e->getMessage()
    ]);
}
