<?php

require_manage();
verify_csrf();

$id = (int)($_POST['id'] ?? 0);
if ($id) {
    db()->prepare('DELETE FROM payslips WHERE id = ?')->execute([$id]);
}

redirect('payslips');
