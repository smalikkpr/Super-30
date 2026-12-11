<?php
require __DIR__ . '/includes/auth.php';

$error = '';
$old = ['role' => 'student', 'name' => '', 'phone' => '', 'college' => '', 'city' => '', 'subject' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old['role']    = (($_POST['role'] ?? '') === 'teacher') ? 'teacher' : 'student';
    $old['name']    = trim($_POST['name'] ?? '');
    $old['phone']   = clean_phone($_POST['phone'] ?? '');
    $old['college'] = trim($_POST['college'] ?? '');
    $old['city']    = trim($_POST['city'] ?? '');
    $old['subject'] = trim($_POST['subject'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if (mb_strlen($old['name']) < 3) {
        $error = 'Please write your full name.';
    } elseif (!preg_match('/^03\d{9}$/', $old['phone'])) {
        $error = 'Phone number should be like 03001234567.';
    } elseif (strlen($pass) < 6 || strlen($pass) > 50) {
        $error = 'Password must be 6 to 50 characters.';
    } elseif ($pass !== $pass2) {
        $error = 'Both passwords are not the same.';
    } elseif (mb_strlen($old['college']) < 3) {
        $error = 'Please write your college name.';
    } elseif (mb_strlen($old['city']) < 2) {
        $error = 'Please write your city.';
    } elseif ($old['role'] === 'teacher' && mb_strlen($old['subject']) < 2) {
        $error = 'Please write the subject you teach.';
    } else {
        if ($old['role'] === 'student') {
            $old['subject'] = '';
        }
        try {
            $st = $pdo->prepare('INSERT INTO students (name, role, phone, password_hash, college, city, subject) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $st->execute([
                $old['name'], $old['role'], $old['phone'],
                password_hash($pass, PASSWORD_DEFAULT),
                $old['college'], $old['city'], $old['subject'] ?: null,
            ]);
            header('Location: login.php?new=1');
            exit;
        } catch (PDOException $ex) {
            $error = ($ex->getCode() == 23000)
                ? 'An account with this phone number already exists. Please log in.'
                : 'Something went wrong. Please try again.';
        }
    }
}
$isT = $old['role'] === 'teacher';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title>Create Account | Super-30</title>
<link rel="icon" type="image/svg+xml" href="logo.svg"><link rel="stylesheet" href="account.css?v=3">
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

    <p class="role-title">I am signing up as</p>
    <div class="role-pick">
      <label><input type="radio" name="role" value="student" <?= $isT ? '' : 'checked' ?>> Student</label>
      <label><input type="radio" name="role" value="teacher" <?= $isT ? 'checked' : '' ?>> Teacher</label>
    </div>

    <label>Full name
      <input name="name" value="<?= e($old['name']) ?>" required maxlength="100">
    </label>
    <label>Phone number (your login)
      <input name="phone" type="tel" inputmode="numeric" placeholder="03001234567" value="<?= e($old['phone']) ?>" required maxlength="15">
    </label>
    <label>Password
      <input name="password" type="password" minlength="6" maxlength="50" required autocomplete="new-password">
      <span class="field-hint">At least 6 letters or numbers. Do not use your phone number.</span>
    </label>
    <label>Confirm password
      <input name="password2" type="password" minlength="6" maxlength="50" required autocomplete="new-password">
    </label>
    <label>College name
      <input name="college" value="<?= e($old['college']) ?>" required maxlength="150">
    </label>
    <label>City
      <input name="city" value="<?= e($old['city']) ?>" required maxlength="80">
    </label>
    <label id="subject-box" <?= $isT ? '' : 'hidden' ?>>Subject you teach
      <input name="subject" value="<?= e($old['subject']) ?>" maxlength="60" placeholder="e.g. English">
    </label>

    <p class="account-note">No access code needed now. You can add your code later, when you open locked material.</p>
    <button type="submit">Create Account</button>
  </form>

  <p class="account-alt">Already have an account? <a href="login.php">Log in</a></p>
</main>
<script>
document.querySelectorAll('input[name="role"]').forEach(function (r) {
  r.addEventListener('change', function () {
    var t = this.value === 'teacher';
    var box = document.getElementById('subject-box');
    box.hidden = !t;
    box.querySelector('input').required = t;
  });
});
</script>
</body>
</html>