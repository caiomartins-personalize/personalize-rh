<?php

require_manage();

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM occurrence_attachments WHERE id = ?');
$stmt->execute([$id]);
$file = $stmt->fetch();

if (!$file) {
    http_response_code(404);
    exit('Anexo nao encontrado.');
}

$path = UPLOAD_PATH . '/occurrences/' . $file['stored_name'];
if (!is_file($path)) {
    http_response_code(404);
    exit('Arquivo nao encontrado.');
}

$mime = $file['file_type'] ?: (function_exists('mime_content_type') ? mime_content_type($path) : null);
$mime = $mime ?: 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="' . basename($file['file_name']) . '"');
header('Content-Length: ' . filesize($path));
readfile($path);
exit;
