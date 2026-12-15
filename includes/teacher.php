<?php
// Is this account using a valid Teacher/Reviewer code? (the role chosen at signup is NOT enough)
function has_teacher_code($pdo, $id) {
    $st = $pdo->prepare("SELECT COUNT(*) FROM student_access sa JOIN codes c ON c.id = sa.code_id
                         WHERE sa.student_id = ? AND c.code_type = 'reviewer' AND c.active = 1 AND sa.expires_at >= ?");
    $st->execute([$id, date('Y-m-d')]);
    return $st->fetchColumn() > 0;
}
