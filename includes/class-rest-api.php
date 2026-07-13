<?php
// includes/class-rest-api.php
if (!defined('ABSPATH')) {
    exit;
}

class AI_Audit_Rest_API {
    public static function init() {
        add_action('rest_api_init', [__CLASS__, 'register_endpoints']);
    }

    public static function register_endpoints() {
        register_rest_route('ai-audit/v1', '/submit', [
            'methods' => 'POST',
            'callback' => [__CLASS__, 'handle_submit'],
            'permission_callback' => '__return_true'
        ]);

        register_rest_route('ai-audit/v1', '/status', [
            'methods' => 'GET',
            'callback' => [__CLASS__, 'handle_status'],
            'permission_callback' => '__return_true'
        ]);

        register_rest_route('ai-audit/v1', '/lead', [
            'methods' => 'POST',
            'callback' => [__CLASS__, 'handle_lead'],
            'permission_callback' => '__return_true'
        ]);

        register_rest_route('ai-audit/v1', '/reviews', [
            'methods' => 'GET',
            'callback' => [__CLASS__, 'handle_reviews'],
            'permission_callback' => '__return_true'
        ]);
    }

    public static function handle_submit(\WP_REST_Request $request) {
        $url = trim($request->get_param('url'));
        $email = trim($request->get_param('email'));
        $phone = trim($request->get_param('phone'));
        $jobTitle = trim($request->get_param('jobTitle'));

        if (!empty($url) && !preg_match('#^https?://#i', $url)) {
            $url = 'http://' . $url;
        }

        if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
            return new \WP_REST_Response(['status' => 'error', 'error_code' => 'INVALID_URL', 'error_message' => 'Invalid or empty URL.'], 400);
        }

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return new \WP_REST_Response(['status' => 'error', 'error_code' => 'INVALID_EMAIL', 'error_message' => 'A valid email address is required.'], 400);
        }

        global $pdo;
        require AI_AUDIT_ENGINE_PATH . 'api/db.php';
        
        $jobId = wp_generate_uuid4();

        try {
            $leadData = wp_json_encode(['phone' => $phone, 'jobTitle' => $jobTitle]);
            $stmt = $pdo->prepare("INSERT INTO audit_jobs (id, url, email, status, lead_data) VALUES (?, ?, ?, 'queued', ?)");
            $stmt->execute([$jobId, $url, $email, $leadData]);

            // Desencadenar el wp-cron inmediatamente
            if ( ! wp_next_scheduled( 'ai_audit_run_worker_action' ) ) {
                wp_schedule_single_event(time(), 'ai_audit_run_worker_action');
            }

            return new \WP_REST_Response([
                'status' => 'success',
                'jobId' => $jobId
            ], 200);
        } catch (\Exception $e) {
            return new \WP_REST_Response([
                'status' => 'error',
                'error_code' => 'DB_ERROR',
                'error_message' => 'No se pudo encolar el trabajo: ' . $e->getMessage()
            ], 500);
        }
    }

    public static function handle_status(\WP_REST_Request $request) {
        $jobId = $request->get_param('jobId');

        if (empty($jobId)) {
            return new \WP_REST_Response(['status' => 'error', 'error_code' => 'MISSING_JOB_ID', 'error_message' => 'Job ID is required'], 400);
        }

        global $pdo;
        require AI_AUDIT_ENGINE_PATH . 'api/db.php';

        try {
            $stmt = $pdo->prepare("SELECT id, url, status, error_code, error_message, created_at, finished_at FROM audit_jobs WHERE id = ?");
            $stmt->execute([$jobId]);
            $job = $stmt->fetch();

            if (!$job) {
                return new \WP_REST_Response(['status' => 'error', 'error_message' => 'Job not found'], 404);
            }

            $response = [
                'status' => 'success',
                'job' => $job,
                'result' => null
            ];

            if ($job['status'] === 'complete') {
                $stmtRes = $pdo->prepare("SELECT pagespeed_score, h1_count, meta_title_exists, meta_description_exists, lean_html, ai_analysis FROM audit_results WHERE job_id = ?");
                $stmtRes->execute([$jobId]);
                $result = $stmtRes->fetch();

                if ($result) {
                    $result['meta_title_exists'] = (bool)$result['meta_title_exists'];
                    $result['meta_description_exists'] = (bool)$result['meta_description_exists'];
                    $result['pagespeed_score'] = $result['pagespeed_score'] === null ? null : (int)$result['pagespeed_score'];
                    $result['h1_count'] = (int)$result['h1_count'];
                    $response['result'] = $result;
                }
            }

            return new \WP_REST_Response($response, 200);

        } catch (\Exception $e) {
            return new \WP_REST_Response(['status' => 'error', 'error_message' => $e->getMessage()], 500);
        }
    }

    public static function handle_lead(\WP_REST_Request $request) {
        $jobId = $request->get_param('jobId');
        $question = $request->get_param('question');
        $answer = $request->get_param('answer');

        if (empty($jobId) || empty($question) || empty($answer)) {
            return new \WP_REST_Response(['status' => 'error', 'message' => 'Missing data'], 400);
        }

        global $pdo;
        require AI_AUDIT_ENGINE_PATH . 'api/db.php';

        try {
            $stmt = $pdo->prepare("SELECT lead_data FROM audit_jobs WHERE id = ?");
            $stmt->execute([$jobId]);
            $row = $stmt->fetch();

            if (!$row) {
                return new \WP_REST_Response(['status' => 'error', 'message' => 'Job not found'], 404);
            }

            $leadData = $row['lead_data'] ? json_decode($row['lead_data'], true) : [];
            if (!is_array($leadData)) {
                $leadData = [];
            }

            $leadData[$question] = $answer;

            $stmtUp = $pdo->prepare("UPDATE audit_jobs SET lead_data = ? WHERE id = ?");
            $stmtUp->execute([wp_json_encode($leadData), $jobId]);

            return new \WP_REST_Response(['status' => 'success'], 200);
        } catch (\Exception $e) {
            return new \WP_REST_Response(['status' => 'error', 'message' => 'Database error'], 500);
        }
    }

    public static function handle_reviews(\WP_REST_Request $request) {
        $place_id = get_option('ai_audit_gmb_place_id', '');
        $api_key = get_option('ai_audit_gmb_api_key', '');

        if (empty($place_id) || empty($api_key)) {
            return new \WP_REST_Response(['status' => 'error', 'message' => 'GMB not configured'], 404);
        }

        $transient_key = 'ai_audit_gmb_reviews';
        $cached_reviews = get_transient($transient_key);

        if ($cached_reviews !== false) {
            return new \WP_REST_Response(['status' => 'success', 'reviews' => $cached_reviews], 200);
        }

        $url = "https://maps.googleapis.com/maps/api/place/details/json?place_id=" . urlencode($place_id) . "&fields=reviews&key=" . urlencode($api_key);
        $response = wp_remote_get($url, ['timeout' => 15]);

        if (is_wp_error($response)) {
            return new \WP_REST_Response(['status' => 'error', 'message' => 'Failed to reach Google API'], 500);
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (isset($data['status']) && $data['status'] !== 'OK') {
             return new \WP_REST_Response(['status' => 'error', 'message' => 'Google API Error: ' . $data['status']], 500);
        }

        if (!isset($data['result']['reviews']) || empty($data['result']['reviews'])) {
            return new \WP_REST_Response(['status' => 'error', 'message' => 'No reviews found for this place'], 404);
        }

        $formatted_reviews = [];
        foreach ($data['result']['reviews'] as $review) {
            if ($review['rating'] >= 4 && !empty($review['text'])) {
                $formatted_reviews[] = [
                    'name' => $review['author_name'],
                    'text' => $review['text'],
                    'rating' => $review['rating']
                ];
            }
        }

        set_transient($transient_key, $formatted_reviews, 24 * HOUR_IN_SECONDS);

        return new \WP_REST_Response(['status' => 'success', 'reviews' => $formatted_reviews], 200);
    }
}
