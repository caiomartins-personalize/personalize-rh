<?php

require_manage();
verify_csrf();

$id = (int)($_POST['id'] ?? 0);
if ($id && $id !== (int)current_user()['id']) {
    db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
}

redirect('users');
