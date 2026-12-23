<?php

verify_csrf();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_manage();
    $employeeId = (int)$_POST['employee_id'];
    $filterMode = $_POST['filter_mode'] ?? 'competence';
    $competence = $_POST['competence'] ?? substr(($_POST['start_date'] ?? date('Y-m-01')), 0, 7);
    $adjustmentDate = $_POST['adjustment_date'] ?? '';
    if (!$employeeId || !$adjustmentDate) {
        set_flash('Informe o funcionÃ¡rio e a data do ajuste.');
        redirect('time_bank');
    }
    if (time_bank_date_is_closed($employeeId, $adjustmentDate)) {
        set_flash('Esta competÃªncia estÃ¡ fechada para o funcionÃ¡rio. Reabra o mÃªs antes de incluir um ajuste.');
        redirect('time_bank', ['employee_id' => $employeeId, 'filter_mode' => 'competence', 'competence' => substr($adjustmentDate, 0, 7)]);
    }
    $minutes = parse_time_amount($_POST['hours'] ?? '0', $_POST['kind'] ?? 'credit');
    $stmt = db()->prepare('INSERT INTO time_bank_adjustments (employee_id, adjustment_date, minutes, reason, notes, created_by) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([$employeeId, $adjustmentDate, $minutes, trim($_POST['reason']), trim($_POST['notes'] ?? ''), current_user()['id']]);
    redirect('time_bank', [
        'employee_id' => $employeeId,
        'filter_mode' => $filterMode,
        'competence' => $competence,
        'start_date' => $_POST['start_date'] ?? date('Y-m-01'),
        'end_date' => $_POST['end_date'] ?? date('Y-m-t'),
    ]);
}

$filterMode = $_GET['filter_mode'] ?? 'competence';
$competence = $_GET['competence'] ?? date('Y-m');
$employeeId = can_manage() ? (int)($_GET['employee_id'] ?? 0) : (int)(current_user()['employee_id'] ?? 0);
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

$employees = can_manage() ? db()->query('SELECT id, full_name, cpf, employee_code FROM employees ORDER BY full_name')->fetchAll() : [];
$employee = null;
if ($employeeId) {
    $stmt = db()->prepare('SELECT e.*, j.name AS job_name FROM employees e LEFT JOIN jobs j ON j.id = e.job_id WHERE e.id = ?');
    $stmt->execute([$employeeId]);
    $employee = $stmt->fetch();
}
$result = $employeeId ? calculate_time_bank($employeeId, $start, $end) : null;
$closing = null;
$closingPrerequisite = null;
$closingIssues = [];
$previousBalance = 0;
$accumulatedBalance = $result ? (int)$result['final_balance'] : 0;
if ($employeeId && $filterMode === 'competence') {
    $closing = time_bank_closing($employeeId, $competence);
    $closingPrerequisite = time_bank_closing_prerequisite($employeeId, $competence);
    $closingIssues = time_bank_closing_issues($result ?? []);
    $previousBalance = (int)$closingPrerequisite['previous_balance'];
    $accumulatedBalance = $closing && ($closing['status'] ?? 'fechado') === 'fechado'
        ? (int)$closing['final_balance_minutes']
        : $previousBalance + (int)($result['final_balance'] ?? 0);
}

$closingOverview = [];
$pendingOnly = ($_GET['view'] ?? '') === 'pending';
if (can_manage() && $filterMode === 'competence') {
    $overviewEmployees = db()->query("SELECT id, full_name, employee_code, status FROM employees WHERE status IN ('ativo', 'afastado') ORDER BY full_name")->fetchAll();
    foreach ($overviewEmployees as $overviewEmployee) {
        $overviewResult = calculate_time_bank((int)$overviewEmployee['id'], $start, $end);
        $overviewClosing = time_bank_closing((int)$overviewEmployee['id'], $competence);
        $overviewIssues = time_bank_closing_issues($overviewResult);
        if ($pendingOnly && (!$overviewIssues || ($overviewClosing['status'] ?? '') === 'fechado')) {
            continue;
        }
        $overviewStatus = $overviewClosing['status'] ?? (!$overviewIssues ? 'em_aberto' : 'pendente');
        $closingOverview[] = [
            'employee' => $overviewEmployee,
            'status' => $overviewStatus,
            'pending' => count($overviewIssues),
            'balance' => $overviewClosing && ($overviewClosing['status'] ?? '') === 'fechado'
                ? (int)$overviewClosing['final_balance_minutes']
                : (int)$overviewResult['final_balance'],
        ];
    }
}

render('time/bank.php', [
    'title' => 'Banco de horas',
    'employees' => $employees,
    'employee' => $employee,
    'employeeId' => $employeeId,
    'filterMode' => $filterMode,
    'competence' => $competence,
    'start' => $start,
    'end' => $end,
    'result' => $result,
    'closing' => $closing,
    'closingPrerequisite' => $closingPrerequisite,
    'closingIssues' => $closingIssues,
    'previousBalance' => $previousBalance,
    'accumulatedBalance' => $accumulatedBalance,
    'closingOverview' => $closingOverview,
    'pendingOnly' => $pendingOnly,
]);
