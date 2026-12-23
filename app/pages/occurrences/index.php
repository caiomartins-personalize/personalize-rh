<?php

require_manage();

$employeeId = (int)($_GET['employee_id'] ?? 0);
$type = trim($_GET['type'] ?? '');
$status = trim($_GET['status'] ?? '');
$employees = db()->query('SELECT id, full_name, cpf, employee_code FROM employees ORDER BY full_name')->fetchAll();

$sql = "SELECT o.*, e.full_name, e.cpf, e.employee_code
    FROM occurrences o
    JOIN employees e ON e.id = o.employee_id";
$conditions = [];
$params = [];

if ($employeeId > 0) {
    $conditions[] = 'o.employee_id = ?';
    $params[] = $employeeId;
}
if (in_array($type, ['ferias', 'atestado', 'afastamento', 'falta', 'advertencia', 'desconto', 'treinamento', 'exame_medico_aso'], true)) {
    $conditions[] = 'o.type = ?';
    $params[] = $type;
}
if (in_array($status, ['aberto', 'aprovado', 'recusado', 'concluido', 'cancelado'], true)) {
    $conditions[] = 'o.status = ?';
    $params[] = $status;
}

if ($conditions) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}

$sql .= ' ORDER BY o.start_date DESC, o.id DESC LIMIT 120';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$occurrences = $stmt->fetchAll();
$attachmentsByOccurrence = [];

if ($occurrences) {
    $ids = array_map('intval', array_column($occurrences, 'id'));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $attachmentStmt = db()->prepare("SELECT * FROM occurrence_attachments WHERE occurrence_id IN ($placeholders) ORDER BY created_at DESC, id DESC");
    $attachmentStmt->execute($ids);
    foreach ($attachmentStmt->fetchAll() as $attachment) {
        $attachmentsByOccurrence[(int)$attachment['occurrence_id']][] = $attachment;
    }
}

render('occurrences/index.php', [
    'title' => 'Ocorrencias',
    'occurrences' => $occurrences,
    'attachmentsByOccurrence' => $attachmentsByOccurrence,
    'employees' => $employees,
    'employeeId' => $employeeId,
    'type' => $type,
    'status' => $status,
]);
