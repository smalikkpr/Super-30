<?php
// Batata hai ke koi login hai ya nahi (menu mein "Login" ya "My Account" dikhane ke liye)
require __DIR__ . '/includes/auth.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo current_student($pdo) ? '{"in":true}' : '{"in":false}';