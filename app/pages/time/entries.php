<?php

$where = '';
$params = [];
if (!can_manage()) {
    $where = 'WHERE p.employee_id = ?';
    $params[] = current_user()['employee_id'] ?? 0;
}

$stmt = db()->prepare("SELECT p.*, e.full_name FROM point_entries p LEFT JOIN employees e ON e.id = p.employee_id $where ORDER BY p.entry_date DESC, p.entry_time DESC LIMIT 120");
$stmt->execute($params);

render('time/entries.php', [
    'title' => can_manage() ? 'Registros de ponto' : 'Banco de horas',
    'entries' => $stmt->fetchAll(),
]);
