<?php

$selectedEmployeeId = can_manage()
    ? (int)($_GET['employee_id'] ?? 0)
    : (int)(current_user()['employee_id'] ?? 0);

$employees = can_manage()
    ? db()->query('SELECT id, full_name, cpf, employee_code FROM employees ORDER BY full_name')->fetchAll()
    : [];

$sql = 'SELECT d.*, e.full_name, e.cpf, e.employee_code
    FROM employee_documents d
    JOIN employees e ON e.id = d.employee_id';
$conditions = [];
$params = [];

if (!can_manage()) {
    $conditions[] = 'd.employee_id = ?';
    $params[] = $selectedEmployeeId;
} elseif ($selectedEmployeeId > 0) {
    $conditions[] = 'd.employee_id = ?';
    $params[] = $selectedEmployeeId;
}

if ($conditions) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}

$sql .= ' ORDER BY d.created_at DESC, d.id DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$documents = $stmt->fetchAll();

$selectedEmployee = null;
if ($selectedEmployeeId > 0) {
    foreach ($employees as $employee) {
        if ((int)$employee['id'] === $selectedEmployeeId) {
            $selectedEmployee = $employee;
            break;
        }
    }
}

render('documents/index.php', [
    'title' => can_manage() ? 'Documentos' : 'Meus documentos',
    'employees' => $employees,
    'documents' => $documents,
    'selectedEmployeeId' => $selectedEmployeeId,
    'selectedEmployee' => $selectedEmployee,
]);
