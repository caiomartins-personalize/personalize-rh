<?php

require_manage();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    http_response_code(404);
    render('errors/404.php');
    exit;
}

$stmt = db()->prepare('SELECT e.*, j.name AS job_name, d.name AS department_name, ws.name AS schedule_name
    FROM employees e
    LEFT JOIN jobs j ON j.id = e.job_id
    LEFT JOIN departments d ON d.id = e.department_id
    LEFT JOIN work_schedules ws ON ws.id = e.schedule_id
    WHERE e.id = ?');
$stmt->execute([$id]);
$employee = $stmt->fetch();

if (!$employee) {
    http_response_code(404);
    render('errors/404.php');
    exit;
}
$currentSchedule = employee_schedule_on(employee_schedule_history(db(), $employee), date('Y-m-d'));
$employee['schedule_name'] = $currentSchedule['schedule']['name'] ?? 'Jornada padrão';

render('employees/print.php', [
    'title' => 'Ficha cadastral',
    'employee' => $employee,
]);
