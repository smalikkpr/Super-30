<?php
require __DIR__ . '/includes/auth.php';

if (current_student($pdo)) {
    header('Location: account.php');
    exit;
}

$error = '';
$done  = false;
$phone = '';
$code  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $phone = clean_phone($_POST['phone'] ?? '');
    $code  = strtoupper(trim($_POST['code'] ?? ''));
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';
    $ip    = $_SERVER['REMOTE_ADDR'] ?? '';

    // Wohi hifazat jo login mein hai: 15 minute mein 5 ghalat (phone) / 20 ghalat (IP)
    $st = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE phone = ? AND attempted_at > NOW() - INTERVAL 15 MINUTE');
    $st->execute([$phone]);
    $byPhone = $st->fetchColumn();
    $st = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > NOW() - INTERVAL 15 MINUTE');
    $st->execute([$ip]);
    $byIp = $st->fetchColumn();

    if ($byPhone >= 5 || $byIp >= 20) {
        $error = 'Too many wrong tries. Please wait 15 minutes and try again.';
    } elseif (strlen($pass) < 6 || strlen($pass) > 50) {
        $error = 'New password must be 6 to 50 characters.';
    } elseif ($pass !== $pass2) {
        $error = 'Both passwords are not the same.';
    } else {
        // Sirf 1-seat (zaati) code se reset. Group/teacher code se nahi.
        $st = $pdo->prepare(
            'SELECT s.id FROM students s
             JOIN student_access sa ON sa.student_id = s.id
             JOIN codes c ON c.id = sa.code_id
             WHERE s.phone = ? AND s.active = 1 AND c.code = ? AND c.seats = 1
             LIMIT 1'
        );
        $st->execute([$phone, $code]);
        $sid = $st->fetchColumn();

        if ($sid) {
            // Naya password, aur har device se logout
            $pdo->prepare('UPDATE students SET password_hash = ?, session_token = NULL WHERE id = ?')
                ->execute([password_hash($pass, PASSWORD_DEFAULT), $sid]);
            $pdo->prepare('DELETE FROM login_attempts WHERE phone = ?')->execute([$phone]);
            $done = true;
        } else {
            $pdo->prepare('INSERT INTO login_attempts (phone, ip) VALUES (?, ?)')->execute([$phone, $ip]);
            $error = 'Phone number or access code is wrong.';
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
<title>Reset Password | Super-30</title>
<link rel="icon" type="image/svg+xml" href="logo.svg"><link rel="stylesheet" href="account.css?v=3">
</head>
<body class="account-page">
<main class="account-box">
  <a href="index.html"><img src="logo.svg" alt="Super-30" class="account-logo"></a>
  <h1>Reset Password</h1>

  <?php if ($done): ?>
    <p class="account-ok">Your password has been changed. Please log in with your new password.</p>
    <p class="account-alt"><a href="login.php">Go to Log In</a></p>
  <?php else: ?>

    <?php if ($error): ?>
      <p class="account-error"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <label>Phone number (your login)
        <input name="phone" type="tel" inputmode="numeric" placeholder="03001234567" value="<?= e($phone) ?>" required maxlength="15">
      </label>
      <label>Your access code
        <input name="code" value="<?= e($code) ?>" required maxlength="20" style="text-transform:uppercase">
      </label>
      <label>New password
        <input name="password" type="password" minlength="6" maxlength="50" required autocomplete="new-password">
      </label>
      <label>Confirm new password
        <input name="password2" type="password" minlength="6" maxlength="50" required autocomplete="new-password">
      </label>
      <button type="submit">Reset Password</button>
    </form>

    <p class="account-note">Lost your access code too? <a href="about.html#contact">Contact Us</a> on WhatsApp from your login phone number.</p>
  <?php endif; ?>

  <p class="account-alt"><a href="login.php">Back to Log In</a></p>
</main>
</body>
</html>