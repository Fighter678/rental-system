<?php
header('Content-Type: application/json');

// Log all request details
$log = [
    'method' => $_SERVER['REQUEST_METHOD'],
    'content_type' => $_SERVER['CONTENT_TYPE'] ?? 'NOT SET',
    'input' => file_get_contents('php://input'),
    'get' => $_GET,
    'server' => array_filter($_SERVER, function($key) {
        return strpos($key, 'CONTENT') === 0 || strpos($key, 'HTTP') === 0;
    }, ARRAY_FILTER_USE_KEY)
];

echo json_encode($log, JSON_PRETTY_PRINT);
?>
