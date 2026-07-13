<?php
// api/db.php
// Configura aquí las credenciales de tu base de datos en Cloudways

$host = '127.0.0.1'; // En Cloudways suele ser localhost o 127.0.0.1
$db   = 'nombre_de_tu_base_de_datos'; // Reemplazar
$user = 'usuario_de_tu_base_de_datos'; // Reemplazar
$pass = 'contraseña_de_tu_base_de_datos'; // Reemplazar
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // Si falla la conexión, devolvemos un JSON de error estructurado
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode([
        'status' => 'error', 
        'error_message' => 'Error de conexión a la base de datos: ' . $e->getMessage()
    ]);
    exit;
}
