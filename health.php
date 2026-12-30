<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$envFile = __DIR__ . '/includes/env.php';
$clientFile = __DIR__ . '/includes/D1Client.php';

if (!is_file($envFile) || !is_file($clientFile)) {
    http_response_code(500);
    echo json_encode(array(
        'status' => 'error',
        'database' => 'missing_includes',
        'message' => 'Required includes/ files are missing on the server.',
    ));
    exit;
}

require_once $envFile;
require_once $clientFile;

$client = new D1Client();
if (!$client->isConfigured()) {
    http_response_code(503);
    echo json_encode(array(
        'status' => 'error',
        'database' => 'unconfigured',
        'message' => 'Cloudflare D1 environment variables are missing.',
    ));
    exit;
}

if ($client->ping()) {
    http_response_code(200);
    echo json_encode(array(
        'status' => 'ok',
        'database' => 'connected',
    ));
    exit;
}

http_response_code(503);
echo json_encode(array(
    'status' => 'error',
    'database' => 'disconnected',
    'message' => 'Unable to reach Cloudflare D1 database.',
));
