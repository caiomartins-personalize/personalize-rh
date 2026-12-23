<?php

$employeeId = can_manage() ? (int)($_GET['employee_id'] ?? 0) : (int)(current_user()['employee_id'] ?? 0);
$start = $_GET['start_date'] ?? date('Y-m-01');
$end = $_GET['end_date'] ?? date('Y-m-t');

if (!$employeeId) {
    http_response_code(404);
    render('errors/404.php');
    exit;
}

$stmt = db()->prepare('SELECT e.*, j.name AS job_name, d.name AS department_name
    FROM employees e
    LEFT JOIN jobs j ON j.id = e.job_id
    LEFT JOIN departments d ON d.id = e.department_id
    WHERE e.id = ?');
$stmt->execute([$employeeId]);
$employee = $stmt->fetch();

if (!$employee) {
    http_response_code(404);
    render('errors/404.php');
    exit;
}

$result = calculate_time_bank($employeeId, $start, $end);
$competence = substr($start, 0, 7);
$isFullCompetence = $start === $competence . '-01' && $end === date('Y-m-t', strtotime($start));
$closing = $isFullCompetence ? time_bank_closing($employeeId, $competence) : null;
$prerequisite = $isFullCompetence ? time_bank_closing_prerequisite($employeeId, $competence) : null;
$previousBalance = $isFullCompetence ? (int)($prerequisite['previous_balance'] ?? 0) : 0;
$accumulatedBalance = $closing && ($closing['status'] ?? '') === 'fechado'
    ? (int)$closing['final_balance_minutes']
    : $previousBalance + (int)$result['final_balance'];

render('time/bank_print.php', [
    'title' => 'Imprimir banco de horas',
    'employee' => $employee,
    'employeeId' => $employeeId,
    'start' => $start,
    'end' => $end,
    'result' => $result,
    'isFullCompetence' => $isFullCompetence,
    'previousBalance' => $previousBalance,
    'accumulatedBalance' => $accumulatedBalance,
    'closing' => $closing,
]);
