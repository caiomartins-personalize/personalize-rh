<?php

require_manage();

$q = trim($_GET['q'] ?? '');
$statusLabels = ['ativo' => 'Ativo', 'afastado' => 'Afastado', 'desligado' => 'Desligado', 'todos' => 'Todos'];
$requestedStatus = $_GET['status'] ?? null;
$status = is_string($requestedStatus) && isset($statusLabels[$requestedStatus]) ? $requestedStatus : 'ativo';
$departmentId = (int)($_GET['department_id'] ?? 0);
$jobId = (int)($_GET['job_id'] ?? 0);

$sql = "SELECT e.*, d.name AS department, j.name AS job
    FROM employees e
    LEFT JOIN departments d ON d.id = e.department_id
    LEFT JOIN jobs j ON j.id = e.job_id";

$conditions = [];
$params = [];

if ($q !== '') {
    $conditions[] = "(e.full_name LIKE ? OR e.cpf LIKE ? OR e.email LIKE ? OR e.employee_code LIKE ?)";
    $params = ["%$q%", "%$q%", "%$q%", "%$q%"];
}
if ($status !== 'todos') {
    $conditions[] = "e.status = ?";
    $params[] = $status;
}
if ($departmentId > 0) {
    $conditions[] = "e.department_id = ?";
    $params[] = $departmentId;
}
if ($jobId > 0) {
    $conditions[] = "e.job_id = ?";
    $params[] = $jobId;
}

if ($conditions) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}

$sql .= " ORDER BY e.full_name";
$stmt = db()->prepare($sql);
$stmt->execute($params);

render('employees/index.php', [
    'title' => 'Funcionários',
    'employees' => $stmt->fetchAll(),
    'departments' => db()->query('SELECT id, name FROM departments ORDER BY name')->fetchAll(),
    'jobs' => db()->query('SELECT id, name FROM jobs ORDER BY name')->fetchAll(),
    'q' => $q,
    'status' => $status,
    'statusLabels' => $statusLabels,
    'departmentId' => $departmentId,
    'jobId' => $jobId,
]);
