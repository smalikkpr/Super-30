<?php
require __DIR__ . '/includes/auth.php';

$me = current_student($pdo);
if (!$me) {
    header('Location: login.php');
    exit;
}

$labels = ['11' => '1st Year English', '12' => '2nd Year English'];
$pages  = ['11' => 'english11.html', '12' => 'english12.html'];
$error = '';
$msg = '';

// "Add code" form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $code = strtoupper(trim($_POST['code'] ?? ''));

    try {
        if ($code === '') {
            throw new RuntimeException('Please enter a code.');
        }
        $pdo->beginTransaction();

        $st = $pdo->prepare('SELECT * FROM codes WHERE code = ? FOR UPDATE');
        $st->execute([$code]);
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

        $map = ['class11' => ['11'], 'class12' => ['12']];
        $classes = $map[$c['code_type']] ?? ['11', '12'];

        // Sirf woh classes jo student ke paas nahi, ya jaldi expire ho rahi hain
        $get = $pdo->prepare('SELECT expires_at FROM student_access WHERE student_id = ? AND class = ?');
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
    } catch (RuntimeException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $ex->getMessage();
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = 'Something went wrong. Please try again.';
    }
}

// Student ki classes
$st = $pdo->prepare('SELECT sa.class, sa.expires_at, c.code FROM student_access sa JOIN codes c ON c.id = sa.code_id WHERE sa.student_id = ? ORDER BY sa.class');
$st->execute([$me['id']]);
$access = $st->fetchAll();
$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title>My Account | Super-30</title>
<link rel="stylesheet" href="account.css?v=3">
</head>
<body class="account-page">
<main class="account-box">
  <a href="index.html"><img src="logo.svg" alt="Super-30" class="account-logo"></a>
  <h1>Welcome, <?= e($me['name']) ?></h1>
  <p class="account-phone">Login: <?= e($me['phone']) ?></p>

  <?php if ($msg): ?><p class="account-ok"><?= e($msg) ?></p><?php endif; ?>
  <?php if ($error): ?><p class="account-error"><?= e($error) ?></p><?php endif; ?>

  <h2>My Classes</h2>
  <?php if (!$access): ?>
    <?php if (($me['role'] ?? 'student') === 'teacher'): ?>
      <p class="account-info">Please <a href="about.html#contact">Contact Us</a> to get an access code and explore the complete material.</p>
    <?php else: ?>
      <p class="account-info">Ask your class teacher to <a href="about.html#contact">Contact Us</a> for the access code.</p>
    <?php endif; ?>
  <?php endif; ?>

  <?php foreach ($access as $a): ?>
    <?php $ok = $a['expires_at'] >= $today; ?>
    <div class="account-class <?= $ok ? '' : 'expired' ?>">
      <?php if ($ok): ?>
        <a href="<?= e($pages[$a['class']]) ?>"><?= e($labels[$a['class']]) ?></a>
        <span>Valid till <?= e(date('d M Y', strtotime($a['expires_at']))) ?><br>Code: <?= e($a['code']) ?></span>
      <?php else: ?>
        <strong><?= e($labels[$a['class']]) ?></strong>
        <span>Expired. Add a new code.</span>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>

  <h2>Add Code</h2>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label>Access code
      <input name="code" required maxlength="20" style="text-transform:uppercase">
    </label>
    <p class="account-note"><strong>Save this access code.</strong> Write it down and keep it safe. You will need it to reset your password.</p>
    <button type="submit">Add Code</button>
  </form>

  <form method="post" action="logout.php" class="logout-form">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <button type="submit" class="btn-light">Log Out</button>
  </form>
</main>
</body>
</html>