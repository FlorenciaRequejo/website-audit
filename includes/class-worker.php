<?php
// includes/class-worker.php
if (!defined('ABSPATH')) {
    exit;
}

class AI_Audit_Worker {
    public static function init() {
        // Register the cron hook
        add_action('ai_audit_run_worker_action', [__CLASS__, 'process_jobs']);
        
        // Add a 1-minute schedule interval
        add_filter( 'cron_schedules', function ( $schedules ) {
            $schedules['every_minute'] = array(
                'interval' => 60,
                'display'  => __( 'Every Minute' )
            );
            return $schedules;
        });

        // Ensure recurrent run
        if ( ! wp_next_scheduled( 'ai_audit_run_worker_action' ) ) {
            wp_schedule_event( time(), 'every_minute', 'ai_audit_run_worker_action' );
        }
    }

    public static function process_jobs() {
        // Aumentar memoria si es necesario para scraping pesado
        @ini_set('memory_limit', '256M');

        global $pdo;
        require AI_AUDIT_ENGINE_PATH . 'api/db.php';

        try {
            $stmtSettings = $pdo->query("SELECT setting_key, setting_value FROM settings");
            $settingsDb = $stmtSettings->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (\Exception $e) {
            $settingsDb = [];
        }

        $googlePagespeedApiKey = get_option('ai_audit_google_pagespeed_key', '');
        if (empty($googlePagespeedApiKey)) {
            $googlePagespeedApiKey = !empty($settingsDb['GOOGLE_PAGESPEED_API_KEY']) ? $settingsDb['GOOGLE_PAGESPEED_API_KEY'] : (defined('GOOGLE_PAGESPEED_API_KEY') ? GOOGLE_PAGESPEED_API_KEY : '');
        }
        $openAiApiKey = get_option('ai_audit_openai_key', '');
        if (empty($openAiApiKey)) {
            $openAiApiKey = !empty($settingsDb['OPENAI_API_KEY']) ? $settingsDb['OPENAI_API_KEY'] : (defined('OPENAI_API_KEY') ? OPENAI_API_KEY : '');
        }

        try {
            // 1. Buscar un trabajo pendiente ("queued")
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT id, url FROM audit_jobs WHERE status = 'queued' ORDER BY created_at ASC LIMIT 1 FOR UPDATE");
            $stmt->execute();
            $job = $stmt->fetch();

            if (!$job) {
                $pdo->rollBack();
                return; // No jobs
            }

            $jobId = $job['id'];
            $url = $job['url'];

            // 2. Marcar el trabajo como "running" para que otros workers no lo toquen
            $stmtUpdate = $pdo->prepare("UPDATE audit_jobs SET status = 'running', started_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmtUpdate->execute([$jobId]);

            $pdo->commit();
        } catch (\Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return;
        }

        $pagespeedScore = null;
        $h1Count = 0;
        $metaTitleExists = 0;
        $metaDescriptionExists = 0;
        $leanHtml = "";
        $leanHtmlForAi = "";
        $promptTokens = 0;
        $completionTokens = 0;
        $totalTokens = 0;

        // PASO 1: Descargar el HTML de la web
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_ENCODING, "");
        curl_setopt($ch, CURLOPT_USERAGENT, "Mozilla/5.0");
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Accept: text/html,application/xhtml+xml,application/xml",
            "Accept-Language: en-US,en;q=0.5",
        ]);

        $html = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($html === FALSE || $httpCode >= 400) {
            $errorMsg = $html === FALSE ? "FETCH ERROR: $curlError" : "HTTP $httpCode";
            self::recordError($pdo, $jobId, "FETCH_ERROR", $errorMsg);
            return;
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

        $seoData = [
            'title' => $titleText,
            'metaDescription' => $descText,
            'h1Count' => $h1Count,
            'hasCanonical' => preg_match('/<link[^>]*rel=["\']canonical["\'][^>]*>/i', $html) === 1,
            'hasViewport' => preg_match('/<meta[^>]*name=["\']viewport["\'][^>]*>/i', $html) === 1,
            'hasOgTags' => preg_match('/<meta[^>]*property=["\']og:/i', $html) === 1,
            'hasRobotsMeta' => preg_match('/<meta[^>]*name=["\']robots["\'][^>]*>/i', $html) === 1
        ];
        $leanHtml = wp_json_encode($seoData);

        $leanHtmlForAi = preg_replace([
            '/<script[\s\S]*?<\/script>/i',
            '/<style[\s\S]*?<\/style>/i',
            '/<!--[\s\S]*?-->/',
            '/<link[^>]*>/i',
            '/<meta[^>]*>/i',
            '/<svg[\s\S]*?<\/svg>/i',
            '/<header[\s\S]*?<\/header>/i',
            '/<footer[\s\S]*?<\/footer>/i',
            '/<nav[\s\S]*?<\/nav>/i',
            '/\s+(class|id|style|data-[a-zA-Z0-9\-]+)=["\'][^"\']*["\']/i',
            '/\s+/'
        ], ["", "", "", "", "", "", "", "", "", "", " "], $html);
        $leanHtmlForAi = str_replace("> <", "><", trim($leanHtmlForAi));

        if (strlen($leanHtmlForAi) > 15000) {
            $leanHtmlForAi = substr($leanHtmlForAi, 0, 15000) . "... [TRUNCATED]";
        }

        // PASO 2: Pagespeed
        if (!empty($googlePagespeedApiKey) && $googlePagespeedApiKey !== 'TU_API_KEY_AQUI') {
            $psiUrl = "https://www.googleapis.com/pagespeedonline/v5/runPagespeed?url=" . urlencode($url) . "&key=" . $googlePagespeedApiKey . "&strategy=mobile&category=performance";
            $psiResponseJSON = @file_get_contents($psiUrl);
            if ($psiResponseJSON !== FALSE) {
                $psiData = json_decode($psiResponseJSON, true);
                if (isset($psiData['lighthouseResult']['categories']['performance']['score'])) {
                    $pagespeedScore = round($psiData['lighthouseResult']['categories']['performance']['score'] * 100);
                }
            }
        }

        // PASO 3: IA
        $aiAnalysisString = null;
        if (!empty($openAiApiKey) && $openAiApiKey !== 'TU_API_KEY_AQUI') {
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

            $aiPayload = wp_json_encode([
                "model" => "gpt-4o-mini",
                "response_format" => ["type" => "json_object"],
                "messages" => [
                    ["role" => "system", "content" => $systemPrompt],
                    ["role" => "user", "content" => "Here is the data collected for the website at $url:\n\nSEO Metrics extracted:\n" . wp_json_encode($seoData, JSON_PRETTY_PRINT) . "\n\nLean HTML Body:\n" . $leanHtmlForAi]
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

        // PASO 4: Guardar
        try {
            $pdo->beginTransaction();

            $stmtInsert = $pdo->prepare("INSERT INTO audit_results (job_id, pagespeed_score, h1_count, meta_title_exists, meta_description_exists, lean_html, ai_analysis, prompt_tokens, completion_tokens, total_tokens) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmtInsert->execute([
                $jobId,
                $pagespeedScore,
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
        } catch (\Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            self::recordError($pdo, $jobId, "SAVE_RESULT_ERROR", "Error saving results: " . $e->getMessage());
        }
    }

    private static function recordError($pdo, $jobId, $errorCode, $errorMessage) {
        try {
            $stmt = $pdo->prepare("UPDATE audit_jobs SET status = 'error', error_code = ?, error_message = ?, finished_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$errorCode, $errorMessage, $jobId]);
        } catch (\Exception $ex) {
           // Silently fail
        }
    }
}
