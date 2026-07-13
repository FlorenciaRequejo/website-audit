<?php
/**
 * Plugin Name: AI Audit Engine
 * Description: Embeds an AI-powered website audit engine directly into WordPress.
 * Version: 1.0.0
 * Author: Florencia
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

define('AI_AUDIT_ENGINE_PATH', plugin_dir_path(__FILE__));
define('AI_AUDIT_ENGINE_URL', plugin_dir_url(__FILE__));

// Agregar un panel de control rápido a WordPress para instrucciones
add_action('admin_menu', 'ai_audit_add_admin_menu');
function ai_audit_add_admin_menu() {
    add_menu_page(
        'AI Audit Engine', 
        'AI Audit Engine', 
        'manage_options', 
        'ai-audit-engine-settings', 
        'ai_audit_render_admin_page', 
        'dashicons-chart-area',
        50
    );
}

function ai_audit_render_admin_page() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ai_audit_return_url']) && current_user_can('manage_options')) {
        update_option('ai_audit_return_url', esc_url_raw($_POST['ai_audit_return_url']));
        if (isset($_POST['ai_audit_openai_key'])) {
            update_option('ai_audit_openai_key', sanitize_text_field($_POST['ai_audit_openai_key']));
        }
        if (isset($_POST['ai_audit_google_pagespeed_key'])) {
            update_option('ai_audit_google_pagespeed_key', sanitize_text_field($_POST['ai_audit_google_pagespeed_key']));
        }
        if (isset($_POST['ai_audit_gmb_place_id'])) {
            update_option('ai_audit_gmb_place_id', sanitize_text_field($_POST['ai_audit_gmb_place_id']));
        }
        if (isset($_POST['ai_audit_gmb_api_key'])) {
            update_option('ai_audit_gmb_api_key', sanitize_text_field($_POST['ai_audit_gmb_api_key']));
        }
        if (isset($_POST['ai_audit_review_title'])) {
            update_option('ai_audit_review_title', sanitize_text_field($_POST['ai_audit_review_title']));
        }
        if (isset($_POST['ai_audit_review_subtitle'])) {
            update_option('ai_audit_review_subtitle', sanitize_text_field($_POST['ai_audit_review_subtitle']));
        }
        echo '<div class="notice notice-success is-dismissible"><p>Ajustes guardados correctamente.</p></div>';
    }

    $return_url = get_option('ai_audit_return_url', home_url('/'));
    $openai_key = get_option('ai_audit_openai_key', '');
    $pagespeed_key = get_option('ai_audit_google_pagespeed_key', '');
    $gmb_place_id = get_option('ai_audit_gmb_place_id', '');
    $gmb_api_key = get_option('ai_audit_gmb_api_key', '');
    $review_title = get_option('ai_audit_review_title', 'Over 30 million pages');
    $review_subtitle = get_option('ai_audit_review_subtitle', 'have been audited by our engine');
    ?>
    <div class="wrap">
        <h1>⚙️ Ajustes de AI Audit Engine</h1>
        
        <h2>El Formulario (Shortcode)</h2>
        <p>Para mostrar el formulario de auditoría en cualquier página de tu sitio web (o dentro de Elementor/Gutenberg), simplemente pega el siguiente shortcode:</p>
        <p><code style="font-size: 18px; padding: 10px; display: inline-block; background: white; border-radius: 4px;">[generador_auditorias]</code></p>
        
        <hr style="margin-top: 30px; margin-bottom: 30px;"/>

        <h2>🔗 Enlace de Regreso</h2>
        <p>Indica la URL de la página donde pusiste el shortcode. El botón de "New Audit" de los resultados redirigirá aquí.</p>
        <form method="POST" action="">
            <table class="form-table" role="presentation">
                <tbody>
                    <tr>
                        <th scope="row"><label for="ai_audit_return_url">URL de retorno</label></th>
                        <td><input type="url" name="ai_audit_return_url" id="ai_audit_return_url" value="<?php echo esc_attr($return_url); ?>" class="regular-text ltr" placeholder="https://misitio.com/auditorias/" required></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ai_audit_openai_key">OpenAI API Key (ChatGPT)</label></th>
                        <td>
                            <input type="password" name="ai_audit_openai_key" id="ai_audit_openai_key" value="<?php echo esc_attr($openai_key); ?>" class="regular-text ltr" placeholder="sk-...">
                            <p class="description">La llave para que la IA califique el perfil. Si la dejas vacía, usará la del Dashboard si existe.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ai_audit_google_pagespeed_key">Google PageSpeed API Key</label></th>
                        <td>
                            <input type="password" name="ai_audit_google_pagespeed_key" id="ai_audit_google_pagespeed_key" value="<?php echo esc_attr($pagespeed_key); ?>" class="regular-text ltr" placeholder="AIzaSy...">
                            <p class="description">Llave para evaluar el Performance Score. Opcional.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ai_audit_gmb_place_id">Google Place ID (GMB)</label></th>
                        <td>
                            <input type="text" name="ai_audit_gmb_place_id" id="ai_audit_gmb_place_id" value="<?php echo esc_attr($gmb_place_id); ?>" class="regular-text ltr" placeholder="ChIJ...">
                            <p class="description">Para traer reseñas reales. Si lo dejas vacío se ocultarán los testimonios.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ai_audit_gmb_api_key">Google Places API Key</label></th>
                        <td>
                            <input type="password" name="ai_audit_gmb_api_key" id="ai_audit_gmb_api_key" value="<?php echo esc_attr($gmb_api_key); ?>" class="regular-text ltr" placeholder="AIzaSy...">
                            <p class="description">Tu llave de Google API con "Places API" activada para extraer las reseñas.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ai_audit_review_title">Título Pantalla de Carga</label></th>
                        <td>
                            <input type="text" name="ai_audit_review_title" id="ai_audit_review_title" value="<?php echo esc_attr($review_title); ?>" class="regular-text ltr">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ai_audit_review_subtitle">Subtítulo Pantalla de Carga</label></th>
                        <td>
                            <input type="text" name="ai_audit_review_subtitle" id="ai_audit_review_subtitle" value="<?php echo esc_attr($review_subtitle); ?>" class="regular-text ltr">
                        </td>
                    </tr>
                </tbody>
            </table>
            <?php submit_button('Guardar Cambios'); ?>
        </form>

        <hr style="margin-top: 30px; margin-bottom: 30px;"/>

        <h2>📊 Dashboard Dinámico</h2>
        <p>Este sistema tiene un panel de administrador super moderno hecho en React, donde puedes cargar tus claves API (OpenAI, Google) y ver todas las auditorías completadas y correos recolectados.</p>
        <a href="<?php echo esc_url(home_url('/admin/dashboard')); ?>" class="button button-primary button-hero" target="_blank">Abrir Dashboard de React &rarr;</a>
    </div>
    <?php
}

require_once AI_AUDIT_ENGINE_PATH . 'includes/class-rest-api.php';
require_once AI_AUDIT_ENGINE_PATH . 'includes/class-worker.php';

AI_Audit_Rest_API::init();
AI_Audit_Worker::init();

// On plugin activation, create tables
register_activation_hook(__FILE__, 'ai_audit_engine_activate');
function ai_audit_engine_activate() {
    global $wpdb;

    // Use WordPress' native $wpdb for creating tables
    $charset_collate = $wpdb->get_charset_collate();

    $sql1 = "CREATE TABLE IF NOT EXISTS `audit_jobs` (
      `id` varchar(36) NOT NULL,
      `url` varchar(2083) NOT NULL,
      `email` varchar(255) NOT NULL,
      `lead_data` text DEFAULT NULL,
      `status` enum('queued','running','complete','error') NOT NULL DEFAULT 'queued',
      `error_code` varchar(50) DEFAULT NULL,
      `error_message` text,
      `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
      `started_at` timestamp NULL DEFAULT NULL,
      `finished_at` timestamp NULL DEFAULT NULL,
      PRIMARY KEY (`id`)
    ) $charset_collate;";
    $wpdb->query($sql1);

    $sql2 = "CREATE TABLE IF NOT EXISTS `audit_results` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `job_id` varchar(36) NOT NULL,
      `pagespeed_score` int(11) DEFAULT NULL,
      `h1_count` int(11) DEFAULT 0,
      `meta_title_exists` tinyint(1) NOT NULL DEFAULT 0,
      `meta_description_exists` tinyint(1) NOT NULL DEFAULT 0,
      `lean_html` text,
      `ai_analysis` longtext,
      `prompt_tokens` int(11) DEFAULT 0,
      `completion_tokens` int(11) DEFAULT 0,
      `total_tokens` int(11) DEFAULT 0,
      `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      UNIQUE KEY `job_id_unique` (`job_id`)
    ) $charset_collate;";
    $wpdb->query($sql2);

    $sql3 = "CREATE TABLE IF NOT EXISTS `prompts` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `slug` varchar(50) NOT NULL,
      `content` text NOT NULL,
      `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      UNIQUE KEY `slug_unique` (`slug`)
    ) $charset_collate;";
    $wpdb->query($sql3);

    $sql4 = "CREATE TABLE IF NOT EXISTS `settings` (
      `setting_key` varchar(100) NOT NULL,
      `setting_value` text NOT NULL,
      `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`setting_key`)
    ) $charset_collate;";
    $wpdb->query($sql4);
    
    flush_rewrite_rules();
}

/**
 * PHASE 2: SHORTCODE [generador_auditorias]
 */
function ai_audit_render_form_shortcode() {
    ob_start();
    ?>
    <style>
    .ai-audit-form { display:flex; flex-direction:column; gap:15px; }
    .ai-audit-form input[type="text"], .ai-audit-form input[type="email"], .ai-audit-form input[type="tel"] {
        width:100%;border:1px solid #e5e7eb;padding:16px 20px;border-radius:8px;box-shadow:0 4px 6px rgba(0,0,0,0.02);font-size:16px;outline:none;background:white; color: black;
    }
    .ai-audit-btn {
        background:#4f46e5;color:white;border:none;padding:16px 30px;border-radius:8px;font-weight:bold;cursor:pointer;transition:background 0.2s;width:100%;font-size:16px;
    }
    .ai-audit-btn:hover { background:#4338ca; }
    .ai-audit-btn:disabled { background:#a5a5a5; cursor:not-allowed; }
    </style>
    <div class="ai-audit-wrapper">
        <form id="aiAuditForm" class="ai-audit-form">
            <input type="text" id="audit-url" placeholder="Enter website URL (e.g., example.com)" required>
            <input type="email" id="audit-email" placeholder="Work Email" required>
            <input type="tel" id="audit-phone" placeholder="Phone" required>
            <input type="text" id="audit-job" placeholder="Job Title (optional)">
            <button type="submit" id="audit-submit" class="ai-audit-btn">Audit Now &rarr;</button>
            <div id="audit-error" style="color:red; display:none; margin-top:10px;"></div>
        </form>
    </div>
    <script>
    document.getElementById('aiAuditForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const btn = document.getElementById('audit-submit');
        const err = document.getElementById('audit-error');
        btn.disabled = true;
        btn.innerText = "Analyzing...";
        err.style.display = 'none';

        let rawUrl = document.getElementById('audit-url').value.trim();
        if (rawUrl && !rawUrl.match(/^https?:\/\//i)) {
            rawUrl = 'https://' + rawUrl;
        }

        const payload = {
            url: rawUrl,
            email: document.getElementById('audit-email').value,
            phone: document.getElementById('audit-phone').value,
            jobTitle: document.getElementById('audit-job').value
        };

        try {
            const response = await fetch("<?php echo esc_url_raw(rest_url('ai-audit/v1/submit')); ?>", {
                method: "POST",
                headers: { 
                    "Content-Type": "application/json",
                    "X-WP-Nonce": "<?php echo wp_create_nonce('wp_rest'); ?>"
                },
                body: JSON.stringify(payload)
            });
            const data = await response.json();
            if (data.status === 'success') {
                window.location.href = "<?php echo esc_url_raw(home_url('/audit/')); ?>" + data.jobId + "/";
            } else {
                err.innerText = data.error_message || "Error submitting form.";
                err.style.display = 'block';
                btn.disabled = false;
                btn.innerText = "Audit Now \u2192";
            }
        } catch (error) {
            err.innerText = "Network error. Please try again.";
            err.style.display = 'block';
            btn.disabled = false;
            btn.innerText = "Audit Now \u2192";
        }
    });
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode('generador_auditorias', 'ai_audit_render_form_shortcode');


/**
 * PHASE 3: FRONTEND REACT ENDPOINTS AND REWRITES
 */
add_action('init', 'ai_audit_add_rewrite_rules');
function ai_audit_add_rewrite_rules() {
    add_rewrite_rule('^audit/([a-zA-Z0-9-]+)/?', 'index.php?ai_audit_route=result&job_id=$matches[1]', 'top');
    add_rewrite_rule('^admin/(login|dashboard|ai|users|database|secrets|logs)(/?.*)', 'index.php?ai_audit_route=admin', 'top');
}

add_filter('query_vars', 'ai_audit_query_vars');
function ai_audit_query_vars($vars) {
    $vars[] = 'ai_audit_route';
    $vars[] = 'job_id';
    return $vars;
}

add_action('template_include', 'ai_audit_template_include');
function ai_audit_template_include($template) {
    $route = get_query_var('ai_audit_route');
    if ($route === 'result' || $route === 'admin') {
        $dist_index = AI_AUDIT_ENGINE_PATH . 'dist/index.html';
        if (file_exists($dist_index)) {
            $html = file_get_contents($dist_index);
            // Patch assets URL to point to the plugin's dist directory
            $html = str_replace('"/assets/', '"' . AI_AUDIT_ENGINE_URL . 'dist/assets/', $html);
            // Inject global aiAuditConfig before closing body plugin
            $return_url = get_option('ai_audit_return_url', home_url('/'));
            $review_title = get_option('ai_audit_review_title', 'Over 30 million pages');
            $review_subtitle = get_option('ai_audit_review_subtitle', 'have been audited by our engine');
            $config_script = '<script>window.aiAuditConfig = { root: "' . esc_url_raw(rest_url()) . '", apiUrl: "' . esc_url_raw(rest_url('ai-audit/v1')) . '", nonce: "' . wp_create_nonce('wp_rest') . '", homeUrl: "' . esc_url_raw(home_url('/audit/')) . '", pluginUrl: "' . esc_url_raw(AI_AUDIT_ENGINE_URL) . '", returnUrl: "' . esc_url_raw($return_url) . '", reviewTitle: "' . esc_js($review_title) . '", reviewSubtitle: "' . esc_js($review_subtitle) . '", isShortcode: false };</script>';
            $html = str_replace('</body>', $config_script . '</body>', $html);
            
            // Remove WP default viewport and character set tags if we output raw HTML
            header("Content-Type: text/html; charset=utf-8");
            echo $html;
            exit;
        } else {
            die("React build not found. Please run 'npm run build' inside the plugin folder.");
        }
    }
    return $template;
}
