<?php

verify_csrf();

$employeeId = (int)($_POST['employee_id'] ?? 0);
if (!can_manage()) {
    $employeeId = (int)(current_user()['employee_id'] ?? 0);
}
if (!$employeeId || empty($_FILES['document']['tmp_name'])) {
    redirect('documents', ['employee_id' => $employeeId]);
}

if (!is_dir(UPLOAD_PATH)) {
    mkdir(UPLOAD_PATH, 0755, true);
}

$original = basename($_FILES['document']['name']);
$ext = pathinfo($original, PATHINFO_EXTENSION);
$stored = bin2hex(random_bytes(16)) . ($ext ? '.' . strtolower($ext) : '');
move_uploaded_file($_FILES['document']['tmp_name'], UPLOAD_PATH . '/' . $stored);

$stmt = db()->prepare('INSERT INTO employee_documents (employee_id, uploaded_by, title, type, file_name, stored_name, notes) VALUES (?, ?, ?, ?, ?, ?, ?)');
$stmt->execute([$employeeId, current_user()['id'], trim($_POST['title']), trim($_POST['type']), $original, $stored, trim($_POST['notes'] ?? '')]);

redirect('documents', ['employee_id' => $employeeId]);
