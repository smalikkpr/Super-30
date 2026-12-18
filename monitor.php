<?php
// Super-30 Monitor: mobile par website ka haal ek nazar mein (sirf admin).
// Login wohi hai jo admin.php ka hai. Mobile Chrome: ⋮ → "Add to Home screen".
require __DIR__ . '/includes/auth.php';
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

const PRICE = 200; // ek student ki qeemat (andaza lagane ke liye)

if (empty($_SESSION['admin'])) {
    ?><!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow"><title>Super-30 Monitor</title>
    <link rel="manifest" href="monitor.webmanifest"><link rel="apple-touch-icon" href="monitor-icon-192.png">
    <style>body{font-family:system-ui,sans-serif;background:#faf6ee;color:#1f2a26;text-align:center;padding:60px 20px}
    a{display:inline-block;background:#0f4d3a;color:#fff;padding:14px 26px;border-radius:12px;text-decoration:none;font-weight:700}</style></head>
    <body><h1 style="color:#0f4d3a">Super-30 Monitor</h1><p>Please log in as admin first.</p>
    <a href="admin.php">Admin Login</a><p style="margin-top:24px;color:#5b6b64">After login, come back to this page.</p></body></html><?php
    exit;
}

// ---------- Waqt (time) ----------
// results aur feedback ka waqt PHP (Pakistan time) likhta hai.
// students / student_access / last_login ka waqt database (NOW / DEFAULT) likhta hai, jo UTC ho sakta hai.
// Is liye database aur Pakistan time ka farq nikal lete hain.
$phpNow = time();
$dbNow  = strtotime($pdo->query('SELECT NOW()')->fetchColumn());
$shift  = (int) (round(($phpNow - $dbNow) / 900) * 900); // 15 minute tak gol

$today     = strtotime('today');                 // aaj raat 12 baje (Pakistan)
$pk        = fn($t) => date('Y-m-d H:i:s', $t);   // Pakistan time (results, feedback)
$db        = fn($t) => date('Y-m-d H:i:s', $t - $shift); // database time (students wagera)
$yesterday = $today - 86400;
$week      = $today - 6 * 86400;                  // aaj samet 7 din

function one($pdo, $sql, $args = []) {
    try { $st = $pdo->prepare($sql); $st->execute($args); return (int) $st->fetchColumn(); }
    catch (Exception $x) { return null; }
}
function rows($pdo, $sql, $args = []) {
    try { $st = $pdo->prepare($sql); $st->execute($args); return $st->fetchAll(); }
    catch (Exception $x) { return []; }
}

// ---------- 1. Aaj ka hisaab ----------
$signToday = one($pdo, 'SELECT COUNT(*) FROM students WHERE created_at >= ?', [$db($today)]);
$signYest  = one($pdo, 'SELECT COUNT(*) FROM students WHERE created_at >= ? AND created_at < ?', [$db($yesterday), $db($today)]);
$teachToday = one($pdo, "SELECT COUNT(*) FROM students WHERE role = 'teacher' AND created_at >= ?", [$db($today)]);
$testToday = one($pdo, 'SELECT COUNT(*) FROM results WHERE created_at >= ?', [$pk($today)]);
$testYest  = one($pdo, 'SELECT COUNT(*) FROM results WHERE created_at >= ? AND created_at < ?', [$pk($yesterday), $pk($today)]);
$actToday  = one($pdo, 'SELECT COUNT(DISTINCT student_id) FROM results WHERE created_at >= ?', [$pk($today)]);
$actYest   = one($pdo, 'SELECT COUNT(DISTINCT student_id) FROM results WHERE created_at >= ? AND created_at < ?', [$pk($yesterday), $pk($today)]);
$loginToday = one($pdo, 'SELECT COUNT(*) FROM students WHERE last_login >= ?', [$db($today)]);
$allMembers = one($pdo, 'SELECT COUNT(*) FROM students');

// Pichle 7 din: roz ke tests aur signups
$days = [];
for ($i = 0; $i < 7; $i++) {
    $d = $week + $i * 86400;
    $days[date('Y-m-d', $d)] = ['label' => date('D', $d), 'tests' => 0, 'signups' => 0];
}
foreach (rows($pdo, 'SELECT DATE(created_at) d, COUNT(*) n FROM results WHERE created_at >= ? GROUP BY DATE(created_at)', [$pk($week)]) as $r) {
    if (isset($days[$r['d']])) $days[$r['d']]['tests'] = (int) $r['n'];
}
foreach (rows($pdo, 'SELECT created_at FROM students WHERE created_at >= ?', [$db($week)]) as $r) {
    $d = date('Y-m-d', strtotime($r['created_at']) + $shift);
    if (isset($days[$d])) $days[$d]['signups']++;
}
$maxTests = max(1, max(array_column($days, 'tests')));

// ---------- 2. Codes ----------
$paid = one($pdo, "SELECT COUNT(DISTINCT sa.student_id) FROM student_access sa JOIN codes c ON c.id = sa.code_id WHERE c.code_type <> 'reviewer'");
$paidToday = one($pdo, "SELECT COUNT(*) FROM student_access sa JOIN codes c ON c.id = sa.code_id WHERE c.code_type <> 'reviewer' AND sa.created_at >= ?", [$db($today)]);
$codes = rows($pdo, "SELECT c.id, c.code, c.code_type, c.seller, c.college, c.city, c.seats, c.seats_used, c.expires_at, c.active,
        (SELECT COUNT(*) FROM student_access sa WHERE sa.code_id = c.id AND sa.created_at >= ?) AS today
    FROM codes c
    WHERE c.active <> 2 AND c.expires_at >= CURDATE()
    ORDER BY today DESC, c.seats_used DESC, c.id DESC
    LIMIT 30", [$db($today)]);
$types = ['class11' => '1st Year', 'class12' => '2nd Year', 'combined' => 'Both', 'reviewer' => 'Teacher'];

// ---------- 3. Comments ----------
$fbNew = one($pdo, "SELECT COUNT(*) FROM feedback WHERE status = 'new'");
$fbList = rows($pdo, "SELECT f.page, f.message, f.created_at, s.name FROM feedback f JOIN students s ON s.id = f.student_id
    WHERE f.status = 'new' ORDER BY f.id DESC LIMIT 3");

// ---------- 4. Sab se zyada kiye gaye tests ----------
$periods = ['today' => 'Today', '7' => '7 days', '30' => '30 days'];
$p = $_GET['p'] ?? '7';
if (!isset($periods[$p])) $p = '7';
$from = $p === 'today' ? $today : $today - ((int) $p - 1) * 86400;
$units = require __DIR__ . '/includes/units.php';
$top = rows($pdo, 'SELECT unit, COUNT(*) n, COUNT(DISTINCT student_id) s FROM results WHERE created_at >= ? GROUP BY unit ORDER BY n DESC LIMIT 10', [$pk($from)]);
$maxTop = $top ? max(1, (int) $top[0]['n']) : 1;

function num($n) { return $n === null ? '—' : number_format($n); }
function vs($now, $before) {
    if ($now === null || $before === null) return '';
    $d = $now - $before;
    if ($d === 0) return '<small class="same">same as yesterday</small>';
    return '<small class="' . ($d > 0 ? 'up' : 'down') . '">' . ($d > 0 ? '▲ ' : '▼ ') . abs($d) . ' vs yesterday</small>';
}
function unit_name($units, $key) {
    if (!isset($units[$key])) return $key;
    $u = $units[$key];
    return ($u['class'] === '11' ? '1st Yr' : '2nd Yr') . ' · ' . $u['name'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#0f4d3a">
<title>Super-30 Monitor</title>
<link rel="manifest" href="monitor.webmanifest">
<link rel="apple-touch-icon" href="monitor-icon-192.png">
<link rel="icon" type="image/svg+xml" href="logo.svg">
<style>
  :root { --green:#0f4d3a; --soft:#e7efe9; --gold:#d9a441; --cream:#faf6ee; --text:#1f2a26; --muted:#5b6b64; }
  * { box-sizing: border-box; }
  body { margin:0; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background:var(--cream); color:var(--text); }
  header { background:var(--green); color:#fff; padding:14px 16px; position:sticky; top:0; z-index:5; display:flex; align-items:center; justify-content:space-between; }
  header h1 { font-size:1.15rem; margin:0; }
  header small { display:block; opacity:.8; font-weight:400; font-size:.8rem; }
  header a { color:#fff; background:rgba(255,255,255,.15); padding:8px 12px; border-radius:10px; text-decoration:none; font-weight:600; }
  main { max-width:640px; margin:0 auto; padding:14px; }
  h2 { font-size:1.05rem; color:var(--green); margin:22px 0 10px; }
  .tiles { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
  .tile { background:#fff; border-radius:14px; padding:14px; box-shadow:0 2px 6px rgba(0,0,0,.06); border-top:4px solid var(--gold); }
  .tile b { display:block; font-size:1.9rem; color:var(--green); line-height:1.1; }
  .tile span { color:var(--muted); font-size:.88rem; }
  .tile small { display:block; margin-top:4px; font-size:.78rem; }
  .up { color:#1d7a3d; } .down { color:#b23b3b; } .same { color:var(--muted); }
  .card { background:#fff; border-radius:14px; padding:14px; box-shadow:0 2px 6px rgba(0,0,0,.06); margin-bottom:10px; }
  .chart { display:flex; align-items:flex-end; gap:6px; height:120px; margin-top:8px; }
  .chart div { flex:1; display:flex; flex-direction:column; justify-content:flex-end; align-items:center; height:100%; font-size:.72rem; color:var(--muted); }
  .chart i { display:block; width:100%; background:var(--green); border-radius:6px 6px 0 0; min-height:3px; }
  .chart em { font-style:normal; color:var(--text); font-weight:600; }
  .row { display:flex; justify-content:space-between; gap:10px; align-items:center; padding:10px 0; border-bottom:1px solid #eee; }
  .row:last-child { border-bottom:0; }
  .row .t { font-weight:600; }
  .row .m { color:var(--muted); font-size:.82rem; }
  .bar { height:7px; background:var(--soft); border-radius:6px; margin-top:6px; overflow:hidden; }
  .bar i { display:block; height:100%; background:var(--gold); }
  .pill { display:inline-block; background:var(--soft); color:var(--green); border-radius:20px; padding:2px 9px; font-size:.75rem; font-weight:600; }
  .pill.new { background:#fdeccc; color:#8a5a00; }
  .pill.off { background:#f3dede; color:#b23b3b; }
  .tabs { display:flex; gap:6px; margin-bottom:8px; }
  .tabs a { flex:1; text-align:center; padding:8px; border-radius:10px; background:#fff; color:var(--green); text-decoration:none; font-weight:600; font-size:.9rem; }
  .tabs a.on { background:var(--green); color:#fff; }
  .btn { display:block; text-align:center; background:var(--green); color:#fff; padding:12px; border-radius:12px; text-decoration:none; font-weight:700; margin-top:8px; }
  .empty { color:var(--muted); font-size:.9rem; margin:4px 0; }
  .fb { padding:10px 0; border-bottom:1px solid #eee; font-size:.9rem; }
  .fb:last-of-type { border-bottom:0; }
  footer { text-align:center; color:var(--muted); font-size:.8rem; padding:20px 0 30px; }
</style>
</head>
<body>
<header>
  <h1>📊 Super-30 Monitor<small>Updated <?= e(date('d M, h:i A')) ?></small></h1>
  <a href="monitor.php?p=<?= e($p) ?>">↻ Refresh</a>
</header>
<main>

  <!-- 1. Aaj -->
  <h2>1. Today</h2>
  <div class="tiles">
    <div class="tile"><b><?= num($signToday) ?></b><span>New sign-ups<?= $teachToday ? ' (' . (int) $teachToday . ' teacher)' : '' ?></span><?= vs($signToday, $signYest) ?></div>
    <div class="tile"><b><?= num($testToday) ?></b><span>Tests done</span><?= vs($testToday, $testYest) ?></div>
    <div class="tile"><b><?= num($actToday) ?></b><span>Students who took a test</span><?= vs($actToday, $actYest) ?></div>
    <div class="tile"><b><?= num($loginToday) ?></b><span>Logged in today</span><small class="same">Members in all: <?= num($allMembers) ?></small></div>
  </div>

  <div class="card" style="margin-top:10px;">
    <div class="m" style="color:var(--muted);font-size:.85rem;">Tests in the last 7 days</div>
    <div class="chart">
      <?php foreach ($days as $d): ?>
        <div><em><?= (int) $d['tests'] ?></em><i style="height:<?= round($d['tests'] / $maxTests * 85) ?>%"></i><?= e($d['label']) ?><br>+<?= (int) $d['signups'] ?></div>
      <?php endforeach; ?>
    </div>
    <div style="color:var(--muted);font-size:.75rem;margin-top:6px;">Number on top = tests. "+" under the day = new sign-ups.</div>
  </div>

  <!-- 2. Codes -->
  <h2>2. Codes</h2>
  <div class="tiles">
    <div class="tile"><b><?= num($paid) ?></b><span>Students with a code</span><small class="same">≈ Rs. <?= $paid === null ? '—' : number_format($paid * PRICE) ?> (at Rs. <?= PRICE ?>)</small></div>
    <div class="tile"><b><?= num($paidToday) ?></b><span>Codes used today</span></div>
  </div>
  <div class="card" style="margin-top:10px;">
    <?php if (!$codes): ?><p class="empty">No active codes.</p><?php endif; ?>
    <?php foreach ($codes as $c):
      $left = max(0, (int) $c['seats'] - (int) $c['seats_used']);
      $pc = $c['seats'] ? min(100, round($c['seats_used'] / $c['seats'] * 100)) : 0; ?>
      <div class="row" style="display:block;">
        <div style="display:flex;justify-content:space-between;gap:8px;">
          <span class="t"><?= e($c['code']) ?></span>
          <span>
            <?php if ((int) $c['today']): ?><span class="pill new">+<?= (int) $c['today'] ?> today</span><?php endif; ?>
            <?php if ((int) $c['active'] === 0): ?><span class="pill off">Off</span><?php endif; ?>
            <span class="pill"><?= e($types[$c['code_type']] ?? $c['code_type']) ?></span>
          </span>
        </div>
        <div class="m"><?= e(implode(' · ', array_filter([$c['seller'], $c['college'], $c['city']]))) ?></div>
        <div class="m"><b style="color:var(--text)"><?= (int) $c['seats_used'] ?> / <?= (int) $c['seats'] ?></b> used · <?= $left ?> left · till <?= e(date('d M Y', strtotime($c['expires_at']))) ?></div>
        <div class="bar"><i style="width:<?= $pc ?>%"></i></div>
      </div>
    <?php endforeach; ?>
    <a class="btn" href="admin.php#codes">Open codes in Admin</a>
  </div>

  <!-- 3. Comments -->
  <h2>3. Comments</h2>
  <div class="card">
    <?php if ($fbNew === null): ?>
      <p class="empty">Comments table not found.</p>
    <?php else: ?>
      <p style="margin:0 0 6px;"><b style="font-size:1.4rem;color:var(--green)"><?= (int) $fbNew ?></b> waiting for your approval</p>
      <?php foreach ($fbList as $f): ?>
        <div class="fb">
          <b><?= e($f['name']) ?></b> <span class="pill"><?= e($f['page']) ?></span>
          <span class="m" style="color:var(--muted);font-size:.78rem;"> · <?= e(date('d M, h:i A', strtotime($f['created_at']))) ?></span><br>
          <?= e(mb_strimwidth($f['message'], 0, 110, '…')) ?>
        </div>
      <?php endforeach; ?>
      <a class="btn" href="admin-feedback.php">Open comments</a>
    <?php endif; ?>
  </div>

  <!-- 4. Mashhoor tests -->
  <h2>4. Most used tests</h2>
  <div class="tabs">
    <?php foreach ($periods as $k => $label): ?>
      <a href="monitor.php?p=<?= e($k) ?>#top" class="<?= $k === $p ? 'on' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </div>
  <div class="card" id="top">
    <?php if (!$top): ?><p class="empty">No tests in this time.</p><?php endif; ?>
    <?php foreach ($top as $i => $t): ?>
      <div class="row" style="display:block;">
        <div style="display:flex;justify-content:space-between;gap:8px;">
          <span class="t"><?= $i + 1 ?>. <?= e(unit_name($units, $t['unit'])) ?></span>
          <span class="t" style="color:var(--green)"><?= (int) $t['n'] ?></span>
        </div>
        <div class="m"><?= (int) $t['s'] ?> students</div>
        <div class="bar"><i style="width:<?= round($t['n'] / $maxTop * 100) ?>%;background:var(--green)"></i></div>
      </div>
    <?php endforeach; ?>
  </div>

  <footer>Only saved tests count (logged-in students). Free tests by visitors who are not logged in are not counted.</footer>
</main>
</body>
</html>
