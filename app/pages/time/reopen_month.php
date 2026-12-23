<?php

require_manage();
verify_csrf();

$employeeId = (int)($_POST['employee_id'] ?? 0);
$competence = $_POST['competence'] ?? date('Y-m');
[$competence] = time_bank_competence_bounds($competence);
$reason = trim($_POST['reason'] ?? '');

if (!is_time_bank_manager()) {
    set_flash('Somente Diretor ou Gerente pode reabrir uma competÃªncia fechada.');
    redirect('time_bank', ['employee_id' => $employeeId, 'filter_mode' => 'competence', 'competence' => $competence]);
}

if (!$employeeId || $reason === '') {
    set_flash('Informe o motivo da reabertura do mÃªs.');
    redirect('time_bank', ['employee_id' => $employeeId, 'filter_mode' => 'competence', 'competence' => $competence]);
}

$closing = time_bank_closing($employeeId, $competence);
if (!$closing || ($closing['status'] ?? 'fechado') !== 'fechado') {
    set_flash('NÃ£o existe um fechamento ativo para esta competÃªncia.');
    redirect('time_bank', ['employee_id' => $employeeId, 'filter_mode' => 'competence', 'competence' => $competence]);
}

$nextStmt = db()->prepare("SELECT competence FROM time_bank_closings WHERE employee_id = ? AND competence > ? AND status = 'fechado' ORDER BY competence LIMIT 1");
$nextStmt->execute([$employeeId, $competence]);
$nextClosed = $nextStmt->fetchColumn();
if ($nextClosed) {
    set_flash('Reabra primeiro a competÃªncia ' . month_br((string)$nextClosed) . ', pois ela depende do saldo deste mÃªs.');
    redirect('time_bank', ['employee_id' => $employeeId, 'filter_mode' => 'competence', 'competence' => $competence]);
}

$stmt = db()->prepare("UPDATE time_bank_closings SET status = 'reaberto', reopened_by = ?, reopened_at = CURRENT_TIMESTAMP, reopen_reason = ? WHERE id = ?");
$stmt->execute([current_user()['id'], $reason, $closing['id']]);

$event = db()->prepare("INSERT INTO time_bank_closing_events (closing_id, employee_id, competence, action, reason, previous_balance_minutes, period_balance_minutes, adjustment_minutes, final_balance_minutes, performed_by)
    VALUES (?, ?, ?, 'reaberto', ?, ?, ?, ?, ?, ?)");
$event->execute([
    $closing['id'],
    $employeeId,
    $competence,
    $reason,
    $closing['previous_balance_minutes'],
    $closing['period_balance_minutes'],
    $closing['adjustment_minutes'],
    $closing['final_balance_minutes'],
    current_user()['id'],
]);

set_flash('CompetÃªncia ' . month_br($competence) . ' reaberta. As correÃ§Ãµes estÃ£o liberadas atÃ© um novo fechamento.', 'success');
redirect('time_bank', ['employee_id' => $employeeId, 'filter_mode' => 'competence', 'competence' => $competence]);
