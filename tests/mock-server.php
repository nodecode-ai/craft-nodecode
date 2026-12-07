<?php

declare(strict_types=1);

$uri = $_SERVER['REQUEST_URI'] ?? '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
header('Content-Type: application/json');

if ($method === 'GET' && $uri === '/v1/models') {
    echo json_encode([
        'object' => 'list',
        'data' => [
            ['id' => 'nodecode-cyber-v1', 'name' => 'Cyber v1'],
            ['id' => 'nodecode-decide-v1', 'name' => 'Decide v1'],
        ],
    ]);
    exit;
}

if ($method === 'POST' && $uri === '/v1/chat/completions') {
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if ($auth !== 'Bearer nc_loopback_token') {
        http_response_code(401);
        echo json_encode(['error' => ['message' => 'Unauthorized']]);
        exit;
    }
    $body = json_decode((string) file_get_contents('php://input'), true);
    $model = is_array($body) && is_string($body['model'] ?? null) ? $body['model'] : 'nodecode-cyber-v1';
    echo json_encode([
        'id' => 'chatcmpl-loopback',
        'model' => $model,
        'choices' => [[
            'index' => 0,
            'finish_reason' => 'stop',
            'message' => ['role' => 'assistant', 'content' => 'Loopback ok for ' . $model],
        ]],
        'usage' => [
            'prompt_tokens' => 10,
            'completion_tokens' => 4,
            'total_tokens' => 14,
            'prompt_tokens_details' => ['cached_tokens' => 0],
        ],
    ]);
    exit;
}

http_response_code(404);
echo json_encode(['error' => ['message' => 'Not found']]);
