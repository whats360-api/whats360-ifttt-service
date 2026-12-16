<?php
declare(strict_types=1);

/**
 * بديل محلي لـAPI بتاع Whats360. الغرض إن الاختبار مايبعتش أي رسالة واتساب حقيقية.
 * نفس شكل الردود الموثّق في مرجع API بتاعهم.
 */

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$q    = $_GET;

header('Content-Type: application/json; charset=utf-8');

if (!isset($q['token']) || $q['token'] === '') {
    http_response_code(400);
    echo json_encode(['error' => 'token is required', 'success' => false]);
    return;
}

if ($path === '/api/v1/instances') {
    echo json_encode([
        'success'  => true,
        'response' => [
            ['id' => 'whats360user', 'name' => 'Whats360 User', 'status' => 'connected'],
            ['id' => 'second-device', 'name' => 'Second Device', 'status' => 'disconnected'],
        ],
    ]);
    return;
}

if ($path === '/api/v1/send-text') {
    $jid = (string) ($q['jid'] ?? '');
    $msg = (string) ($q['msg'] ?? '');

    if ($jid === '' || $msg === '' || !isset($q['instance_id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'missing parameter', 'success' => false]);
        return;
    }
    // حالات الفشل اللي بنختبرها
    if (str_starts_with($jid, '201111')) {
        http_response_code(463);
        echo json_encode(['error' => 'number not open', 'success' => false]);
        return;
    }
    if (str_starts_with($jid, '209999')) {
        http_response_code(403);
        echo json_encode(['error' => 'limit reached', 'success' => false]);
        return;
    }
    if (str_starts_with($jid, '208888')) {
        http_response_code(401);
        echo json_encode(['error' => 'invalid token', 'success' => false]);
        return;
    }
    echo json_encode([
        'success'  => true,
        'message'  => 'sent',
        'response' => ['id' => 'MSG-' . substr(hash('sha256', $jid . $msg), 0, 10)],
    ]);
    return;
}

http_response_code(404);
echo json_encode(['error' => 'not found', 'success' => false]);
