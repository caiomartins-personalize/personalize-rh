<?php

require_manage();
verify_csrf();

$id = (int)($_POST['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM occurrence_attachments WHERE id = ?');
$stmt->execute([$id]);
$file = $stmt->fetch();
if ($file) {
    $path = UPLOAD_PATH . '/occurrences/' . $file['stored_name'];
    if (is_file($path)) {
        unlink($path);
    }
    db()->prepare('DELETE FROM occurrence_attachments WHERE id = ?')->execute([$id]);
    redirect('occurrence_form', ['id' => $file['occurrence_id']]);
}

redirect('occurrences');
