-- 
-- Estructura de tablas para la base de datos MySQL en Cloudways
-- Importa este archivo en el phpMyAdmin de tu servidor (sección Data Management).
--

-- Tabla para almacenar los trabajos solicitados (cola)
CREATE TABLE IF NOT EXISTS `audit_jobs` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla para almacenar los resultados del análisis
CREATE TABLE IF NOT EXISTS `audit_results` (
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
  UNIQUE KEY `job_id_unique` (`job_id`),
  CONSTRAINT `fk_job_id` FOREIGN KEY (`job_id`) REFERENCES `audit_jobs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Inserción del prompt inicial necesario para el worker
CREATE TABLE IF NOT EXISTS `prompts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `slug` varchar(50) NOT NULL,
  `content` text NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `prompts` (`slug`, `content`) VALUES
('ux-analysis', 'Analyze this HTML for UX/UI quality. Provide constructive feedback on heading structure, meta tags, semantic HTML, and accessibility. Pay special attention to form usability, text contrast, button sizes, and mobile responsiveness. Return JSON with a `score` (0-100) and `feedback` (a detailed string of your findings).');
