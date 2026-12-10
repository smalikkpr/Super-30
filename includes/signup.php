<?php
require __DIR__ . '/includes/auth.php';

$error = '';
$old = ['name' => '', 'phone' => '', 'roll' => '', 'code' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old['name']  = trim($_POST['name'] ?? '');
    $old['phone'] = clean_phone($_POST['phone'] ?? '');
    $old['roll']  = trim($_POST['roll'] ?? '');
    $old['code']  = strtoupper(trim($_POST['code'] ?? ''));
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if (mb_strlen($old['name']) < 3) {
        $error = 'Please write your full name.';
    } elseif (!preg_match('/^03\d{9}$/', $old['phone'])) {
        $error = 'Phone number should be like 03001234567.';
    } elseif (strlen($pass) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($pass !== $pass2) {
        $error = 'Both passwords are not the same.';
    } elseif ($old['code'] === '') {
        $error = 'Please enter your access code.';
    } else {
        try {
            $pdo->beginTransaction();

            $st = $pdo->prepare('SELECT * FROM codes WHERE code = ? FOR UPDATE');
            $st->execute([$old['code']]);
            $c = $st->fetch();

            if (!$c || !$c['active']) {
                throw new RuntimeException('This access code is not correct.');
            }
            if ($c['expires_at'] < date('Y-m-d')) {
                throw new RuntimeException('This access code has expired.');
            }
            if ($c['seats_used'] >= $c['seats']) {
                throw new RuntimeException('All seats of this code are full.');
            }

            $st = $pdo->prepare('INSERT INTO students (name, phone, password_hash, roll_no) VALUES (?, ?, ?, ?)');
            $st->execute([$old['name'], $old['phone'], password_hash($pass, PASSWORD_DEFAULT), $old['roll'] ?: null]);
            $sid = $pdo->lastInsertId();

            $map = ['class11' => ['11'], 'class12' => ['12']];
            $classes = $map[$c['code_type']] ?? ['11', '12'];

            $st = $pdo->prepare('INSERT INTO student_access (student_id, code_id, class, expires_at) VALUES (?, ?, ?, ?)');
            foreach ($classes as $cl) {
                $st->execute([$sid, $c['id'], $cl, $c['expires_at']]);
            }

            $pdo->prepare('UPDATE codes SET seats_used = seats_used + 1 WHERE id = ?')->execute([$c['id']]);
            $pdo->commit();

            header('Location: login.php?new=1');
            exit;
        } catch (RuntimeException $ex) {
            $pdo->rollBack();
            $error = $ex->getMessage();
        } catch (PDOException $ex) {
            $pdo->rollBack();
            $error = ($ex->getCode() == 23000)
                ? 'An account with this phone number already exists. Please log in.'
                : 'Something went wrong. Please try again.';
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
<title>Create Account | Super-30</title>
<link rel="stylesheet" href="account.css">
</head>
<body class="account-page">
<main class="account-box">
  <a href="index.html"><img src="logo.svg" alt="Super-30" class="account-logo"></a>
  <h1>Create Account</h1>

  <?php if ($error): ?>
    <p class="account-error"><?= e($error) ?></p>
  <?php endif; ?>

  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label>Full name
      <input name="name" value="<?= e($old['name']) ?>" required maxlength="100">
    </label>
    <label>Phone number (your login)
      <input name="phone" type="tel" inputmode="numeric" placeholder="03001234567" value="<?= e($old['phone']) ?>" required maxlength="15">
    </label>
    <label>Password
      <input name="password" type="password" minlength="6" required autocomplete="new-password">
    </label>
    <label>Confirm password
      <input name="password2" type="password" minlength="6" required autocomplete="new-password">
    </label>
    <label>Access code
      <input name="code" value="<?= e($old['code']) ?>" required maxlength="20" style="text-transform:uppercase">
    </label>
    <label>Roll number <span>(optional)</span>
      <input name="roll" value="<?= e($old['roll']) ?>" maxlength="30">
    </label>
    <button type="submit">Create Account</button>
  </form>

  <p class="account-alt">Already have an account? <a href="login.php">Log in</a></p>
</main>
</body>
</html>