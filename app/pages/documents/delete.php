<?php

require_manage();
verify_csrf();

$id = (int)($_POST['id'] ?? 0);
if ($id) {
    $stmt = db()->prepare('SELECT stored_name, employee_id FROM employee_documents WHERE id = ?');
    $stmt->execute([$id]);
    $doc = $stmt->fetch();
    if ($doc) {
        $path = UPLOAD_PATH . '/' . $doc['stored_name'];
        if (is_file($path)) {
            unlink($path);
        }
        db()->prepare('DELETE FROM employee_documents WHERE id = ?')->execute([$id]);
        $employeeId = (int)($_POST['employee_id'] ?? 0);
        redirect('documents', $employeeId > 0 ? ['employee_id' => $employeeId] : []);
    }
}

redirect('documents');
