<?php
// Save (bookmark) and Like for a lesson.
// GET  lesson.php?page=c11-u1        → {in, saved, liked, likes}  (likes = null until LIKES_SHOW)
// POST (JSON) {page, act:"save"}     → save / un-save   (logged-in only)
// POST (JSON) {page, act:"like"}     → like / un-like   (logged-in only)
require __DIR__ . '/includes/auth.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const LIKES_SHOW = 15;   // the number shows to students only from this many likes

$pages = require __DIR__ . '/includes/feedback-pages.php';

function out($a, $code = 200) {
    http_response_code($code);
    echo json_encode($a, JSON_UNESCAPED_UNICODE);
    exit;
}

function state($pdo, $page, $me) {
    $n = $pdo->prepare('SELECT COUNT(*) FROM lesson_likes WHERE page = ?');
    $n->execute([$page]);
    $likes = (int) $n->fetchColumn();
    $saved = $liked = false;
    if ($me) {
        $s = $pdo->prepare('SELECT COUNT(*) FROM lesson_saves WHERE student_id = ? AND page = ?');
        $s->execute([$me['id'], $page]);
        $saved = (bool) $s->fetchColumn();
        $l = $pdo->prepare('SELECT COUNT(*) FROM lesson_likes WHERE student_id = ? AND page = ?');
        $l->execute([$me['id'], $page]);
        $liked = (bool) $l->fetchColumn();
    }
    return ['in' => (bool) $me, 'saved' => $saved, 'liked' => $liked,
            'likes' => $likes >= LIKES_SHOW ? $likes : null];
}

$me = current_student($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
        out(['error' => 'type'], 400);
    }
    if (!$me) {
        out(['need' => 'login'], 401);
    }
    $in   = json_decode(file_get_contents('php://input'), true) ?: [];
    $page = $in['page'] ?? '';
    $act  = $in['act'] ?? '';
    $tbl  = ['save' => 'lesson_saves', 'like' => 'lesson_likes'][$act] ?? null;
    if (!isset($pages[$page]) || !$tbl) {
        out(['error' => 'unknown'], 400);
    }
    // press once = on, press again = off
    $del = $pdo->prepare("DELETE FROM $tbl WHERE student_id = ? AND page = ?");
    $del->execute([$me['id'], $page]);
    if (!$del->rowCount()) {
        $pdo->prepare("INSERT IGNORE INTO $tbl (student_id, page, created_at) VALUES (?, ?, ?)")
            ->execute([$me['id'], $page, date('Y-m-d H:i:s')]);
    }
    out(['ok' => true] + state($pdo, $page, $me));
}

$page = $_GET['page'] ?? '';
if (!isset($pages[$page])) {
    out(['error' => 'unknown'], 400);
}
out(state($pdo, $page, $me));
