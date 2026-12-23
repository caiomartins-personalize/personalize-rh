<?php

require_manage();
$employeeId = (int)($_GET['employee_id'] ?? 0);
$month = $_GET['month'] ?? date('Y-m');
if (!is_string($month) || !equipment_date_valid($month . '-01')) {
    $month = date('Y-m');
}
$end = (new DateTimeImmutable($month . '-01'))->format('Y-m-t');
$stmt = db()->prepare('SELECT id, employee_name, job_name, inspection_date, responsible_name, reason, status
    FROM equipment_checklists WHERE inspection_date BETWEEN ? AND ? AND (? = 0 OR employee_id = ?)
    ORDER BY inspection_date DESC, id DESC');
$stmt->execute([$month . '-01', $end, $employeeId, $employeeId]);
$checklists = $stmt->fetchAll();
$employees = db()->query('SELECT id, full_name FROM employees ORDER BY full_name')->fetchAll();
render('epi/checklists.php', compact('checklists', 'employees', 'employeeId', 'month') + ['title' => 'Conferência mensal']);
