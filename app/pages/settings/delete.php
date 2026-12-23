<?php

require_manage();
verify_csrf();

$table = $_POST['type'] === 'job' ? 'jobs' : 'departments';
$id = (int)($_POST['id'] ?? 0);
if ($id) {
    db()->prepare("DELETE FROM $table WHERE id = ?")->execute([$id]);
}

redirect('settings');
