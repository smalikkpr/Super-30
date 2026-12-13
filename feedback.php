<?php
// Comment / Feedback box.
// GET  feedback.php?page=c11-u1  → approved comments of that page + is the visitor logged in?
// GET  feedback.php?board=1      → names for the Review Board (Home page)
// POST (JSON) {page, message} → a logged-in student sends feedback (waits for admin approval)
// POST (JSON) {like: id}            → a logged-in student agrees / un-agrees with an approved comment
require __DIR__ . '/includes/auth.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$pages = require __DIR__ . '/includes/feedback-pages.php';
$kinds = ['mistake', 'suggestion', 'question'];

function out($a, $code = 200) {
    http_response_code($code);
    echo json_encode($a, JSON_UNESCAPED_UNICODE);
    exit;
}

// ---------- Review Board names ----------
if (isset($_GET['board'])) {
    $st = $pdo->query("SELECT s.name, s.college, s.city, s.role, COUNT(*) AS n, MIN(f.approved_at) AS first
                       FROM feedback f JOIN students s ON s.id = f.student_id
                       WHERE f.board = 1 AND f.status = 'approved' AND s.active = 1
                       GROUP BY s.id ORDER BY first");
    out(['board' => $st->fetchAll()]);
}

// ---------- A student sends feedback ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
        out(['error' => 'type'], 400);
    }
    $me = current_student($pdo);
    if (!$me) {
        out(['need' => 'login'], 401);
    }
    $in   = json_decode(file_get_contents('php://input'), true) ?: [];

    // 👍 Agree: press once = like, press again = take it back
    if (isset($in['like'])) {
        $fid = (int) $in['like'];
        $ok = $pdo->prepare("SELECT COUNT(*) FROM feedback WHERE id = ? AND status = 'approved'");
        $ok->execute([$fid]);
        if (!$ok->fetchColumn()) {
            out(['error' => 'unknown'], 400);
        }
        $del = $pdo->prepare('DELETE FROM feedback_likes WHERE feedback_id = ? AND student_id = ?');
        $del->execute([$fid, $me['id']]);
        $liked = false;
        if (!$del->rowCount()) {
            $pdo->prepare('INSERT IGNORE INTO feedback_likes (feedback_id, student_id, created_at) VALUES (?, ?, ?)')
                ->execute([$fid, $me['id'], date('Y-m-d H:i:s')]);
            $liked = true;
        }
        $n = $pdo->prepare('SELECT COUNT(*) FROM feedback_likes WHERE feedback_id = ?');
        $n->execute([$fid]);
        out(['ok' => true, 'liked' => $liked, 'likes' => (int) $n->fetchColumn()]);
    }

    $page = $in['page'] ?? '';
    $kind = $in['kind'] ?? 'suggestion';   // the box no longer asks for a kind
    $msg  = trim((string) ($in['message'] ?? ''));

    if (!isset($pages[$page]) || !in_array($kind, $kinds, true)) {
        out(['error' => 'unknown'], 400);
    }
    if (mb_strlen($msg) < 2 || mb_strlen($msg) > 1500) {
        out(['error' => 'length'], 400);
    }
    // Not more than 10 messages in one hour by one student
    $st = $pdo->prepare('SELECT COUNT(*) FROM feedback WHERE student_id = ? AND created_at > ?');
    $st->execute([$me['id'], date('Y-m-d H:i:s', time() - 3600)]);
    if ($st->fetchColumn() >= 10) {
        out(['error' => 'many'], 429);
    }
    $pdo->prepare('INSERT INTO feedback (student_id, page, kind, message, created_at) VALUES (?, ?, ?, ?, ?)')
        ->execute([$me['id'], $page, $kind, $msg, date('Y-m-d H:i:s')]);
    out(['ok' => true]);
}

// ---------- Approved comments of one page ----------
$page = $_GET['page'] ?? '';
if (!isset($pages[$page])) {
    out(['error' => 'unknown'], 400);
}
$me = current_student($pdo);
$st = $pdo->prepare("SELECT f.id, s.name, s.city, s.role, f.kind, f.message, f.reply, f.approved_at,
                       (SELECT COUNT(*) FROM feedback_likes l WHERE l.feedback_id = f.id) AS likes,
                       (SELECT COUNT(*) FROM feedback_likes l WHERE l.feedback_id = f.id AND l.student_id = ?) AS mine
                     FROM feedback f JOIN students s ON s.id = f.student_id
                     WHERE f.page = ? AND f.status = 'approved'
                     ORDER BY f.approved_at DESC LIMIT 100");
$st->execute([$me ? $me['id'] : 0, $page]);
out([
    'in'    => (bool) $me,
    'name'  => $me ? $me['name'] : null,
    'items' => $st->fetchAll(),
]);
