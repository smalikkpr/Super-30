<?php
// Sends locked tests ONLY to a logged-in student with a valid code for that class.
// The test files live OUTSIDE public_html, in: domains/super30.pk/locked/
require __DIR__ . '/includes/auth.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// The class comes from the file name: c11-... = 1st year, c12-... = 2nd year.
// A new locked unit needs only its .json file in the locked folder.
$u = $_GET['u'] ?? '';
$file = dirname(__DIR__) . '/locked/' . $u . '.json';
if (!preg_match('/^c(11|12)-[a-z0-9\-]+$/', $u) || !is_file($file)) {
    http_response_code(404);
    exit('{"error":"unknown"}');
}
$class = substr($u, 1, 2);

$me = current_student($pdo);
if (!$me) {
    http_response_code(401);
    exit('{"need":"login"}');
}

$st = $pdo->prepare('SELECT 1 FROM student_access sa JOIN codes c ON c.id = sa.code_id
                     WHERE sa.student_id = ? AND sa.class = ? AND sa.expires_at >= ? AND c.active <> 2');
$st->execute([$me['id'], $class, date('Y-m-d')]);
if (!$st->fetchColumn()) {
    http_response_code(403);
    exit('{"need":"code"}');
}

// One part only (e.g. one translation set): locked.php?u=c12-translation&n=4
if (isset($_GET['n'])) {
    $all = json_decode(file_get_contents($file), true);
    $n = (string) $_GET['n'];
    if (!ctype_digit($n) || !isset($all[$n])) {
        http_response_code(404);
        exit('{"error":"unknown"}');
    }
    echo json_encode($all[$n], JSON_UNESCAPED_UNICODE);
    exit;
}
readfile($file);