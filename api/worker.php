<?php
// api/worker.php
// Este script está diseñado para ser ejecutado por un CRON Job en Cloudways cada 1 minuto
// Comando Cron sugerido: php /ruta/absoluta/a/tu/public_html/api/worker.php

require_once 'db.php';
require_once 'config.php';

try {
    $stmtSettings = $pdo->query("SELECT setting_key, setting_value FROM settings");
    $settingsDb = $stmtSettings->fetchAll(PDO::FETCH_KEY_PAIR);
}
catch (Exception $e) {
    $settingsDb = [];
}

$googlePagespeedApiKey = !empty($settingsDb['GOOGLE_PAGESPEED_API_KEY']) ? $settingsDb['GOOGLE_PAGESPEED_API_KEY'] : (defined('GOOGLE_PAGESPEED_API_KEY') ? GOOGLE_PAGESPEED_API_KEY : '');
$openAiApiKey = !empty($settingsDb['OPENAI_API_KEY']) ? $settingsDb['OPENAI_API_KEY'] : (defined('OPENAI_API_KEY') ? OPENAI_API_KEY : '');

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

    echo "Processing Job ID: $jobId for URL: $url\n";

}
catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    exit("Error fetching job from queue: " . $e->getMessage() . "\n");
}

// INICIO DEL PROCESAMIENTO PESADO
$pagespeedScore = null;
$h1Count = 0;
$metaTitleExists = 0;
$metaDescriptionExists = 0;
$leanHtml = "";
$leanHtmlForAi = "";
$uxAnalysis = null;
$promptTokens = 0;
$completionTokens = 0;
$totalTokens = 0;

// ==========================================
// PASO 1: Descargar el HTML de la web
// ==========================================
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
curl_setopt($ch, CURLOPT_ENCODING, ""); // Acepta gzip/deflate nativamente
curl_setopt($ch, CURLOPT_USERAGENT, "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/121.0.0.0 Safari/537.36");
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8",
    "Accept-Language: en-US,en;q=0.5",
    "Connection: keep-alive",
    "Upgrade-Insecure-Requests: 1"
]);

$html = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($html === FALSE || $httpCode >= 400) {
    if ($html === FALSE) {
        if (strpos($curlError, 'timed out') !== false)
            $errorMsg = "TIMEOUT ERROR: The website took longer than 15 seconds to load.";
        elseif (strpos($curlError, 'SSL') !== false)
            $errorMsg = "SSL/TLS ERROR: Invalid certificate or insecure connection ($curlError).";
        else
            $errorMsg = "CRITICAL CONNECTION FAILURE cURL: $curlError";
    }
    else {
        if ($httpCode == 403 || $httpCode == 401) {
            $errorMsg = "ACCESS DENIED (HTTP $httpCode): The website detected the audit tool and blocked access. This indicates a strict anti-bot firewall.";
        }
        elseif ($httpCode == 404) {
            $errorMsg = "PAGE NOT FOUND (HTTP 404): The page no longer exists or the URL is incorrect.";
        }
        elseif ($httpCode >= 500) {
            $errorMsg = "TARGET SERVER ERROR (HTTP $httpCode): The server of the client you are trying to audit is temporarily down.";
        }
        else {
            $errorMsg = "Connection rejected with HTTP code $httpCode.";
        }
    }

    recordError($pdo, $jobId, "FETCH_ERROR", $errorMsg);
    exit;
}

// Extraer Meta Título
if (preg_match('/<title[^>]*>([\s\S]*?)<\/title>/i', $html, $matches)) {
    $metaTitleExists = 1;
    $titleText = trim($matches[1]);
}
else {
    $titleText = "(none)";
}

// Extraer Meta Descripción
if (preg_match('/<meta[^>]*name=["\']description["\'][^>]*content=["\']([^"\']*)["\'][^>]*>/i', $html, $matches) ||
preg_match('/<meta[^>]*content=["\']([^"\']*)["\'][^>]*name=["\']description["\'][^>]*>/i', $html, $matches)) {
    $metaDescriptionExists = 1;
    $descText = trim($matches[1]);
}
else {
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
if (!empty($googlePagespeedApiKey) && $googlePagespeedApiKey !== 'TU_API_KEY_AQUI') {
    $psiUrl = "https://www.googleapis.com/pagespeedonline/v5/runPagespeed?url=" . urlencode($url) . "&key=" . $googlePagespeedApiKey . "&strategy=mobile&category=performance";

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
$aiAnalysisString = null;
if (!empty($openAiApiKey) && $openAiApiKey !== 'TU_API_KEY_AQUI') {
    // Obtener los 4 prompts de la base de datos
    $stmtPrompts = $pdo->query("SELECT slug, content FROM prompts");
    $prompts = $stmtPrompts->fetchAll(PDO::FETCH_KEY_PAIR);

    $seoPrompt = $prompts['seo'] ?? "Analyze SEO";
    $uxPrompt = $prompts['ux'] ?? "Analyze UX";
    $contentPrompt = $prompts['content'] ?? "Analyze Content";
    $conversionPrompt = $prompts['conversion'] ?? "Analyze Conversion";

    $systemPrompt = "You are an expert website auditor. Analyze the provided HTML structure.
Your task is to evaluate the website across 4 specific dimensions.
Here are the precise instructions for each dimension:

1. SEO: $seoPrompt
2. UX/UI: $uxPrompt
3. Content & Copy: $contentPrompt
4. Conversion & Trust: $conversionPrompt

You MUST return a STRICT JSON object containing exactly 4 keys: 'seo', 'ux', 'content', 'conversion'.
Each key must contain an object with two properties:
- 'score': an integer from 0 to 100 representing the score for this dimension.
- 'feedback': a short, professional paragraph (UK English) explaining the score and actionable improvements.

DO NOT return any markdown formatting (like ```json), just the raw JSON object.";

    $aiPayload = json_encode([
        "model" => "gpt-4o-mini",
        "response_format" => ["type" => "json_object"],
        "messages" => [
            ["role" => "system", "content" => $systemPrompt],
            ["role" => "user", "content" => "Here is the lean HTML of the website at $url:\n\n$leanHtmlForAi"]
        ]
    ]);

    $aiContext = stream_context_create([
        "http" => [
            "method" => "POST",
            "header" => "Authorization: Bearer " . $openAiApiKey . "\r\nContent-Type: application/json\r\n",
            "content" => $aiPayload,
            "timeout" => 30
        ]
    ]);

    $aiResponseJSON = @file_get_contents("https://api.openai.com/v1/chat/completions", false, $aiContext);
    if ($aiResponseJSON !== FALSE) {
        $aiData = json_decode($aiResponseJSON, true);
        if (isset($aiData['choices'][0]['message']['content'])) {
            $aiAnalysisString = $aiData['choices'][0]['message']['content'];
        }
        if (isset($aiData['usage'])) {
            $promptTokens = $aiData['usage']['prompt_tokens'] ?? 0;
            $completionTokens = $aiData['usage']['completion_tokens'] ?? 0;
            $totalTokens = $aiData['usage']['total_tokens'] ?? 0;
        }
    }
}

// ==========================================
// PASO 4: Guardar los resultados en Base de Datos
// ==========================================
try {
    $pdo->beginTransaction();

    $stmtInsert = $pdo->prepare("INSERT INTO audit_results (job_id, pagespeed_score, h1_count, meta_title_exists, meta_description_exists, lean_html, ai_analysis, prompt_tokens, completion_tokens, total_tokens) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmtInsert->execute([
        $jobId,
        $pagespeedScore, // Puede ser nulo
        $h1Count,
        $metaTitleExists,
        $metaDescriptionExists,
        $leanHtml,
        $aiAnalysisString,
        $promptTokens,
        $completionTokens,
        $totalTokens
    ]);

    $stmtUpdate = $pdo->prepare("UPDATE audit_jobs SET status = 'complete', finished_at = CURRENT_TIMESTAMP WHERE id = ?");
    $stmtUpdate->execute([$jobId]);

    $pdo->commit();
    echo "Job processed successfully!\n";

}
catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    recordError($pdo, $jobId, "SAVE_RESULT_ERROR", "Error saving results to database: " . $e->getMessage());
}


// Función de utilidad para registrar fallos limpios sin tirar abajo todo
function recordError($pdo, $jobId, $errorCode, $errorMessage)
{
    try {
        $stmt = $pdo->prepare("UPDATE audit_jobs SET status = 'error', error_code = ?, error_message = ?, finished_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$errorCode, $errorMessage, $jobId]);
        echo "Job failed: $errorMessage\n";
    }
    catch (Exception $ex) {
        echo "Critical: Could not even update the Job error state.\n";
    }
}
