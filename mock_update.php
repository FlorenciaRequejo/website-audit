<?php
global $wpdb;
$mock = wp_json_encode([
    'seo' => ['score' => 85, 'feedback' => 'Good metadata and indexing setup, but H1 tags need consolidation.'],
    'ux' => ['score' => 72, 'feedback' => 'Navigation is clear, though mobile responsiveness can be slightly delayed.'],
    'content' => ['score' => 90, 'feedback' => 'Engaging and scannable copy.'],
    'conversion' => ['score' => 65, 'feedback' => 'Lacking primary CTAs above the fold.']
]);
$wpdb->update('wp_audit_results', ['ai_analysis' => $mock], ['job_id' => 'e364afe7-8feb-4e8d-bb7a-6839edab21e3']);
echo "Updated mock data.";
