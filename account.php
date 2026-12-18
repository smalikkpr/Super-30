<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/teacher.php';

$me = current_student($pdo);
if (!$me) {
    header('Location: login.php');
    exit;
}

$labels = ['11' => '1st Year English', '12' => '2nd Year English'];
$pages  = ['11' => 'english11.html', '12' => 'english12.html'];
$error = '';
$msg = '';
$added = [];

// "Add code" form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $ip   = $_SERVER['REMOTE_ADDR'] ?? '';
    $tag  = 'code:' . $me['id'];   // ghalat codes ka hisaab (login_attempts table mein)

    try {
        if ($code === '') {
            throw new RuntimeException('Please enter a code.');
        }
        // Rok: 15 minute mein 5 ghalat code (ya ek IP se 20) → intezar
        $st = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE phone = ? AND attempted_at > ?');
        $st->execute([$tag, date('Y-m-d H:i:s', time() - 900)]);
        $byMe = $st->fetchColumn();
        $st = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE phone LIKE 'code:%' AND ip = ? AND attempted_at > ?");
        $st->execute([$ip, date('Y-m-d H:i:s', time() - 900)]);
        if ($byMe >= 5 || $st->fetchColumn() >= 20) {
            throw new RuntimeException('Too many wrong codes. Please wait 15 minutes and try again.');
        }
        $pdo->beginTransaction();

        $st = $pdo->prepare('SELECT * FROM codes WHERE code = ? FOR UPDATE');
        $st->execute([$code]);
        $c = $st->fetch();

        if (!$c || (int) $c['active'] !== 1) {
            $pdo->rollBack();
            $pdo->prepare('INSERT INTO login_attempts (phone, ip, attempted_at) VALUES (?, ?, ?)')
                ->execute([$tag, $ip, date('Y-m-d H:i:s')]);
            throw new RuntimeException('This access code is not correct.');
        }
        if ($c['expires_at'] < date('Y-m-d')) {
            throw new RuntimeException('This access code has expired.');
        }
        if ($c['seats_used'] >= $c['seats']) {
            throw new RuntimeException('All seats of this code are full.');
        }

        $map = ['class11' => ['11'], 'class12' => ['12']];
        $classes = $map[$c['code_type']] ?? ['11', '12'];

        // Sirf woh classes jo student ke paas nahi, ya jaldi expire ho rahi hain
        $get = $pdo->prepare("SELECT CASE WHEN c.active = 2 THEN '' ELSE sa.expires_at END
                              FROM student_access sa JOIN codes c ON c.id = sa.code_id WHERE sa.student_id = ? AND sa.class = ?");
        $new = [];
        foreach ($classes as $cl) {
            $get->execute([$me['id'], $cl]);
            $old = $get->fetchColumn();
            if ($old === false || $old < $c['expires_at']) {
                $new[$cl] = $old;
            }
        }
        if (!$new) {
            throw new RuntimeException('You already have access to this class.');
        }

        foreach ($new as $cl => $old) {
            if ($old === false) {
                $pdo->prepare('INSERT INTO student_access (student_id, code_id, class, expires_at) VALUES (?, ?, ?, ?)')
                    ->execute([$me['id'], $c['id'], $cl, $c['expires_at']]);
            } else {
                $pdo->prepare('UPDATE student_access SET code_id = ?, expires_at = ? WHERE student_id = ? AND class = ?')
                    ->execute([$c['id'], $c['expires_at'], $me['id'], $cl]);
            }
        }

        $pdo->prepare('UPDATE codes SET seats_used = seats_used + 1 WHERE id = ?')->execute([$c['id']]);
        $pdo->commit();
        $msg = 'Code added successfully.';
        $added = array_keys($new);
    } catch (RuntimeException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $ex->getMessage();
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = 'Something went wrong. Please try again.';
    }
}

// Student ki classes
$st = $pdo->prepare('SELECT sa.class, sa.expires_at, c.code, c.active FROM student_access sa JOIN codes c ON c.id = sa.code_id WHERE sa.student_id = ? ORDER BY sa.class');
$st->execute([$me['id']]);
$access = $st->fetchAll();
$today = date('Y-m-d');
$myClasses = [];
foreach ($access as $a) {
    if ($a['expires_at'] >= $today && (int) $a['active'] !== 2) $myClasses[] = $a['class'];
}

// ---------- Dashboard: results ----------
$units = require __DIR__ . '/includes/units.php';
$st = $pdo->prepare('SELECT unit, test_no, score, total, created_at FROM results WHERE student_id = ? ORDER BY id');
$st->execute([$me['id']]);
$rows = $st->fetchAll();

$prog = [];   // har section ka hisaab
$last = null;
foreach ($rows as $r) {
    if (!isset($units[$r['unit']])) continue;
    $p = &$prog[$r['unit']];
    $p['tests'][$r['test_no']] ??= ['first' => null, 'best' => null];
    $t = &$p['tests'][$r['test_no']];
    if ($r['total']) {
        $pc = $r['score'] / $r['total'] * 100;
        if ($t['first'] === null) $t['first'] = $pc;
        if ($t['best'] === null || $pc > $t['best']) $t['best'] = $pc;
    }
    unset($t, $p);
    $last = $r;
}

// Kaun se sections dikhane hain: apni classes wale + jin mein kaam kiya
$show = [];
foreach ($units as $k => $u) {
    if (in_array($u['class'], $myClasses, true) || isset($prog[$k])) $show[$k] = $u;
}

function unit_link($u, $n) {
    return $u['link'] . $n . ($u['end'] ?? '');
}

// "Continue" button: aakhri kaam ke baad agla test
$cont = null;
if ($last) {
    $u = $units[$last['unit']];
    $next = min($last['test_no'] + 1, $u['tests']);
    $word = $u['score'] ? 'Test' : 'Set';
    $cont = [
        'what' => $u['name'] . ' · ' . $word . ' ' . $last['test_no']
                  . ($last['total'] ? ' (' . $last['score'] . '/' . $last['total'] . ')' : ' (done)'),
        'when' => date('d M, h:i A', strtotime($last['created_at'])),
        'next' => $word . ' ' . $next,
        'link' => unit_link($u, $next),
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title>My Account | Super-30</title>
<link rel="icon" type="image/svg+xml" href="logo.svg"><link rel="stylesheet" href="account.css?v=3">
<style>
  .paper-card { display: block; background: #d9a441; color: #1d1d1d; border-radius: 12px; padding: 16px 18px; margin: 18px 0; text-decoration: none; }
  .paper-card b { display: block; font-size: 1.15rem; margin-bottom: 4px; }
  .paper-card:hover { background: #e6b552; }
  .dash-continue { background: #0f4d3a; color: #fff; border-radius: 12px; padding: 16px 18px; margin: 18px 0; }
  .dash-continue small { color: #cfe3da; display: block; margin-bottom: 4px; }
  .dash-continue p { margin: 0 0 12px; font-weight: 600; }
  .dash-continue a { display: inline-block; background: #d9a441; color: #0f2b22; font-weight: 700; padding: 10px 18px; border-radius: 8px; text-decoration: none; }
  .prog-card { border: 1px solid #eadfc8; background: #fffaf0; border-radius: 10px; padding: 12px 14px; margin-bottom: 10px; }
  .prog-top { display: flex; justify-content: space-between; align-items: baseline; gap: 8px; }
  .prog-top a { font-weight: 700; color: #0f4d3a; text-decoration: none; }
  .prog-top span { font-size: 13px; color: #777; }
  .prog-bar { height: 10px; background: #e8e2d3; border-radius: 6px; overflow: hidden; margin: 8px 0 6px; }
  .prog-bar i { display: block; height: 100%; background: #0f4d3a; border-radius: 6px; }
  .prog-stats { font-size: 14px; color: #444; display: flex; flex-wrap: wrap; gap: 4px 14px; }
  .prog-stats b { color: #0f4d3a; }
  .prog-stats .up { color: #1a7f37; font-weight: 700; }
  .add-code { margin: 22px 0 8px; }
  .add-code summary { cursor: pointer; font-family: Fraunces, Georgia, serif; font-size: 22px; font-weight: 700; color: #0f4d3a; margin-bottom: 10px; }
  .add-code:not([open]) summary { font-family: inherit; font-size: 15px; font-weight: 600; color: #a0522d; text-decoration: underline; }
  .start-btn { display: block; text-align: center; background: #d9a441; color: #0f2b22; font-weight: 700; padding: 12px; border-radius: 8px; text-decoration: none; margin: -6px 0 16px; }
</style>
</head>
<body class="account-page">
<main class="account-box">
  <a href="index.html"><img src="logo.svg" alt="Super-30" class="account-logo"></a>
  <h1>Welcome, <?= e($me['name']) ?></h1>
  <p class="account-phone">Login: <?= e($me['phone']) ?></p>

  <?php if ($msg): ?><p class="account-ok"><?= e($msg) ?></p><?php endif; ?>
  <?php if ($error): ?><p class="account-error"><?= e($error) ?></p><?php endif; ?>
  <?php foreach ($added as $cl): ?>
    <a class="start-btn" href="<?= e($pages[$cl]) ?>">Start Practice: <?= e($labels[$cl]) ?> →</a>
  <?php endforeach; ?>

  <?php if (has_teacher_code($pdo, $me['id'])): ?>
    <a class="paper-card" href="paper.php"><b>📄 Make a Paper</b><span>Choose the class and questions, then print the paper.</span></a>
  <?php endif; ?>

  <?php if ($cont): ?>
    <div class="dash-continue">
      <small>Last practised · <?= e($cont['when']) ?></small>
      <p><?= e($cont['what']) ?></p>
      <a href="<?= e($cont['link']) ?>">Continue: <?= e($cont['next']) ?> →</a>
    </div>
  <?php endif; ?>

  <?php if ($show): ?>
    <?php $isTeacher = ($me['role'] ?? 'student') === 'teacher'; ?>
    <h2><?= $isTeacher ? 'Tests You Have Checked' : 'My Progress' ?></h2>
    <?php foreach ($show as $k => $u):
      $p = $prog[$k]['tests'] ?? [];
      $done = count($p);
      $word = $u['word'] ?? 'tests';
      $firsts = array_filter(array_column($p, 'first'), fn($x) => $x !== null);
      $bests  = array_filter(array_column($p, 'best'),  fn($x) => $x !== null);
      $scorePc = $bests ? round(array_sum($bests) / count($bests)) : null;
      $upPc    = $bests ? round(array_sum($bests) / count($bests) - array_sum($firsts) / count($firsts)) : 0;
      $barPc   = $done / $u['tests'] * 100;
    ?>
      <div class="prog-card">
        <div class="prog-top">
          <a href="<?= e(unit_link($u, $done ? min(max(array_keys($p)) + 1, $u['tests']) : 1)) ?>"><?= e($u['name']) ?></a>
          <span><?= $u['class'] === '11' ? '1st' : '2nd' ?> Year</span>
        </div>
        <div class="prog-bar"><i style="width: <?= round($barPc) ?>%"></i></div>
        <div class="prog-stats">
          <span><?= $isTeacher ? 'Checked' : 'Done' ?>: <b><?= $done ?> / <?= $u['tests'] ?></b> <?= e($word) ?></span>
          <?php if ($u['score'] && !$isTeacher): ?>
            <span>Score: <b><?= $scorePc === null ? '—' : $scorePc . '%' ?></b></span>
            <?php if ($upPc > 0): ?><span class="up">↑ <?= $upPc ?>% improved</span><?php endif; ?>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (!$rows): ?>
      <p class="account-note"><?= $isTeacher
        ? 'Open any test to check it. The tests you check will show here.'
        : 'You have not done any test yet. Start with the first test. Your scores will show here.' ?></p>
    <?php endif; ?>
  <?php endif; ?>

  <a class="start-btn" href="saved.php">🔖 My Saved Lessons</a><h2>My Classes</h2>
  <?php if (!$access): ?>
    <?php if (($me['role'] ?? 'student') === 'teacher'): ?>
      <p class="account-info">Please <a href="about.html#contact">Contact Us</a> to get an access code and explore the complete material.</p>
    <?php else: ?>
      <p class="account-info">Get your access code for <strong>Rs. 200</strong> (whole session). Send a message on <a href="https://wa.me/923126273787?text=Assalam-o-Alaikum.%20I%20want%20a%20Super-30%20access%20code.">WhatsApp: 0312-6273787</a>, or ask your class teacher to <a href="about.html#contact">Contact Us</a>.</p>
    <?php endif; ?>
  <?php endif; ?>

  <?php foreach ($access as $a): ?>
    <?php $stopped = (int) $a['active'] === 2; $ok = !$stopped && $a['expires_at'] >= $today; ?>
    <div class="account-class <?= $ok ? '' : 'expired' ?>">
      <?php if ($ok): ?>
        <a href="<?= e($pages[$a['class']]) ?>"><?= e($labels[$a['class']]) ?></a>
        <span>Valid till <?= e(date('d M Y', strtotime($a['expires_at']))) ?><br>Code: <?= e($a['code']) ?></span>
      <?php else: ?>
        <strong><?= e($labels[$a['class']]) ?></strong>
        <span><?= $stopped ? 'This code has been stopped. Add a new code.' : 'Expired. Add a new code.' ?></span>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>

  <?php
    // Code ka box sirf tab khula ho jab zaroorat ho: koi class nahi, ya koi class expire
    $needCode = count($myClasses) === 0 || count($myClasses) < count($access) || $error !== '';
  ?>
  <details class="add-code" <?= $needCode ? 'open' : '' ?>>
  <summary><?= $needCode ? 'Add Code' : 'Have a new access code? Add it here' ?></summary>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label>Access code
      <input name="code" required maxlength="20" style="text-transform:uppercase">
    </label>
    <p class="account-note"><strong>Save this access code.</strong> Write it down and keep it safe. You will need it to reset your password.</p>
    <button type="submit">Add Code</button>
  </form>
  </details>

  <form method="post" action="logout.php" class="logout-form">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <button type="submit" class="btn-light">Log Out</button>
  </form>
</main>
</body>
</html>