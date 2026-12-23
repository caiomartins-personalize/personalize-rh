<?php

require_manage();
verify_csrf();

$id = (int)($_POST['id'] ?? 0);
if ($id) {
    db()->prepare('DELETE FROM employees WHERE id = ?')->execute([$id]);
}

redirect('employees');
