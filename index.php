<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit(0);
}

// Все запросы с code/phone или /uds.php → в uds.php
if (isset($_GET['code']) || isset($_GET['phone']) || strpos($_SERVER['REQUEST_URI'], 'uds.php') !== false) {
    require_once 'uds.php';
} else {
    echo json_encode([
        'status' => '🟢 UDS API готово!', 
        'url' => '/uds.php?code=123456',
        'test' => 'https://' . $_SERVER['HTTP_HOST'] . '/uds.php?code=123456'
    ]);
}
?>
