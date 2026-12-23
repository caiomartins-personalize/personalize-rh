<?php

require_manage();
verify_csrf();

$employeeId = (int)($_POST['employee_id'] ?? 0);
$competence = $_POST['competence'] ?? date('Y-m');
$filterMode = $_POST['filter_mode'] ?? 'competence';
[$competence, $start, $end] = time_bank_competence_bounds($competence);

if (!is_time_bank_manager()) {
    set_flash('Somente Diretor ou Gerente pode fechar o banco de horas.');
    redirect('time_bank', ['employee_id' => $employeeId, 'filter_mode' => $filterMode, 'competence' => $competence]);
}

if (!$employeeId) {
    set_flash('Selecione um funcionÃ¡rio antes de fechar a competÃªncia.');
    redirect('time_bank', ['filter_mode' => $filterMode, 'competence' => $competence]);
}

$pdo = db();
$pdo->beginTransaction();
$employeeStmt = $pdo->prepare('SELECT id, full_name FROM employees WHERE id = ? FOR UPDATE');
$employeeStmt->execute([$employeeId]);
$employee = $employeeStmt->fetch();
if (!$employee) {
    set_flash('FuncionÃ¡rio nÃ£o encontrado.');
    redirect('time_bank', ['filter_mode' => $filterMode, 'competence' => $competence]);
}

$currentClosing = time_bank_closing($employeeId, $competence);
if ($currentClosing && ($currentClosing['status'] ?? 'fechado') === 'fechado') {
    set_flash('Esta competÃªncia jÃ¡ estÃ¡ fechada para o funcionÃ¡rio selecionado.', 'info');
    redirect('time_bank', ['employee_id' => $employeeId, 'filter_mode' => 'competence', 'competence' => $competence]);
}

$prerequisite = time_bank_closing_prerequisite($employeeId, $competence);
if ($prerequisite['message']) {
    set_flash($prerequisite['message']);
    redirect('time_bank', ['employee_id' => $employeeId, 'filter_mode' => 'competence', 'competence' => $competence]);
}

$result = calculate_time_bank($employeeId, $start, $end);
$issues = time_bank_closing_issues($result);
if ($issues) {
    set_flash('NÃ£o foi possÃ­vel fechar ' . month_br($competence) . '. Existem ' . count($issues) . ' dia(s) pendente(s) para ' . $employee['full_name'] . '.');
    redirect('time_report', ['employee_id' => $employeeId, 'filter_mode' => 'competence', 'competence' => $competence]);
}

$previous = (int)$prerequisite['previous_balance'];
$period = (int)$result['period_balance'];
$adjustments = (int)$result['adjustment_total'];
$final = $previous + $period + $adjustments;

$stmt = db()->prepare("INSERT INTO time_bank_closings (employee_id, competence, previous_balance_minutes, period_balance_minutes, adjustment_minutes, final_balance_minutes, status, closed_by, closed_at, reopened_by, reopened_at, reopen_reason, day_rules_version)
    VALUES (?, ?, ?, ?, ?, ?, 'fechado', ?, CURRENT_TIMESTAMP, NULL, NULL, NULL, 1)
    ON DUPLICATE KEY UPDATE previous_balance_minutes = VALUES(previous_balance_minutes), period_balance_minutes = VALUES(period_balance_minutes),
    adjustment_minutes = VALUES(adjustment_minutes), final_balance_minutes = VALUES(final_balance_minutes), status = 'fechado',
    closed_by = VALUES(closed_by), closed_at = CURRENT_TIMESTAMP, reopened_by = NULL, reopened_at = NULL, reopen_reason = NULL, day_rules_version = 1");
$stmt->execute([$employeeId, $competence, $previous, $period, $adjustments, $final, current_user()['id']]);

$closing = time_bank_closing($employeeId, $competence);
$event = db()->prepare("INSERT INTO time_bank_closing_events (closing_id, employee_id, competence, action, reason, previous_balance_minutes, period_balance_minutes, adjustment_minutes, final_balance_minutes, performed_by)
    VALUES (?, ?, ?, 'fechado', ?, ?, ?, ?, ?, ?)");
$event->execute([
    $closing['id'] ?? null,
    $employeeId,
    $competence,
    $prerequisite['is_baseline'] ? 'Primeiro fechamento utilizado como saldo inicial zero.' : null,
    $previous,
    $period,
    $adjustments,
    $final,
    current_user()['id'],
]);
$pdo->commit();

set_flash('CompetÃªncia ' . month_br($competence) . ' fechada para ' . $employee['full_name'] . '. Saldo acumulado: ' . minutes_to_time($final) . '.', 'success');
redirect('time_bank', ['employee_id' => $employeeId, 'filter_mode' => 'competence', 'competence' => $competence]);
