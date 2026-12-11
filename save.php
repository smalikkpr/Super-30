<?php
// Test khatam hone pe score save karta hai (sirf login wale student ka).
require __DIR__ . '/includes/auth.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('{"error":"post"}');
}
// Sirf hamari apni pages (fetch + JSON) se. Doosri site ka form ye nahi bhej sakta.
if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
    http_response_code(400);
    exit('{"error":"type"}');
}

$me = current_student($pdo);
if (!$me) {
    http_response_code(401);
    exit('{"need":"login"}');
}

$in    = json_decode(file_get_contents('php://input'), true) ?: [];
$units = require __DIR__ . '/includes/units.php';
$key   = ($in['unit'] ?? '') . '/' . ($in['cat'] ?? '');
$n     = (int) ($in['test'] ?? 0);

if (!isset($units[$key]) || $n < 1 || $n > $units[$key]['tests']) {
    http_response_code(400);
    exit('{"error":"unknown"}');
}

$score = $total = null;
if ($units[$key]['score']) {
    $score = (int) ($in['score'] ?? -1);
    $total = (int) ($in['total'] ?? 0);
    if ($total < 1 || $total > 50 || $score < 0 || $score > $total) {
        http_response_code(400);
        exit('{"error":"score"}');
    }
}

$pdo->prepare('INSERT INTO results (student_id, unit, test_no, score, total, created_at) VALUES (?, ?, ?, ?, ?, ?)')
    ->execute([$me['id'], $key, $n, $score, $total, date('Y-m-d H:i:s')]);
echo '{"ok":true}';