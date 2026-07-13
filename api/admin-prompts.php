<?php
// api/admin-prompts.php
require_once 'db.php';

header('Content-Type: application/json');

session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $stmt = $pdo->query("SELECT slug, content FROM prompts");
        $prompts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        echo json_encode(['status' => 'success', 'data' => $prompts]);
    }
    catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Database error']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (isset($data['prompts']) && is_array($data['prompts'])) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO prompts (slug, content) VALUES (?, ?) ON DUPLICATE KEY UPDATE content = VALUES(content), updated_at = CURRENT_TIMESTAMP");

            foreach ($data['prompts'] as $slug => $content) {
                if (!empty(trim($content))) {
                    $stmt->execute([$slug, trim($content)]);
                }
            }

            $pdo->commit();
            echo json_encode(['status' => 'success']);
        }
        catch (Exception $e) {
            $pdo->rollBack();
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Database error']);
        }
    }
    else {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid data format. Expected prompts array.']);
    }
    exit;
}
