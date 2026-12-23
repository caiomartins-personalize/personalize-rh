<?php

require_manage();

$filterMode = $_GET['filter_mode'] ?? 'competence';
$competence = $_GET['competence'] ?? date('Y-m');
$employeeId = (int)($_GET['employee_id'] ?? 0);
$start = $_GET['start_date'] ?? date('Y-m-01');
$end = $_GET['end_date'] ?? date('Y-m-t');

if ($filterMode === 'competence') {
    $baseDate = DateTime::createFromFormat('Y-m-d', $competence . '-01') ?: new DateTime(date('Y-m-01'));
    $competence = $baseDate->format('Y-m');
    $start = $baseDate->format('Y-m-01');
    $end = $baseDate->format('Y-m-t');
} else {
    $filterMode = 'custom';
}

$editDate = $_GET['edit_date'] ?? '';
$abonoDate = $_GET['abono_date'] ?? '';
$extraPunches = max(0, (int)($_GET['extra_punches'] ?? 0));

$employees = db()->query('SELECT id, full_name, cpf, employee_code FROM employees ORDER BY full_name')->fetchAll();
$employee = null;
$result = null;
$canEditImported = in_array(current_user()['role'], ['diretor', 'gerente'], true);
$periodClosed = $employeeId && $filterMode === 'competence' && time_bank_is_closed($employeeId, $competence);

if ($employeeId) {
    $stmt = db()->prepare('SELECT e.*, j.name AS job_name FROM employees e LEFT JOIN jobs j ON j.id = e.job_id WHERE e.id = ?');
    $stmt->execute([$employeeId]);
    $employee = $stmt->fetch();
    $result = calculate_time_bank($employeeId, $start, $end);
}

$absenceTypes = db()->query('SELECT * FROM absence_types WHERE active = 1 ORDER BY name')->fetchAll();
$dayAbsences = [];
if ($employeeId) {
    $stmt = db()->prepare('SELECT a.*, t.name AS type_name FROM time_day_absences a JOIN absence_types t ON t.id = a.absence_type_id WHERE a.employee_id = ? AND a.absence_date BETWEEN ? AND ?');
    $stmt->execute([$employeeId, $start, $end]);
    foreach ($stmt->fetchAll() as $row) {
        $dayAbsences[$row['absence_date']] = $row;
    }
}

render('time/report.php', [
    'title' => 'Folha de ponto',
    'employees' => $employees,
    'employee' => $employee,
    'employeeId' => $employeeId,
    'filterMode' => $filterMode,
    'competence' => $competence,
    'start' => $start,
    'end' => $end,
    'result' => $result,
    'canEditImported' => $canEditImported,
    'editDate' => $editDate,
    'abonoDate' => $abonoDate,
    'extraPunches' => $extraPunches,
    'absenceTypes' => $absenceTypes,
    'dayAbsences' => $dayAbsences,
    'periodClosed' => $periodClosed,
]);
