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

// Code band/chalu karna
if ($isAdmin && $action === 'toggle') {
    csrf_check();
    $pdo->prepare('UPDATE codes SET active = 1 - active WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
    header('Location: admin.php');
    exit;
}

// Naye codes banana
if ($isAdmin && $action === 'make') {
    csrf_check();
    $type    = $_POST['type'] ?? '';
    $seller  = trim($_POST['seller'] ?? '');
    $prefix  = substr(strtoupper(preg_replace('/[^A-Za-z]/', '', $_POST['prefix'] ?? '')), 0, 6);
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
                for ($k = 0; $k < 7; $k++) {
                    $rand .= $chars[random_int(0, strlen($chars) - 1)];
                }
                $code = $prefix . '-' . $rand;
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
if ($isAdmin) {
    $codes = $pdo->query('SELECT * FROM codes ORDER BY id DESC LIMIT 300')->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Admin | Super-30</title>
<link rel="stylesheet" href="account.css?v=2">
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
    <label>Prefix <span>(letters only, e.g. PGS)</span>
      <input name="prefix" required maxlength="6" style="text-transform:uppercase">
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

  <h2>All Codes</h2>
  <div class="table-wrap">
    <table class="admin-table">
      <tr>
        <th>Code</th><th>Type</th><th>Seller</th><th>College / City</th>
        <th>Seats</th><th>Expires</th><th>Status</th><th></th>
      </tr>
      <?php foreach ($codes as $c): ?>
        <tr class="<?= $c['active'] ? '' : 'off' ?>">
          <td><strong><?= e($c['code']) ?></strong></td>
          <td><?= e($types[$c['code_type']]) ?></td>
          <td><?= e($c['seller']) ?></td>
          <td><?= e(trim(($c['college'] ?? '') . ' ' . ($c['city'] ?? ''))) ?></td>
          <td><?= (int) $c['seats_used'] ?> / <?= (int) $c['seats'] ?></td>
          <td><?= e(date('d M Y', strtotime($c['expires_at']))) ?></td>
          <td><?= $c['active'] ? 'Active' : 'Off' ?></td>
          <td>
            <form method="post">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
              <button type="submit" class="btn-small"><?= $c['active'] ? 'Turn off' : 'Turn on' ?></button>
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
</body>
</html>