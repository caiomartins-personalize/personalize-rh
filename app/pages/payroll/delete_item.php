<?php

require_manage();
verify_csrf();

$id = (int)($_POST['id'] ?? 0);
if ($id) {
    db()->prepare('DELETE FROM payroll_items WHERE id = ?')->execute([$id]);
}

redirect('payroll_items');
