<?php

require_manage();

$employeeId = (int)($_GET['employee_id'] ?? 0);
$status = trim($_GET['status'] ?? '');
$employees = db()->query('SELECT id, full_name, cpf, employee_code FROM employees ORDER BY full_name')->fetchAll();

$sql = 'SELECT w.*, e.full_name, e.cpf, e.employee_code
    FROM warnings w
    JOIN employees e ON e.id = w.employee_id';
$conditions = [];
$params = [];

if ($employeeId > 0) {
    $conditions[] = 'w.employee_id = ?';
    $params[] = $employeeId;
}

if (in_array($status, ['rascunho', 'emitida', 'cancelada'], true)) {
    $conditions[] = 'w.status = ?';
    $params[] = $status;
}

if ($conditions) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}

$sql .= ' ORDER BY w.warning_date DESC, w.id DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$warnings = $stmt->fetchAll();

$selectedEmployee = null;
if ($employeeId > 0) {
    foreach ($employees as $employee) {
        if ((int)$employee['id'] === $employeeId) {
            $selectedEmployee = $employee;
            break;
        }
    }
}

render('warnings/index.php', [
    'title' => 'Advertências',
    'warnings' => $warnings,
    'employees' => $employees,
    'employeeId' => $employeeId,
    'status' => $status,
    'selectedEmployee' => $selectedEmployee,
]);
