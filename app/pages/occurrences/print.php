<?php

require_manage();

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT o.*, e.full_name, e.cpf, j.name AS job, d.name AS department
    FROM occurrences o
    JOIN employees e ON e.id = o.employee_id
    LEFT JOIN jobs j ON j.id = e.job_id
    LEFT JOIN departments d ON d.id = e.department_id
    WHERE o.id = ?');
$stmt->execute([$id]);
$occurrence = $stmt->fetch();

if (!$occurrence) {
    http_response_code(404);
    exit('Ocorrencia nao encontrada.');
}

$selectedAttachments = $_GET['attachments'] ?? [];
$selectionWasSubmitted = array_key_exists('attachments_selected', $_GET);
$params = [$id];
$where = 'occurrence_id = ?';

if ($selectionWasSubmitted) {
    $attachmentIds = array_values(array_filter(array_map('intval', $selectedAttachments)));
    if ($attachmentIds) {
        $where .= ' AND id IN (' . implode(',', array_fill(0, count($attachmentIds), '?')) . ')';
        $params = array_merge($params, $attachmentIds);
    } else {
        $where .= ' AND 1 = 0';
    }
}

$stmt = db()->prepare("SELECT * FROM occurrence_attachments WHERE $where ORDER BY created_at DESC, id DESC");
$stmt->execute($params);
$attachments = $stmt->fetchAll();

render('occurrences/print.php', [
    'title' => 'Imprimir Ocorrencia',
    'occurrence' => $occurrence,
    'attachments' => $attachments,
]);
