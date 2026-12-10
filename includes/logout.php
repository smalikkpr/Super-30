<?php
require __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!empty($_SESSION['sid'])) {
        $pdo->prepare('UPDATE students SET session_token = NULL WHERE id = ? AND session_token = ?')
            ->execute([$_SESSION['sid'], $_SESSION['token'] ?? '']);
    }
    $_SESSION = [];
    session_destroy();
}

header('Location: login.php');
exit;