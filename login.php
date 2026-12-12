<?php
require __DIR__ . '/includes/auth.php';

// After login, go back to the test page (only our own .html pages)
$back = $_GET['back'] ?? $_POST['back'] ?? '';
if (!preg_match('/^(translation\/)?[a-z0-9\-]+\.html$/', $back)) {
    $back = '';
}
$goTo = $back ?: 'account.php';

if (current_student($pdo)) {
    header('Location: ' . $goTo);
    exit;
}

$error = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $phone = clean_phone($_POST['phone'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $ip    = $_SERVER['REMOTE_ADDR'] ?? '';

    $st = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE phone = ? AND attempted_at > NOW() - INTERVAL 15 MINUTE');
    $st->execute([$phone]);
    $byPhone = $st->fetchColumn();

    $st = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > NOW() - INTERVAL 15 MINUTE');
    $st->execute([$ip]);
    $byIp = $st->fetchColumn();

    if ($byPhone >= 5 || $byIp >= 20) {
        $error = 'Too many wrong tries. Please wait 15 minutes and try again.';
    } else {
        $st = $pdo->prepare('SELECT id, password_hash, active FROM students WHERE phone = ?');
        $st->execute([$phone]);
        $s = $st->fetch();

        if ($s && $s['active'] && password_verify($pass, $s['password_hash'])) {
            session_regenerate_id(true);
            $token = bin2hex(random_bytes(32));

            $pdo->prepare('UPDATE students SET session_token = ?, last_login = NOW() WHERE id = ?')->execute([$token, $s['id']]);
            $pdo->prepare('DELETE FROM login_attempts WHERE phone = ?')->execute([$phone]);

            $_SESSION['sid'] = $s['id'];
            $_SESSION['token'] = $token;

            header('Location: ' . $goTo);
            exit;
        } else {
            $pdo->prepare('INSERT INTO login_attempts (phone, ip) VALUES (?, ?)')->execute([$phone, $ip]);
            $error = 'Phone number or password is wrong.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title>Log In | Super-30</title>
<link rel="icon" type="image/svg+xml" href="logo.svg"><link rel="stylesheet" href="account.css?v=3">
</head>
<body class="account-page">
<main class="account-box">
  <a href="index.html"><img src="logo.svg" alt="Super-30" class="account-logo"></a>
  <h1>Log In</h1>

  <?php if (isset($_GET['new'])): ?>
    <p class="account-ok">Your account is ready. Please log in.</p>
  <?php endif; ?>

  <?php if ($error): ?>
    <p class="account-error"><?= e($error) ?></p>
  <?php endif; ?>

  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="back" value="<?= e($back) ?>">
    <label>Phone number
      <input name="phone" type="tel" inputmode="numeric" placeholder="03001234567" value="<?= e($phone) ?>" required maxlength="15">
    </label>
    <label>Password
      <input name="password" type="password" required autocomplete="current-password">
    </label>
    <button type="submit">Log In</button>
  </form>

  <p class="account-alt"><a href="forgot.php">Forgot password?</a></p>
  <p class="account-alt">New here? <a href="signup.php">Create account</a></p>
</main>
</body>
</html>