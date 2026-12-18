<?php
// My Saved Lessons
require __DIR__ . '/includes/auth.php';

$me = current_student($pdo);
if (!$me) {
    header('Location: login.php');
    exit;
}
$pages = require __DIR__ . '/includes/feedback-pages.php';

$st = $pdo->prepare('SELECT page, created_at FROM lesson_saves WHERE student_id = ? ORDER BY created_at DESC');
$st->execute([$me['id']]);
$rows = array_filter($st->fetchAll(), fn($r) => isset($pages[$r['page']]));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title>My Saved Lessons | Super-30</title>
<link rel="icon" type="image/svg+xml" href="logo.svg"><link rel="stylesheet" href="account.css?v=3">
<style>
  .saved-item { display: block; padding: 12px 14px; border: 1px solid #d9a441; border-radius: 8px; margin-bottom: 10px; background: #fffaf0; color: #0f4d3a; font-weight: 700; text-decoration: none; }
  .saved-item small { display: block; font-weight: 400; color: #777; margin-top: 2px; }
  .ur { direction: rtl; text-align: right; font-family: 'Noto Nastaliq Urdu', serif; line-height: 2.1; color: #555; }
</style>
</head>
<body class="account-page">
<main class="account-box">
  <a href="index.html"><img src="logo.svg" alt="Super-30" class="account-logo"></a>
  <h1>🔖 My Saved Lessons</h1>

  <?php foreach ($rows as $r): [$name, $link] = $pages[$r['page']]; ?>
    <a class="saved-item" href="<?= e(explode('#', $link)[0]) ?>"><?= e($name) ?>
      <small>Saved on <?= e(date('d M Y', strtotime($r['created_at']))) ?></small></a>
  <?php endforeach; ?>

  <?php if (!$rows): ?>
    <p class="account-note">You have not saved any lesson yet. Open a lesson and tap <b>🔖 Save</b>.</p>
    <p class="ur">ابھی آپ نے کوئی سبق محفوظ نہیں کیا۔ کوئی سبق کھولیں اور 🔖 Save دبائیں۔</p>
  <?php endif; ?>

  <p class="account-alt"><a href="account.php">← My Account</a></p>
</main>
</body>
</html>
