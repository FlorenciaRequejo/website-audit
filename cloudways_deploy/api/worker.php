<?php
// api/worker.php
// Este script está diseñado para ser ejecutado por un CRON Job en Cloudways cada 1 minuto
// Comando Cron sugerido: php /ruta/absoluta/a/tu/public_html/api/worker.php

require_once 'db.php';
require_once 'config.php';

// Para evitar que múltiples cron se pisen procesando el mismo registro, usaremos bloqueos o transacciones.
try {
    // 1. Buscar un trabajo pendiente ("queued")
    $pdo->beginTransaction();
    
    // FOR UPDATE avisa a otras conexiones que estamos tocando esta fila
    $stmt = $pdo->prepare("SELECT id, url FROM audit_jobs WHERE status = 'queued' ORDER BY created_at ASC LIMIT 1 FOR UPDATE");
    $stmt->execute();
    $job = $stmt->fetch();

    if (!$job) {
        $pdo->rollBack();
        exit("No hay trabajos en cola.\n");
    }

    $jobId = $job['id'];
    $url = $job['url'];

    // 2. Marcar el trabajo como "running" para que otros workers no lo toquen
    $stmtUpdate = $pdo->prepare("UPDATE audit_jobs SET status = 'running', started_at = CURRENT_TIMESTAMP WHERE id = ?");
    $stmtUpdate->execute([$jobId]);
    
    $pdo->commit();

    echo "Procesando Job ID: $jobId para URL: $url\n";

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    exit("Error obteniendo trabajo de la cola: " . $e->getMessage() . "\n");
}

// INICIO DEL PROCESAMIENTO PESADO
$pagespeedScore = null;
$h1Count = 0;
$metaTitleExists = 0;
$metaDescriptionExists = 0;
$leanHtml = "";
$leanHtmlForAi = "";
$uxAnalysis = null;

// ==========================================
// PASO 1: Descargar el HTML de la web
// ==========================================
$htmlContext = stream_context_create([
    "http" => [
        "method" => "GET",
        "header" => "User-Agent: LovableAuditBot/1.0\r\nAccept: text/html\r\n",
        "timeout" => 15 // Timeout de 15 segundos
    ]
]);

$html = @file_get_contents($url, false, $htmlContext);

if ($html === FALSE) {
    recordError($pdo, $jobId, "FETCH_ERROR", "No se pudo acceder a la URL proporcionada. Es posible que bloquee bots o devolvió timeout.");
    exit;
}

// Extraer Meta Título
if (preg_match('/<title[^>]*>([\s\S]*?)<\/title>/i', $html, $matches)) {
    $metaTitleExists = 1;
    $titleText = trim($matches[1]);
} else {
    $titleText = "(none)";
}

// Extraer Meta Descripción
if (preg_match('/<meta[^>]*name=["\']description["\'][^>]*content=["\']([^"\']*)["\'][^>]*>/i', $html, $matches) || 
    preg_match('/<meta[^>]*content=["\']([^"\']*)["\'][^>]*name=["\']description["\'][^>]*>/i', $html, $matches)) {
    $metaDescriptionExists = 1;
    $descText = trim($matches[1]);
} else {
    $descText = "(none)";
}

// Contar etiquetas H1
$h1Count = preg_match_all('/<h1[\s>]/i', $html, $matchesH1);

// Generar Lean HTML para el Frontend
$seoData = [
    'title' => $titleText,
    'metaDescription' => $descText,
    'h1Count' => $h1Count,
    'hasCanonical' => preg_match('/<link[^>]*rel=["\']canonical["\'][^>]*>/i', $html) === 1,
    'hasViewport' => preg_match('/<meta[^>]*name=["\']viewport["\'][^>]*>/i', $html) === 1,
    'hasOgTags' => preg_match('/<meta[^>]*property=["\']og:/i', $html) === 1,
    'hasRobotsMeta' => preg_match('/<meta[^>]*name=["\']robots["\'][^>]*>/i', $html) === 1
];
$leanHtml = json_encode($seoData);

// Generar Lean HTML para enviarlo a la IA
$leanHtmlForAi = preg_replace([
    '/<script[\s\S]*?<\/script>/i',
    '/<style[\s\S]*?<\/style>/i',
    '/<!--[\s\S]*?-->/',
    '/<link[^>]*>/i',
    '/<meta[^>]*>/i',
    '/\s+/'
], ["", "", "", "", "", " "], $html);
$leanHtmlForAi = str_replace("> <", "><", trim($leanHtmlForAi));

if (strlen($leanHtmlForAi) > 15000) {
    $leanHtmlForAi = substr($leanHtmlForAi, 0, 15000) . "... [TRUNCATED]";
}

// ==========================================
// PASO 2: Obtener Google PageSpeed Score
// ==========================================
if (defined('GOOGLE_PAGESPEED_API_KEY') && !empty(GOOGLE_PAGESPEED_API_KEY) && GOOGLE_PAGESPEED_API_KEY !== 'TU_API_KEY_AQUI') {
    $psiUrl = "https://www.googleapis.com/pagespeedonline/v5/runPagespeed?url=" . urlencode($url) . "&key=" . GOOGLE_PAGESPEED_API_KEY . "&strategy=mobile&category=performance";
    
    $psiContext = stream_context_create([
        "http" => ["timeout" => 45]
    ]);
    
    $psiResponseJSON = @file_get_contents($psiUrl, false, $psiContext);
    if ($psiResponseJSON !== FALSE) {
        $psiData = json_decode($psiResponseJSON, true);
        if (isset($psiData['lighthouseResult']['categories']['performance']['score'])) {
            $pagespeedScore = round($psiData['lighthouseResult']['categories']['performance']['score'] * 100);
        }
    }
}

// ==========================================
// PASO 3: Análisis de IA (Lovable API Proxy ou Gemini directa)
// ==========================================
if (defined('LOVABLE_API_KEY') && !empty(LOVABLE_API_KEY) && LOVABLE_API_KEY !== 'TU_API_KEY_AQUI') {
    // Obtener Prompt de la base de datos
    $stmtPrompt = $pdo->prepare("SELECT content FROM prompts WHERE slug = 'ux-analysis'");
    $stmtPrompt->execute();
    $promptRow = $stmtPrompt->fetch();
    $systemPrompt = $promptRow ? $promptRow['content'] : "Analyze this HTML for UX/UI quality. Return JSON with score (0-100) and feedback.";

    $aiPayload = json_encode([
        "model" => "google/gemini-3-flash-preview",
        "messages" => [
            ["role" => "system", "content" => $systemPrompt],
            ["role" => "user", "content" => "Here is the lean HTML of the website at $url:\n\n$leanHtmlForAi"]
        ]
    ]);

    $aiContext = stream_context_create([
        "http" => [
            "method" => "POST",
            "header" => "Authorization: Bearer " . LOVABLE_API_KEY . "\r\nContent-Type: application/json\r\n",
            "content" => $aiPayload,
            "timeout" => 30
        ]
    ]);

    $aiResponseJSON = @file_get_contents("https://ai.gateway.lovable.dev/v1/chat/completions", false, $aiContext);
    if ($aiResponseJSON !== FALSE) {
        $aiData = json_decode($aiResponseJSON, true);
        if (isset($aiData['choices'][0]['message']['content'])) {
            $uxAnalysis = $aiData['choices'][0]['message']['content'];
        }
    }
}

// ==========================================
// PASO 4: Guardar los resultados en Base de Datos
// ==========================================
try {
    $pdo->beginTransaction();

    $stmtInsert = $pdo->prepare("INSERT INTO audit_results (job_id, pagespeed_score, h1_count, meta_title_exists, meta_description_exists, lean_html, ux_analysis) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmtInsert->execute([
        $jobId,
        $pagespeedScore, // Puede ser nulo
        $h1Count,
        $metaTitleExists,
        $metaDescriptionExists,
        $leanHtml,
        $uxAnalysis
    ]);

    $stmtUpdate = $pdo->prepare("UPDATE audit_jobs SET status = 'complete', finished_at = CURRENT_TIMESTAMP WHERE id = ?");
    $stmtUpdate->execute([$jobId]);

    $pdo->commit();
    echo "¡Job procesado exitosamente!\n";

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    recordError($pdo, $jobId, "SAVE_RESULT_ERROR", "Error al guardar los resultados en base de datos: " . $e->getMessage());
}


// Función de utilidad para registrar fallos limpios sin tirar abajo todo
function recordError($pdo, $jobId, $errorCode, $errorMessage) {
    try {
        $stmt = $pdo->prepare("UPDATE audit_jobs SET status = 'error', error_code = ?, error_message = ?, finished_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$errorCode, $errorMessage, $jobId]);
        echo "Job falló: $errorMessage\n";
    } catch (Exception $ex) {
        echo "Critico: No se pudo ni siquiera actualizar el error del Job.\n";
    }
}
