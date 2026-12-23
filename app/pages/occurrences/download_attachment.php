<?php

require_manage();

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM occurrence_attachments WHERE id = ?');
$stmt->execute([$id]);
$file = $stmt->fetch();
if (!$file) {
    http_response_code(404);
    exit('Anexo não encontrado.');
}

$path = UPLOAD_PATH . '/occurrences/' . $file['stored_name'];
if (!is_file($path)) {
    http_response_code(404);
    exit('Arquivo não encontrado.');
}

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($file['file_name']) . '"');
readfile($path);
exit;
