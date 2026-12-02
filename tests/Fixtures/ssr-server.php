<?php

header('Content-Type: application/json');

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($path === '/health') {
    echo json_encode(['status' => 'OK']);
    return;
}

if ($path !== '/render' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(404);
    return;
}

$page = json_decode((string) file_get_contents('php://input'), true);

if ($page['component'] === 'Broken') {
    http_response_code(500);
    echo json_encode(['error' => 'Cannot render Broken', 'hint' => 'Check the page']);
    return;
}

echo json_encode([
    'head' => ['<title>' . $page['component'] . '</title>', '<meta name="url" content="' . $page['url'] . '">'],
    'body' => '<div data-server-rendered="true">' . $page['component'] . '</div>',
]);
