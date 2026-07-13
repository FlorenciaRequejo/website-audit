<?php
// api/admin-analytics.php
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

try {
    // 1. Overview counts
    $stmt1 = $pdo->query("SELECT 
        COUNT(DISTINCT NULLIF(email, '')) as total_users,
        COUNT(id) as total_audits
    FROM audit_jobs");
    $overview = $stmt1->fetch();

    $stmt2 = $pdo->query("SELECT SUM(total_tokens) as total_tokens FROM audit_results");
    $tokens = $stmt2->fetch();

    // 2. Daily signups (last 7 days)
    $stmt3 = $pdo->query("SELECT DATE(created_at) as date, COUNT(id) as count 
        FROM audit_jobs 
        WHERE created_at >= DATE(NOW()) - INTERVAL 7 DAY
        GROUP BY DATE(created_at) 
        ORDER BY date ASC");
    $daily = $stmt3->fetchAll();

    // 3. User list (unique emails with their audit count)
    $stmt4 = $pdo->query("SELECT email, COUNT(id) as total_audits, MAX(created_at) as last_seen,
        (SELECT lead_data FROM audit_jobs j2 WHERE j2.email = audit_jobs.email ORDER BY created_at DESC LIMIT 1) as latest_lead_data
        FROM audit_jobs 
        WHERE email IS NOT NULL AND email != '' 
        GROUP BY email 
        ORDER BY total_audits DESC, last_seen DESC LIMIT 200");
    
    $usersData = $stmt4->fetchAll();
    $users = [];
    foreach ($usersData as $row) {
        $phone = '-';
        $jobTitle = '-';
        if (!empty($row['latest_lead_data'])) {
            $ld = json_decode($row['latest_lead_data'], true);
            if (is_array($ld)) {
                if (!empty($ld['phone'])) $phone = $ld['phone'];
                if (!empty($ld['jobTitle'])) $jobTitle = $ld['jobTitle'];
            }
        }
        $users[] = [
            'email' => $row['email'],
            'total_audits' => $row['total_audits'],
            'last_seen' => $row['last_seen'],
            'phone' => $phone,
            'job_title' => $jobTitle
        ];
    }

    echo json_encode([
        'status' => 'success',
        'data' => [
            'overview' => [
                'total_users' => (int)$overview['total_users'],
                'total_audits' => (int)$overview['total_audits'],
                'total_tokens' => (int)($tokens['total_tokens'] ?? 0)
            ],
            'daily_signups' => $daily,
            'users' => $users
        ]
    ]);
}
catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Error fetching analytics: ' . $e->getMessage()]);
}
