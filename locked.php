<?php
// Sends locked tests ONLY to a logged-in student with a valid code for that class.
// The test files live OUTSIDE public_html, in: domains/super30.pk/locked/
require __DIR__ . '/includes/auth.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// Which file belongs to which class
$units = [
    'c12-idioms' => '12',
    'c11-pair-of-words' => '11',
];

$u = $_GET['u'] ?? '';
if (!isset($units[$u])) {
    http_response_code(404);
    exit('{"error":"unknown"}');
}

$me = current_student($pdo);
if (!$me) {
    http_response_code(401);
    exit('{"need":"login"}');
}

$st = $pdo->prepare('SELECT 1 FROM student_access WHERE student_id = ? AND class = ? AND expires_at >= ?');
$st->execute([$me['id'], $units[$u], date('Y-m-d')]);
if (!$st->fetchColumn()) {
    http_response_code(403);
    exit('{"need":"code"}');
}

$file = dirname(__DIR__) . '/locked/' . $u . '.json';
if (!is_file($file)) {
    http_response_code(500);
    exit('{"error":"missing"}');
}
readfile($file);