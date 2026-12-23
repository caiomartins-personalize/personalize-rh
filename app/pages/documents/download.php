<?php

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM employee_documents WHERE id = ?');
$stmt->execute([$id]);
$doc = $stmt->fetch();

if (!$doc || (!can_manage() && (int)$doc['employee_id'] !== (int)(current_user()['employee_id'] ?? 0))) {
    http_response_code(404);
    exit('Documento não encontrado.');
}

$path = UPLOAD_PATH . '/' . $doc['stored_name'];
if (!file_exists($path)) {
    http_response_code(404);
    exit('Arquivo não encontrado.');
}

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($doc['file_name']) . '"');
readfile($path);
exit;
