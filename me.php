<?php
// Batata hai ke koi login hai ya nahi (menu mein "Login" ya "My Account" dikhane ke liye)
// Aur us ke paas kin classes ka code hai (taake khuli cheezon par 🔒 na dikhe)
require __DIR__ . '/includes/auth.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$me = current_student($pdo);
if (!$me) {
    exit('{"in":false}');
}
$st = $pdo->prepare('SELECT DISTINCT sa.class FROM student_access sa JOIN codes c ON c.id = sa.code_id
                     WHERE sa.student_id = ? AND sa.expires_at >= ? AND c.active <> 2');
$st->execute([$me['id'], date('Y-m-d')]);
echo json_encode(['in' => true, 'classes' => $st->fetchAll(PDO::FETCH_COLUMN)]);