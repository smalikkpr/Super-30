<?php
// Admin: read, approve, reply to and delete feedback. Login happens on admin.php.
require __DIR__ . '/includes/auth.php';

if (empty($_SESSION['admin'])) {
    header('Location: admin.php');
    exit;
}

$pages  = require __DIR__ . '/includes/feedback-pages.php';
$kinds  = ['mistake' => 'Mistake', 'suggestion' => 'Suggestion', 'question' => 'Question'];
$msg    = '';
$action = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    if ($action === 'approve') {
        $reply = trim($_POST['reply'] ?? '');
        $pdo->prepare("UPDATE feedback SET status = 'approved', reply = ?, approved_at = COALESCE(approved_at, ?) WHERE id = ?")
            ->execute([$reply !== '' ? $reply : null, date('Y-m-d H:i:s'), $id]);
        $msg = 'Approved. It is now shown on the page.';
    } elseif ($action === 'hide') {
        $pdo->prepare("UPDATE feedback SET status = 'new' WHERE id = ?")->execute([$id]);
        $msg = 'Hidden from the page again.';
    } elseif ($action === 'reply') {
        $reply = trim($_POST['reply'] ?? '');
        $pdo->prepare('UPDATE feedback SET reply = ? WHERE id = ?')->execute([$reply !== '' ? $reply : null, $id]);
        $msg = 'Reply saved.';
    } elseif ($action === 'board') {
        $pdo->prepare('UPDATE feedback SET board = 1 - board WHERE id = ?')->execute([$id]);
        $msg = 'Review Board updated. (The name shows on the Home page only when this message is also approved.)';
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM feedback WHERE id = ?')->execute([$id]);
        $msg = 'Deleted.';
    }
    $back = 'admin-feedback.php?' . http_build_query(['s' => $_POST['s'] ?? 'new', 'k' => $_POST['k'] ?? '']);
    $_SESSION['fb_msg'] = $msg;
    header('Location: ' . $back . '#fb' . $id);
    exit;
}
if (!empty($_SESSION['fb_msg'])) {
    $msg = $_SESSION['fb_msg'];
    unset($_SESSION['fb_msg']);
}

$s = in_array($_GET['s'] ?? 'new', ['new', 'approved', 'all'], true) ? ($_GET['s'] ?? 'new') : 'new';
$k = isset($kinds[$_GET['k'] ?? '']) ? $_GET['k'] : '';

$where = [];
$args  = [];
if ($s !== 'all') { $where[] = 'f.status = ?'; $args[] = $s; }
if ($k !== '')    { $where[] = 'f.kind = ?';   $args[] = $k; }
$sql = 'SELECT f.*, (SELECT COUNT(*) FROM feedback_likes l WHERE l.feedback_id = f.id) AS likes, s.name, s.phone, s.college, s.city, s.role FROM feedback f JOIN students s ON s.id = f.student_id'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY f.created_at DESC LIMIT 300';
$st = $pdo->prepare($sql);
$st->execute($args);
$rows = $st->fetchAll();

$count = $pdo->query("SELECT status, kind, COUNT(*) n FROM feedback GROUP BY status, kind")->fetchAll();
$newN = 0; $newMistakes = 0;
foreach ($count as $c) {
    if ($c['status'] === 'new') { $newN += $c['n']; if ($c['kind'] === 'mistake') $newMistakes += $c['n']; }
}
function link_to($s, $k) { return 'admin-feedback.php?' . http_build_query(['s' => $s, 'k' => $k]); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Feedback | Super-30 Admin</title>
<link rel="icon" type="image/svg+xml" href="logo.svg"><link rel="stylesheet" href="account.css?v=3">
<style>
  .tabs { display: flex; flex-wrap: wrap; gap: 6px; margin: 8px 0; }
  .tabs a { padding: 6px 12px; border: 1.5px solid #0f4d3a; border-radius: 16px; text-decoration: none; color: #0f4d3a; font-size: 14px; }
  .tabs a.on { background: #0f4d3a; color: #fff; }
  .fb { border: 1px solid #e3dccb; border-radius: 12px; padding: 12px 14px; margin: 12px 0; background: #fff; }
  .fb.new { border-left: 5px solid #d9a441; }
  .fb.approved { border-left: 5px solid #0f4d3a; }
  .fb .top { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; font-size: 14px; color: #666; }
  .kind { font-weight: 700; padding: 1px 10px; border-radius: 12px; color: #fff; font-size: 13px; }
  .kind.mistake { background: #b3261e; } .kind.suggestion { background: #0f4d3a; } .kind.question { background: #a0522d; }
  .fb .text { white-space: pre-wrap; margin: 8px 0; font-size: 16px; }
  .fb textarea { width: 100%; min-height: 60px; font: inherit; padding: 8px; border: 1px solid #ccc; border-radius: 8px; }
  .fb .acts { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 6px; }
  .fb .acts button { width: auto; padding: 8px 14px; font-size: 14px; }
  .fb .btn-danger { background: #a11; }
  .board-on { color: #0f4d3a; font-weight: 700; }
</style>
</head>
<body class="account-page">
<main class="account-box wide">
  <p><a href="admin.php">← Admin</a></p>
  <h1>Feedback</h1>
  <p><b><?= $newN ?></b> new message(s)<?= $newMistakes ? ', of which <b>' . $newMistakes . '</b> report a mistake' : '' ?>.</p>
  <?php if ($msg): ?><p class="account-ok"><?= e($msg) ?></p><?php endif; ?>

  <div class="tabs">
    <?php foreach (['new' => 'New', 'approved' => 'Approved', 'all' => 'All'] as $key => $lab): ?>
      <a class="<?= $s === $key ? 'on' : '' ?>" href="<?= e(link_to($key, $k)) ?>"><?= $lab ?></a>
    <?php endforeach; ?>
  </div>
  <div class="tabs">
    <a class="<?= $k === '' ? 'on' : '' ?>" href="<?= e(link_to($s, '')) ?>">All kinds</a>
    <?php foreach ($kinds as $key => $lab): ?>
      <a class="<?= $k === $key ? 'on' : '' ?>" href="<?= e(link_to($s, $key)) ?>"><?= $lab ?></a>
    <?php endforeach; ?>
  </div>

  <?php if (!$rows): ?><p>Nothing here.</p><?php endif; ?>

  <?php foreach ($rows as $r): $p = $pages[$r['page']] ?? [$r['page'], '']; ?>
    <div class="fb <?= e($r['status']) ?>" id="fb<?= (int) $r['id'] ?>">
      <div class="top">
        <span class="kind <?= e($r['kind']) ?>"><?= e($kinds[$r['kind']]) ?></span>
        <a href="<?= e($p[1]) ?>" target="_blank"><?= e($p[0]) ?></a>
        <span>· <?= e(date('d M Y, H:i', strtotime($r['created_at']))) ?></span>
        <span>· <?= $r['status'] === 'approved' ? 'Shown on page' : 'Waiting' ?></span>
        <?php if ($r['likes']): ?><span>· 👍 <?= (int) $r['likes'] ?> agree</span><?php endif; ?>
        <?php if ($r['board']): ?><span class="board-on">· ★ Review Board</span><?php endif; ?>
      </div>
      <p class="text"><?= e($r['message']) ?></p>
      <p style="font-size:14px;color:#555;margin:0 0 6px;">
        <b><?= e($r['name']) ?></b><?= $r['role'] === 'teacher' ? ' (Teacher)' : '' ?> · <?= e($r['phone']) ?> · <?= e(trim(($r['college'] ?? '') . ', ' . ($r['city'] ?? ''), ', ')) ?>
      </p>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
        <input type="hidden" name="s" value="<?= e($s) ?>">
        <input type="hidden" name="k" value="<?= e($k) ?>">
        <textarea name="reply" placeholder="Your reply (optional), e.g. Thank you! We have corrected it."><?= e($r['reply']) ?></textarea>
        <div class="acts">
          <?php if ($r['status'] === 'new'): ?>
            <button type="submit" name="action" value="approve">Approve &amp; show</button>
          <?php else: ?>
            <button type="submit" name="action" value="reply">Save reply</button>
            <button type="submit" name="action" value="hide" class="btn-small">Hide from page</button>
          <?php endif; ?>
          <button type="submit" name="action" value="board" class="btn-small"><?= $r['board'] ? 'Remove from Review Board' : '★ Add to Review Board' ?></button>
          <button type="submit" name="action" value="delete" class="btn-danger" onclick="return confirm('Delete this message for ever?');">Delete</button>
        </div>
      </form>
    </div>
  <?php endforeach; ?>
</main>
</body>
</html>
