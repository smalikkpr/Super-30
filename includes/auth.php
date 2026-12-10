<?php
require __DIR__ . '/db.php';
date_default_timezone_set('Asia/Karachi');

ini_set('session.use_strict_mode', 1);
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => true,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// Form ki hifazat (CSRF)
function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        exit('Invalid request. Please go back and try again.');
    }
}

// Text ko safe bana kar dikhana
function e($s) {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

// Phone ko ek hi shakal mein lana: 03001234567
function clean_phone($p) {
    $p = preg_replace('/\D/', '', $p);
    if (str_starts_with($p, '92')) {
        $p = '0' . substr($p, 2);
    }
    return $p;
}

// Kaun sa student login hai? (aur kya isi device par?)
function current_student($pdo) {
    if (empty($_SESSION['sid'])) {
        return null;
    }
    $st = $pdo->prepare('SELECT * FROM students WHERE id = ? AND active = 1');
    $st->execute([$_SESSION['sid']]);
    $s = $st->fetch();

    if (!$s || !hash_equals((string) $s['session_token'], $_SESSION['token'] ?? '')) {
        $_SESSION = [];
        session_destroy();
        return null;
    }
    return $s;
}