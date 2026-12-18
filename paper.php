<?php
// Paper Generator: the page for teachers (needs a Teacher code)
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/teacher.php';
require __DIR__ . '/includes/paper-bank.php';
header('Cache-Control: no-store');

$me = current_student($pdo);
if (!$me) {
    header('Location: login.php');
    exit;
}
$ok = has_teacher_code($pdo, $me['id']);
$old = [];
$left = 0;
if ($ok) {
    $st = $pdo->prepare('SELECT id, title, marks, created_at FROM papers WHERE student_id = ? ORDER BY id DESC LIMIT 30');
    $st->execute([$me['id']]);
    $old = $st->fetchAll();
    $st = $pdo->prepare('SELECT COUNT(*) FROM papers WHERE student_id = ? AND created_at >= ?');
    $st->execute([$me['id'], date('Y-m-d 00:00:00')]);
    $left = max(0, 5 - (int) $st->fetchColumn());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex">
  <title>Make a Paper | Super-30</title>
  <link rel="icon" type="image/svg+xml" href="logo.svg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@600;700&family=Inter:wght@400;500;600&family=Noto+Nastaliq+Urdu:wght@400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="site.css">
  <link rel="stylesheet" href="paper.css?v=7">
</head>
<body>
  <header>
    <div class="container nav">
      <a href="index.html" class="logo"><img src="logo.svg" alt="Super-30 logo">Super<span>-30</span></a>
      <button class="menu-btn" id="menuBtn" aria-label="Open menu">☰</button>
      <ul class="menu" id="menu">
        <li><a href="index.html">Home</a></li>
        <li><a href="tests.html">Helping Material</a></li>
        <li><a href="downloads.html">Downloads</a></li>
        <li><a href="about.html">About the Founder</a></li>
        <li><a href="account.php" class="active">My Account</a></li>
      </ul>
    </div>
  </header>

  <main class="pg">
  <?php if (!$ok): ?>
    <div class="pbox">
      <h1>Make a Paper</h1>
      <p>This page is for teachers. It needs a <b>Teacher code</b>.</p>
      <p><a class="pbtn" href="about.html#contact">Contact Us for a code</a> <a class="pbtn ghost" href="account.php">My Account</a></p>
    </div>
  <?php else: ?>
    <div id="formView" class="pbox">
      <a class="back" href="account.php">← My Account</a>
      <h1>Make a Paper</h1>
      <p class="muted">Papers left today: <b id="left"><?= $left ?></b> of 5. Opening and printing an old paper is free.</p>
      <div id="form"></div>
      <p id="err" class="err" role="alert"></p>
      <button type="button" class="pbtn big" id="makeBtn">Make the paper</button>
      <section id="oldBox" <?= $old ? '' : 'hidden' ?>>
        <h2>My papers</h2>
        <ul id="oldList" class="old">
          <?php foreach ($old as $o): ?>
            <li><button type="button" data-id="<?= (int) $o['id'] ?>"><b><?= e($o['title']) ?></b><span><?= (int) $o['marks'] ?> marks · <?= e(date('d M Y', strtotime($o['created_at']))) ?></span></button></li>
          <?php endforeach; ?>
        </ul>
      </section>
    </div>

    <div id="paperView" hidden>
      <div class="tools">
        <button type="button" class="pbtn ghost" id="backBtn">← Back to the form</button>
        <button type="button" class="pbtn" id="printBtn">Print or save as PDF</button>
        <div class="opts">
          <label><input type="checkbox" id="savePaper"> Save paper <small>(smaller letters, MCQs in two columns)</small></label>
          <label><input type="checkbox" id="newPage"> Start the subjective part on a new page</label>
          <label><input type="checkbox" id="withKey" checked> Print the answer key (MCQs)</label>
          <label class="lg">Logo of your institute: <input type="file" id="logo" accept="image/png,image/jpeg,image/webp"></label>
          <button type="button" class="chip" id="noLogo" hidden>Remove logo</button>
        </div>
        <p class="muted">Press “Change” to get another question in its place. The word “Change” does not print.</p>
        <p class="muted"><b>Before printing:</b> in the print window, open <b>More settings</b> and untick <b>Headers and footers</b>. Then the date and the web address will not print at the top and bottom of the paper.</p>
        <p id="err2" class="err" role="alert"></p>
      </div>
      <article id="paper"></article>
    </div>
    <script>var MENU = <?= json_encode(['11' => paper_menu('11'), '12' => paper_menu('12')], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
    <script src="paper.js?v=5"></script>
  <?php endif; ?>
  </main>

  <footer>
    <div class="container">
      <p class="principle">We create quality, not quantity.</p>
      <p>Exposure — Knowledge — Confidence</p>
      <p class="contact-line">Phone / WhatsApp: <a href="https://wa.me/923126273787">0312-6273787</a> &nbsp;·&nbsp; Email: info@super30.pk</p>
      <p style="font-size:.85rem;">© 2026 Super-30. All rights reserved.</p>
    </div>
  </footer>
  <script src="site.js?v=2"></script>
</body>
</html>
