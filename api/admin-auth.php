<?php
// api/admin-auth.php

// Iniciar o reanudar sesión
session_start([
    'cookie_lifetime' => 86400,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict'
]);

require_once 'config.php';

// Cargar el core de WordPress para usar wp_authenticate y roles
define('WP_USE_THEMES', false);
require_once('C:/laragon/www/aidigital/wp-load.php');

header("Access-Control-Allow-Origin: http://localhost:8080");

header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

// Si envían POST, es un intento de login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inputJSON = file_get_contents('php://input');
    $input = json_decode($inputJSON, TRUE);

    $user = trim($input['username'] ?? '');
    $pass = trim($input['password'] ?? '');

    $wp_user = wp_authenticate($user, $pass);

    if (!is_wp_error($wp_user) && in_array('administrator', (array)$wp_user->roles)) {
        $_SESSION['admin_logged_in'] = true;
        echo json_encode(['status' => 'success']);
    }
    else {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Invalid credentials or not an administrator']);
    }
    exit;
}

// Si envían GET, es una verificación de sesión activa
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
        echo json_encode(['status' => 'success', 'logged_in' => true]);
    }
    else {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'logged_in' => false]);
    }
    exit;
}

http_response_code(405);
echo json_encode(['status' => 'error']);
