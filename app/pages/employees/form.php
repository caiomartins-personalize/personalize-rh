<?php

require_manage();

$id = (int)($_GET['id'] ?? 0);
$employee = [
    'id' => 0, 'employee_code' => '', 'photo_path' => '', 'full_name' => '', 'cpf' => '', 'rg' => '', 'birth_date' => '', 'phone' => '', 'email' => '',
    'address' => '', 'schedule_id' => '', 'schedule_start_date' => '', 'department_id' => '', 'job_id' => '', 'admission_date' => '', 'contract_type' => '',
    'base_salary' => '', 'status' => 'ativo', 'pis' => '', 'ctps' => '', 'bank_info' => '',
    'emergency_contact' => '', 'internal_notes' => '',
];

if ($id) {
    $stmt = db()->prepare('SELECT * FROM employees WHERE id = ?');
    $stmt->execute([$id]);
    $employee = $stmt->fetch() ?: $employee;
}

$departments = db()->query('SELECT * FROM departments ORDER BY name')->fetchAll();
$jobs = db()->query('SELECT * FROM jobs ORDER BY name')->fetchAll();
$schedules = db()->query('SELECT * FROM work_schedules WHERE active = 1 ORDER BY name')->fetchAll();
$currentSchedule = $id && $employee['id']
    ? employee_schedule_on(employee_schedule_history(db(), $employee), date('Y-m-d'))
    : null;

render('employees/form.php', [
    'title' => $id ? 'Editar funcionário' : 'Novo funcionário',
    'employee' => $employee,
    'departments' => $departments,
    'jobs' => $jobs,
    'schedules' => $schedules,
    'currentSchedule' => $currentSchedule,
    'error' => null,
]);
