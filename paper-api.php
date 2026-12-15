<?php
// Paper Generator: makes, changes and opens papers. Only for accounts with a Teacher code.
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/teacher.php';
require __DIR__ . '/includes/paper-bank.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const PAPERS_A_DAY = 5;
const CHANGES_A_PAPER = 60;

function out($d, $code = 200) {
    http_response_code($code);
    exit(json_encode($d, JSON_UNESCAPED_UNICODE));
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) out(['error' => 'Wrong request.'], 400);
$me = current_student($pdo);
if (!$me) out(['error' => 'Please log in again.'], 401);
if (!has_teacher_code($pdo, $me['id'])) out(['error' => 'A Teacher code is needed.'], 403);

$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) out(['error' => 'Wrong request.'], 400);

$str = fn($v, $max) => is_string($v) ? mb_substr(trim(preg_replace('/\s+/u', ' ', $v)), 0, $max) : '';
$num = fn($v, $max) => max(0, min($max, (int) (is_scalar($v) ? $v : 0)));
$ids = fn($v) => is_array($v) ? array_values(array_filter($v, 'is_string')) : [];

// Saved data (ids only) -> full paper for the page
function full($row) {
    $d = json_decode($row['data'], true);
    $pool = paper_bank($row['class'])['pool'];
    foreach ($d['parts'] as &$p) {
        $it = [];
        foreach ($p['items'] as [$k, $id]) if (isset($pool[$k][$id])) $it[] = paper_show($k, $pool[$k][$id], $p['by'] ?? '');
        $p['items'] = $it;
        unset($p['ids']);
    }
    return ['id' => (int) $row['id'], 'class' => $row['class'], 'marks' => (int) $row['marks'], 'info' => $d['info'], 'parts' => $d['parts'],
            'date' => date('d M Y', strtotime($row['created_at']))];
}
function mine($pdo, $me, $id) {
    $st = $pdo->prepare('SELECT * FROM papers WHERE id = ? AND student_id = ?');
    $st->execute([(int) (is_scalar($id) ? $id : 0), $me['id']]);
    return $st->fetch() ?: out(['error' => 'This paper was not found.'], 404);
}
function left($pdo, $me) {
    $st = $pdo->prepare('SELECT COUNT(*) FROM papers WHERE student_id = ? AND created_at >= ?');
    $st->execute([$me['id'], date('Y-m-d 00:00:00')]);
    return max(0, PAPERS_A_DAY - (int) $st->fetchColumn());
}

$do = $in['do'] ?? '';

if ($do === 'open') out(['paper' => full(mine($pdo, $me, $in['id'] ?? 0))]);

if ($do === 'change') {
    $row = mine($pdo, $me, $in['id'] ?? 0);
    $d = json_decode($row['data'], true);
    $pi = $num($in['part'] ?? 0, 99);
    $ii = $num($in['item'] ?? 0, 99);
    if (!isset($d['parts'][$pi]['items'][$ii])) out(['error' => 'Wrong request.'], 400);
    if (($d['changes'] ?? 0) >= CHANGES_A_PAPER) out(['error' => 'You have made all the ' . CHANGES_A_PAPER . ' changes of this paper.'], 429);
    $part = $d['parts'][$pi];
    [$k, $id] = $part['items'][$ii];
    $all = paper_bank($row['class'])['pool'][$k] ?? [];
    $used = $d['seen'] ?? [];                       // questions already shown in this paper
    foreach ($d['parts'] as $p) foreach ($p['items'] as [$kk, $x]) {
        $q = paper_bank($row['class'])['pool'][$kk][$x] ?? null;
        if ($q) $used[paper_same($q)] = 1;
    }
    $scope = paper_scope($row['class'], $k, $d['chapters'], $part['ids'][$k] ?? [], $part['from'] ?? PAPER_SQ);
    $new = paper_pick($scope, 1, $used);
    if (!$new) out(['error' => 'No other question is left in your selection. Tick more and make a new paper.'], 409);
    if (isset($all[$id])) $d['seen'][paper_same($all[$id])] = 1;
    $d['parts'][$pi]['items'][$ii] = [$k, $new[0]['id']];
    $d['changes'] = ($d['changes'] ?? 0) + 1;
    $pdo->prepare('UPDATE papers SET data = ? WHERE id = ?')->execute([json_encode($d, JSON_UNESCAPED_UNICODE), $row['id']]);
    out(['item' => paper_show($k, $new[0], $part['by'] ?? '')]);
}

if ($do !== 'make') out(['error' => 'Wrong request.'], 400);
if (left($pdo, $me) < 1) out(['error' => 'You have made ' . PAPERS_A_DAY . ' papers today. Please come again tomorrow. You can still open and print your old papers.'], 429);

$class = ($in['class'] ?? '') === '12' ? '12' : '11';
$bank = paper_bank($class);
$chapters = array_values(array_intersect(array_keys($bank['chapters']), array_map('intval', is_array($in['chapters'] ?? null) ? array_filter($in['chapters'], 'is_scalar') : [])));
$info = ['institute' => $str($in['institute'] ?? '', 80), 'exam' => $str($in['exam'] ?? '', 80), 'date' => $str($in['date'] ?? '', 30), 'time' => $str($in['time'] ?? '', 30)];
$used = [];
$parts = [];
$short = [];

// Adds one question of the paper
$add = function ($name, $pools, $give, $attempt, $each, $p) use ($class, $chapters, $in, $ids, &$used, &$parts, &$short) {
    $items = [];
    $scopeIds = [];
    foreach ($pools as $k => $n) {
        $t = $ids($in['ticks'][$k] ?? null);
        $scopeIds[$k] = $t;
        $scope = isset($in['ticks'][$k]) && !$t ? [] : paper_scope($class, $k, $chapters, $t, $p['from'] ?? PAPER_SQ);
        foreach (paper_pick($scope, $n, $used) as $x) $items[] = [$k, $x['id']];
    }
    if (count($items) < $give) $short[] = "$name: you need $give, but your selection has only " . count($items) . '.';
    $parts[] = $p + ['items' => $items, 'attempt' => $attempt, 'each' => $each, 'marks' => $attempt * $each, 'ids' => $scopeIds];
};

$needCh = false;
foreach (PAPER_MCQ[$class] as $k => [$name, $line]) {
    $n = $num($in['mcq'][$k] ?? 0, 40);
    if ($n) { $needCh = true; $add($name, [$k => $n], $n, $n, 1, ['kind' => 'mcq', 'line' => $line]); }
}
$from = array_values(array_intersect(PAPER_SQ, $ids($in['sq']['from'] ?? null)));
$give = $num($in['sq']['give'] ?? 0, 20);
$att = min($give, $num($in['sq']['attempt'] ?? 0, 20)) ?: $give;
if ($give && !$from) out(['error' => 'Short questions: tick at least one source (exercise, pre-reading, while-reading or additional).'], 422);
if ($give) { $needCh = true; $add('Short questions', ['sq' => $give], $give, $att, 2, ['kind' => 'sq', 'from' => $from]); }
$on = fn($k) => !empty($in['on'][$k]);
// Idioms / pairs, 8 in the paper: both lists (5 PECTAA + 3 additional, as in the board paper) or one list only
$eight = function ($k) use ($in, $ids) {
    $w = $in['words'] ?? 'both';
    if ($w === 'add') return [$k . 'add' => 8];
    if ($w !== 'both') return [$k => 8];
    return [$k => 5, $k . 'add' => 3];
};
if ($class === '11') {
    if ($on('letter')) {
        $l = count($ids($in['ticks']['letter'] ?? null));
        $a = count($ids($in['ticks']['application'] ?? null));
        $w = $l && $a ? ['letter' => 1, 'application' => 1] : ($l ? ['letter' => min(2, $l)] : ['application' => min(2, max(1, $a))]);
        $add('Letter or application', $w, 1, 1, 10, ['kind' => 'letter']);
    }
    if ($on('story')) $add('Story', ['story' => max(1, min(2, count($ids($in['ticks']['story'] ?? null))))], 1, 1, 10, ['kind' => 'story', 'by' => ($in['by'] ?? '') === 'title' ? 'title' : 'moral']);
    if ($on('punct')) { $needCh = true; $add('Punctuation', ['punct' => 1], 1, 1, 5, ['kind' => 'punct']); }
    if ($on('pair')) $add('Pair of words', $eight('pair'), 8, 5, 1, ['kind' => 'pair']);
    if ($on('passage')) { $needCh = true; $add('Translation', ['passage' => 1], 1, 1, 15, ['kind' => 'passage']); }
    // Translation and essay together: the essay is the choice of English medium students (no extra marks)
    if ($on('essay')) $add('Essay', ['essay' => 1], 1, 1, $on('passage') ? 0 : 15, ['kind' => 'essay', 'alt' => $on('passage') ? 1 : 0]);
} else {
    if ($on('essay')) $add('Essay', ['essay' => $num($in['topics'] ?? 4, 4) ?: 4], $num($in['topics'] ?? 4, 4) ?: 4, 1, 15, ['kind' => 'essay']);
    if ($on('idiom')) $add('Idioms', $eight('idiom'), 8, 5, 2, ['kind' => 'idiom']);
    if ($on('urdu')) $add('Translation into English', ['urdu' => 1], 1, 1, 15, ['kind' => 'urdu']);
}
if (!$parts) out(['error' => 'Choose at least one type of question.'], 422);
if ($needCh && !$chapters) out(['error' => 'Choose at least one chapter.'], 422);
if ($short) out(['error' => implode(' ', $short)], 422);

$marks = array_sum(array_column($parts, 'marks'));
$title = trim(($info['exam'] ?: 'Test') . ' · ' . ($class === '11' ? '1st Year' : '2nd Year') . ($needCh ? ' · Ch ' . implode(', ', $chapters) : ''));
$data = json_encode(['info' => $info, 'chapters' => $needCh ? $chapters : [], 'parts' => $parts], JSON_UNESCAPED_UNICODE);
$now = date('Y-m-d H:i:s');
$pdo->prepare('INSERT INTO papers (student_id, class, title, marks, data, created_at) VALUES (?, ?, ?, ?, ?, ?)')->execute([$me['id'], $class, mb_substr($title, 0, 160), $marks, $data, $now]);
$id = $pdo->lastInsertId();
out(['paper' => full(['id' => $id, 'class' => $class, 'marks' => $marks, 'data' => $data, 'created_at' => $now]), 'title' => $title, 'left' => left($pdo, $me)]);
