<?php
try {
    $req = new WP_REST_Request('GET', '/ai-audit/v1/status');
    $req->set_param('jobId', 'e364afe7-8feb-4e8d-bb7a-6839edab21e3');
    $res = rest_do_request($req);
    echo "STATUS CODE: " . $res->get_status() . "\n";
    echo "BODY: " . wp_json_encode($res->get_data()) . "\n";
} catch(Exception $e) {
    echo "EXCEPTION: " . $e->getMessage() . "\n";
}
