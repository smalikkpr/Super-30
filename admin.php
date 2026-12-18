<?php
require __DIR__ . '/includes/auth.php';

if (!defined('ADMIN_PASS') || strlen(ADMIN_PASS) < 12) {
    exit('Admin password is not set.');
}

$error = '';
$msg = '';
$made = [];
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$action = $_POST['action'] ?? '';
$types = [
    'class11'  => '1st Year',
    'class12'  => '2nd Year',
    'combined' => 'Combined (both)',
    'reviewer' => 'Teacher/Reviewer',
];

// Admin login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'login') {
    csrf_check();
    $st = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE phone = 'admin' AND ip = ? AND attempted_at > NOW() - INTERVAL 15 MINUTE");
    $st->execute([$ip]);

    if ($st->fetchColumn() >= 5) {
        $error = 'Too many wrong tries. Wait 15 minutes.';
    } elseif (hash_equals(ADMIN_PASS, $_POST['password'] ?? '')) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        $pdo->prepare("DELETE FROM login_attempts WHERE phone = 'admin' AND ip = ?")->execute([$ip]);
        header('Location: admin.php');
        exit;
    } else {
        $pdo->prepare("INSERT INTO login_attempts (phone, ip) VALUES ('admin', ?)")->execute([$ip]);
        $error = 'Wrong password.';
    }
}

$isAdmin = !empty($_SESSION['admin']);

// Admin logout
if ($isAdmin && $action === 'logout') {
    csrf_check();
    unset($_SESSION['admin']);
    header('Location: admin.php');
    exit;
}

// Codes: ek code band/chalu (row ka button), ya kai codes ek saath (checkbox)
// codes.active: 1 = Active, 0 = Off (naye students band, purane chalte rahein), 2 = Stopped (purane students bhi band)
if ($isAdmin && $action === 'codes') {
    csrf_check();
    $one = (int) ($_POST['toggle_id'] ?? 0);
    $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['ids'] ?? [])))));
    $bulk = $_POST['bulk'] ?? '';

    if ($one) {
        $pdo->prepare('UPDATE codes SET active = CASE WHEN active = 1 THEN 0 ELSE 1 END WHERE id = ?')->execute([$one]);
        header('Location: admin.php#codes');
        exit;
    }
    if (!$ids) {
        $error = 'Tick at least one code first.';
    } else {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $states = ['on' => 1, 'off' => 0, 'stop' => 2];
        if (isset($states[$bulk])) {
            $st = $pdo->prepare("UPDATE codes SET active = ? WHERE id IN ($in)");
            $st->execute(array_merge([$states[$bulk]], $ids));
            $msg = count($ids) . ($bulk === 'stop'
                ? ' code(s) stopped. Students who used them cannot open the locked material now.'
                : ' code(s) turned ' . $bulk . '.');
        } elseif ($bulk === 'delete') {
            // Sirf woh codes mitenge jo kisi student ne istemal nahi kiye
            $st = $pdo->prepare("DELETE FROM codes WHERE id IN ($in) AND seats_used = 0
                                 AND id NOT IN (SELECT code_id FROM student_access)");
            $st->execute($ids);
            $gone = $st->rowCount();
            $kept = count($ids) - $gone;
            $msg = $gone . ' code(s) deleted.' . ($kept ? " $kept code(s) were already used by students, so they were NOT deleted. Turn them off instead." : '');
        }
    }
}

// Student: naya password (WhatsApp wale case ke liye)
if ($isAdmin && $action === 'reset_pass') {
    csrf_check();
    $sid = (int) ($_POST['sid'] ?? 0);
    $chars = 'abcdefghjkmnpqrstuvwxyz23456789';
    $newPass = '';
    for ($k = 0; $k < 8; $k++) {
        $newPass .= $chars[random_int(0, strlen($chars) - 1)];
    }
    $st = $pdo->prepare('UPDATE students SET password_hash = ?, session_token = NULL WHERE id = ?');
    $st->execute([password_hash($newPass, PASSWORD_DEFAULT), $sid]);
    if ($st->rowCount()) {
        $row = $pdo->prepare('SELECT name, phone FROM students WHERE id = ?');
        $row->execute([$sid]);
        $s = $row->fetch();
        $pdo->prepare('DELETE FROM login_attempts WHERE phone = ?')->execute([$s['phone']]);
        $msg = 'New password for ' . $s['name'] . ' (' . $s['phone'] . '): ' . $newPass . '  — send it on WhatsApp to this number only.';
    } else {
        $error = 'Student not found.';
    }
}

// Student: block / unblock
if ($isAdmin && $action === 'block') {
    csrf_check();
    $pdo->prepare('UPDATE students SET active = 1 - active, session_token = NULL WHERE id = ?')
        ->execute([(int) ($_POST['sid'] ?? 0)]);
    header('Location: admin.php#students');
    exit;
}

// Naye codes banana
if ($isAdmin && $action === 'make') {
    csrf_check();
    $type    = $_POST['type'] ?? '';
    $seller  = trim($_POST['seller'] ?? '');
    $prefix  = substr(strtoupper(preg_replace('/[^A-Za-z]/', '', $_POST['prefix'] ?? '')), 0, 6);
    $group   = substr(strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $_POST['group'] ?? '')), 0, 4);
    $college = trim($_POST['college'] ?? '');
    $city    = trim($_POST['city'] ?? '');
    $seats   = (int) ($_POST['seats'] ?? 0);
    $count   = (int) ($_POST['count'] ?? 0);
    $expires = $_POST['expires'] ?? '';
    $d = DateTime::createFromFormat('Y-m-d', $expires);

    if (!isset($types[$type])) {
        $error = 'Choose a code type.';
    } elseif ($seller === '' || $prefix === '') {
        $error = 'Write seller name and prefix (letters only).';
    } elseif ($seats < 1 || $seats > 500) {
        $error = 'Seats must be 1 to 500.';
    } elseif ($count < 1 || $count > 50) {
        $error = 'Number of codes must be 1 to 50.';
    } elseif (!$d || $d->format('Y-m-d') !== $expires || $expires <= date('Y-m-d')) {
        $error = 'Choose a future expiry date.';
    } else {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $ins = $pdo->prepare('INSERT INTO codes (code, code_type, seller, college, city, seats, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?)');

        for ($i = 0; $i < $count; $i++) {
            while (true) {
                $rand = '';
                for ($k = 0; $k < 5; $k++) {
                    $rand .= $chars[random_int(0, strlen($chars) - 1)];
                }
                // Misaal: PGS-11A-K7MXQ (group na ho to PGS-K7MXQ)
                $code = $prefix . '-' . ($group !== '' ? $group . '-' : '') . $rand;
                try {
                    $ins->execute([$code, $type, $seller, $college ?: null, $city ?: null, $seats, $expires]);
                    $made[] = $code;
                    break;
                } catch (PDOException $ex) {
                    if ($ex->getCode() != 23000) throw $ex;
                }
            }
        }
        $msg = count($made) . ' code(s) made.';
    }
}

$codes = [];
$students = [];
$q = trim($_GET['q'] ?? '');
if ($isAdmin) {
    $codes = $pdo->query('SELECT * FROM codes ORDER BY id DESC LIMIT 300')->fetchAll();

    $sql = "SELECT s.*,
              (SELECT GROUP_CONCAT(CONCAT(sa.class, ':', sa.expires_at, ':', c.code) ORDER BY sa.class SEPARATOR '|')
                 FROM student_access sa JOIN codes c ON c.id = sa.code_id
                WHERE sa.student_id = s.id) AS classes
            FROM students s";
    $args = [];
    if ($q !== '') {
        // name, phone, college, or an access code (shows everyone who used that code)
        $sql .= ' WHERE s.name LIKE ? OR s.phone LIKE ? OR s.college LIKE ?
                  OR s.id IN (SELECT sa.student_id FROM student_access sa JOIN codes c ON c.id = sa.code_id WHERE c.code LIKE ?)';
        $args = ["%$q%", "%$q%", "%$q%", "%$q%"];
    }
    $sql .= ' ORDER BY s.id DESC LIMIT 200';
    $st = $pdo->prepare($sql);
    $st->execute($args);
    $students = $st->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Admin | Super-30</title>
<link rel="icon" type="image/svg+xml" href="logo.svg"><link rel="stylesheet" href="account.css?v=3">
<style>
  .bulk-bar { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin: 0 0 10px; }
  .bulk-bar button { width: auto; padding: 8px 14px; font-size: 14px; }
  .account-box .btn-danger { background: #a11; }
  .account-box .btn-danger:hover { background: #7a0c0c; color: #fff; }
  .admin-table input[type=checkbox] { width: 18px; height: 18px; margin: 0; display: inline; }
  .admin-table td small { color: #888; }
  .search-form { display: flex; gap: 8px; margin-bottom: 10px; }
  .search-form input { margin: 0; }
  .search-form button { width: auto; padding: 0 18px; }
  .admin-table .role-t { color: #a0522d; font-weight: 700; }
  .admin-table tr.blocked td { color: #aaa; text-decoration: line-through; }
</style>
</head>
<body class="account-page">
<main class="account-box <?= $isAdmin ? 'wide' : '' ?>">
  <h1>Super-30 Admin</h1>

  <?php if ($msg): ?><p class="account-ok"><?= e($msg) ?></p><?php endif; ?>
  <?php if ($error): ?><p class="account-error"><?= e($error) ?></p><?php endif; ?>

<?php if (!$isAdmin): ?>

  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="login">
    <label>Admin password
      <input name="password" type="password" required>
    </label>
    <button type="submit">Log In</button>
  </form>

<?php else: ?>

  <?php
    $fbNew = null;
    try { $fbNew = (int) $pdo->query("SELECT COUNT(*) FROM feedback WHERE status = 'new'")->fetchColumn(); } catch (Exception $x) {}
  ?>
  <p class="account-ok" style="font-size:17px;">
    <a href="monitor.php"><b>📊 Monitor</b></a> &nbsp;·&nbsp; <a href="admin-feedback.php"><b>💬 Comments / Feedback</b></a>
    <?= $fbNew === null ? ' — run feedback.sql in phpMyAdmin first.' : ' — ' . $fbNew . ' new' ?>
  </p>

  <?php if ($made): ?>
    <h2>New codes (copy these)</h2>
    <textarea class="code-list" readonly rows="<?= min(count($made), 12) ?>"><?= e(implode("\n", $made)) ?></textarea>
  <?php endif; ?>

  <h2>Make Codes</h2>
  <form method="post" class="admin-form">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="make">
    <label>Code type
      <select name="type" required>
        <?php foreach ($types as $k => $v): ?>
          <option value="<?= e($k) ?>"><?= e($v) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Seller name <span>(teacher / bookshop)</span>
      <input name="seller" required maxlength="100">
    </label>
    <label>Prefix <span>(seller, letters only, e.g. PGS)</span>
      <input name="prefix" required maxlength="6" style="text-transform:uppercase">
    </label>
    <label>Class / Section <span>(optional, e.g. 11A, 12B)</span>
      <input name="group" maxlength="4" style="text-transform:uppercase" placeholder="11A">
    </label>
    <label>College <span>(optional)</span>
      <input name="college" maxlength="150">
    </label>
    <label>City <span>(optional)</span>
      <input name="city" maxlength="80">
    </label>
    <label>Seats per code
      <input name="seats" type="number" min="1" max="500" value="25" required>
    </label>
    <label>Number of codes
      <input name="count" type="number" min="1" max="50" value="1" required>
    </label>
    <label>Expiry date
      <input name="expires" type="date" required>
    </label>
    <button type="submit">Make Codes</button>
  </form>

  <h2 id="codes">All Codes</h2>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="codes">
    <div class="bulk-bar">
      <strong>Ticked codes:</strong>
      <button type="submit" name="bulk" value="off" class="btn-small">Turn off (new students only)</button>
      <button type="submit" name="bulk" value="stop" class="btn-small btn-danger"
        onclick="return confirm('Stop the ticked codes? Students who already used them will lose the locked material at once. You can turn the codes on again later.');">Stop (old students too)</button>
      <button type="submit" name="bulk" value="on" class="btn-small">Turn on</button>
      <button type="submit" name="bulk" value="delete" class="btn-small btn-danger"
        onclick="return confirm('Delete the ticked codes? Codes already used by a student will NOT be deleted.');">Delete (unused only)</button>
    </div>
    <div class="table-wrap">
      <table class="admin-table">
        <tr>
          <th><input type="checkbox" id="tickAll" title="Tick all"></th>
          <th>Code</th><th>Type</th><th>Seller</th><th>College / City</th>
          <th>Seats</th><th>Expires</th><th>Status</th><th></th>
        </tr>
        <?php foreach ($codes as $c): ?>
          <?php $on = (int) $c['active'] === 1; ?>
          <tr class="<?= $on ? '' : 'off' ?>">
            <td><input type="checkbox" name="ids[]" value="<?= (int) $c['id'] ?>" class="tick"></td>
            <td><strong><?= e($c['code']) ?></strong></td>
            <td><?= e($types[$c['code_type']]) ?></td>
            <td><?= e($c['seller']) ?></td>
            <td><?= e(trim(($c['college'] ?? '') . ' ' . ($c['city'] ?? ''))) ?></td>
            <td><?php if ($c['seats_used']): ?><a href="admin.php?q=<?= urlencode($c['code']) ?>#students" title="See who used this code"><?= (int) $c['seats_used'] ?></a><?php else: ?>0<?php endif; ?> / <?= (int) $c['seats'] ?></td>
            <td><?= e(date('d M Y', strtotime($c['expires_at']))) ?></td>
            <td><?= $on ? 'Active' : ((int) $c['active'] === 2 ? 'Stopped' : 'Off') ?></td>
            <td><button type="submit" name="toggle_id" value="<?= (int) $c['id'] ?>" class="btn-small"><?= $on ? 'Turn off' : 'Turn on' ?></button></td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </form>

  <h2 id="students">Students &amp; Teachers</h2>
  <form method="get" class="search-form" action="admin.php#students">
    <input name="q" value="<?= e($q) ?>" placeholder="Search name, phone, college or access code">
    <button type="submit" class="btn-small">Search</button>
  </form>
  <p><small><?= count($students) ?> shown (newest first).</small></p>
  <div class="table-wrap">
    <table class="admin-table">
      <tr>
        <th>Name</th><th>Phone</th><th>College / City</th><th>Classes</th>
        <th>Joined</th><th>Last login</th><th></th><th></th>
      </tr>
      <?php foreach ($students as $s): ?>
        <tr class="<?= $s['active'] ? '' : 'blocked' ?>">
          <td>
            <strong><?= e($s['name']) ?></strong>
            <?php if ($s['role'] === 'teacher'): ?><br><span class="role-t">Teacher<?= $s['subject'] ? ' · ' . e($s['subject']) : '' ?></span><?php endif; ?>
          </td>
          <td><?= e($s['phone']) ?></td>
          <td><?= e(trim(($s['college'] ?? '') . ', ' . ($s['city'] ?? ''), ', ')) ?></td>
          <td>
            <?php if (!$s['classes']): ?>
              <small>none</small>
            <?php else: foreach (explode('|', $s['classes']) as $cl): [$k, $exp, $code] = explode(':', $cl, 3); ?>
              <?= $k === '11' ? '1st' : '2nd' ?> year <small>till <?= e(date('d M Y', strtotime($exp))) ?> · <?= e($code) ?></small><br>
            <?php endforeach; endif; ?>
          </td>
          <td><small><?= e(date('d M Y', strtotime($s['created_at']))) ?></small></td>
          <td><small><?= $s['last_login'] ? e(date('d M, H:i', strtotime($s['last_login']))) : '—' ?></small></td>
          <td>
            <form method="post">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="reset_pass">
              <input type="hidden" name="sid" value="<?= (int) $s['id'] ?>">
              <button type="submit" class="btn-small" onclick="return confirm('Make a new password for <?= e($s['name']) ?>?');">New password</button>
            </form>
          </td>
          <td>
            <form method="post">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="block">
              <input type="hidden" name="sid" value="<?= (int) $s['id'] ?>">
              <button type="submit" class="btn-small"><?= $s['active'] ? 'Block' : 'Unblock' ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>

  <form method="post" class="logout-form">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="logout">
    <button type="submit" class="btn-light">Log Out</button>
  </form>

<?php endif; ?>
</main>
<script>
  // "Tick all" box
  var all = document.getElementById('tickAll');
  if (all) all.addEventListener('change', function () {
    document.querySelectorAll('.tick').forEach(function (b) { b.checked = all.checked; });
  });
</script>
</body>
</html>